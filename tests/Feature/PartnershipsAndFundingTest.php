<?php

use App\Enums\FundingApplicationStatus;
use App\Enums\FundingOpportunityStatus;
use App\Enums\FundingType;
use App\Enums\PartnerCategory;
use App\Models\ApplicationDocument;
use App\Models\AuditLog;
use App\Models\FundedProject;
use App\Models\FundingApplication;
use App\Models\FundingOpportunity;
use App\Models\Partner;
use App\Models\Role;
use App\Models\User;
use App\Services\Funding\FundingException;
use App\Services\Funding\FundingService;
use Database\Seeders\ReferenceDataSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    $this->seed([
        RolePermissionSeeder::class,
        ReferenceDataSeeder::class,
    ]);

    $this->founder = User::factory()->create();
    $this->founder->roles()->attach(Role::query()->where('slug', Role::FOUNDER)->firstOrFail());

    $this->opsManager = User::factory()->create();
    $this->opsManager->roles()->attach(Role::query()->where('slug', Role::OPERATIONS_MANAGER)->firstOrFail());
});

test('FUND-01: founder can create partner, multi-currency opportunity, and linked funding application', function (): void {
    $this->actingAs($this->founder);

    $this->post('/admin/partnerships/partners', [
        'name' => 'East Africa Women Craft Fund',
        'category' => PartnerCategory::Foundation->value,
        'location' => 'Nairobi',
    ])->assertRedirect();

    $partner = Partner::query()->where('name', 'East Africa Women Craft Fund')->firstOrFail();

    $this->post('/admin/funding/opportunities', [
        'partner_id' => $partner->id,
        'title' => '2026 Artisan Scale-Up Grant',
        'funding_type' => FundingType::Grant->value,
        'amount_max' => 25000,
        'currency' => 'USD',
        'deadline' => '2026-06-30',
        'status' => FundingOpportunityStatus::Eligible->value,
    ])->assertRedirect();

    $opportunity = FundingOpportunity::query()->where('title', '2026 Artisan Scale-Up Grant')->firstOrFail();
    expect($opportunity->currency)->toBe('USD');

    $this->post('/admin/funding/applications', [
        'opportunity_id' => $opportunity->id,
        'partner_id' => $partner->id,
        'title' => 'Turkana & Pokot Beadwork Hub',
        'requested_amount' => 18000,
        'currency' => 'USD',
        'project_summary' => 'Training 40 women in quality beadwork finishing.',
    ])->assertRedirect();

    $application = FundingApplication::query()->where('title', 'Turkana & Pokot Beadwork Hub')->firstOrFail();
    expect($application->opportunity_id)->toBe($opportunity->id);
    expect($application->partner_id)->toBe($partner->id);
    expect($application->status)->toBe(FundingApplicationStatus::Draft);
    expect($application->currency)->toBe('USD');
});

test('FUND-02: converting an approved application to a funded project succeeds once only', function (): void {
    $this->actingAs($this->founder);

    $application = FundingApplication::query()->create([
        'title' => 'Samburu Crochet Cohort',
        'requested_amount' => 500000,
        'currency' => 'KES',
        'status' => FundingApplicationStatus::Draft,
        'owner_user_id' => $this->founder->id,
    ]);

    $service = app(FundingService::class);

    // Draft application cannot be converted
    expect(fn () => $service->convertToProject($application, 'PRJ-2026-001', 500000))
        ->toThrow(FundingException::class);

    // Approve application
    $this->patch("/admin/funding/applications/{$application->id}/status", [
        'status' => FundingApplicationStatus::Approved->value,
    ])->assertRedirect();

    // First conversion succeeds
    $this->post("/admin/funding/applications/{$application->id}/convert", [
        'project_code' => 'PRJ-2026-001',
        'approved_amount' => 450000,
        'start_date' => '2026-04-01',
        'end_date' => '2026-12-31',
    ])->assertRedirect();

    $project = FundedProject::query()->where('application_id', $application->id)->firstOrFail();
    expect($project->project_code)->toBe('PRJ-2026-001');

    // Second conversion attempt is blocked (FUND-02)
    expect(fn () => $service->convertToProject($application->fresh(), 'PRJ-2026-002', 450000))
        ->toThrow(FundingException::class);

    expect(FundedProject::query()->where('application_id', $application->id)->count())->toBe(1);

    // Record restricted expenditure and verify remaining budget
    $this->post("/admin/funding/projects/{$project->id}/expenditures", [
        'category' => 'Training',
        'description' => 'Trainer facilitation',
        'amount' => 50000,
        'spent_on' => '2026-04-15',
    ])->assertRedirect("/admin/funding/projects/{$project->id}");

    expect($project->fresh()->totalSpent())->toBe(50000.0);
    expect($project->fresh()->remainingBudget())->toBe(400000.0);
});

test('FILE-01: private funding documents are blocked for unauthenticated and unauthorised users', function (): void {
    Storage::fake('private');

    $application = FundingApplication::query()->create([
        'title' => 'Confidential Donor Proposal',
        'requested_amount' => 10000,
        'currency' => 'USD',
        'status' => FundingApplicationStatus::Draft,
        'owner_user_id' => $this->founder->id,
    ]);

    $file = UploadedFile::fake()->create('donor-budget.pdf', 150, 'application/pdf');

    $this->actingAs($this->founder)
        ->post("/admin/funding/applications/{$application->id}/documents", [
            'document_type' => 'Budget',
            'title' => 'Donor Budget 2026',
            'version' => 'v1.0',
            'file' => $file,
        ])
        ->assertRedirect("/admin/funding/applications/{$application->id}");

    $doc = ApplicationDocument::query()->where('application_id', $application->id)->firstOrFail();
    Storage::disk('private')->assertExists($doc->private_path);

    // Unauthenticated visitor is redirected to login
    auth()->logout();
    $this->get("/admin/funding/documents/{$doc->id}")
        ->assertRedirect('/admin/login');

    // Operations Manager without documents.private.access receives 403
    $this->actingAs($this->opsManager)
        ->get("/admin/funding/documents/{$doc->id}")
        ->assertForbidden();

    // Founder with permission can download and access is logged
    $this->actingAs($this->founder)
        ->get("/admin/funding/documents/{$doc->id}")
        ->assertOk();

    expect(AuditLog::query()->where('action', 'document.private_accessed')->where('entity_id', $doc->id)->exists())->toBeTrue();
});
