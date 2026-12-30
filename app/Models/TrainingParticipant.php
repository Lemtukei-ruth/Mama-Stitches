<?php

namespace App\Models;

use App\Enums\AttendanceStatus;
use App\Enums\CompletionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TrainingParticipant extends Model
{
    protected $fillable = [
        'session_id',
        'artisan_id',
        'attendance_status',
        'completion_status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'attendance_status' => AttendanceStatus::class,
            'completion_status' => CompletionStatus::class,
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(TrainingSession::class, 'session_id');
    }

    public function artisan(): BelongsTo
    {
        return $this->belongsTo(Artisan::class);
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(TrainingAssessment::class, 'participant_id')->latest('assessed_at');
    }
}
