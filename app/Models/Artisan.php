<?php

namespace App\Models;

use App\Enums\ArtisanStage;
use App\Enums\ArtisanStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Artisan extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'artisan_no',
        'first_name',
        'last_name',
        'phone',
        'email',
        'community',
        'location',
        'private_notes',
        'stage',
        'status',
        'public_display_name',
        'public_bio',
        'public_photo_path',
        'public_consent_at',
        'public_published_at',
        'public_approved_by',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'stage' => ArtisanStage::class,
            'status' => ArtisanStatus::class,
            'public_consent_at' => 'datetime',
            'public_published_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function publicApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'public_approved_by');
    }

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'artisan_skills')
            ->withPivot(['id', 'proficiency', 'assessed_at', 'assessor_user_id', 'notes'])
            ->withTimestamps();
    }

    public function artisanSkills(): HasMany
    {
        return $this->hasMany(ArtisanSkill::class);
    }

    public function trainingParticipations(): HasMany
    {
        return $this->hasMany(TrainingParticipant::class);
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->first_name.' '.($this->last_name ?? ''));
    }

    public function hasPublicConsent(): bool
    {
        return $this->public_consent_at !== null;
    }

    public function isPubliclyPublished(): bool
    {
        return $this->hasPublicConsent()
            && $this->public_published_at !== null
            && $this->status === ArtisanStatus::Active;
    }

    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query
            ->where('status', ArtisanStatus::Active->value)
            ->whereNotNull('public_consent_at')
            ->whereNotNull('public_published_at');
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['search'] ?? null, function (Builder $q, string $search): void {
                $term = trim($search);
                $q->where(function (Builder $inner) use ($term): void {
                    $inner->where('artisan_no', 'like', "%{$term}%")
                        ->orWhere('first_name', 'like', "%{$term}%")
                        ->orWhere('last_name', 'like', "%{$term}%")
                        ->orWhere('community', 'like', "%{$term}%")
                        ->orWhere('location', 'like', "%{$term}%");
                });
            })
            ->when($filters['location'] ?? null, fn (Builder $q, string $location) => $q->where(function (Builder $inner) use ($location): void {
                $inner->where('location', 'like', "%{$location}%")
                    ->orWhere('community', 'like', "%{$location}%");
            }))
            ->when($filters['stage'] ?? null, fn (Builder $q, string $stage) => $q->where('stage', $stage))
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('status', $status))
            ->when($filters['skill_id'] ?? null, fn (Builder $q, $skillId) => $q->whereHas('skills', fn (Builder $s) => $s->where('skills.id', $skillId)));
    }
}
