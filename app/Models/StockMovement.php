<?php

namespace App\Models;

use App\Enums\MovementType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Immutable stock ledger entry. Errors are corrected with reversal/adjustment
 * movements, never by editing or deleting posted records.
 */
class StockMovement extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'stock_item_id',
        'stock_location_id',
        'movement_type',
        'quantity',
        'balance_after',
        'unit_cost',
        'currency',
        'reference_type',
        'reference_id',
        'transfer_group_id',
        'reason',
        'created_by',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'movement_type' => MovementType::class,
            'quantity' => 'decimal:3',
            'balance_after' => 'decimal:3',
            'unit_cost' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Posted stock movements are immutable. Post a reversal or adjustment instead.');
        });

        static::deleting(function (): void {
            throw new LogicException('Posted stock movements cannot be deleted. Post a reversal or adjustment instead.');
        });
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(StockItem::class, 'stock_item_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(StockLocation::class, 'stock_location_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['stock_item_id'] ?? null, fn (Builder $q, $id) => $q->where('stock_item_id', $id))
            ->when($filters['stock_location_id'] ?? null, fn (Builder $q, $id) => $q->where('stock_location_id', $id))
            ->when($filters['movement_type'] ?? null, fn (Builder $q, $type) => $q->where('movement_type', $type))
            ->when($filters['date_from'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '<=', $date));
    }
}
