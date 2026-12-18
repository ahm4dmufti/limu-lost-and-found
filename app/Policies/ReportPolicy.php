<?php

namespace App\Policies;

use App\Models\Report;
use App\Models\User;

/**
 * Who may do what with reports.
 */
class ReportPolicy
{
    /**
     * Browse the report list (members only).
     */
    public function viewAny(User $user): bool
    {
        return $user->isMember();
    }

    /**
     * View one report: officers and the owner always; everyone else only
     * while it is publicly listed (open lost item / found item in custody).
     */
    public function view(User $user, Report $report): bool
    {
        return $user->isOfficer()
            || $report->isOwnedBy($user)
            || $report->status->isBrowsable();
    }

    /**
     * File a new lost/found report (members only).
     */
    public function create(User $user): bool
    {
        return $user->isMember();
    }

    /**
     * Edit a report (FR-05): owner only. The status rule is checked by ReportService.
     */
    public function update(User $user, Report $report): bool
    {
        return $report->isOwnedBy($user);
    }

    /**
     * Close a lost report (FR-06): owner only. The status rule is checked by ReportService.
     */
    public function close(User $user, Report $report): bool
    {
        return $report->isOwnedBy($user);
    }

    /**
     * Claim a found item (FR-09): members only, and never the finder's own report.
     */
    public function claim(User $user, Report $report): bool
    {
        return $user->isMember() && ! $report->isOwnedBy($user);
    }

    /**
     * See the hidden verification details (NFR-02): officers and the report's owner (the finder).
     * Every other member never sees them.
     */
    public function viewHiddenDetails(User $user, Report $report): bool
    {
        return $user->isOfficer() || $report->isOwnedBy($user);
    }

    /**
     * Receive a drop-off into custody or cancel it (FR-10): officers only.
     */
    public function manageCustody(User $user, Report $report): bool
    {
        return $user->isOfficer();
    }
}
