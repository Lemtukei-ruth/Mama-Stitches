@extends('layouts.admin')

@section('title', $session->title)
@section('heading', 'Session: ' . $session->title)

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="small text-secondary">
            Programme: <a href="{{ route('admin.training.programmes.show', $session->programme) }}" class="fw-semibold text-decoration-none">{{ $session->programme->title }}</a>
            &bull; {{ $session->session_date->format('d M Y') }}
            @if ($session->location) &bull; {{ $session->location }} @endif
            @if ($session->trainer_name) &bull; Trainer: {{ $session->trainer_name }} @endif
        </div>
        <a href="{{ route('admin.training.programmes.show', $session->programme) }}" class="btn btn-outline-secondary btn-sm">Back to Programme</a>
    </div>

    @if (auth()->user()->hasPermission('training.manage') && $availableArtisans->isNotEmpty())
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body py-3">
                <form method="POST" action="{{ route('admin.training.sessions.participants.store', $session) }}" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1">Register Artisan for Session</label>
                        <select name="artisan_id" class="form-select form-select-sm" required>
                            <option value="">Select active artisan...</option>
                            @foreach ($availableArtisans as $artisan)
                                <option value="{{ $artisan->id }}">{{ $artisan->artisan_no }} — {{ $artisan->full_name }} ({{ $artisan->stage->label() }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-auto">
                        <button type="submit" class="btn btn-ms-primary btn-sm">Register Participant</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <h2 class="h6 mb-0 fw-semibold">Participants, Attendance &amp; Practical Assessments</h2>
        </div>
        <div class="card-body p-0">
            @forelse ($session->participants as $participant)
                <div class="p-3 border-bottom">
                    <div class="row g-3 align-items-center">
                        <div class="col-lg-4">
                            <div class="fw-semibold">
                                <a href="{{ route('admin.artisans.show', $participant->artisan) }}" class="text-decoration-none">
                                    {{ $participant->artisan->artisan_no }} — {{ $participant->artisan->full_name }}
                                </a>
                            </div>
                            <div class="small text-muted">Stage: {{ $participant->artisan->stage->label() }}</div>
                        </div>

                        <div class="col-lg-8">
                            @if (auth()->user()->hasPermission('training.manage'))
                                <form method="POST" action="{{ route('admin.training.participants.update', $participant) }}" class="row g-2 align-items-center">
                                    @csrf
                                    @method('PATCH')
                                    <div class="col-sm-3">
                                        <select name="attendance_status" class="form-select form-select-sm">
                                            @foreach ($attendanceStatuses as $st)
                                                <option value="{{ $st->value }}" @selected($participant->attendance_status === $st)>{{ $st->label() }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-sm-3">
                                        <select name="completion_status" class="form-select form-select-sm">
                                            @foreach ($completionStatuses as $st)
                                                <option value="{{ $st->value }}" @selected($participant->completion_status === $st)>{{ $st->label() }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-sm-4">
                                        <input type="text" name="notes" value="{{ $participant->notes }}" class="form-control form-control-sm" placeholder="Attendance notes">
                                    </div>
                                    <div class="col-sm-2 d-grid">
                                        <button type="submit" class="btn btn-outline-primary btn-sm">Update</button>
                                    </div>
                                </form>
                            @else
                                <span class="badge text-bg-light border text-dark">{{ $participant->attendance_status->label() }}</span>
                                <span class="badge text-bg-light border text-dark">{{ $participant->completion_status->label() }}</span>
                            @endif
                        </div>
                    </div>

                    {{-- Assessments List --}}
                    @if ($participant->assessments->isNotEmpty())
                        <div class="mt-3 ps-3 border-start small">
                            @foreach ($participant->assessments as $assessment)
                                <div class="mb-1">
                                    <span class="badge {{ $assessment->outcome->badgeClass() }}">{{ $assessment->outcome->label() }}</span>
                                    <strong>{{ $assessment->skill->name }}</strong>
                                    @if ($assessment->score !== null)
                                        <span class="text-muted">({{ $assessment->score }}%)</span>
                                    @endif
                                    @if ($assessment->assessor_comments)
                                        — {{ $assessment->assessor_comments }}
                                    @endif
                                    @if ($assessment->evidence_path)
                                        <a href="{{ route('admin.training.assessments.evidence', $assessment) }}" class="ms-2">Evidence</a>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif

                    {{-- Record Practical Assessment --}}
                    @if (auth()->user()->hasPermission('training.manage'))
                        <details class="mt-2 small">
                            <summary class="text-primary" style="cursor: pointer;">+ Record practical assessment</summary>
                            <form method="POST" action="{{ route('admin.training.participants.assessments.store', $participant) }}" enctype="multipart/form-data" class="row g-2 mt-2 bg-light p-2 rounded">
                                @csrf
                                <div class="col-md-3">
                                    <select name="skill_id" class="form-select form-select-sm" required>
                                        @foreach ($skills as $skill)
                                            <option value="{{ $skill->id }}">{{ $skill->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <input type="number" step="0.01" min="0" max="100" name="score" class="form-control form-control-sm" placeholder="Score %">
                                </div>
                                <div class="col-md-3">
                                    <select name="outcome" class="form-select form-select-sm" required>
                                        @foreach ($assessmentOutcomes as $outcome)
                                            <option value="{{ $outcome->value }}">{{ $outcome->label() }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <input type="file" name="evidence" class="form-control form-control-sm">
                                </div>
                                <div class="col-md-5">
                                    <input type="text" name="assessor_comments" class="form-control form-control-sm" placeholder="Assessor comments">
                                </div>
                                <div class="col-md-5">
                                    <input type="text" name="recommended_next_steps" class="form-control form-control-sm" placeholder="Recommended next steps">
                                </div>
                                <div class="col-md-2 d-grid">
                                    <button type="submit" class="btn btn-ms-primary btn-sm">Save</button>
                                </div>
                            </form>
                        </details>
                    @endif
                </div>
            @empty
                <div class="text-center text-muted py-4 small">No artisans registered for this session yet.</div>
            @endforelse
        </div>
    </div>
@endsection
