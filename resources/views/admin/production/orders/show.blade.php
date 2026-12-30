@extends('layouts.admin')

@section('title', $order->order_no)
@section('heading', 'Production Order: ' . $order->order_no)

@section('content')
    @php($fmt = fn ($v) => \App\Models\StockItem::formatQty($v))

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="d-flex align-items-center gap-2">
            <h1 class="h5 mb-0 fw-semibold">{{ $order->finishedStockItem->name }}</h1>
            <span class="badge {{ $order->status->badgeClass() }}">{{ $order->status->label() }}</span>
        </div>
        <a href="{{ route('admin.production.orders.index') }}" class="btn btn-outline-secondary btn-sm">All Production Orders</a>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-sm-4">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Target Quantity</div>
                <div class="fs-4 fw-semibold">{{ $fmt($order->target_quantity) }} <span class="fs-6 text-muted">{{ $order->finishedStockItem->unit }}</span></div>
            </div></div>
        </div>
        <div class="col-sm-4">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Assigned Quantity</div>
                <div class="fs-4 fw-semibold">{{ $fmt($order->totalAssigned()) }}</div>
            </div></div>
        </div>
        <div class="col-sm-4">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Accepted Output</div>
                <div class="fs-4 fw-semibold text-success">{{ $fmt($order->totalAccepted()) }}</div>
            </div></div>
        </div>
    </div>

    @if ($order->specifications)
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body small">
                <div class="fw-semibold text-muted mb-1">Specifications</div>
                <div>{{ $order->specifications }}</div>
            </div>
        </div>
    @endif

    {{-- Assign Artisan --}}
    @if (auth()->user()->hasPermission('production.manage') && ! in_array($order->status->value, ['completed', 'cancelled']))
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h2 class="h6 mb-0 fw-semibold">Assign Artisan</h2>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.production.assignments.store', $order) }}" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold mb-1">Artisan *</label>
                        <select name="artisan_id" class="form-select form-select-sm" required>
                            <option value="">Select artisan...</option>
                            @foreach ($artisans as $artisan)
                                <option value="{{ $artisan->id }}">{{ $artisan->artisan_no }} — {{ $artisan->full_name }} ({{ $artisan->stage->label() }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold mb-1">Quantity *</label>
                        <input type="number" step="0.001" min="0.001" name="assigned_quantity" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold mb-1">Agreed Rate *</label>
                        <input type="number" step="0.01" min="0" name="agreed_rate" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold mb-1">Basis *</label>
                        <select name="rate_basis" class="form-select form-select-sm" required>
                            @foreach ($rateBases as $basis)
                                <option value="{{ $basis->value }}">{{ $basis->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-1">
                        <label class="form-label small fw-semibold mb-1">Curr.</label>
                        <select name="currency" class="form-select form-select-sm" required>
                            @foreach ($currencies as $code => $label)
                                <option value="{{ $code }}" @selected($code === config('msems.default_currency', 'KES'))>{{ $code }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 d-grid">
                        <button type="submit" class="btn btn-ms-primary btn-sm">Assign</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Assignments List --}}
    @forelse ($order->assignments as $assignment)
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <span class="fw-semibold">{{ $assignment->artisan->artisan_no }} — {{ $assignment->artisan->full_name }}</span>
                    <span class="badge {{ $assignment->status->badgeClass() }} ms-2">{{ $assignment->status->label() }}</span>
                </div>
                <div class="small text-secondary">
                    Assigned: <strong>{{ $fmt($assignment->assigned_quantity) }}</strong>
                    &bull; Rate: <strong>{{ $assignment->currency }} {{ number_format((float) $assignment->agreed_rate, 2) }}</strong> ({{ $assignment->rate_basis->label() }})
                    &bull; Payable Due: <strong class="text-success">{{ $assignment->currency }} {{ number_format($assignment->totalPayable(), 2) }}</strong>
                </div>
            </div>

            <div class="card-body small">
                {{-- Material Issues --}}
                <h3 class="h6 fw-semibold mb-2">Material Issues</h3>
                @if ($assignment->materialIssues->isNotEmpty())
                    <div class="table-responsive mb-3">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Material</th>
                                    <th>From Location</th>
                                    <th class="text-end">Issued</th>
                                    <th class="text-end">Returned</th>
                                    <th class="text-end">Consumed</th>
                                    <th class="text-end">Wasted</th>
                                    <th class="text-end">Outstanding</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($assignment->materialIssues as $issue)
                                    <tr>
                                        <td><code>{{ $issue->stockItem->code }}</code> {{ $issue->stockItem->name }}</td>
                                        <td>{{ $issue->location->name }}</td>
                                        <td class="text-end">{{ $fmt($issue->issued_quantity) }}</td>
                                        <td class="text-end">{{ $fmt($issue->returned_quantity) }}</td>
                                        <td class="text-end">{{ $fmt($issue->consumed_quantity) }}</td>
                                        <td class="text-end">{{ $fmt($issue->wasted_quantity) }}</td>
                                        <td class="text-end fw-semibold">{{ $fmt($issue->outstandingQuantity()) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                @if (auth()->user()->hasPermission('production.manage'))
                    <details class="mb-3">
                        <summary class="text-primary" style="cursor: pointer;">+ Issue raw material to this assignment</summary>
                        <form method="POST" action="{{ route('admin.production.assignments.materials.store', $assignment) }}" class="row g-2 mt-2 bg-light p-2 rounded">
                            @csrf
                            <div class="col-md-4">
                                <select name="stock_item_id" class="form-select form-select-sm" required>
                                    <option value="">Select material...</option>
                                    @foreach ($materials as $mat)
                                        <option value="{{ $mat->id }}">{{ $mat->code }} — {{ $mat->name }} ({{ $mat->unit }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <select name="stock_location_id" class="form-select form-select-sm" required>
                                    @foreach ($locations as $loc)
                                        <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <input type="number" step="0.001" min="0.001" name="quantity" class="form-control form-control-sm" placeholder="Qty" required>
                            </div>
                            <div class="col-md-3 d-grid">
                                <button type="submit" class="btn btn-outline-primary btn-sm">Issue Material</button>
                            </div>
                        </form>
                    </details>
                @endif

                <hr>

                {{-- Quality Inspections --}}
                <h3 class="h6 fw-semibold mb-2">Quality Inspections &amp; Finished-Goods Receipt</h3>
                @if ($assignment->inspections->isNotEmpty())
                    <div class="table-responsive mb-3">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Date</th>
                                    <th class="text-end">Submitted</th>
                                    <th class="text-end">Accepted</th>
                                    <th class="text-end">Rejected</th>
                                    <th class="text-end">Rework</th>
                                    <th>Outcome</th>
                                    <th>Payable</th>
                                    <th class="text-end">Stock Receipt</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($assignment->inspections as $inspection)
                                    <tr>
                                        <td class="text-nowrap">{{ $inspection->inspected_at->format('d M Y H:i') }}</td>
                                        <td class="text-end">{{ $fmt($inspection->submitted_quantity) }}</td>
                                        <td class="text-end text-success fw-semibold">{{ $fmt($inspection->accepted_quantity) }}</td>
                                        <td class="text-end text-danger">{{ $fmt($inspection->rejected_quantity) }}</td>
                                        <td class="text-end text-warning">{{ $fmt($inspection->rework_quantity) }}</td>
                                        <td><span class="badge {{ $inspection->outcome->badgeClass() }}">{{ $inspection->outcome->label() }}</span></td>
                                        <td>{{ $assignment->currency }} {{ number_format($inspection->calculatedPayableAmount(), 2) }}</td>
                                        <td class="text-end">
                                            @if ($inspection->isReceivedToStock())
                                                <span class="badge text-bg-success">Received #{{ $inspection->receipt_movement_id }}</span>
                                            @elseif ((float) $inspection->accepted_quantity > 0 && auth()->user()->hasPermission('production.manage'))
                                                <form method="POST" action="{{ route('admin.production.inspections.receive', $inspection) }}" class="d-inline-flex gap-1">
                                                    @csrf
                                                    <select name="stock_location_id" class="form-select form-select-sm" style="width: auto;">
                                                        @foreach ($locations as $loc)
                                                            <option value="{{ $loc->id }}" @selected($loc->location_type->value === 'finished_goods')>{{ $loc->name }}</option>
                                                        @endforeach
                                                    </select>
                                                    <button type="submit" class="btn btn-ms-primary btn-sm text-nowrap">Receive Accepted</button>
                                                </form>
                                            @else
                                                <span class="text-muted">Not receivable</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                @if (auth()->user()->hasPermission('production.manage'))
                    <details>
                        <summary class="text-primary" style="cursor: pointer;">+ Record quality inspection</summary>
                        <form method="POST" action="{{ route('admin.production.assignments.inspections.store', $assignment) }}" enctype="multipart/form-data" class="row g-2 mt-2 bg-light p-2 rounded">
                            @csrf
                            <div class="col-md-2">
                                <label class="form-label mb-1">Submitted *</label>
                                <input type="number" step="0.001" min="0.001" name="submitted_quantity" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label mb-1">Accepted *</label>
                                <input type="number" step="0.001" min="0" name="accepted_quantity" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label mb-1">Rejected *</label>
                                <input type="number" step="0.001" min="0" name="rejected_quantity" value="0" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label mb-1">Rework</label>
                                <input type="number" step="0.001" min="0" name="rework_quantity" value="0" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label mb-1">Inspection Notes / Defect Reason</label>
                                <input type="text" name="notes" class="form-control form-control-sm" placeholder="Required if any rejected/rework">
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-ms-primary btn-sm">Save Inspection</button>
                            </div>
                        </form>
                    </details>
                @endif
            </div>
        </div>
    @empty
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center text-muted py-4 small">No artisans assigned to this production order yet.</div>
        </div>
    @endforelse
@endsection
