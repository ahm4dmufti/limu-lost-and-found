<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReportRequest;
use App\Http\Requests\UpdateReportRequest;
use App\Http\Resources\ReportResource;
use App\Models\Report;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/**
 * Member-facing report endpoints. Business rules live in ReportService.
 */
class ReportController extends Controller
{
    public function __construct(private ReportService $reports) {}

    /**
     * Browse list: open lost items and found items in custody.
     */
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Report::class);

        return ReportResource::collection($this->reports->browse());
    }

    /**
     * File a new lost or found report.
     */
    public function store(StoreReportRequest $request): JsonResponse
    {
        $report = $this->reports->create(
            $request->user(),
            $request->safe()->except('photo'),
            $request->file('photo'),
        );

        return (new ReportResource($report))->response()->setStatusCode(201);
    }

    /**
     * Show one report; hidden details only for officers (NFR-02).
     */
    public function show(Report $report): ReportResource
    {
        Gate::authorize('view', $report);

        return new ReportResource($this->reports->loadForDisplay($report));
    }

    /**
     * Edit a report (owner only, FR-05).
     */
    public function update(UpdateReportRequest $request, Report $report): ReportResource
    {
        return new ReportResource($this->reports->update(
            $report,
            $request->safe()->except('photo'),
            $request->file('photo'),
        ));
    }

    /**
     * Close an open lost report (owner only, FR-06).
     */
    public function close(Report $report): ReportResource
    {
        Gate::authorize('close', $report);

        return new ReportResource($this->reports->close($report));
    }

    /**
     * The member's own reports.
     */
    public function mine(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Report::class);

        return ReportResource::collection($this->reports->forUser($request->user()));
    }
}
