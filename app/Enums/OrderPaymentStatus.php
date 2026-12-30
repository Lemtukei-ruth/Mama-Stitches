<?php

namespace App\Enums;

enum OrderPaymentStatus: string
{
    case Recorded = 'recorded';
    case Confirmed = 'confirmed';
    case Refunded = 'refunded';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
