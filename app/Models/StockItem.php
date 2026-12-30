<?php

namespace App\Models;

use App\Enums\StockItemType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'description',
        'item_type',
        'product_variant_id',
        'unit',
        'minimum_level',
        'standard_cost',
        'currency',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'item_type' => StockItemType::class,
            'minimum_level' => 'decimal:3',
            'standard_cost' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function balances(): HasMany
    {
        return $this->hasMany(StockBalance::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     * Items whose total on-hand quantity across all locations is at or below the minimum level.
     */
    public function scopeLowStock(Builder $query): Builder
    {
        return $query
            ->where('minimum_level', '>', 0)
            ->whereRaw('(select coalesce(sum(sb.quantity_on_hand), 0) from stock_balances sb where sb.stock_item_id = stock_items.id) <= stock_items.minimum_level');
    }

    public function scopeWithStockTotals(Builder $query): Builder
    {
        return $query
            ->withSum('balances', 'quantity_on_hand')
            ->withSum('balances', 'quantity_reserved');
    }

    public function totalOnHand(): float
    {
        return round((float) ($this->balances_sum_quantity_on_hand ?? $this->balances()->sum('quantity_on_hand')), 3);
    }

    public function totalReserved(): float
    {
        return round((float) ($this->balances_sum_quantity_reserved ?? $this->balances()->sum('quantity_reserved')), 3);
    }

    public function isLowStock(?float $onHand = null): bool
    {
        $minimum = (float) $this->minimum_level;

        return $minimum > 0 && ($onHand ?? $this->totalOnHand()) <= $minimum;
    }

    public static function formatQty(float|string|null $value): string
    {
        $formatted = number_format((float) $value, 3, '.', ',');

        return rtrim(rtrim($formatted, '0'), '.');
    }
}
