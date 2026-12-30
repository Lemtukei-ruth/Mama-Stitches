@extends('layouts.admin')

@section('title', 'Orders & Sales')
@section('heading', 'Orders & Sales')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <p class="text-secondary small mb-0">Capture website, direct, pop-up and WhatsApp orders with stock reservation controls.</p>
        @if (auth()->user()->hasPermission('orders.manage'))
            <a href="{{ route('admin.sales.orders.create') }}" class="btn btn-ms-primary btn-sm">
                <i class="bi bi-plus-lg me-1"></i>Record Order
            </a>
        @endif
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Order No.</th>
                        <th>Customer</th>
                        <th>Channel</th>
                        <th class="text-end">Total</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td class="fw-semibold"><code>{{ $order->order_no }}</code></td>
                            <td>{{ $order->customer?->name ?? 'Walk-in Customer' }}</td>
                            <td class="text-muted">{{ $order->source->label() }}</td>
                            <td class="text-end fw-semibold">{{ $order->currency }} {{ number_format((float) $order->total, 2) }}</td>
                            <td><span class="badge {{ $order->status->badgeClass() }}">{{ $order->status->label() }}</span></td>
                            <td class="text-muted">{{ $order->created_at->format('d M Y') }}</td>
                            <td class="text-end">
                                <a href="{{ route('admin.sales.orders.show', $order) }}" class="btn btn-outline-secondary btn-sm">Open</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">No orders recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($orders->hasPages())
            <div class="card-footer bg-white">{{ $orders->links() }}</div>
        @endif
    </div>
@endsection
