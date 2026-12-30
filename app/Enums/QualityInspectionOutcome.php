<?php

namespace App\Enums;

enum QualityInspectionOutcome: string
{
    case Accepted = 'accepted';
    case Partial = 'partial';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Accepted => 'Accepted',
            self::Partial => 'Partially Accepted',
            self::Rejected => 'Rejected / Rework',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Accepted => 'text-bg-success',
            self::Partial => 'text-bg-warning',
            self::Rejected => 'text-bg-danger',
        };
    }
}
