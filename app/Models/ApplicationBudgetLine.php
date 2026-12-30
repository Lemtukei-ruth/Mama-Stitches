<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicationBudgetLine extends Model
{
    protected $fillable = [
        'application_id',
        'category',
        'description',
        'quantity',
        'unit_cost',
        'amount',
        'currency',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'unit_cost' => 'decimal:2',
            'amount' => 'decimal:2',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(FundingApplication::class, 'application_id');
    }
}
