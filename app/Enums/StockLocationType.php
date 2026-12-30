<?php

namespace App\Enums;

enum StockLocationType: string
{
    case Central = 'central';
    case Artisan = 'artisan';
    case FinishedGoods = 'finished_goods';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Central => 'Central Store',
            self::Artisan => 'Held by Artisan',
            self::FinishedGoods => 'Finished Goods',
            self::Other => 'Other',
        };
    }
}
