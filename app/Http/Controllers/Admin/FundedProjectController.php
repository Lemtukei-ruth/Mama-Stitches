<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FundedProject;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FundedProjectController extends Controller
{
    public function __construct(private readonly AuditService $auditService)
    {
    }

    public function index(): View
    {
        $projects = FundedProject::query()
            ->with('application.partner')
            ->withCount(['milestones', 'expenditures', 'reports'])
            ->latest('id')
            ->paginate(config('msems.pagination.default', 20));

        return view('admin.partnerships.projects.index', compact('projects'));
    }

    public function show(FundedProject $project): View
    {
        $project->load(['application.partner', 'milestones', 'expenditures.recorder', 'reports']);

        return view('admin.partnerships.projects.show', compact('project'));
    }

    public function storeMilestone(Request $request, FundedProject $project): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'due_date' => ['nullable', 'date'],
            'status' => ['required', 'in:pending,in_progress,completed,delayed'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $project->milestones()->create([
            ...$data,
            'completed_at' => $data['status'] === 'completed' ? now() : null,
        ]);

        return redirect()
            ->route('admin.funding.projects.show', $project)
            ->with('status', 'Project milestone saved.');
    }

    public function storeExpenditure(Request $request, FundedProject $project): RedirectResponse
    {
        $data = $request->validate([
            'category' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'spent_on' => ['required', 'date'],
        ]);

        $expenditure = $project->expenditures()->create([
            ...$data,
            'currency' => $project->currency,
            'recorded_by' => $request->user()->id,
        ]);

        $this->auditService->record('funding.project_expenditure_recorded', $expenditure, after: [
            'project_code' => $project->project_code,
            'amount' => (float) $expenditure->amount,
            'currency' => $expenditure->currency,
        ]);

        return redirect()
            ->route('admin.funding.projects.show', $project)
            ->with('status', 'Restricted project expenditure recorded.');
    }
}
