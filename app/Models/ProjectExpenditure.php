<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectExpenditure extends Model
{
    protected $fillable = [
        'project_id',
        'expense_id',
        'category',
        'description',
        'amount',
        'currency',
        'spent_on',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'spent_on' => 'date',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(FundedProject::class, 'project_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
