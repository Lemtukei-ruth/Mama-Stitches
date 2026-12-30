@extends('layouts.admin')

@section('title', $order->order_no)
@section('heading', 'Order: ' . $order->order_no)

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="d-flex align-items-center gap-2">
            <span class="badge {{ $order->status->badgeClass() }}">{{ $order->status->label() }}</span>
            <span class="small text-muted">{{ $order->source->label() }} &bull; {{ $order->customer?->name ?? 'Walk-in' }}</span>
        </div>
        <div class="d-flex gap-2">
            @if ($order->status->value === 'pending' && auth()->user()->hasPermission('orders.manage'))
                <form method="POST" action="{{ route('admin.sales.orders.confirm', $order) }}">
                    @csrf
                    <button type="submit" class="btn btn-ms-primary btn-sm">Confirm &amp; Reserve Stock</button>
                </form>
            @endif
            <a href="{{ route('admin.sales.orders.index') }}" class="btn btn-outline-secondary btn-sm">All Orders</a>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3"><h2 class="h6 mb-0 fw-semibold">Order Items</h2></div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>SKU</th>
                                <th>Product</th>
                                <th class="text-end">Qty</th>
                                <th class="text-end">Unit Price</th>
                                <th class="text-end">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($order->items as $item)
                                <tr>
                                    <td><code>{{ $item->sku_snapshot }}</code></td>
                                    <td>{{ $item->product_name_snapshot }}</td>
                                    <td class="text-end">{{ \App\Models\StockItem::formatQty($item->quantity) }}</td>
                                    <td class="text-end">{{ number_format((float) $item->unit_price, 2) }}</td>
                                    <td class="text-end fw-semibold">{{ number_format((float) $item->line_total, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="table-light">
                            <tr><td colspan="4" class="text-end">Subtotal</td><td class="text-end">{{ $order->currency }} {{ number_format((float) $order->subtotal, 2) }}</td></tr>
                            @if ((float) $order->discount > 0)
                                <tr><td colspan="4" class="text-end">Discount</td><td class="text-end text-danger">-{{ number_format((float) $order->discount, 2) }}</td></tr>
                            @endif
                            @if ((float) $order->delivery_fee > 0)
                                <tr><td colspan="4" class="text-end">Delivery Fee</td><td class="text-end">{{ number_format((float) $order->delivery_fee, 2) }}</td></tr>
                            @endif
                            <tr class="fw-semibold"><td colspan="4" class="text-end">Total</td><td class="text-end">{{ $order->currency }} {{ number_format((float) $order->total, 2) }}</td></tr>
                            <tr><td colspan="4" class="text-end text-muted">Paid / Balance Due</td><td class="text-end">{{ number_format($order->totalPaid(), 2) }} / <strong>{{ number_format($order->balanceDue(), 2) }}</strong></td></tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3"><h2 class="h6 mb-0 fw-semibold">Status History</h2></div>
                <div class="list-group list-group-flush small">
                    @foreach ($order->statusHistory as $h)
                        <div class="list-group-item d-flex justify-content-between">
                            <div>
                                <strong>{{ ucfirst(str_replace('_', ' ', $h->to_status)) }}</strong>
                                @if ($h->reason) <span class="text-muted">— {{ $h->reason }}</span> @endif
                            </div>
                            <span class="text-muted">{{ $h->created_at->format('d M Y H:i') }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            @if (auth()->user()->hasPermission('orders.manage') && ! in_array($order->status->value, ['cancelled', 'returned']))
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white py-3"><h2 class="h6 mb-0 fw-semibold">Update Fulfilment Status</h2></div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('admin.sales.orders.status', $order) }}">
                            @csrf
                            @method('PATCH')
                            <div class="mb-2">
                                <select name="status" class="form-select form-select-sm" required>
                                    @foreach ($statuses as $st)
                                        <option value="{{ $st->value }}" @selected($order->status === $st)>{{ $st->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-3">
                                <input type="text" name="reason" class="form-control form-control-sm" placeholder="Reason (required for cancellation / return)">
                            </div>
                            <button type="submit" class="btn btn-outline-primary btn-sm">Update Status</button>
                        </form>
                    </div>
                </div>

                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3"><h2 class="h6 mb-0 fw-semibold">Record Payment / Refund</h2></div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('admin.sales.orders.payments.store', $order) }}">
                            @csrf
                            <div class="row g-2 mb-2">
                                <div class="col-6">
                                    <input type="number" step="0.01" min="0.01" name="amount" value="{{ $order->balanceDue() > 0 ? $order->balanceDue() : '' }}" class="form-control form-control-sm" placeholder="Amount" required>
                                </div>
                                <div class="col-6">
                                    <select name="channel" class="form-select form-select-sm" required>
                                        <option value="mpesa">M-Pesa</option>
                                        <option value="cash">Cash</option>
                                        <option value="bank_transfer">Bank Transfer</option>
                                        <option value="card">Card</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <input type="text" name="reference" class="form-control form-control-sm" placeholder="M-Pesa / Ref code">
                                </div>
                                <div class="col-6">
                                    <select name="status" class="form-select form-select-sm" required>
                                        @foreach ($paymentStatuses as $ps)
                                            <option value="{{ $ps->value }}" @selected($ps->value === 'confirmed')>{{ $ps->label() }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-ms-primary btn-sm">Save Payment</button>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
