<?php

namespace App\Enums;

enum LivelihoodReviewStatus: string
{
    case Identified = 'identified';
    case UnderReview = 'under_review';
    case Approved = 'approved';
    case Deferred = 'deferred';
    case Rejected = 'rejected';
}
