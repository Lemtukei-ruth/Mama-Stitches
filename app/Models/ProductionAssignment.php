<?php

namespace App\Models;

use App\Enums\ProductionAssignmentStatus;
use App\Enums\RateBasis;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductionAssignment extends Model
{
    use HasFactory;

    protected $fillable = [
        'production_order_id',
        'artisan_id',
        'assigned_quantity',
        'agreed_rate',
        'currency',
        'rate_basis',
        'status',
        'assigned_at',
        'completed_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'assigned_quantity' => 'decimal:3',
            'agreed_rate' => 'decimal:2',
            'rate_basis' => RateBasis::class,
            'status' => ProductionAssignmentStatus::class,
            'assigned_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(ProductionOrder::class, 'production_order_id');
    }

    public function artisan(): BelongsTo
    {
        return $this->belongsTo(Artisan::class);
    }

    public function materialIssues(): HasMany
    {
        return $this->hasMany(MaterialIssue::class);
    }

    public function inspections(): HasMany
    {
        return $this->hasMany(QualityInspection::class)->latest('inspected_at');
    }

    public function totalAccepted(): float
    {
        return round((float) $this->inspections()->sum('accepted_quantity'), 3);
    }

    public function totalPayable(): float
    {
        $accepted = $this->totalAccepted();
        if ($accepted <= 0) {
            return 0.0;
        }

        return $this->rate_basis === RateBasis::PerPiece
            ? round($accepted * (float) $this->agreed_rate, 2)
            : round((float) $this->agreed_rate, 2);
    }
}
