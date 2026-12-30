@extends('layouts.admin')

@section('title', 'Training & Progression Report')
@section('heading', 'Training & Skill Progression Report')

@section('content')
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Active Artisans</div>
                    <div class="fs-3 fw-semibold mt-1">{{ $totalActiveArtisans }}</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Session Registrations</div>
                    <div class="fs-3 fw-semibold mt-1">{{ $totalRegistrations }}</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Completion Rate</div>
                    <div class="fs-3 fw-semibold mt-1">{{ $completionRate }}%</div>
                    <div class="small text-muted">{{ $completedRegistrations }} completed</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Competent Assessments</div>
                    <div class="fs-3 fw-semibold mt-1">{{ $competentAssessments }} / {{ $totalAssessments }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h2 class="h6 mb-0 fw-semibold">Artisan Stage Pipeline</h2>
                </div>
                <div class="list-group list-group-flush small">
                    @foreach ($stageBreakdown as $stage)
                        <div class="list-group-item d-flex justify-content-between align-items-center">
                            <span>{{ $stage['label'] }}</span>
                            <span class="badge text-bg-secondary rounded-pill">{{ $stage['count'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h2 class="h6 mb-0 fw-semibold">Programme Participation Summary</h2>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Programme</th>
                                <th>Status</th>
                                <th>Sessions</th>
                                <th>Total Registrations</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($programmes as $programme)
                                <tr>
                                    <td class="fw-semibold">{{ $programme->title }}</td>
                                    <td>{{ $programme->status->label() }}</td>
                                    <td>{{ $programme->sessions_count }}</td>
                                    <td>{{ $programme->sessions->sum('participants_count') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-3">No training programmes recorded yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
