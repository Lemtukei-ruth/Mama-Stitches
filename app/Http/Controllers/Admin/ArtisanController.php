<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ArtisanStage;
use App\Enums\ArtisanStatus;
use App\Enums\SkillProficiency;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreArtisanRequest;
use App\Http\Requests\Admin\UpdateArtisanRequest;
use App\Models\Artisan;
use App\Models\ArtisanSkill;
use App\Models\Skill;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ArtisanController extends Controller
{
    public function __construct(private readonly AuditService $auditService)
    {
    }

    public function index(Request $request): View
    {
        $filters = $request->only(['search', 'location', 'stage', 'status', 'skill_id']);

        $artisans = Artisan::query()
            ->with('skills')
            ->filter($filters)
            ->orderBy('artisan_no')
            ->paginate(config('msems.pagination.default', 20))
            ->withQueryString();

        return view('admin.artisans.index', [
            'artisans' => $artisans,
            'filters' => $filters,
            'skills' => Skill::query()->where('is_active', true)->orderBy('name')->get(),
            'stages' => ArtisanStage::cases(),
            'statuses' => ArtisanStatus::cases(),
        ]);
    }

    public function create(): View
    {
        return view('admin.artisans.create', [
            'stages' => ArtisanStage::cases(),
            'statuses' => ArtisanStatus::cases(),
        ]);
    }

    public function store(StoreArtisanRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $validated['artisan_no'] = strtoupper(trim($validated['artisan_no']));
        $validated['created_by'] = $request->user()->id;

        $artisan = Artisan::query()->create($validated);

        $this->auditService->record(
            action: 'artisan.created',
            entity: $artisan,
            after: [
                'artisan_no' => $artisan->artisan_no,
                'stage' => $artisan->stage->value,
                'status' => $artisan->status->value,
                'has_consent' => $artisan->hasPublicConsent(),
            ]
        );

        return redirect()
            ->route('admin.artisans.show', $artisan)
            ->with('status', "Artisan {$artisan->artisan_no} ({$artisan->full_name}) created.");
    }

    public function show(Artisan $artisan): View
    {
        $artisan->load([
            'artisanSkills.skill',
            'artisanSkills.assessor',
            'trainingParticipations.session.programme',
            'trainingParticipations.assessments.skill',
            'publicApprover',
        ]);

        return view('admin.artisans.show', [
            'artisan' => $artisan,
            'skills' => Skill::query()->where('is_active', true)->orderBy('name')->get(),
            'proficiencies' => SkillProficiency::cases(),
            'stages' => ArtisanStage::cases(),
        ]);
    }

    public function edit(Artisan $artisan): View
    {
        return view('admin.artisans.edit', [
            'artisan' => $artisan,
            'stages' => ArtisanStage::cases(),
            'statuses' => ArtisanStatus::cases(),
        ]);
    }

    public function update(UpdateArtisanRequest $request, Artisan $artisan): RedirectResponse
    {
        $before = [
            'artisan_no' => $artisan->artisan_no,
            'stage' => $artisan->stage->value,
            'status' => $artisan->status->value,
            'public_consent_at' => $artisan->public_consent_at?->toDateTimeString(),
            'public_published_at' => $artisan->public_published_at?->toDateTimeString(),
        ];

        $validated = $request->validated();
        $validated['artisan_no'] = strtoupper(trim($validated['artisan_no']));

        // If consent is withdrawn or artisan is not active, automatically unpublish public profile.
        if (empty($validated['public_consent_at']) || $validated['status'] !== ArtisanStatus::Active->value) {
            $validated['public_published_at'] = null;
            $validated['public_approved_by'] = null;
        }

        $artisan->update($validated);

        $this->auditService->record(
            action: 'artisan.updated',
            entity: $artisan,
            before: $before,
            after: [
                'artisan_no' => $artisan->artisan_no,
                'stage' => $artisan->stage->value,
                'status' => $artisan->status->value,
                'public_consent_at' => $artisan->public_consent_at?->toDateTimeString(),
                'public_published_at' => $artisan->public_published_at?->toDateTimeString(),
            ]
        );

        return redirect()
            ->route('admin.artisans.show', $artisan)
            ->with('status', "Artisan {$artisan->artisan_no} updated.");
    }

    public function updateStage(Request $request, Artisan $artisan): RedirectResponse
    {
        $validated = $request->validate([
            'stage' => ['required', Rule::enum(ArtisanStage::class)],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $previousStage = $artisan->stage->value;

        $artisan->update(['stage' => $validated['stage']]);

        $this->auditService->record(
            action: 'artisan.stage_updated',
            entity: $artisan,
            before: ['stage' => $previousStage],
            after: ['stage' => $artisan->stage->value],
            metadata: ['reason' => $validated['reason']]
        );

        return redirect()
            ->route('admin.artisans.show', $artisan)
            ->with('status', "Development stage updated to {$artisan->stage->label()}.");
    }

    public function publishPublic(Request $request, Artisan $artisan): RedirectResponse
    {
        if (! $artisan->hasPublicConsent()) {
            $this->auditService->record(
                action: 'artisan.publish_blocked',
                entity: $artisan,
                metadata: ['reason' => 'missing_public_consent']
            );

            return redirect()
                ->route('admin.artisans.show', $artisan)
                ->withErrors(['public_consent' => 'Cannot publish artisan profile without recorded public consent.']);
        }

        if ($artisan->status !== ArtisanStatus::Active) {
            return redirect()
                ->route('admin.artisans.show', $artisan)
                ->withErrors(['status' => 'Only active artisans may be published publicly.']);
        }

        $artisan->update([
            'public_display_name' => $artisan->public_display_name ?: $artisan->first_name,
            'public_published_at' => now(),
            'public_approved_by' => $request->user()->id,
        ]);

        $this->auditService->record(
            action: 'artisan.public_published',
            entity: $artisan,
            after: ['public_published_at' => $artisan->public_published_at->toDateTimeString()]
        );

        return redirect()
            ->route('admin.artisans.show', $artisan)
            ->with('status', 'Artisan public profile approved and published.');
    }

    public function unpublishPublic(Artisan $artisan): RedirectResponse
    {
        $artisan->update([
            'public_published_at' => null,
            'public_approved_by' => null,
        ]);

        $this->auditService->record(
            action: 'artisan.public_unpublished',
            entity: $artisan
        );

        return redirect()
            ->route('admin.artisans.show', $artisan)
            ->with('status', 'Artisan profile removed from public website.');
    }

    public function storeSkill(Request $request, Artisan $artisan): RedirectResponse
    {
        $validated = $request->validate([
            'skill_id' => ['required', 'integer', 'exists:skills,id'],
            'proficiency' => ['required', Rule::enum(SkillProficiency::class)],
            'assessed_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $artisanSkill = ArtisanSkill::query()->updateOrCreate(
            [
                'artisan_id' => $artisan->id,
                'skill_id' => $validated['skill_id'],
            ],
            [
                'proficiency' => $validated['proficiency'],
                'assessed_at' => $validated['assessed_at'] ?? now()->toDateString(),
                'assessor_user_id' => $request->user()->id,
                'notes' => $validated['notes'] ?? null,
            ]
        );

        $this->auditService->record(
            action: 'artisan.skill_recorded',
            entity: $artisan,
            after: [
                'skill_id' => $artisanSkill->skill_id,
                'proficiency' => $artisanSkill->proficiency->value,
            ]
        );

        return redirect()
            ->route('admin.artisans.show', $artisan)
            ->with('status', 'Artisan skill and proficiency saved.');
    }

    public function destroySkill(Artisan $artisan, Skill $skill): RedirectResponse
    {
        $artisan->skills()->detach($skill->id);

        $this->auditService->record(
            action: 'artisan.skill_removed',
            entity: $artisan,
            metadata: ['skill_id' => $skill->id, 'skill_name' => $skill->name]
        );

        return redirect()
            ->route('admin.artisans.show', $artisan)
            ->with('status', "Skill {$skill->name} removed from artisan.");
    }
}
