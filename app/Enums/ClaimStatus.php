<?php

namespace App\Enums;

/**
 * Review state of a claim: pending -> approved | rejected.
 */
enum ClaimStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    /**
     * Whether an officer can still approve or reject the claim.
     */
    public function isReviewable(): bool
    {
        return $this === self::Pending;
    }

    /**
     * Whether the claim has been decided.
     */
    public function isFinal(): bool
    {
        return $this !== self::Pending;
    }
}
