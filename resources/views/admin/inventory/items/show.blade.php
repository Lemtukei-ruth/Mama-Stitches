@extends('layouts.admin')

@section('title', $item->code . ' — ' . $item->name)
@section('heading', 'Stock Item: ' . $item->code)

@section('content')
    @php($fmt = fn ($v) => \App\Models\StockItem::formatQty($v))

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="d-flex align-items-center gap-2">
            <h1 class="h5 mb-0 fw-semibold">{{ $item->name }}</h1>
            <span class="badge text-bg-light border text-dark">{{ $item->item_type->label() }}</span>
            @if (! $item->is_active)
                <span class="badge text-bg-secondary">Inactive</span>
            @elseif ($isLow)
                <span class="badge text-bg-danger">Low Stock</span>
            @endif
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if (auth()->user()->hasPermission('inventory.manage') && $item->is_active)
                <a href="{{ route('admin.inventory.movements.create', ['stock_item_id' => $item->id, 'operation' => 'receipt']) }}" class="btn btn-outline-success btn-sm">Receive</a>
                <a href="{{ route('admin.inventory.movements.create', ['stock_item_id' => $item->id, 'operation' => 'issue']) }}" class="btn btn-outline-danger btn-sm">Issue</a>
                <a href="{{ route('admin.inventory.movements.create', ['stock_item_id' => $item->id, 'operation' => 'transfer']) }}" class="btn btn-outline-secondary btn-sm">Transfer</a>
            @endif
            @if (auth()->user()->hasPermission('inventory.manage'))
                <a href="{{ route('admin.inventory.items.edit', $item) }}" class="btn btn-outline-secondary btn-sm">Edit Item</a>
            @endif
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Total On Hand</div>
                <div class="fs-4 fw-semibold">{{ $fmt($onHand) }} <span class="fs-6 text-muted">{{ $item->unit }}</span></div>
            </div></div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Reserved</div>
                <div class="fs-4 fw-semibold">{{ $fmt($reserved) }}</div>
            </div></div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Available</div>
                <div class="fs-4 fw-semibold">{{ $fmt($onHand - $reserved) }}</div>
            </div></div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Estimated Value</div>
                <div class="fs-4 fw-semibold">
                    @if ($item->standard_cost !== null)
                        {{ $item->currency }} {{ number_format($onHand * (float) $item->standard_cost, 2) }}
                    @else
                        <span class="text-muted fs-6">No standard cost</span>
                    @endif
                </div>
            </div></div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h2 class="h6 mb-0 fw-semibold">Balances by Location</h2>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Location</th>
                                <th class="text-end">On Hand</th>
                                <th class="text-end">Reserved</th>
                                <th class="text-end">Available</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($balances as $balance)
                                <tr>
                                    <td>{{ $balance->location->name }}</td>
                                    <td class="text-end">{{ $fmt($balance->quantity_on_hand) }}</td>
                                    <td class="text-end text-muted">{{ $fmt($balance->quantity_reserved) }}</td>
                                    <td class="text-end fw-semibold">{{ $fmt($balance->available()) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-3">No stock recorded yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-body small">
                    <dl class="row mb-0">
                        <dt class="col-5 text-muted">Unit</dt><dd class="col-7">{{ $item->unit }}</dd>
                        <dt class="col-5 text-muted">Minimum Level</dt><dd class="col-7">{{ $fmt($item->minimum_level) }}</dd>
                        <dt class="col-5 text-muted">Standard Cost</dt>
                        <dd class="col-7">{{ $item->standard_cost !== null ? $item->currency.' '.number_format((float) $item->standard_cost, 2) : '—' }}</dd>
                        <dt class="col-5 text-muted">Description</dt><dd class="col-7 mb-0">{{ $item->description ?? '—' }}</dd>
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h2 class="h6 mb-0 fw-semibold">Movement History (Ledger)</h2>
                </div>
                @include('admin.inventory.movements._table', ['movements' => $movements, 'showItem' => false])
                @if ($movements->hasPages())
                    <div class="card-footer bg-white">{{ $movements->links() }}</div>
                @endif
            </div>
        </div>
    </div>
@endsection
