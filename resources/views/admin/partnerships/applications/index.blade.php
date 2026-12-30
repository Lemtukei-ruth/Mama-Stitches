@extends('layouts.admin')

@section('title', 'Funding Applications')
@section('heading', 'Funding Applications')

@section('content')
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Application</th>
                                <th class="text-end">Requested</th>
                                <th>Status</th>
                                <th>Project</th>
                                <th class="text-end"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($applications as $app)
                                <tr>
                                    <td class="fw-semibold">
                                        {{ $app->title }}
                                        @if ($app->opportunity)
                                            <div class="text-muted fw-normal">Opportunity: {{ $app->opportunity->title }}</div>
                                        @endif
                                    </td>
                                    <td class="text-end text-nowrap">{{ $app->currency }} {{ number_format((float) $app->requested_amount, 2) }}</td>
                                    <td><span class="badge {{ $app->status->badgeClass() }}">{{ $app->status->label() }}</span></td>
                                    <td>
                                        @if ($app->fundedProject)
                                            <a href="{{ route('admin.funding.projects.show', $app->fundedProject) }}"><code>{{ $app->fundedProject->project_code }}</code></a>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="text-end"><a href="{{ route('admin.funding.applications.show', $app) }}" class="btn btn-outline-secondary btn-sm">Open</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-4">No funding applications created yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3"><h2 class="h6 mb-0 fw-semibold">New Application</h2></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.funding.applications.store') }}">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Title *</label>
                            <input type="text" name="title" class="form-control form-control-sm" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Linked Opportunity</label>
                            <select name="opportunity_id" class="form-select form-select-sm">
                                <option value="">Unsolicited / None</option>
                                @foreach ($opportunities as $opp)
                                    <option value="{{ $opp->id }}">{{ $opp->title }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-7">
                                <label class="form-label small fw-semibold">Requested Amount *</label>
                                <input type="number" step="0.01" min="0.01" name="requested_amount" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-5">
                                <label class="form-label small fw-semibold">Currency *</label>
                                <select name="currency" class="form-select form-select-sm" required>
                                    @foreach ($currencies as $code => $label)
                                        <option value="{{ $code }}">{{ $code }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Summary</label>
                            <textarea name="project_summary" rows="2" class="form-control form-control-sm"></textarea>
                        </div>
                        <button type="submit" class="btn btn-ms-primary btn-sm">Create Application</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
