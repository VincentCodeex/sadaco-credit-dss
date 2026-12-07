<?php

namespace App\Enums;

enum LoanApplicationStatus: string
{
    case Submitted = 'submitted';
    case UnderVerification = 'under_verification';
    case Verified = 'verified';
    case Assessed = 'assessed';
    case UnderReview = 'under_review';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Disbursed = 'disbursed';
}
