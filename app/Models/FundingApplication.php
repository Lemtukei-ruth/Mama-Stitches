<?php

namespace App\Models;

use App\Enums\FundingApplicationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class FundingApplication extends Model
{
    protected $fillable = [
        'opportunity_id',
        'partner_id',
        'title',
        'project_summary',
        'objectives',
        'beneficiaries',
        'implementation_location',
        'requested_amount',
        'currency',
        'status',
        'submission_date',
        'reference',
        'owner_user_id',
    ];

    protected function casts(): array
    {
        return [
            'status' => FundingApplicationStatus::class,
            'requested_amount' => 'decimal:2',
            'submission_date' => 'date',
        ];
    }

    public function opportunity(): BelongsTo
    {
        return $this->belongsTo(FundingOpportunity::class, 'opportunity_id');
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ApplicationDocument::class, 'application_id');
    }

    public function budgetLines(): HasMany
    {
        return $this->hasMany(ApplicationBudgetLine::class, 'application_id');
    }

    public function fundedProject(): HasOne
    {
        return $this->hasOne(FundedProject::class, 'application_id');
    }
}
