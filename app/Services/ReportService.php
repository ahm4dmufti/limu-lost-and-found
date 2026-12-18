<?php

namespace App\Services;

use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Exceptions\BusinessRuleException;
use App\Models\Report;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Creating, editing, closing and listing lost/found reports.
 */
class ReportService
{
    /** Reports per page in list endpoints. */
    private const PER_PAGE = 15;

    public function __construct(private NotifyService $notifications) {}

    /**
     * Create a report (FR-03 lost, FR-04 found).
     *
     * Lost reports start `open`; found reports start `awaiting_dropoff`.
     *
     * @param  array{category_id: int, type: string, description: string, location: string, event_date: string, hidden_details?: ?string}  $data  Validated input.
     */
    public function create(User $user, array $data, ?UploadedFile $photo = null): Report
    {
        $type = ReportType::from($data['type']);
        $photoPath = $photo?->store('reports', 'public');

        try {
            $report = Report::create([
                'user_id' => $user->id,
                'category_id' => $data['category_id'],
                'type' => $type,
                'description' => $data['description'],
                'location' => $data['location'],
                'event_date' => $data['event_date'],
                'hidden_details' => $data['hidden_details'] ?? null,
                'photo_path' => $photoPath,
                'status' => $type->initialStatus(),
            ]);
        } catch (Throwable $e) {
            $this->deletePhoto($photoPath);

            throw $e;
        }

        $this->notifications->reportSubmitted($report);

        return $report->load('category');
    }

    /**
     * Edit a report (FR-05).
     *
     * Allowed only while a lost report is `open` / a found report is `awaiting_dropoff`.
     * The report is locked first so an officer receiving the item at the same
     * moment cannot race with the edit.
     *
     * @param  array{category_id: int, description: string, location: string, event_date: string, hidden_details?: ?string}  $data  Validated input.
     *
     * @throws BusinessRuleException When the report is no longer editable.
     */
    public function update(Report $report, array $data, ?UploadedFile $photo = null): Report
    {
        $newPhotoPath = $photo?->store('reports', 'public');
        $oldPhotoPath = null;

        try {
            DB::transaction(function () use ($report, $data, $newPhotoPath, &$oldPhotoPath): void {
                $locked = Report::lockForUpdate()->findOrFail($report->id);

                // FR-05: lost must be open, found must be awaiting drop-off.
                if (! $locked->status->isEditable()) {
                    throw new BusinessRuleException('This report can no longer be edited.');
                }

                $oldPhotoPath = $newPhotoPath ? $locked->photo_path : null;

                $locked->fill([
                    'category_id' => $data['category_id'],
                    'description' => $data['description'],
                    'location' => $data['location'],
                    'event_date' => $data['event_date'],
                    'hidden_details' => $data['hidden_details'] ?? null,
                ]);

                if ($newPhotoPath) {
                    $locked->photo_path = $newPhotoPath;
                }

                $locked->save();
                $report->setRawAttributes($locked->getAttributes(), true);
            });
        } catch (Throwable $e) {
            $this->deletePhoto($newPhotoPath);

            throw $e;
        }

        $this->deletePhoto($oldPhotoPath);

        return $report->load('category');
    }

    /**
     * Close a lost report because the owner got the item back (FR-06).
     *
     * The report is never deleted, only moved to `closed`.
     *
     * @throws BusinessRuleException When the report is not an open lost report.
     */
    public function close(Report $report): Report
    {
        DB::transaction(function () use ($report): void {
            $locked = Report::lockForUpdate()->findOrFail($report->id);

            if ($locked->type !== ReportType::Lost || ! $locked->status->isClosable()) {
                throw new BusinessRuleException('Only open lost reports can be closed.');
            }

            $locked->update(['status' => ReportStatus::Closed]);
            $report->setRawAttributes($locked->getAttributes(), true);
        });

        return $report->load('category');
    }

    /**
     * Paginated browse list: open lost items and found items in custody.
     *
     * Filtering is added by a teammate.
     *
     * @return LengthAwarePaginator<int, Report>
     */
    public function browse(): LengthAwarePaginator
    {
        return Report::browsable()
            ->with('category')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE);
    }

    /**
     * The member's own reports, whatever their status.
     *
     * @return LengthAwarePaginator<int, Report>
     */
    public function forUser(User $user): LengthAwarePaginator
    {
        return $user->reports()
            ->with('category')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE);
    }

    /**
     * Load the relations needed to show a single report.
     */
    public function loadForDisplay(Report $report): Report
    {
        return $report->load(['category', 'owner']);
    }

    /**
     * Remove an uploaded photo from the public disk, if there is one.
     */
    private function deletePhoto(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }
}
