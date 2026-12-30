@extends('layouts.admin')

@section('title', $programme->title)
@section('heading', $programme->title)

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div class="small text-secondary">
            <span class="badge text-bg-light border text-dark me-2">{{ $programme->status->label() }}</span>
            {{ $programme->skill_focus }}
        </div>
        <div class="d-flex gap-2">
            @if (auth()->user()->hasPermission('training.manage'))
                <a href="{{ route('admin.training.programmes.edit', $programme) }}" class="btn btn-outline-secondary btn-sm">Edit Programme</a>
            @endif
            <a href="{{ route('admin.training.programmes.index') }}" class="btn btn-outline-secondary btn-sm">All Programmes</a>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h2 class="h6 mb-0 fw-semibold">Training Sessions</h2>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Date</th>
                                <th>Session</th>
                                <th>Venue / Trainer</th>
                                <th>Participants</th>
                                <th class="text-end"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($programme->sessions as $session)
                                <tr>
                                    <td class="text-nowrap">{{ $session->session_date->format('d M Y') }}</td>
                                    <td class="fw-semibold">{{ $session->title }}</td>
                                    <td class="text-muted">{{ collect([$session->location, $session->trainer_name])->filter()->implode(' — ') ?: '—' }}</td>
                                    <td>{{ $session->participants_count }}</td>
                                    <td class="text-end">
                                        <a href="{{ route('admin.training.sessions.show', $session) }}" class="btn btn-outline-secondary btn-sm">Manage</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">No sessions added to this programme yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        @if (auth()->user()->hasPermission('training.manage'))
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3">
                        <h2 class="h6 mb-0 fw-semibold">Add Session</h2>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('admin.training.sessions.store', $programme) }}">
                            @csrf
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Session Title *</label>
                                <input type="text" name="title" value="{{ old('title') }}" class="form-control form-control-sm" required>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Session Date *</label>
                                <input type="date" name="session_date" value="{{ old('session_date') }}" class="form-control form-control-sm" required>
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Venue / Location</label>
                                    <input type="text" name="location" value="{{ old('location') }}" class="form-control form-control-sm">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Trainer Name</label>
                                    <input type="text" name="trainer_name" value="{{ old('trainer_name') }}" class="form-control form-control-sm">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Objectives</label>
                                <textarea name="objectives" rows="2" class="form-control form-control-sm">{{ old('objectives') }}</textarea>
                            </div>
                            <button type="submit" class="btn btn-ms-primary btn-sm">Add Session</button>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection
