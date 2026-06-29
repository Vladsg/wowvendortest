<?php

namespace App\Enums;

use App\Traits\EnumValues;

enum TaskStatus: string
{
    use EnumValues;
    case TODO = 'todo';
    case IN_PROGRESS = 'in_progress';
    case DONE = 'done';


}
