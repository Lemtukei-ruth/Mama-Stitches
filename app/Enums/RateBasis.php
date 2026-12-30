<?php

namespace App\Enums;

enum RateBasis: string
{
    case PerPiece = 'per_piece';
    case PerBatch = 'per_batch';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::PerPiece => 'Per Piece',
            self::PerBatch => 'Per Batch',
            self::Other => 'Other',
        };
    }
}
