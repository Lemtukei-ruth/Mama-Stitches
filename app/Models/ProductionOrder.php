<?php

namespace App\Models;

use App\Enums\ProductionOrderStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductionOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_no',
        'finished_stock_item_id',
        'product_variant_id',
        'target_quantity',
        'due_date',
        'specifications',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'target_quantity' => 'decimal:3',
            'due_date' => 'date',
            'status' => ProductionOrderStatus::class,
        ];
    }

    public function finishedStockItem(): BelongsTo
    {
        return $this->belongsTo(StockItem::class, 'finished_stock_item_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(ProductionAssignment::class);
    }

    public function totalAssigned(): float
    {
        return round((float) $this->assignments()->sum('assigned_quantity'), 3);
    }

    public function totalAccepted(): float
    {
        return round((float) QualityInspection::query()
            ->whereIn('production_assignment_id', $this->assignments()->select('id'))
            ->sum('accepted_quantity'), 3);
    }
}
