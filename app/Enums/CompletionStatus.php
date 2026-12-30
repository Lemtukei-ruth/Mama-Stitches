<?php

namespace App\Enums;

enum CompletionStatus: string
{
    case Enrolled = 'enrolled';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Incomplete = 'incomplete';

    public function label(): string
    {
        return match ($this) {
            self::Enrolled => 'Enrolled',
            self::InProgress => 'In Progress',
            self::Completed => 'Completed',
            self::Incomplete => 'Incomplete',
        };
    }
}
