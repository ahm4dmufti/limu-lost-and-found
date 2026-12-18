<?php

namespace App\Services;

use App\Enums\ClaimStatus;
use App\Enums\ReportType;
use App\Exceptions\BusinessRuleException;
use App\Models\Claim;
use App\Models\Report;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Members submitting and listing their claims.
 */
class ClaimService
{
    public function __construct(private NotifyService $notifications) {}

    /**
     * Submit a claim on a found item (FR-09).
     *
     * Rules: the report is a found item in custody, the member has not claimed it
     * before, and no claim has been approved yet. Ownership of the report
     * (finder cannot claim their own item) is enforced by ReportPolicy::claim.
     *
     * @param  array{description: string, lost_location: string, lost_date: string}  $data  Validated input.
     *
     * @throws BusinessRuleException When the item cannot be claimed or was claimed already by this member.
     */
    public function submit(User $claimant, Report $report, array $data): Claim
    {
        try {
            $claim = DB::transaction(function () use ($claimant, $report, $data): Claim {
                // Lock the report so the status check and the insert are one atomic step.
                $locked = Report::lockForUpdate()->findOrFail($report->id);

                if ($locked->type !== ReportType::Found || ! $locked->status->isClaimable()) {
                    throw new BusinessRuleException('This item is not available for claims.');
                }

                if ($locked->claims()->where('status', ClaimStatus::Approved)->exists()) {
                    throw new BusinessRuleException('A claim on this item has already been approved.');
                }

                // FR-09: one claim per member per item.
                if ($locked->claims()->where('user_id', $claimant->id)->exists()) {
                    throw new BusinessRuleException('You have already submitted a claim for this item.');
                }

                return $locked->claims()->create([
                    'user_id' => $claimant->id,
                    'description' => $data['description'],
                    'lost_location' => $data['lost_location'],
                    'lost_date' => $data['lost_date'],
                    'status' => ClaimStatus::Pending,
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            // The (report_id, user_id) unique index is the last line of defence.
            throw new BusinessRuleException('You have already submitted a claim for this item.');
        }

        $this->notifications->claimSubmitted($claim);

        return $claim->load('report.category');
    }

    /**
     * The member's own claims.
     *
     * @return LengthAwarePaginator<int, Claim>
     */
    public function forUser(User $user): LengthAwarePaginator
    {
        return $user->claims()
            ->with('report.category')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15);
    }
}
