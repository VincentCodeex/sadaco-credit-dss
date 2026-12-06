<?php

namespace App\Enums;

enum JobOrderStatus: string
{
    case Scheduled = 'scheduled';
    case InProgress = 'in_progress';
    case Completed = 'completed';
}
