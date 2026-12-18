<?php

namespace App\Http\Controllers\Api\Officer;

use App\Enums\ClaimStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\ListClaimsRequest;
use App\Http\Requests\ReturnClaimRequest;
use App\Http\Resources\ClaimResource;
use App\Models\Claim;
use App\Services\OfficerService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/**
 * Officer claim review and hand-over.
 */
class ClaimController extends Controller
{
    public function __construct(private OfficerService $officer) {}

    /**
     * Claims, optionally filtered with ?status=pending|approved|rejected.
     */
    public function index(ListClaimsRequest $request): AnonymousResourceCollection
    {
        return ClaimResource::collection($this->officer->claims($request->enum('status', ClaimStatus::class)));
    }

    /**
     * One claim next to the found report's hidden details.
     */
    public function show(Claim $claim): ClaimResource
    {
        Gate::authorize('view', $claim);

        return new ClaimResource($this->officer->review($claim));
    }

    /**
     * Approve the claim; other pending claims on the item are rejected (FR-11).
     */
    public function approve(Request $request, Claim $claim): ClaimResource
    {
        Gate::authorize('approve', $claim);

        return new ClaimResource($this->officer->approve($claim, $request->user()));
    }

    /**
     * Reject the claim.
     */
    public function reject(Request $request, Claim $claim): ClaimResource
    {
        Gate::authorize('reject', $claim);

        return new ClaimResource($this->officer->reject($claim, $request->user()));
    }

    /**
     * Hand the item to the claimant after checking their ID (FR-12).
     */
    public function return(ReturnClaimRequest $request, Claim $claim): ClaimResource
    {
        return new ClaimResource($this->officer->returnItem($claim, $request->user(), $request->boolean('id_checked')));
    }
}
