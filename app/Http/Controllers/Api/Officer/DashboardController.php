<?php

namespace App\Http\Controllers\Api\Officer;

use App\Http\Controllers\Controller;
use App\Http\Resources\OfficerDashboardResource;
use App\Services\OfficerService;

/**
 * Officer dashboard: counts plus the work queues.
 */
class DashboardController extends Controller
{
    /**
     * Counts and lists of awaiting drop-offs, pending claims and items ready for pickup.
     */
    public function __invoke(OfficerService $officer): OfficerDashboardResource
    {
        return new OfficerDashboardResource($officer->dashboard());
    }
}
