<?php

namespace App\Enums;

/**
 * Kinds of in-app notification stored in the notifications table.
 */
enum NotificationType: string
{
    case PossibleMatch = 'possible_match';
    case ReportSubmitted = 'report_submitted';
    case ClaimSubmitted = 'claim_submitted';
    case ClaimApproved = 'claim_approved';
    case ClaimRejected = 'claim_rejected';
}
