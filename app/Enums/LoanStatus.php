<?php

namespace App\Enums;

enum LoanStatus: string
{
    case PendingDisbursement = 'pending_disbursement';
    case Active = 'active';
    case Overdue = 'overdue';
    case PastDue = 'past_due';
    case Restructured = 'restructured';
    case FullyPaid = 'fully_paid';
    case Defaulted = 'defaulted';
    case LegalAction = 'legal_action';
    case Closed = 'closed';
}
