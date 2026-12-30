<?php

namespace App\Enums;

enum ArtisanPaymentStatus: string
{
    case Prepared = 'prepared';
    case Submitted = 'submitted';
    case Approved = 'approved';
    case Paid = 'paid';
    case Rejected = 'rejected';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Prepared => 'text-bg-secondary',
            self::Submitted => 'text-bg-warning',
            self::Approved => 'text-bg-info',
            self::Paid => 'text-bg-success',
            self::Rejected => 'text-bg-danger',
        };
    }
}
