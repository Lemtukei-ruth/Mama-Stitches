<?php

namespace App\Models;

use App\Enums\AssessmentOutcome;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrainingAssessment extends Model
{
    protected $fillable = [
        'participant_id',
        'skill_id',
        'score',
        'outcome',
        'evidence_path',
        'assessor_user_id',
        'assessed_at',
        'assessor_comments',
        'recommended_next_steps',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'decimal:2',
            'outcome' => AssessmentOutcome::class,
            'assessed_at' => 'datetime',
        ];
    }

    public function participant(): BelongsTo
    {
        return $this->belongsTo(TrainingParticipant::class, 'participant_id');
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
