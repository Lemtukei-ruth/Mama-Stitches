<?php

namespace App\Models;

use App\Enums\PartnerCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Partner extends Model
{
    protected $fillable = [
        'name',
        'category',
        'website',
        'location',
        'focus_areas',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'category' => PartnerCategory::class,
        ];
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(PartnerContact::class);
    }

    public function engagements(): HasMany
    {
        return $this->hasMany(PartnerEngagement::class)->latest('engagement_date');
    }

    public function opportunities(): HasMany
    {
        return $this->hasMany(FundingOpportunity::class);
    }
}
