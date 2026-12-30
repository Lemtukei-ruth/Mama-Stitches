<?php

namespace App\Enums;

enum CostComponentType: string
{
    case Material = 'material';
    case Labour = 'labour';
    case Packaging = 'packaging';
    case Overhead = 'overhead';
    case Other = 'other';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
