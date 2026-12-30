@extends('layouts.admin')

@section('title', $artisan->artisan_no . ' — ' . $artisan->full_name)
@section('heading', 'Artisan Profile: ' . $artisan->artisan_no)

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="d-flex align-items-center gap-2">
            <h1 class="h5 mb-0 fw-semibold">{{ $artisan->full_name }}</h1>
            <span class="badge {{ $artisan->stage->badgeClass() }}">{{ $artisan->stage->label() }}</span>
            <span class="badge {{ $artisan->status->badgeClass() }}">{{ $artisan->status->label() }}</span>
        </div>
        <div class="d-flex gap-2">
            @if (auth()->user()->hasPermission('artisans.manage'))
                <a href="{{ route('admin.artisans.edit', $artisan) }}" class="btn btn-outline-secondary btn-sm">Edit Profile</a>
            @endif
            <a href="{{ route('admin.artisans.index') }}" class="btn btn-outline-secondary btn-sm">Back to List</a>
        </div>
    </div>

    <div class="row g-4">
        {{-- Left Column: Private & Public Details --}}
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h2 class="h6 mb-0 fw-semibold">Private Details</h2>
                </div>
                <div class="card-body small">
                    <dl class="row mb-0">
                        <dt class="col-4 text-muted">Artisan No.</dt>
                        <dd class="col-8"><code>{{ $artisan->artisan_no }}</code></dd>
                        <dt class="col-4 text-muted">Phone</dt>
                        <dd class="col-8">{{ $artisan->phone ?? '—' }}</dd>
                        <dt class="col-4 text-muted">Email</dt>
                        <dd class="col-8">{{ $artisan->email ?? '—' }}</dd>
                        <dt class="col-4 text-muted">Community</dt>
                        <dd class="col-8">{{ $artisan->community ?? '—' }}</dd>
                        <dt class="col-4 text-muted">Location</dt>
                        <dd class="col-8">{{ $artisan->location ?? '—' }}</dd>
                        <dt class="col-4 text-muted">Private Notes</dt>
                        <dd class="col-8 mb-0">{{ $artisan->private_notes ?? '—' }}</dd>
                    </dl>
                </div>
            </div>

            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h2 class="h6 mb-0 fw-semibold">Public Profile &amp; Consent</h2>
                    @if ($artisan->isPubliclyPublished())
                        <span class="badge text-bg-success">Published</span>
                    @elseif ($artisan->hasPublicConsent())
                        <span class="badge text-bg-info">Consented (Unpublished)</span>
                    @else
                        <span class="badge text-bg-secondary">No Consent</span>
                    @endif
                </div>
                <div class="card-body small">
                    <dl class="row mb-3">
                        <dt class="col-4 text-muted">Display Name</dt>
                        <dd class="col-8">{{ $artisan->public_display_name ?? '—' }}</dd>
                        <dt class="col-4 text-muted">Consent Date</dt>
                        <dd class="col-8">{{ $artisan->public_consent_at?->format('d M Y') ?? 'Not recorded' }}</dd>
                        <dt class="col-4 text-muted">Public Bio</dt>
                        <dd class="col-8 mb-0">{{ $artisan->public_bio ?? '—' }}</dd>
                    </dl>

                    @if (auth()->user()->hasPermission('artisans.publish'))
                        @if ($artisan->isPubliclyPublished())
                            <form method="POST" action="{{ route('admin.artisans.unpublish-public', $artisan) }}">
                                @csrf
                                <button type="submit" class="btn btn-outline-danger btn-sm">Unpublish Public Profile</button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('admin.artisans.publish-public', $artisan) }}">
                                @csrf
                                <button type="submit" class="btn btn-ms-primary btn-sm">Approve &amp; Publish Public Profile</button>
                            </form>
                        @endif
                    @endif
                </div>
            </div>

            @if (auth()->user()->hasPermission('artisans.manage'))
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3">
                        <h2 class="h6 mb-0 fw-semibold">Stage Progression</h2>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('admin.artisans.stage.update', $artisan) }}">
                            @csrf
                            @method('PATCH')
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">New Development Stage</label>
                                <select name="stage" class="form-select form-select-sm" required>
                                    @foreach ($stages as $stage)
                                        <option value="{{ $stage->value }}" @selected($artisan->stage === $stage)>{{ $stage->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Assessment Evidence / Reason *</label>
                                <input type="text" name="reason" class="form-control form-control-sm" placeholder="e.g. Passed practical beadwork assessment" required>
                            </div>
                            <button type="submit" class="btn btn-outline-primary btn-sm">Update Stage</button>
                        </form>
                    </div>
                </div>
            @endif
        </div>

        {{-- Right Column: Skills & Training History --}}
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h2 class="h6 mb-0 fw-semibold">Skills &amp; Proficiency</h2>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Skill</th>
                                <th>Proficiency</th>
                                <th>Assessed</th>
                                <th>Notes</th>
                                <th class="text-end"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($artisan->artisanSkills as $item)
                                <tr>
                                    <td class="fw-semibold">{{ $item->skill->name }}</td>
                                    <td><span class="badge text-bg-light border text-dark">{{ $item->proficiency->label() }}</span></td>
                                    <td class="text-muted">{{ $item->assessed_at?->format('d M Y') ?? '—' }}</td>
                                    <td class="text-muted">{{ $item->notes ?? '—' }}</td>
                                    <td class="text-end">
                                        @if (auth()->user()->hasPermission('artisans.manage'))
                                            <form method="POST" action="{{ route('admin.artisans.skills.destroy', [$artisan, $item->skill]) }}" class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-link btn-sm text-danger p-0">Remove</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-3">No skills recorded yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if (auth()->user()->hasPermission('artisans.manage'))
                    <div class="card-footer bg-white">
                        <form method="POST" action="{{ route('admin.artisans.skills.store', $artisan) }}" class="row g-2 align-items-end">
                            @csrf
                            <div class="col-md-4">
                                <label class="form-label small text-muted mb-1">Skill</label>
                                <select name="skill_id" class="form-select form-select-sm" required>
                                    @foreach ($skills as $skill)
                                        <option value="{{ $skill->id }}">{{ $skill->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small text-muted mb-1">Proficiency</label>
                                <select name="proficiency" class="form-select form-select-sm" required>
                                    @foreach ($proficiencies as $proficiency)
                                        <option value="{{ $proficiency->value }}">{{ $proficiency->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small text-muted mb-1">Notes</label>
                                <input type="text" name="notes" class="form-control form-control-sm" placeholder="Optional">
                            </div>
                            <div class="col-md-2 d-grid">
                                <button type="submit" class="btn btn-ms-primary btn-sm">Save</button>
                            </div>
                        </form>
                    </div>
                @endif
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h2 class="h6 mb-0 fw-semibold">Training &amp; Assessment History</h2>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Date</th>
                                <th>Programme / Session</th>
                                <th>Attendance</th>
                                <th>Completion</th>
                                <th>Assessments</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($artisan->trainingParticipations as $participation)
                                <tr>
                                    <td class="text-nowrap">{{ $participation->session->session_date->format('d M Y') }}</td>
                                    <td>
                                        <a href="{{ route('admin.training.sessions.show', $participation->session) }}" class="text-decoration-none fw-semibold">
                                            {{ $participation->session->title }}
                                        </a>
                                        <div class="text-muted">{{ $participation->session->programme->title }}</div>
                                    </td>
                                    <td>{{ $participation->attendance_status->label() }}</td>
                                    <td>{{ $participation->completion_status->label() }}</td>
                                    <td>
                                        @forelse ($participation->assessments as $assessment)
                                            <div>
                                                <span class="badge {{ $assessment->outcome->badgeClass() }}">{{ $assessment->outcome->label() }}</span>
                                                <span>{{ $assessment->skill->name }}</span>
                                                @if ($assessment->score !== null)
                                                    <span class="text-muted">({{ $assessment->score }}%)</span>
                                                @endif
                                            </div>
                                        @empty
                                            <span class="text-muted">—</span>
                                        @endforelse
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-3">No training sessions recorded yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
