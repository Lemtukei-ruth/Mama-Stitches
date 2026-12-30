<?php

namespace App\Enums;

enum FundingApplicationStatus: string
{
    case Draft = 'draft';
    case InReview = 'in_review';
    case Submitted = 'submitted';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Withdrawn = 'withdrawn';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::InReview => 'In Review',
            self::Submitted => 'Submitted',
            self::Approved => 'Approved',
            self::Rejected => 'Rejected',
            self::Withdrawn => 'Withdrawn',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Draft => 'text-bg-secondary',
            self::InReview => 'text-bg-warning',
            self::Submitted => 'text-bg-info',
            self::Approved => 'text-bg-success',
            self::Rejected => 'text-bg-danger',
            self::Withdrawn => 'text-bg-dark',
        };
    }
}
