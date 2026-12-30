@extends('layouts.admin')

@section('title', 'Operational Finance & Product Costing')
@section('heading', 'Operational Finance & Product Costing')

@section('content')
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Sales Collected</div>
                @forelse ($salesCollected as $cur => $val)
                    <div class="fs-5 fw-semibold text-success">{{ $cur }} {{ number_format((float) $val, 2) }}</div>
                @empty
                    <div class="fs-5 fw-semibold">KES 0.00</div>
                @endforelse
            </div></div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Artisan Payments Paid</div>
                @forelse ($artisanPaid as $cur => $val)
                    <div class="fs-5 fw-semibold">{{ $cur }} {{ number_format((float) $val, 2) }}</div>
                @empty
                    <div class="fs-5 fw-semibold">KES 0.00</div>
                @endforelse
            </div></div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Pending Artisan Obligations</div>
                @forelse ($artisanObligations as $cur => $val)
                    <div class="fs-5 fw-semibold text-warning">{{ $cur }} {{ number_format((float) $val, 2) }}</div>
                @empty
                    <div class="fs-5 fw-semibold">KES 0.00</div>
                @endforelse
            </div></div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Enterprise vs Restricted Expenses</div>
                <div class="small">Enterprise: <strong>KES {{ number_format((float) ($enterpriseExpenses['KES'] ?? 0), 2) }}</strong></div>
                <div class="small text-muted">Restricted: <strong>KES {{ number_format((float) ($restrictedExpenses['KES'] ?? 0), 2) }}</strong></div>
            </div></div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <h2 class="h6 mb-0 fw-semibold">Product Unit Costing &amp; Margin</h2>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Product</th>
                        <th class="text-end">Base Price</th>
                        <th class="text-end">Unit Cost</th>
                        <th class="text-end">Est. Margin</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $product)
                        @php($unitCost = $product->totalUnitCost())
                        @php($margin = round((float) $product->base_price - $unitCost, 2))
                        <tr>
                            <td class="fw-semibold">{{ $product->name }}</td>
                            <td class="text-end">{{ $product->currency }} {{ number_format((float) $product->base_price, 2) }}</td>
                            <td class="text-end">{{ $product->currency }} {{ number_format($unitCost, 2) }}</td>
                            <td class="text-end fw-semibold {{ $margin >= 0 ? 'text-success' : 'text-danger' }}">
                                {{ $product->currency }} {{ number_format($margin, 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-3">No products in catalogue yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
