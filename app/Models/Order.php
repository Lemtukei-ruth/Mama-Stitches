<?php

namespace App\Models;

use App\Enums\OrderPaymentStatus;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_no',
        'customer_id',
        'stock_location_id',
        'source',
        'status',
        'currency',
        'subtotal',
        'discount',
        'delivery_fee',
        'total',
        'customer_notes',
        'confirmed_at',
        'stock_reserved_at',
        'stock_dispatched_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'source' => OrderSource::class,
            'status' => OrderStatus::class,
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'total' => 'decimal:2',
            'confirmed_at' => 'datetime',
            'stock_reserved_at' => 'datetime',
            'stock_dispatched_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function stockLocation(): BelongsTo
    {
        return $this->belongsTo(StockLocation::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(OrderPayment::class)->latest('paid_at');
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->latest('id');
    }

    public function totalPaid(): float
    {
        $confirmed = (float) $this->payments()->where('status', OrderPaymentStatus::Confirmed->value)->sum('amount');
        $refunded = (float) $this->payments()->where('status', OrderPaymentStatus::Refunded->value)->sum('amount');

        return round($confirmed - $refunded, 2);
    }

    public function balanceDue(): float
    {
        return round(max((float) $this->total - $this->totalPaid(), 0), 2);
    }

    public function hasActiveReservation(): bool
    {
        return $this->stock_reserved_at !== null && $this->stock_dispatched_at === null;
    }
}
