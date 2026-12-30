<?php

namespace App\Enums;

enum FundingType: string
{
    case Grant = 'grant';
    case Sponsorship = 'sponsorship';
    case Loan = 'loan';
    case InKind = 'in_kind';
    case Training = 'training';
    case MarketAccess = 'market_access';

    public function label(): string
    {
        return match ($this) {
            self::Grant => 'Grant',
            self::Sponsorship => 'Sponsorship',
            self::Loan => 'Loan',
            self::InKind => 'In-Kind Support',
            self::Training => 'Training Support',
            self::MarketAccess => 'Market Access',
        };
    }
}
