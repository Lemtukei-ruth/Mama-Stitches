<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FundedProject extends Model
{
    protected $fillable = [
        'application_id',
        'project_code',
        'title',
        'approved_amount',
        'currency',
        'start_date',
        'end_date',
        'conditions',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'approved_amount' => 'decimal:2',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(FundingApplication::class, 'application_id');
    }

    public function milestones(): HasMany
    {
        return $this->hasMany(ProjectMilestone::class, 'project_id')->orderBy('due_date');
    }

    public function expenditures(): HasMany
    {
        return $this->hasMany(ProjectExpenditure::class, 'project_id')->latest('spent_on');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(ProjectReport::class, 'project_id')->latest('period_end');
    }

    public function totalSpent(): float
    {
        return round((float) $this->expenditures()->sum('amount'), 2);
    }

    public function remainingBudget(): float
    {
        return round((float) $this->approved_amount - $this->totalSpent(), 2);
    }
}
