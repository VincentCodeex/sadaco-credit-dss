<?php

namespace App\Enums;

enum LoanStatus: string
{
    case PendingDisbursement = 'pending_disbursement';
    case Active = 'active';
    case Overdue = 'overdue';
    case FullyPaid = 'fully_paid';
    case Defaulted = 'defaulted';
}
