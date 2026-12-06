<?php

namespace App\Enums;

enum MembershipApplicationStatus: string
{
    case Submitted = 'submitted';
    case Incomplete = 'incomplete';
    case PmesScheduled = 'pmes_scheduled';
    case PmesCompleted = 'pmes_completed';
    case PaymentVerified = 'payment_verified';
    case Approved = 'approved';
    case Rejected = 'rejected';
}
