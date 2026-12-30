<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartnerEngagement extends Model
{
    protected $fillable = [
        'partner_id',
        'engagement_date',
        'channel',
        'subject',
        'summary',
        'next_action',
        'follow_up_date',
        'owner_user_id',
    ];

    protected function casts(): array
    {
        return [
            'engagement_date' => 'date',
            'follow_up_date' => 'date',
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
}
