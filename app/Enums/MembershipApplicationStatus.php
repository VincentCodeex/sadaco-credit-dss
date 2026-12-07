<?php

namespace App\Enums;

enum MembershipApplicationStatus: string
{
    case Submitted = 'submitted';
    case Incomplete = 'incomplete';
    case DocumentsVerified = 'documents_verified';
    case PmesScheduled = 'pmes_scheduled';
    case PmesCompleted = 'pmes_completed';
    case PaymentVerified = 'payment_verified';
    case GmRecommended = 'gm_recommended';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Appealed = 'appealed';
    case AppealApproved = 'appeal_approved';
    case AppealDenied = 'appeal_denied';
}
