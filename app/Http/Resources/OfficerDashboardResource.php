<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * JSON shape of the officer dashboard built by OfficerService::dashboard().
 */
class OfficerDashboardResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'counts' => $this->resource['counts'],
            'awaiting_dropoff' => ReportResource::collection($this->resource['awaiting_dropoff']),
            'pending_claims' => ClaimResource::collection($this->resource['pending_claims']),
            'ready_for_pickup' => ClaimResource::collection($this->resource['ready_for_pickup']),
        ];
    }
}
