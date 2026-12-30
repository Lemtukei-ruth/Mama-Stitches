@extends('layouts.admin')

@section('title', 'Production Orders')
@section('heading', 'Production Orders')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <p class="text-secondary small mb-0">Manage production batches, artisan assignments, material issuance and quality inspections.</p>
        @if (auth()->user()->hasPermission('production.manage'))
            <a href="{{ route('admin.production.orders.create') }}" class="btn btn-ms-primary btn-sm">
                <i class="bi bi-plus-lg me-1"></i>New Production Order
            </a>
        @endif
    </div>

    <form method="GET" action="{{ route('admin.production.orders.index') }}" class="row g-2 mb-3">
        <div class="col-sm-4 col-md-3">
            <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">All Statuses</option>
                @foreach ($statuses as $st)
                    <option value="{{ $st->value }}" @selected($statusFilter === $st->value)>{{ $st->label() }}</option>
                @endforeach
            </select>
        </div>
    </form>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Order No.</th>
                        <th>Finished Product</th>
                        <th class="text-end">Target Qty</th>
                        <th>Assignments</th>
                        <th>Due Date</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td class="fw-semibold"><code>{{ $order->order_no }}</code></td>
                            <td>
                                <a href="{{ route('admin.production.orders.show', $order) }}" class="text-decoration-none fw-semibold">
                                    {{ $order->finishedStockItem->name }}
                                </a>
                                <div class="text-muted">{{ $order->finishedStockItem->code }}</div>
                            </td>
                            <td class="text-end">{{ \App\Models\StockItem::formatQty($order->target_quantity) }} {{ $order->finishedStockItem->unit }}</td>
                            <td>{{ $order->assignments_count }}</td>
                            <td class="text-muted">{{ $order->due_date?->format('d M Y') ?? '—' }}</td>
                            <td><span class="badge {{ $order->status->badgeClass() }}">{{ $order->status->label() }}</span></td>
                            <td class="text-end">
                                <a href="{{ route('admin.production.orders.show', $order) }}" class="btn btn-outline-secondary btn-sm">Open</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">No production orders created yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($orders->hasPages())
            <div class="card-footer bg-white">{{ $orders->links() }}</div>
        @endif
    </div>
@endsection
