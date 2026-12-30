<?php

namespace App\Models;

use App\Enums\ProductStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'description',
        'status',
        'base_price',
        'currency',
        'meta_title',
        'meta_description',
        'featured_image_path',
        'is_featured',
    ];

    protected function casts(): array
    {
        return [
            'status' => ProductStatus::class,
            'base_price' => 'decimal:2',
            'is_featured' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function costComponents(): HasMany
    {
        return $this->hasMany(ProductCostComponent::class);
    }

    public function totalUnitCost(): float
    {
        return round((float) $this->costComponents()->sum('total_cost'), 2);
    }

    public function availableStock(): float
    {
        $this->loadMissing('variants.stockItem.balances');

        $total = 0.0;
        foreach ($this->variants->where('is_active', true) as $variant) {
            if ($variant->stockItem) {
                foreach ($variant->stockItem->balances as $balance) {
                    $total += max($balance->available(), 0);
                }
            }
        }

        return round($total, 3);
    }

    public function isPubliclyAvailable(): bool
    {
        if ($this->status !== ProductStatus::Published) {
            return false;
        }

        $activeVariants = $this->variants->where('is_active', true);
        if ($activeVariants->isEmpty()) {
            return false;
        }

        // If any active variant is linked to a stock item, require available stock > 0.
        $linkedVariants = $activeVariants->filter(fn (ProductVariant $v) => $v->stock_item_id !== null);
        if ($linkedVariants->isNotEmpty()) {
            return $this->availableStock() > 0;
        }

        return true;
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', ProductStatus::Published->value);
    }
}
