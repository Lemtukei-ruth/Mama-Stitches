@extends('layouts.admin')

@section('title', 'Training Programmes')
@section('heading', 'Training Programmes')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <p class="text-secondary small mb-0">Plan and track artisan training programmes, sessions and practical assessments.</p>
        @if (auth()->user()->hasPermission('training.manage'))
            <a href="{{ route('admin.training.programmes.create') }}" class="btn btn-ms-primary btn-sm">
                <i class="bi bi-plus-lg me-1"></i>New Programme
            </a>
        @endif
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Programme</th>
                        <th>Skill Focus</th>
                        <th>Dates</th>
                        <th>Sessions</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($programmes as $programme)
                        <tr>
                            <td class="fw-semibold">
                                <a href="{{ route('admin.training.programmes.show', $programme) }}" class="text-decoration-none">
                                    {{ $programme->title }}
                                </a>
                            </td>
                            <td class="text-muted">{{ $programme->skill_focus ?? '—' }}</td>
                            <td class="text-muted text-nowrap">
                                {{ $programme->start_date?->format('d M Y') ?? '—' }}
                                @if ($programme->end_date)
                                    &rarr; {{ $programme->end_date->format('d M Y') }}
                                @endif
                            </td>
                            <td>{{ $programme->sessions_count }}</td>
                            <td><span class="badge text-bg-light border text-dark">{{ $programme->status->label() }}</span></td>
                            <td class="text-end">
                                <a href="{{ route('admin.training.programmes.show', $programme) }}" class="btn btn-outline-secondary btn-sm">Open</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">No training programmes created yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($programmes->hasPages())
            <div class="card-footer bg-white">{{ $programmes->links() }}</div>
        @endif
    </div>
@endsection
