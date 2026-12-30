<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Processing = 'processing';
    case ReadyForDispatch = 'ready_for_dispatch';
    case Dispatched = 'dispatched';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';
    case Returned = 'returned';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Confirmed => 'Confirmed',
            self::Processing => 'Processing',
            self::ReadyForDispatch => 'Ready for Dispatch',
            self::Dispatched => 'Dispatched',
            self::Delivered => 'Delivered',
            self::Cancelled => 'Cancelled',
            self::Returned => 'Returned',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'text-bg-secondary',
            self::Confirmed => 'text-bg-info',
            self::Processing => 'text-bg-primary',
            self::ReadyForDispatch => 'text-bg-warning',
            self::Dispatched => 'text-bg-primary',
            self::Delivered => 'text-bg-success',
            self::Cancelled => 'text-bg-danger',
            self::Returned => 'text-bg-dark',
        };
    }
}
