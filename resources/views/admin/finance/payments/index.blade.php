@extends('layouts.admin')

@section('title', 'Artisan Payments')
@section('heading', 'Artisan Payments')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <p class="text-secondary small mb-0">Prepare supplier payments from accepted production inspections. Founder approval is required before release.</p>
        @if (auth()->user()->hasPermission('payments.prepare'))
            <a href="{{ route('admin.finance.payments.create') }}" class="btn btn-ms-primary btn-sm">
                <i class="bi bi-plus-lg me-1"></i>Prepare Payment
            </a>
        @endif
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Payment No.</th>
                        <th>Artisan</th>
                        <th class="text-end">Amount</th>
                        <th>Inspections</th>
                        <th>Status</th>
                        <th>Approved By</th>
                        <th>Paid At</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payments as $payment)
                        <tr>
                            <td class="fw-semibold"><code>{{ $payment->payment_no }}</code></td>
                            <td>{{ $payment->artisan->artisan_no }} — {{ $payment->artisan->full_name }}</td>
                            <td class="text-end fw-semibold">{{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}</td>
                            <td>{{ $payment->lines_count }}</td>
                            <td><span class="badge {{ $payment->status->badgeClass() }}">{{ $payment->status->label() }}</span></td>
                            <td class="text-muted">{{ $payment->approver?->name ?? '—' }}</td>
                            <td class="text-muted">{{ $payment->paid_at?->format('d M Y') ?? '—' }}</td>
                            <td class="text-end">
                                <a href="{{ route('admin.finance.payments.show', $payment) }}" class="btn btn-outline-secondary btn-sm">Open</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">No artisan payments recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($payments->hasPages())
            <div class="card-footer bg-white">{{ $payments->links() }}</div>
        @endif
    </div>
@endsection
