<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreClaimRequest;
use App\Http\Resources\ClaimResource;
use App\Models\Report;
use App\Services\ClaimService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/**
 * Member-facing claim endpoints.
 */
class ClaimController extends Controller
{
    public function __construct(private ClaimService $claims) {}

    /**
     * Claim a found item in custody (FR-09).
     */
    public function store(StoreClaimRequest $request, Report $report): JsonResponse
    {
        $claim = $this->claims->submit($request->user(), $report, $request->validated());

        return (new ClaimResource($claim))->response()->setStatusCode(201);
    }

    /**
     * The member's own claims.
     */
    public function mine(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('create', Report::class);

        return ClaimResource::collection($this->claims->forUser($request->user()));
    }
}
