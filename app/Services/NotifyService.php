<?php

namespace App\Services;

use App\Models\Claim;
use App\Models\Report;

/**
 * Creates in-app notifications.
 *
 * STUB: the method bodies belong to the notifications teammate. Backend services
 * call these hooks after each step so the feature plugs in without changes.
 */
class NotifyService
{
    /**
     * Called after a member submits a lost or found report.
     */
    public function reportSubmitted(Report $report): void
    {
        // Implemented by the notifications teammate.
    }

    /**
     * Called after a member submits a claim on a found item.
     */
    public function claimSubmitted(Claim $claim): void
    {
        // Implemented by the notifications teammate.
    }

    /**
     * Called after an officer approves a claim.
     */
    public function claimApproved(Claim $claim): void
    {
        // Implemented by the notifications teammate.
    }

    /**
     * Called after a claim is rejected, by an officer or automatically when another claim is approved.
     */
    public function claimRejected(Claim $claim): void
    {
        // Implemented by the notifications teammate.
    }
}
