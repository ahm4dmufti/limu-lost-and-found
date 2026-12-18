<?php

namespace App\Http\Controllers\Api\Officer;

use App\Http\Controllers\Controller;
use App\Http\Resources\ReportResource;
use App\Models\Report;
use App\Services\OfficerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Officer actions on found reports: drop-off handling.
 */
class ReportController extends Controller
{
    public function __construct(private OfficerService $officer) {}

    /**
     * The finder handed the item over (FR-10).
     */
    public function custody(Request $request, Report $report): ReportResource
    {
        Gate::authorize('manageCustody', $report);

        return new ReportResource($this->officer->markInCustody($report, $request->user()));
    }

    /**
     * The drop-off will not happen.
     */
    public function cancel(Report $report): ReportResource
    {
        Gate::authorize('manageCustody', $report);

        return new ReportResource($this->officer->cancelDropoff($report));
    }
}
