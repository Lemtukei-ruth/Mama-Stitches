<?php

namespace App\Http\Controllers\Admin;

use App\Enums\FundingApplicationStatus;
use App\Enums\FundingOpportunityStatus;
use App\Enums\FundingType;
use App\Http\Controllers\Controller;
use App\Models\ApplicationDocument;
use App\Models\FundingApplication;
use App\Models\FundingOpportunity;
use App\Models\Partner;
use App\Services\AuditService;
use App\Services\Funding\FundingException;
use App\Services\Funding\FundingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FundingController extends Controller
{
    public function __construct(
        private readonly FundingService $funding,
        private readonly AuditService $auditService
    ) {
    }

    public function opportunities(): View
    {
        $opportunities = FundingOpportunity::query()
            ->with('partner')
            ->withCount('applications')
            ->orderBy('deadline')
            ->paginate(config('msems.pagination.default', 20));

        return view('admin.partnerships.opportunities.index', [
            'opportunities' => $opportunities,
            'partners' => Partner::query()->orderBy('name')->get(),
            'fundingTypes' => FundingType::cases(),
            'statuses' => FundingOpportunityStatus::cases(),
            'currencies' => config('msems.supported_currencies'),
        ]);
    }

    public function storeOpportunity(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'partner_id' => ['nullable', 'integer', 'exists:partners,id'],
            'title' => ['required', 'string', 'max:200'],
            'funding_type' => ['required', Rule::enum(FundingType::class)],
            'amount_min' => ['nullable', 'numeric', 'min:0'],
            'amount_max' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'size:3', Rule::in(array_keys(config('msems.supported_currencies')))],
            'deadline' => ['nullable', 'date'],
            'eligibility' => ['nullable', 'string', 'max:3000'],
            'source_url' => ['nullable', 'url', 'max:500'],
            'status' => ['required', Rule::enum(FundingOpportunityStatus::class)],
        ]);

        $opportunity = FundingOpportunity::query()->create([
            ...$data,
            'currency' => strtoupper($data['currency']),
            'owner_user_id' => $request->user()->id,
        ]);

        $this->auditService->record('funding.opportunity_created', $opportunity, after: ['title' => $opportunity->title, 'currency' => $opportunity->currency]);

        return redirect()
            ->route('admin.funding.opportunities.index')
            ->with('status', "Funding opportunity \"{$opportunity->title}\" recorded.");
    }

    public function applications(): View
    {
        $applications = FundingApplication::query()
            ->with(['opportunity', 'partner', 'fundedProject'])
            ->withCount(['documents', 'budgetLines'])
            ->latest('id')
            ->paginate(config('msems.pagination.default', 20));

        return view('admin.partnerships.applications.index', [
            'applications' => $applications,
            'opportunities' => FundingOpportunity::query()->orderBy('title')->get(),
            'partners' => Partner::query()->orderBy('name')->get(),
            'currencies' => config('msems.supported_currencies'),
        ]);
    }

    public function storeApplication(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'opportunity_id' => ['nullable', 'integer', 'exists:funding_opportunities,id'],
            'partner_id' => ['nullable', 'integer', 'exists:partners,id'],
            'title' => ['required', 'string', 'max:200'],
            'project_summary' => ['nullable', 'string', 'max:5000'],
            'objectives' => ['nullable', 'string', 'max:5000'],
            'beneficiaries' => ['nullable', 'string', 'max:2000'],
            'implementation_location' => ['nullable', 'string', 'max:190'],
            'requested_amount' => ['required', 'numeric', 'gt:0'],
            'currency' => ['required', 'string', 'size:3', Rule::in(array_keys(config('msems.supported_currencies')))],
            'reference' => ['nullable', 'string', 'max:120'],
        ]);

        $application = FundingApplication::query()->create([
            ...$data,
            'currency' => strtoupper($data['currency']),
            'status' => FundingApplicationStatus::Draft,
            'owner_user_id' => $request->user()->id,
        ]);

        $this->auditService->record('funding.application_created', $application, after: [
            'title' => $application->title,
            'opportunity_id' => $application->opportunity_id,
            'requested_amount' => (float) $application->requested_amount,
            'currency' => $application->currency,
        ]);

        return redirect()
            ->route('admin.funding.applications.show', $application)
            ->with('status', "Funding application \"{$application->title}\" created.");
    }

    public function showApplication(FundingApplication $application): View
    {
        $application->load(['opportunity', 'partner', 'documents.uploader', 'budgetLines', 'fundedProject']);

        return view('admin.partnerships.applications.show', [
            'application' => $application,
            'statuses' => FundingApplicationStatus::cases(),
        ]);
    }

    public function updateApplicationStatus(Request $request, FundingApplication $application): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(FundingApplicationStatus::class)],
            'submission_date' => ['nullable', 'date'],
            'reference' => ['nullable', 'string', 'max:120'],
        ]);

        $before = $application->status->value;
        $application->update([
            'status' => $data['status'],
            'submission_date' => $data['submission_date'] ?? ($data['status'] === FundingApplicationStatus::Submitted->value && ! $application->submission_date ? now()->toDateString() : $application->submission_date),
            'reference' => $data['reference'] ?? $application->reference,
        ]);

        $this->auditService->record('funding.application_status_updated', $application, before: ['status' => $before], after: ['status' => $application->status->value]);

        return redirect()
            ->route('admin.funding.applications.show', $application)
            ->with('status', "Application status updated to {$application->status->label()}.");
    }

    public function storeDocument(Request $request, FundingApplication $application): RedirectResponse
    {
        $allowedMimes = implode(',', config('msems.uploads.allowed_document_mimes', ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png']));
        $maxKb = (int) config('msems.uploads.max_document_kb', 10240);

        $data = $request->validate([
            'document_type' => ['required', 'string', 'max:80'],
            'title' => ['required', 'string', 'max:180'],
            'version' => ['nullable', 'string', 'max:30'],
            'file' => ['required', 'file', "mimes:{$allowedMimes}", "max:{$maxKb}"],
        ]);

        $path = $request->file('file')->store("funding-documents/app-{$application->id}", 'private');

        $doc = $application->documents()->create([
            'document_type' => $data['document_type'],
            'title' => $data['title'],
            'version' => $data['version'] ?? 'v1.0',
            'private_path' => $path,
            'uploaded_by' => $request->user()->id,
        ]);

        $this->auditService->record('funding.document_uploaded', $doc, after: ['title' => $doc->title, 'version' => $doc->version]);

        return redirect()
            ->route('admin.funding.applications.show', $application)
            ->with('status', 'Private supporting document uploaded.');
    }

    public function downloadDocument(ApplicationDocument $document): StreamedResponse
    {
        abort_unless(Storage::disk('private')->exists($document->private_path), 404);

        $this->auditService->record('document.private_accessed', $document, metadata: ['title' => $document->title]);

        return Storage::disk('private')->download($document->private_path, $document->title.'.'.pathinfo($document->private_path, PATHINFO_EXTENSION));
    }

    public function storeBudgetLine(Request $request, FundingApplication $application): RedirectResponse
    {
        $data = $request->validate([
            'category' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:255'],
            'quantity' => ['nullable', 'numeric', 'gt:0'],
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
            'amount' => ['required', 'numeric', 'gt:0'],
        ]);

        $application->budgetLines()->create([
            ...$data,
            'currency' => $application->currency,
        ]);

        return redirect()
            ->route('admin.funding.applications.show', $application)
            ->with('status', 'Budget line added.');
    }

    public function convertToProject(Request $request, FundingApplication $application): RedirectResponse
    {
        $data = $request->validate([
            'project_code' => ['required', 'string', 'max:40', 'unique:funded_projects,project_code'],
            'approved_amount' => ['required', 'numeric', 'gt:0'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'conditions' => ['nullable', 'string', 'max:3000'],
        ]);

        try {
            $project = $this->funding->convertToProject(
                application: $application,
                projectCode: $data['project_code'],
                approvedAmount: $data['approved_amount'],
                startDate: $data['start_date'] ?? null,
                endDate: $data['end_date'] ?? null,
                conditions: $data['conditions'] ?? null
            );
        } catch (FundingException $e) {
            return back()->withErrors(['project_code' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.funding.projects.show', $project)
            ->with('status', "Funded project {$project->project_code} created.");
    }
}
