<?php

namespace App\Http\Resources;

use App\Models\Claim;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * JSON shape of a claim. For officers the loaded report carries its hidden details,
 * giving the side-by-side review view.
 *
 * @mixin Claim
 */
class ClaimResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'report_id' => $this->report_id,
            'status' => $this->status,
            'description' => $this->description,
            'lost_location' => $this->lost_location,
            'lost_date' => $this->lost_date->toDateString(),
            'reviewed_at' => $this->reviewed_at,
            'returned_at' => $this->returned_at,
            'created_at' => $this->created_at,
            'report' => new ReportResource($this->whenLoaded('report')),
            'claimant' => $this->when(
                $request->user()?->isOfficer() && $this->relationLoaded('claimant'),
                fn () => new UserResource($this->claimant),
            ),
            'reviewer' => $this->when(
                $request->user()?->isOfficer() && $this->relationLoaded('reviewer') && $this->reviewer,
                fn () => new UserResource($this->reviewer),
            ),
        ];
    }
}
