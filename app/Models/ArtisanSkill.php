<?php

namespace App\Models;

use App\Enums\SkillProficiency;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArtisanSkill extends Model
{
    protected $fillable = [
        'artisan_id',
        'skill_id',
        'proficiency',
        'assessed_at',
        'assessor_user_id',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'proficiency' => SkillProficiency::class,
            'assessed_at' => 'date',
        ];
    }

    public function artisan(): BelongsTo
    {
        return $this->belongsTo(Artisan::class);
    }

    public function skill(): BelongsTo
    {
        return $this->belongsTo(Skill::class);
    }

    public function assessor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assessor_user_id');
    }
}
