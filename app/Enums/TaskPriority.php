<?php

namespace App\Enums;

use App\Traits\EnumValues;

enum TaskPriority: string
{
    use EnumValues;
    case LOW = 'low';
    case MEDIUM = 'medium';
    case HIGH = 'high';

    public static function sort($direction = 'desc'): array {
        return match ($direction) {
            'desc' => [
                static::HIGH->value,
                static::MEDIUM->value,
                static::LOW->value,
            ],
            'asc' => [
                static::LOW->value,
                static::MEDIUM->value,
                static::HIGH->value,
            ]
        };
    }
}
