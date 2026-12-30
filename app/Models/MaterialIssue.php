<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaterialIssue extends Model
{
    protected $fillable = [
        'production_assignment_id',
        'stock_item_id',
        'stock_location_id',
        'issued_quantity',
        'returned_quantity',
        'consumed_quantity',
        'wasted_quantity',
        'issue_movement_id',
        'return_movement_id',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'issued_quantity' => 'decimal:3',
            'returned_quantity' => 'decimal:3',
            'consumed_quantity' => 'decimal:3',
            'wasted_quantity' => 'decimal:3',
        ];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(ProductionAssignment::class, 'production_assignment_id');
    }

    public function stockItem(): BelongsTo
    {
        return $this->belongsTo(StockItem::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(StockLocation::class, 'stock_location_id');
    }

    public function issueMovement(): BelongsTo
    {
        return $this->belongsTo(StockMovement::class, 'issue_movement_id');
    }

    public function returnMovement(): BelongsTo
    {
        return $this->belongsTo(StockMovement::class, 'return_movement_id');
    }

    public function outstandingQuantity(): float
    {
        return round(
            (float) $this->issued_quantity
            - (float) $this->returned_quantity
            - (float) $this->consumed_quantity
            - (float) $this->wasted_quantity,
            3
        );
    }
}
