<?php

namespace App\Enums;

enum StockItemType: string
{
    case Material = 'material';
    case FinishedProduct = 'finished_product';
    case Packaging = 'packaging';

    public function label(): string
    {
        return match ($this) {
            self::Material => 'Raw Material',
            self::FinishedProduct => 'Finished Product',
            self::Packaging => 'Packaging',
        };
    }
}
