<?php

namespace App\Http\Resources;

use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * JSON shape of a report.
 *
 * `hidden_details` is only included when ReportPolicy::viewHiddenDetails allows it
 * (officers and the report's owner, NFR-02), so the secret never leaves the server
 * for any other member.
 *
 * @mixin Report
 */
class ReportResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = $request->user();

        return [
            'id' => $this->id,
            'type' => $this->type,
            'status' => $this->status,
            'category' => new CategoryResource($this->whenLoaded('category')),
            'description' => $this->description,
            'location' => $this->location,
            'event_date' => $this->event_date->toDateString(),
            'photo_url' => $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null,
            // NFR-02: hidden details are for officers and the report owner only.
            'hidden_details' => $this->when(
                $user?->can('viewHiddenDetails', $this->resource),
                $this->hidden_details,
            ),
            'is_mine' => $user ? $this->isOwnedBy($user) : false,
            'reporter' => $this->when(
                $user?->isOfficer() && $this->relationLoaded('owner'),
                fn () => new UserResource($this->owner),
            ),
            'received_by' => $this->received_by,
            'custody_at' => $this->custody_at,
            'created_at' => $this->created_at,
        ];
    }
}
