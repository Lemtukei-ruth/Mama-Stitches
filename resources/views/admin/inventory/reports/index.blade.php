@extends('layouts.admin')

@section('title', 'Inventory Reports')
@section('heading', 'Inventory Reports')

@section('content')
    @php($fmt = fn ($v) => \App\Models\StockItem::formatQty($v))

    {{-- Reconciliation --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h2 class="h6 mb-0 fw-semibold">Ledger Reconciliation</h2>
            @if ($discrepancies->isEmpty())
                <span class="badge text-bg-success">Reconciled</span>
            @else
                <span class="badge text-bg-danger">{{ $discrepancies->count() }} discrepancies</span>
            @endif
        </div>
        @if ($discrepancies->isEmpty())
            <div class="card-body small text-secondary">
                Cached balances match the posted movement ledger for every item and location.
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>Item</th>
                            <th>Location</th>
                            <th class="text-end">Cached On Hand</th>
                            <th class="text-end">Ledger On Hand</th>
                            <th class="text-end">Cached Reserved</th>
                            <th class="text-end">Ledger Reserved</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($discrepancies as $row)
                            <tr class="table-danger">
                                <td><code>{{ $row['item_code'] }}</code></td>
                                <td>{{ $row['location'] }}</td>
                                <td class="text-end">{{ $fmt($row['cached_on_hand']) }}</td>
                                <td class="text-end">{{ $fmt($row['ledger_on_hand']) }}</td>
                                <td class="text-end">{{ $fmt($row['cached_reserved']) }}</td>
                                <td class="text-end">{{ $fmt($row['ledger_reserved']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="row g-4">
        {{-- Low stock --}}
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3">
                    <h2 class="h6 mb-0 fw-semibold">Low-Stock Items</h2>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Item</th>
                                <th class="text-end">On Hand</th>
                                <th class="text-end">Minimum</th>
                                <th class="text-end">Shortfall</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($lowStock as $item)
                                <tr>
                                    <td>
                                        <a href="{{ route('admin.inventory.items.show', $item) }}" class="text-decoration-none"><code>{{ $item->code }}</code></a>
                                        <div class="text-muted">{{ $item->name }}</div>
                                    </td>
                                    <td class="text-end">{{ $fmt($item->totalOnHand()) }} {{ $item->unit }}</td>
                                    <td class="text-end">{{ $fmt($item->minimum_level) }}</td>
                                    <td class="text-end text-danger fw-semibold">{{ $fmt(max((float) $item->minimum_level - $item->totalOnHand(), 0)) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-3">No items at or below minimum level.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Valuation --}}
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h2 class="h6 mb-0 fw-semibold">Stock Valuation Estimate</h2>
                    <div class="small">
                        @foreach ($valuationTotals as $currency => $total)
                            <span class="badge text-bg-light border text-dark">{{ $currency }} {{ number_format($total, 2) }}</span>
                        @endforeach
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Item</th>
                                <th class="text-end">On Hand</th>
                                <th class="text-end">Std. Cost</th>
                                <th class="text-end">Value</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($valuation as $row)
                                <tr>
                                    <td><code>{{ $row['item']->code }}</code> <span class="text-muted">{{ $row['item']->name }}</span></td>
                                    <td class="text-end">{{ $fmt($row['on_hand']) }} {{ $row['item']->unit }}</td>
                                    <td class="text-end">{{ number_format((float) $row['item']->standard_cost, 2) }}</td>
                                    <td class="text-end fw-semibold">{{ $row['item']->currency }} {{ number_format($row['value'], 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-3">No valued stock on hand.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="card-footer bg-white small text-muted">
                    Estimate = total on hand × standard unit cost. Not a substitute for formal stock accounting.
                </div>
            </div>
        </div>
    </div>
@endsection
