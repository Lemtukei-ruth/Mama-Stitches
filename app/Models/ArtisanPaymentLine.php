<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArtisanPaymentLine extends Model
{
    protected $fillable = [
        'artisan_payment_id',
        'production_assignment_id',
        'quality_inspection_id',
        'accepted_quantity',
        'agreed_rate',
        'line_amount',
    ];

    protected function casts(): array
    {
        return [
            'accepted_quantity' => 'decimal:3',
            'agreed_rate' => 'decimal:2',
            'line_amount' => 'decimal:2',
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(ArtisanPayment::class, 'artisan_payment_id');
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(ProductionAssignment::class, 'production_assignment_id');
    }

    public function inspection(): BelongsTo
    {
        return $this->belongsTo(QualityInspection::class, 'quality_inspection_id');
    }
}
