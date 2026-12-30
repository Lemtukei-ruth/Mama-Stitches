<?php

namespace App\Enums;

enum PartnerCategory: string
{
    case Ngo = 'ngo';
    case Foundation = 'foundation';
    case Corporate = 'corporate';
    case Government = 'government';
    case RetailBuyer = 'retail_buyer';
    case Individual = 'individual';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Ngo => 'NGO',
            self::Foundation => 'Foundation',
            self::Corporate => 'Corporate',
            self::Government => 'Government',
            self::RetailBuyer => 'Retail / Market Buyer',
            self::Individual => 'Individual Supporter',
            self::Other => 'Other',
        };
    }
}
