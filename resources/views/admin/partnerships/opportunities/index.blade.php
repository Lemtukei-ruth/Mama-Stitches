@extends('layouts.admin')

@section('title', 'Funding Opportunities')
@section('heading', 'Funding Opportunities')

@section('content')
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Opportunity</th>
                                <th>Type</th>
                                <th>Amount Range</th>
                                <th>Deadline</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($opportunities as $opp)
                                <tr>
                                    <td class="fw-semibold">
                                        {{ $opp->title }}
                                        @if ($opp->partner)
                                            <div class="text-muted fw-normal">{{ $opp->partner->name }}</div>
                                        @endif
                                    </td>
                                    <td>{{ $opp->funding_type->label() }}</td>
                                    <td class="text-nowrap">{{ $opp->currency }} {{ $opp->amount_max ? number_format((float) $opp->amount_max, 2) : '—' }}</td>
                                    <td class="text-muted">{{ $opp->deadline?->format('d M Y') ?? 'Rolling' }}</td>
                                    <td><span class="badge {{ $opp->status->badgeClass() }}">{{ $opp->status->label() }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-4">No funding opportunities tracked yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3"><h2 class="h6 mb-0 fw-semibold">Add Opportunity</h2></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.funding.opportunities.store') }}">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Title *</label>
                            <input type="text" name="title" class="form-control form-control-sm" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Partner</label>
                            <select name="partner_id" class="form-select form-select-sm">
                                <option value="">Optional partner...</option>
                                @foreach ($partners as $p)
                                    <option value="{{ $p->id }}">{{ $p->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Type *</label>
                                <select name="funding_type" class="form-select form-select-sm" required>
                                    @foreach ($fundingTypes as $t)
                                        <option value="{{ $t->value }}">{{ $t->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Status *</label>
                                <select name="status" class="form-select form-select-sm" required>
                                    @foreach ($statuses as $s)
                                        <option value="{{ $s->value }}">{{ $s->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-5">
                                <label class="form-label small fw-semibold">Currency *</label>
                                <select name="currency" class="form-select form-select-sm" required>
                                    @foreach ($currencies as $code => $label)
                                        <option value="{{ $code }}">{{ $code }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-7">
                                <label class="form-label small fw-semibold">Max Amount</label>
                                <input type="number" step="0.01" min="0" name="amount_max" class="form-control form-control-sm">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Deadline</label>
                            <input type="date" name="deadline" class="form-control form-control-sm">
                        </div>
                        <button type="submit" class="btn btn-ms-primary btn-sm">Save Opportunity</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
