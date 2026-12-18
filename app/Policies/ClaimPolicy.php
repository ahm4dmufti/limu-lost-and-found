<?php

namespace App\Policies;

use App\Models\Claim;
use App\Models\User;

/**
 * Claim review is an officer-only job.
 */
class ClaimPolicy
{
    /**
     * List claims for review.
     */
    public function viewAny(User $user): bool
    {
        return $user->isOfficer();
    }

    /**
     * Open one claim for review.
     */
    public function view(User $user, Claim $claim): bool
    {
        return $user->isOfficer();
    }

    /**
     * Approve a claim (FR-11).
     */
    public function approve(User $user, Claim $claim): bool
    {
        return $user->isOfficer();
    }

    /**
     * Reject a claim.
     */
    public function reject(User $user, Claim $claim): bool
    {
        return $user->isOfficer();
    }

    /**
     * Hand the item over to the claimant (FR-12).
     */
    public function return(User $user, Claim $claim): bool
    {
        return $user->isOfficer();
    }
}
