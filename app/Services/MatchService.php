<?php

namespace App\Services;

use App\Models\Report;

/**
 * Matches found items with lost reports.
 *
 * STUB: the method body belongs to the matching teammate.
 */
class MatchService
{
    /**
     * Called when a found item enters custody (FR-10): notify the owners of
     * lost reports that look like a match for it.
     */
    public function notifyOwnersOfPossibleMatches(Report $foundReport): void
    {
        // Implemented by the matching teammate.
    }
}
