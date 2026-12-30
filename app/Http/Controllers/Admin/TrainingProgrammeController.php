<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TrainingProgrammeStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTrainingProgrammeRequest;
use App\Models\TrainingProgramme;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TrainingProgrammeController extends Controller
{
    public function __construct(private readonly AuditService $auditService)
    {
    }

    public function index(): View
    {
        $programmes = TrainingProgramme::query()
            ->withCount('sessions')
            ->latest('start_date')
            ->paginate(config('msems.pagination.default', 20));

        return view('admin.training.programmes.index', compact('programmes'));
    }

    public function create(): View
    {
        return view('admin.training.programmes.create', [
            'statuses' => TrainingProgrammeStatus::cases(),
        ]);
    }

    public function store(StoreTrainingProgrammeRequest $request): RedirectResponse
    {
        $programme = TrainingProgramme::query()->create([
            ...$request->validated(),
            'created_by' => $request->user()->id,
        ]);

        $this->auditService->record('training.programme_created', $programme, after: ['title' => $programme->title]);

        return redirect()
            ->route('admin.training.programmes.show', $programme)
            ->with('status', "Training programme \"{$programme->title}\" created.");
    }

    public function show(TrainingProgramme $programme): View
    {
        $programme->load(['sessions' => fn ($q) => $q->withCount('participants')]);

        return view('admin.training.programmes.show', compact('programme'));
    }

    public function edit(TrainingProgramme $programme): View
    {
        return view('admin.training.programmes.edit', [
            'programme' => $programme,
            'statuses' => TrainingProgrammeStatus::cases(),
        ]);
    }

    public function update(StoreTrainingProgrammeRequest $request, TrainingProgramme $programme): RedirectResponse
    {
        $programme->update($request->validated());

        $this->auditService->record('training.programme_updated', $programme, after: ['title' => $programme->title, 'status' => $programme->status->value]);

        return redirect()
            ->route('admin.training.programmes.show', $programme)
            ->with('status', "Training programme \"{$programme->title}\" updated.");
    }
}
