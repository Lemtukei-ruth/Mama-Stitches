<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ArtisanStatus;
use App\Enums\AssessmentOutcome;
use App\Enums\AttendanceStatus;
use App\Enums\CompletionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTrainingSessionRequest;
use App\Models\Artisan;
use App\Models\Skill;
use App\Models\TrainingAssessment;
use App\Models\TrainingParticipant;
use App\Models\TrainingProgramme;
use App\Models\TrainingSession;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TrainingSessionController extends Controller
{
    public function __construct(private readonly AuditService $auditService)
    {
    }

    public function store(StoreTrainingSessionRequest $request, TrainingProgramme $programme): RedirectResponse
    {
        $session = $programme->sessions()->create($request->validated());

        $this->auditService->record('training.session_created', $session, after: [
            'programme_id' => $programme->id,
            'title' => $session->title,
            'session_date' => $session->session_date->toDateString(),
        ]);

        return redirect()
            ->route('admin.training.sessions.show', $session)
            ->with('status', "Session \"{$session->title}\" added.");
    }

    public function show(TrainingSession $session): View
    {
        $session->load([
            'programme',
            'participants.artisan',
            'participants.assessments.skill',
            'participants.assessments.assessor',
        ]);

        $registeredIds = $session->participants->pluck('artisan_id')->all();

        $availableArtisans = Artisan::query()
            ->where('status', ArtisanStatus::Active->value)
            ->whereNotIn('id', $registeredIds)
            ->orderBy('artisan_no')
            ->get();

        return view('admin.training.sessions.show', [
            'session' => $session,
            'availableArtisans' => $availableArtisans,
            'skills' => Skill::query()->where('is_active', true)->orderBy('name')->get(),
            'attendanceStatuses' => AttendanceStatus::cases(),
            'completionStatuses' => CompletionStatus::cases(),
            'assessmentOutcomes' => AssessmentOutcome::cases(),
        ]);
    }

    public function addParticipant(Request $request, TrainingSession $session): RedirectResponse
    {
        $validated = $request->validate([
            'artisan_id' => [
                'required',
                'integer',
                'exists:artisans,id',
                Rule::unique('training_participants', 'artisan_id')->where('session_id', $session->id),
            ],
        ]);

        $participant = $session->participants()->create([
            'artisan_id' => $validated['artisan_id'],
            'attendance_status' => AttendanceStatus::Registered,
            'completion_status' => CompletionStatus::Enrolled,
        ]);

        $this->auditService->record('training.participant_registered', $participant, after: [
            'session_id' => $session->id,
            'artisan_id' => $participant->artisan_id,
        ]);

        return redirect()
            ->route('admin.training.sessions.show', $session)
            ->with('status', 'Artisan registered for session.');
    }

    public function updateParticipant(Request $request, TrainingParticipant $participant): RedirectResponse
    {
        $validated = $request->validate([
            'attendance_status' => ['required', Rule::enum(AttendanceStatus::class)],
            'completion_status' => ['required', Rule::enum(CompletionStatus::class)],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $participant->update($validated);

        $this->auditService->record('training.participant_updated', $participant, after: [
            'attendance_status' => $participant->attendance_status->value,
            'completion_status' => $participant->completion_status->value,
        ]);

        return redirect()
            ->route('admin.training.sessions.show', $participant->session_id)
            ->with('status', 'Attendance and completion updated.');
    }

    public function storeAssessment(Request $request, TrainingParticipant $participant): RedirectResponse
    {
        $allowedMimes = implode(',', config('msems.uploads.allowed_document_mimes', ['pdf', 'jpg', 'jpeg', 'png']));
        $maxKb = (int) config('msems.uploads.max_document_kb', 10240);

        $validated = $request->validate([
            'skill_id' => ['required', 'integer', 'exists:skills,id'],
            'score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'outcome' => ['required', Rule::enum(AssessmentOutcome::class)],
            'assessor_comments' => ['nullable', 'string', 'max:2000'],
            'recommended_next_steps' => ['nullable', 'string', 'max:2000'],
            'evidence' => ['nullable', 'file', "mimes:{$allowedMimes}", "max:{$maxKb}"],
        ]);

        $evidencePath = null;
        if ($request->hasFile('evidence')) {
            $evidencePath = $request->file('evidence')->store('training-evidence', 'private');
        }

        $assessment = TrainingAssessment::query()->create([
            'participant_id' => $participant->id,
            'skill_id' => $validated['skill_id'],
            'score' => $validated['score'] ?? null,
            'outcome' => $validated['outcome'],
            'evidence_path' => $evidencePath,
            'assessor_user_id' => $request->user()->id,
            'assessed_at' => now(),
            'assessor_comments' => $validated['assessor_comments'] ?? null,
            'recommended_next_steps' => $validated['recommended_next_steps'] ?? null,
        ]);

        $this->auditService->record('training.assessment_recorded', $assessment, after: [
            'participant_id' => $participant->id,
            'skill_id' => $assessment->skill_id,
            'outcome' => $assessment->outcome->value,
            'score' => $assessment->score,
        ]);

        return redirect()
            ->route('admin.training.sessions.show', $participant->session_id)
            ->with('status', 'Practical assessment recorded.');
    }

    public function downloadEvidence(TrainingAssessment $assessment): StreamedResponse
    {
        abort_unless($assessment->evidence_path && Storage::disk('private')->exists($assessment->evidence_path), 404);

        return Storage::disk('private')->download($assessment->evidence_path);
    }
}
