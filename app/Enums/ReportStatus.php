<?php

namespace App\Enums;

/**
 * Lifecycle state of a report.
 *
 * Lost:  open -> closed
 * Found: awaiting_dropoff -> in_custody -> returned   (or awaiting_dropoff -> cancelled)
 */
enum ReportStatus: string
{
    case Open = 'open';
    case Closed = 'closed';
    case AwaitingDropoff = 'awaiting_dropoff';
    case InCustody = 'in_custody';
    case Returned = 'returned';
    case Cancelled = 'cancelled';

    /**
     * Whether the owner may still edit the report (FR-05).
     *
     * Open is the only editable state of a lost report and AwaitingDropoff the
     * only editable state of a found report, so the status alone decides it.
     */
    public function isEditable(): bool
    {
        return $this === self::Open || $this === self::AwaitingDropoff;
    }

    /**
     * Whether the owner may close the report (FR-06). Only open lost reports can be closed.
     */
    public function isClosable(): bool
    {
        return $this === self::Open;
    }

    /**
     * Whether members may submit claims against the report (FR-09).
     */
    public function isClaimable(): bool
    {
        return $this === self::InCustody;
    }

    /**
     * Whether the report is shown in the public browse list.
     *
     * Open lost reports are listed; found items only appear once an officer holds them.
     */
    public function isBrowsable(): bool
    {
        return $this === self::Open || $this === self::InCustody;
    }

    /**
     * Whether the report has reached an end state and can no longer change.
     */
    public function isFinal(): bool
    {
        return in_array($this, [self::Closed, self::Returned, self::Cancelled], true);
    }
}
