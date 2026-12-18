<?php

namespace App\Services;

use App\Enums\ClaimStatus;
use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Exceptions\BusinessRuleException;
use App\Models\Claim;
use App\Models\Report;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Officer back-office operations: custody, claim review and hand-over.
 *
 * Every multi-row change runs in a transaction. Locks are always taken in the
 * same order (report first, then its claims) so concurrent officers cannot deadlock.
 */
class OfficerService
{
    /** Maximum rows in each dashboard list. */
    private const DASHBOARD_LIST_SIZE = 50;

    public function __construct(
        private NotifyService $notifications,
        private MatchService $matching,
    ) {}

    /**
     * Counts and work lists for the officer dashboard.
     *
     * @return array{counts: array<string, int>, awaiting_dropoff: Collection<int, Report>, pending_claims: Collection<int, Claim>, ready_for_pickup: Collection<int, Claim>}
     */
    public function dashboard(): array
    {
        $awaitingDropoff = Report::where('status', ReportStatus::AwaitingDropoff)
            ->with(['category', 'owner'])
            ->orderBy('created_at')->orderBy('id')
            ->limit(self::DASHBOARD_LIST_SIZE)->get();

        $pendingClaims = Claim::where('status', ClaimStatus::Pending)
            ->with(['report.category', 'claimant'])
            ->orderBy('created_at')->orderBy('id')
            ->limit(self::DASHBOARD_LIST_SIZE)->get();

        // Approved but not yet handed over.
        $readyForPickup = Claim::where('status', ClaimStatus::Approved)
            ->whereNull('returned_at')
            ->with(['report.category', 'claimant'])
            ->orderBy('reviewed_at')->orderBy('id')
            ->limit(self::DASHBOARD_LIST_SIZE)->get();

        return [
            'counts' => [
                'awaiting_dropoff' => Report::where('status', ReportStatus::AwaitingDropoff)->count(),
                'in_custody' => Report::where('status', ReportStatus::InCustody)->count(),
                'pending_claims' => Claim::where('status', ClaimStatus::Pending)->count(),
                'ready_for_pickup' => Claim::where('status', ClaimStatus::Approved)->whereNull('returned_at')->count(),
                'returned' => Report::where('status', ReportStatus::Returned)->count(),
            ],
            'awaiting_dropoff' => $awaitingDropoff,
            'pending_claims' => $pendingClaims,
            'ready_for_pickup' => $readyForPickup,
        ];
    }

    /**
     * Confirm the finder handed the item over (FR-10): awaiting_dropoff -> in_custody.
     *
     * @throws BusinessRuleException When the report is not a found report awaiting drop-off.
     */
    public function markInCustody(Report $report, User $officer): Report
    {
        DB::transaction(function () use ($report, $officer): void {
            $locked = $this->lockAwaitingDropoff($report);

            $locked->update([
                'status' => ReportStatus::InCustody,
                'received_by' => $officer->id,
                'custody_at' => now(),
            ]);
            $report->setRawAttributes($locked->getAttributes(), true);
        });

        // Teammate hook: look for lost reports that may match this item.
        $this->matching->notifyOwnersOfPossibleMatches($report);

        return $report->load(['category', 'receiver']);
    }

    /**
     * Cancel a drop-off that never happened: awaiting_dropoff -> cancelled.
     *
     * @throws BusinessRuleException When the report is not a found report awaiting drop-off.
     */
    public function cancelDropoff(Report $report): Report
    {
        DB::transaction(function () use ($report): void {
            $locked = $this->lockAwaitingDropoff($report);

            $locked->update(['status' => ReportStatus::Cancelled]);
            $report->setRawAttributes($locked->getAttributes(), true);
        });

        return $report->load('category');
    }

    /**
     * Paginated claims, optionally filtered by status.
     *
     * @return LengthAwarePaginator<int, Claim>
     */
    public function claims(?ClaimStatus $status = null): LengthAwarePaginator
    {
        return Claim::query()
            ->when($status, fn ($query) => $query->where('status', $status))
            ->with(['report.category', 'claimant'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15);
    }

    /**
     * A claim together with the found report and its hidden details, for side-by-side review.
     */
    public function review(Claim $claim): Claim
    {
        return $claim->load(['report.category', 'report.owner', 'claimant', 'reviewer']);
    }

    /**
     * Approve a claim (FR-11) and automatically reject the other pending claims on the same item.
     *
     * @throws BusinessRuleException When the claim was already decided or the item is not in custody.
     */
    public function approve(Claim $claim, User $officer): Claim
    {
        $autoRejected = new Collection;

        DB::transaction(function () use ($claim, $officer, &$autoRejected): void {
            [$report, $claims] = $this->lockReportAndClaims($claim);
            $target = $claims->firstWhere('id', $claim->id);

            if (! $target->status->isReviewable()) {
                throw new BusinessRuleException('This claim has already been reviewed.');
            }

            if (! $report->status->isClaimable()) {
                throw new BusinessRuleException('The item is not in custody.');
            }

            if ($claims->contains(fn (Claim $other) => $other->status === ClaimStatus::Approved)) {
                throw new BusinessRuleException('Another claim on this item has already been approved.');
            }

            $target->update([
                'status' => ClaimStatus::Approved,
                'reviewed_by' => $officer->id,
                'reviewed_at' => now(),
            ]);

            // FR-11: every other pending claim on this item is rejected in the same transaction.
            $autoRejected = $claims
                ->filter(fn (Claim $other) => $other->id !== $target->id && $other->status->isReviewable())
                ->each(fn (Claim $other) => $other->update([
                    'status' => ClaimStatus::Rejected,
                    'reviewed_by' => $officer->id,
                    'reviewed_at' => now(),
                ]));

            $claim->setRawAttributes($target->getAttributes(), true);
        });

        $this->notifications->claimApproved($claim);
        $autoRejected->each(fn (Claim $rejected) => $this->notifications->claimRejected($rejected));

        return $claim->load(['report.category', 'claimant']);
    }

    /**
     * Reject a claim.
     *
     * @throws BusinessRuleException When the claim was already decided.
     */
    public function reject(Claim $claim, User $officer): Claim
    {
        DB::transaction(function () use ($claim, $officer): void {
            [, $claims] = $this->lockReportAndClaims($claim);
            $target = $claims->firstWhere('id', $claim->id);

            if (! $target->status->isReviewable()) {
                throw new BusinessRuleException('This claim has already been reviewed.');
            }

            $target->update([
                'status' => ClaimStatus::Rejected,
                'reviewed_by' => $officer->id,
                'reviewed_at' => now(),
            ]);
            $claim->setRawAttributes($target->getAttributes(), true);
        });

        $this->notifications->claimRejected($claim);

        return $claim->load(['report.category', 'claimant']);
    }

    /**
     * Hand the item to the approved claimant (FR-12).
     *
     * Requires `$idChecked`: the officer confirms the claimant's university ID was checked.
     *
     * @throws ValidationException When the ID was not checked.
     * @throws BusinessRuleException When the claim is not approved or was already handed over.
     */
    public function returnItem(Claim $claim, User $officer, bool $idChecked): Claim
    {
        if (! $idChecked) {
            throw ValidationException::withMessages(['id_checked' => 'The claimant\'s ID must be checked before handing over the item.']);
        }

        DB::transaction(function () use ($claim): void {
            [$report, $claims] = $this->lockReportAndClaims($claim);
            $target = $claims->firstWhere('id', $claim->id);

            if ($target->status !== ClaimStatus::Approved) {
                throw new BusinessRuleException('Only approved claims can be handed over.');
            }

            if ($target->returned_at !== null || $report->status !== ReportStatus::InCustody) {
                throw new BusinessRuleException('This item has already been handed over.');
            }

            // The hand-over touches two rows, so both change or neither does.
            $target->update(['returned_at' => now()]);
            $report->update(['status' => ReportStatus::Returned]);
            $claim->setRawAttributes($target->getAttributes(), true);
        });

        return $claim->load(['report.category', 'claimant']);
    }

    /**
     * Lock a found report that must still be awaiting drop-off.
     *
     * @throws BusinessRuleException When the report is in any other state.
     */
    private function lockAwaitingDropoff(Report $report): Report
    {
        $locked = Report::lockForUpdate()->findOrFail($report->id);

        if ($locked->type !== ReportType::Found || $locked->status !== ReportStatus::AwaitingDropoff) {
            throw new BusinessRuleException('This report is not awaiting drop-off.');
        }

        return $locked;
    }

    /**
     * Lock a claim's report and all claims on it, in that order.
     *
     * @return array{0: Report, 1: Collection<int, Claim>}
     */
    private function lockReportAndClaims(Claim $claim): array
    {
        $report = Report::lockForUpdate()->findOrFail($claim->report_id);
        $claims = Claim::where('report_id', $report->id)->lockForUpdate()->get();

        return [$report, $claims];
    }
}
