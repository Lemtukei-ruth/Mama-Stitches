@extends('layouts.admin')

@section('title', $payment->payment_no)
@section('heading', 'Artisan Payment: ' . $payment->payment_no)

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="d-flex align-items-center gap-2">
            <h1 class="h5 mb-0 fw-semibold">{{ $payment->artisan->artisan_no }} — {{ $payment->artisan->full_name }}</h1>
            <span class="badge {{ $payment->status->badgeClass() }}">{{ $payment->status->label() }}</span>
        </div>
        <a href="{{ route('admin.finance.payments.index') }}" class="btn btn-outline-secondary btn-sm">All Payments</a>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3 d-flex justify-content-between">
                    <h2 class="h6 mb-0 fw-semibold">Payable Lines (Accepted Production)</h2>
                    <strong>{{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}</strong>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Order</th>
                                <th>Inspection</th>
                                <th class="text-end">Accepted Qty</th>
                                <th class="text-end">Agreed Rate</th>
                                <th class="text-end">Line Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($payment->lines as $line)
                                <tr>
                                    <td><code>{{ $line->assignment->order->order_no }}</code></td>
                                    <td>#{{ $line->quality_inspection_id }}</td>
                                    <td class="text-end">{{ \App\Models\StockItem::formatQty($line->accepted_quantity) }}</td>
                                    <td class="text-end">{{ number_format((float) $line->agreed_rate, 2) }}</td>
                                    <td class="text-end fw-semibold">{{ $payment->currency }} {{ number_format((float) $line->line_amount, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-3">No active lines (payment rejected).</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3"><h2 class="h6 mb-0 fw-semibold">Workflow &amp; Approval</h2></div>
                <div class="card-body small">
                    <dl class="row mb-3">
                        <dt class="col-5 text-muted">Prepared By</dt><dd class="col-7">{{ $payment->preparer->name }}</dd>
                        <dt class="col-5 text-muted">Approved By</dt><dd class="col-7">{{ $payment->approver?->name ?? 'Pending Founder approval' }}</dd>
                        <dt class="col-5 text-muted">Channel / Ref</dt><dd class="col-7">{{ collect([$payment->channel, $payment->reference])->filter()->implode(' — ') ?: '—' }}</dd>
                        <dt class="col-5 text-muted">Paid At</dt><dd class="col-7 mb-0">{{ $payment->paid_at?->format('d M Y H:i') ?? '—' }}</dd>
                    </dl>

                    @if ($payment->status->value === 'prepared')
                        <form method="POST" action="{{ route('admin.finance.payments.submit', $payment) }}" class="mb-2">
                            @csrf
                            <button type="submit" class="btn btn-outline-primary btn-sm w-100">Submit for Founder Approval</button>
                        </form>
                    @endif

                    @if (in_array($payment->status->value, ['prepared', 'submitted']) && auth()->user()->hasPermission('payments.approve'))
                        <form method="POST" action="{{ route('admin.finance.payments.approve', $payment) }}" class="mb-3">
                            @csrf
                            <button type="submit" class="btn btn-ms-primary btn-sm w-100">Approve Payment (Founder)</button>
                        </form>

                        <form method="POST" action="{{ route('admin.finance.payments.reject', $payment) }}" class="border-top pt-3">
                            @csrf
                            <div class="mb-2">
                                <input type="text" name="reason" class="form-control form-control-sm" placeholder="Rejection reason *" required>
                            </div>
                            <button type="submit" class="btn btn-outline-danger btn-sm w-100">Reject Payment</button>
                        </form>
                    @endif

                    @if ($payment->status->value === 'approved' && auth()->user()->hasPermission('payments.approve'))
                        <form method="POST" action="{{ route('admin.finance.payments.mark-paid', $payment) }}">
                            @csrf
                            <div class="mb-2">
                                <label class="form-label fw-semibold">Payment Channel *</label>
                                <select name="channel" class="form-select form-select-sm" required>
                                    <option value="mpesa">M-Pesa</option>
                                    <option value="cash">Cash</option>
                                    <option value="bank_transfer">Bank Transfer</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Payment Reference</label>
                                <input type="text" name="reference" class="form-control form-control-sm" placeholder="e.g. M-Pesa transaction code">
                            </div>
                            <button type="submit" class="btn btn-success btn-sm w-100">Record Payment Released</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
