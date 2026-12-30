<?php

use App\Enums\ArtisanStage;
use App\Enums\AssessmentOutcome;
use App\Enums\AttendanceStatus;
use App\Enums\CompletionStatus;
use App\Enums\SkillProficiency;
use App\Models\Artisan;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\Skill;
use App\Models\TrainingAssessment;
use App\Models\TrainingParticipant;
use App\Models\TrainingProgramme;
use App\Models\TrainingSession;
use App\Models\User;
use Database\Seeders\ReferenceDataSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SkillSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    $this->seed([
        RolePermissionSeeder::class,
        ReferenceDataSeeder::class,
        SkillSeeder::class,
    ]);

    $founderRole = Role::query()->where('slug', Role::FOUNDER)->firstOrFail();
    $opsRole = Role::query()->where('slug', Role::OPERATIONS_MANAGER)->firstOrFail();

    $this->founder = User::factory()->create();
    $this->founder->roles()->attach($founderRole);

    $this->opsManager = User::factory()->create();
    $this->opsManager->roles()->attach($opsRole);
});

test('ART-01: operations manager can create an artisan with unique artisan number and find her by search', function (): void {
    $this->actingAs($this->opsManager)
        ->post('/admin/artisans', [
            'artisan_no' => 'MS-1001',
            'first_name' => 'Amina',
            'last_name' => 'Lokidor',
            'phone' => '+254711000111',
            'community' => 'Turkana',
            'location' => 'Lodwar',
            'stage' => ArtisanStage::Learner->value,
            'status' => 'active',
            'private_notes' => 'Confidential field contact note',
        ])
        ->assertRedirect();

    $artisan = Artisan::query()->where('artisan_no', 'MS-1001')->first();
    expect($artisan)->not->toBeNull();
    expect($artisan->first_name)->toBe('Amina');
    expect($artisan->isPubliclyPublished())->toBeFalse();

    $this->actingAs($this->opsManager)
        ->get('/admin/artisans?search=MS-1001')
        ->assertOk()
        ->assertSee('MS-1001')
        ->assertSee('Amina Lokidor');
});

test('ART-02: duplicate artisan number is rejected by validation', function (): void {
    Artisan::factory()->create(['artisan_no' => 'MS-2001']);

    $this->actingAs($this->opsManager)
        ->post('/admin/artisans', [
            'artisan_no' => 'MS-2001',
            'first_name' => 'Grace',
            'stage' => ArtisanStage::Learner->value,
            'status' => 'active',
        ])
        ->assertSessionHasErrors('artisan_no');

    expect(Artisan::query()->where('artisan_no', 'MS-2001')->count())->toBe(1);
});

test('ART-03: publishing an artisan profile without consent is blocked and public fields remain unavailable', function (): void {
    $artisan = Artisan::factory()->create([
        'artisan_no' => 'MS-3001',
        'first_name' => 'Naserian',
        'phone' => '+254799888777',
        'private_notes' => 'SUPER_PRIVATE_NOTE',
        'public_display_name' => 'Naserian S.',
        'public_consent_at' => null,
        'public_published_at' => null,
    ]);

    // Operations Manager cannot publish at all (403)
    $this->actingAs($this->opsManager)
        ->post("/admin/artisans/{$artisan->id}/publish-public")
        ->assertForbidden();

    // Founder is blocked because public_consent_at is missing
    $this->actingAs($this->founder)
        ->post("/admin/artisans/{$artisan->id}/publish-public")
        ->assertSessionHasErrors('public_consent');

    expect($artisan->fresh()->isPubliclyPublished())->toBeFalse();
    expect(AuditLog::query()->where('action', 'artisan.publish_blocked')->where('entity_id', $artisan->id)->exists())->toBeTrue();

    // Public page must not show unconsented artisan or private contact info
    $this->get('/our-artisans')
        ->assertOk()
        ->assertDontSee('Naserian')
        ->assertDontSee('+254799888777')
        ->assertDontSee('SUPER_PRIVATE_NOTE');

    // Once consent is recorded and Founder approves, only public display fields appear on /our-artisans
    $artisan->update(['public_consent_at' => now(), 'public_bio' => 'Master beadwork artisan.']);

    $this->actingAs($this->founder)
        ->post("/admin/artisans/{$artisan->id}/publish-public")
        ->assertRedirect("/admin/artisans/{$artisan->id}");

    expect($artisan->fresh()->isPubliclyPublished())->toBeTrue();

    $this->get('/our-artisans')
        ->assertOk()
        ->assertSee('Naserian S.')
        ->assertSee('Master beadwork artisan.')
        ->assertDontSee('+254799888777')
        ->assertDontSee('SUPER_PRIVATE_NOTE');
});

test('artisan skills, proficiency levels, and stage progression are tracked with audit trail', function (): void {
    $artisan = Artisan::factory()->create(['stage' => ArtisanStage::Learner]);
    $beadwork = Skill::query()->where('name', 'Beadwork')->firstOrFail();

    $this->actingAs($this->opsManager)
        ->post("/admin/artisans/{$artisan->id}/skills", [
            'skill_id' => $beadwork->id,
            'proficiency' => SkillProficiency::Intermediate->value,
            'notes' => 'Consistent colour patterning',
        ])
        ->assertRedirect("/admin/artisans/{$artisan->id}");

    expect($artisan->skills()->where('skills.id', $beadwork->id)->first()->pivot->proficiency)
        ->toBe(SkillProficiency::Intermediate->value);

    $this->actingAs($this->opsManager)
        ->patch("/admin/artisans/{$artisan->id}/stage", [
            'stage' => ArtisanStage::Supplier->value,
            'reason' => 'Passed practical quality assessment',
        ])
        ->assertRedirect("/admin/artisans/{$artisan->id}");

    expect($artisan->fresh()->stage)->toBe(ArtisanStage::Supplier);
    expect(AuditLog::query()->where('action', 'artisan.stage_updated')->where('entity_id', $artisan->id)->exists())->toBeTrue();
});

test('training programme, session, participant attendance, practical assessment, and report work end to end', function (): void {
    Storage::fake('private');

    $artisan = Artisan::factory()->create(['stage' => ArtisanStage::Trainee]);
    $crochet = Skill::query()->where('name', 'Crochet')->firstOrFail();

    // Create training programme
    $this->actingAs($this->opsManager)
        ->post('/admin/training/programmes', [
            'title' => 'Crochet Quality Foundations',
            'skill_focus' => 'Crochet',
            'start_date' => '2026-02-01',
            'end_date' => '2026-02-28',
            'status' => 'active',
        ])
        ->assertRedirect();

    $programme = TrainingProgramme::query()->where('title', 'Crochet Quality Foundations')->firstOrFail();

    // Add session
    $this->actingAs($this->opsManager)
        ->post("/admin/training/programmes/{$programme->id}/sessions", [
            'title' => 'Session 1: Stitch Tension',
            'session_date' => '2026-02-05',
            'location' => 'Community Hub',
            'trainer_name' => 'Mary W.',
        ])
        ->assertRedirect();

    $session = TrainingSession::query()->where('programme_id', $programme->id)->firstOrFail();

    // Register participant
    $this->actingAs($this->opsManager)
        ->post("/admin/training/sessions/{$session->id}/participants", [
            'artisan_id' => $artisan->id,
        ])
        ->assertRedirect("/admin/training/sessions/{$session->id}");

    $participant = TrainingParticipant::query()
        ->where('session_id', $session->id)
        ->where('artisan_id', $artisan->id)
        ->firstOrFail();

    // Update attendance & completion
    $this->actingAs($this->opsManager)
        ->patch("/admin/training/participants/{$participant->id}", [
            'attendance_status' => AttendanceStatus::Present->value,
            'completion_status' => CompletionStatus::Completed->value,
            'notes' => 'Completed all sample swatches',
        ])
        ->assertRedirect("/admin/training/sessions/{$session->id}");

    expect($participant->fresh()->completion_status)->toBe(CompletionStatus::Completed);

    // Record practical assessment with private evidence file
    $evidence = UploadedFile::fake()->create('swatch-assessment.pdf', 120, 'application/pdf');

    $this->actingAs($this->opsManager)
        ->post("/admin/training/participants/{$participant->id}/assessments", [
            'skill_id' => $crochet->id,
            'score' => 92.5,
            'outcome' => AssessmentOutcome::Competent->value,
            'assessor_comments' => 'Ready for production trial',
            'recommended_next_steps' => 'Promote to Artisan stage',
            'evidence' => $evidence,
        ])
        ->assertRedirect("/admin/training/sessions/{$session->id}");

    $assessment = TrainingAssessment::query()->where('participant_id', $participant->id)->firstOrFail();
    expect($assessment->outcome)->toBe(AssessmentOutcome::Competent);
    expect($assessment->evidence_path)->not->toBeNull();
    Storage::disk('private')->assertExists($assessment->evidence_path);

    // Unauthenticated user cannot download private assessment evidence
    auth()->logout();
    $this->get("/admin/training/assessments/{$assessment->id}/evidence")
        ->assertRedirect('/admin/login');

    // Authorised user can download evidence
    $this->actingAs($this->opsManager)
        ->get("/admin/training/assessments/{$assessment->id}/evidence")
        ->assertOk();

    // Training progression report loads with expected figures
    $this->actingAs($this->opsManager)
        ->get('/admin/training/report')
        ->assertOk()
        ->assertSee('Training & Skill Progression Report')
        ->assertSee('100%');
});
