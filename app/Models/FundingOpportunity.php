<?php

namespace App\Models;

use App\Enums\FundingOpportunityStatus;
use App\Enums\FundingType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FundingOpportunity extends Model
{
    protected $fillable = [
        'partner_id',
        'title',
        'funding_type',
        'amount_min',
        'amount_max',
        'currency',
        'deadline',
        'eligibility',
        'focus_areas',
        'source_url',
        'status',
        'owner_user_id',
    ];

    protected function casts(): array
    {
        return [
            'funding_type' => FundingType::class,
            'status' => FundingOpportunityStatus::class,
            'amount_min' => 'decimal:2',
            'amount_max' => 'decimal:2',
            'deadline' => 'date',
        ];
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(FundingApplication::class, 'opportunity_id');
    }
}
