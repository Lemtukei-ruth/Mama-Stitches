<?php

namespace App\Models;

use App\Enums\CostComponentType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductCostComponent extends Model
{
    protected $fillable = [
        'product_id',
        'component_type',
        'description',
        'quantity',
        'unit_cost',
        'total_cost',
        'currency',
    ];

    protected function casts(): array
    {
        return [
            'component_type' => CostComponentType::class,
            'quantity' => 'decimal:3',
            'unit_cost' => 'decimal:2',
            'total_cost' => 'decimal:2',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
