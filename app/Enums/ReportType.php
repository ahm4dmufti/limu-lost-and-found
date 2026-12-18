<?php

namespace App\Enums;

/**
 * Whether a report describes a lost item or a found item.
 */
enum ReportType: string
{
    case Lost = 'lost';
    case Found = 'found';

    /**
     * The status a newly submitted report of this type starts in (FR-03/FR-04).
     *
     * Lost items are listed straight away; found items wait for the finder
     * to hand the item over to an officer.
     */
    public function initialStatus(): ReportStatus
    {
        return match ($this) {
            self::Lost => ReportStatus::Open,
            self::Found => ReportStatus::AwaitingDropoff,
        };
    }

    /**
     * Whether reports of this type must include hidden verification details (FR-04).
     */
    public function requiresHiddenDetails(): bool
    {
        return $this === self::Found;
    }
}
