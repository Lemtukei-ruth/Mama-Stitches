@extends('layouts.admin')

@section('title', 'Artisans')
@section('heading', 'Artisan Management')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <p class="text-secondary small mb-0">Track artisan profiles, skills, consent and progression from Learner to Supplier.</p>
        @if (auth()->user()->hasPermission('artisans.manage'))
            <a href="{{ route('admin.artisans.create') }}" class="btn btn-ms-primary btn-sm">
                <i class="bi bi-plus-lg me-1"></i>Register Artisan
            </a>
        @endif
    </div>

    <form method="GET" action="{{ route('admin.artisans.index') }}" class="card border-0 shadow-sm mb-3">
        <div class="card-body py-3">
            <div class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small text-muted mb-1">Search</label>
                    <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" class="form-control form-control-sm" placeholder="Artisan No., name, community...">
                </div>
                <div class="col-md-2">
                    <label class="form-label small text-muted mb-1">Location / Community</label>
                    <input type="text" name="location" value="{{ $filters['location'] ?? '' }}" class="form-control form-control-sm" placeholder="e.g. Pokot, Turkana">
                </div>
                <div class="col-md-2">
                    <label class="form-label small text-muted mb-1">Skill</label>
                    <select name="skill_id" class="form-select form-select-sm">
                        <option value="">All Skills</option>
                        @foreach ($skills as $skill)
                            <option value="{{ $skill->id }}" @selected(($filters['skill_id'] ?? '') == $skill->id)>{{ $skill->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small text-muted mb-1">Stage</label>
                    <select name="stage" class="form-select form-select-sm">
                        <option value="">All Stages</option>
                        @foreach ($stages as $stage)
                            <option value="{{ $stage->value }}" @selected(($filters['stage'] ?? '') === $stage->value)>{{ $stage->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small text-muted mb-1">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All Statuses</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-1 d-grid">
                    <button type="submit" class="btn btn-outline-secondary btn-sm">Filter</button>
                </div>
            </div>
        </div>
    </form>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Artisan No.</th>
                        <th>Name</th>
                        <th>Community / Location</th>
                        <th>Stage</th>
                        <th>Skills</th>
                        <th>Public Profile</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($artisans as $artisan)
                        <tr>
                            <td class="fw-semibold"><code>{{ $artisan->artisan_no }}</code></td>
                            <td>
                                <a href="{{ route('admin.artisans.show', $artisan) }}" class="text-decoration-none fw-semibold">
                                    {{ $artisan->full_name }}
                                </a>
                            </td>
                            <td class="text-muted">{{ collect([$artisan->community, $artisan->location])->filter()->implode(' — ') ?: '—' }}</td>
                            <td><span class="badge {{ $artisan->stage->badgeClass() }}">{{ $artisan->stage->label() }}</span></td>
                            <td>
                                @forelse ($artisan->skills as $skill)
                                    <span class="badge text-bg-light border text-dark fw-normal">{{ $skill->name }}</span>
                                @empty
                                    <span class="text-muted">—</span>
                                @endforelse
                            </td>
                            <td>
                                @if ($artisan->isPubliclyPublished())
                                    <span class="badge text-bg-success">Published</span>
                                @elseif ($artisan->hasPublicConsent())
                                    <span class="badge text-bg-info">Consented (Draft)</span>
                                @else
                                    <span class="badge text-bg-light border text-muted">Private</span>
                                @endif
                            </td>
                            <td><span class="badge {{ $artisan->status->badgeClass() }}">{{ $artisan->status->label() }}</span></td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.artisans.show', $artisan) }}" class="btn btn-outline-secondary btn-sm">View</a>
                                @if (auth()->user()->hasPermission('artisans.manage'))
                                    <a href="{{ route('admin.artisans.edit', $artisan) }}" class="btn btn-outline-secondary btn-sm">Edit</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">No artisans found matching the current filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($artisans->hasPages())
            <div class="card-footer bg-white">{{ $artisans->links() }}</div>
        @endif
    </div>
@endsection
