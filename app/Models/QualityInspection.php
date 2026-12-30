<?php

namespace App\Models;

use App\Enums\QualityInspectionOutcome;
use App\Enums\RateBasis;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class QualityInspection extends Model
{
    protected $fillable = [
        'production_assignment_id',
        'submitted_quantity',
        'accepted_quantity',
        'rejected_quantity',
        'rework_quantity',
        'outcome',
        'inspected_by',
        'inspected_at',
        'notes',
        'evidence_path',
        'received_to_stock_at',
        'receipt_movement_id',
    ];

    protected function casts(): array
    {
        return [
            'submitted_quantity' => 'decimal:3',
            'accepted_quantity' => 'decimal:3',
            'rejected_quantity' => 'decimal:3',
            'rework_quantity' => 'decimal:3',
            'outcome' => QualityInspectionOutcome::class,
            'inspected_at' => 'datetime',
            'received_to_stock_at' => 'datetime',
        ];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(ProductionAssignment::class, 'production_assignment_id');
    }

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspected_by');
    }

    public function receiptMovement(): BelongsTo
    {
        return $this->belongsTo(StockMovement::class, 'receipt_movement_id');
    }

    public function paymentLine(): HasOne
    {
        return $this->hasOne(ArtisanPaymentLine::class, 'quality_inspection_id');
    }

    public function isReceivedToStock(): bool
    {
        return $this->received_to_stock_at !== null && $this->receipt_movement_id !== null;
    }

    public function calculatedPayableAmount(): float
    {
        $accepted = (float) $this->accepted_quantity;
        if ($accepted <= 0) {
            return 0.0;
        }

        $assignment = $this->assignment;
        if (! $assignment) {
            return 0.0;
        }

        return $assignment->rate_basis === RateBasis::PerPiece
            ? round($accepted * (float) $assignment->agreed_rate, 2)
            : round((float) $assignment->agreed_rate, 2);
    }
}
