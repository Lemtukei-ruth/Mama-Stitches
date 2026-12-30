<?php

namespace App\Enums;

enum FundingOpportunityStatus: string
{
    case Identified = 'identified';
    case Eligible = 'eligible';
    case Ineligible = 'ineligible';
    case Applying = 'applying';
    case Closed = 'closed';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Identified => 'text-bg-secondary',
            self::Eligible => 'text-bg-info',
            self::Ineligible => 'text-bg-danger',
            self::Applying => 'text-bg-primary',
            self::Closed => 'text-bg-dark',
        };
    }
}
