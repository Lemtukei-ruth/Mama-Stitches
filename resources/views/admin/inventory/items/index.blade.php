@extends('layouts.admin')

@section('title', 'Stock Items')
@section('heading', 'Stock Items')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <p class="text-secondary small mb-0">Raw materials, packaging and finished goods with balances across all locations.</p>
        @if (auth()->user()->hasPermission('inventory.manage'))
            <div class="d-flex gap-2">
                <a href="{{ route('admin.inventory.movements.create') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left-right me-1"></i>Record Movement
                </a>
                <a href="{{ route('admin.inventory.items.create') }}" class="btn btn-ms-primary btn-sm">
                    <i class="bi bi-plus-lg me-1"></i>New Stock Item
                </a>
            </div>
        @endif
    </div>

    <form method="GET" action="{{ route('admin.inventory.items.index') }}" class="card border-0 shadow-sm mb-3">
        <div class="card-body py-3">
            <div class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small text-muted mb-1">Search</label>
                    <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" class="form-control form-control-sm" placeholder="Code or name">
                </div>
                <div class="col-md-3">
                    <label class="form-label small text-muted mb-1">Type</label>
                    <select name="item_type" class="form-select form-select-sm">
                        <option value="">All Types</option>
                        @foreach ($itemTypes as $type)
                            <option value="{{ $type->value }}" @selected(($filters['item_type'] ?? '') === $type->value)>{{ $type->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small text-muted mb-1">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All</option>
                        <option value="active" @selected(($filters['status'] ?? '') === 'active')>Active</option>
                        <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Inactive</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <div class="form-check mb-1">
                        <input class="form-check-input" type="checkbox" name="low_stock" value="1" id="low_stock" @checked(! empty($filters['low_stock']))>
                        <label class="form-check-label small" for="low_stock">Low stock only</label>
                    </div>
                </div>
                <div class="col-md-1 d-grid">
                    <button type="submit" class="btn btn-outline-secondary btn-sm">Filter</button>
                </div>
            </div>
        </div>
    </form>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Code</th>
                        <th>Name</th>
                        <th>Type</th>
                        <th class="text-end">On Hand</th>
                        <th class="text-end">Reserved</th>
                        <th class="text-end">Available</th>
                        <th class="text-end">Min. Level</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $item)
                        @php
                            $onHand = $item->totalOnHand();
                            $reserved = $item->totalReserved();
                        @endphp
                        <tr>
                            <td><code>{{ $item->code }}</code></td>
                            <td>
                                <a href="{{ route('admin.inventory.items.show', $item) }}" class="fw-semibold text-decoration-none">{{ $item->name }}</a>
                            </td>
                            <td class="text-muted">{{ $item->item_type->label() }}</td>
                            <td class="text-end">{{ \App\Models\StockItem::formatQty($onHand) }} <span class="text-muted">{{ $item->unit }}</span></td>
                            <td class="text-end text-muted">{{ \App\Models\StockItem::formatQty($reserved) }}</td>
                            <td class="text-end fw-semibold">{{ \App\Models\StockItem::formatQty($onHand - $reserved) }}</td>
                            <td class="text-end text-muted">{{ \App\Models\StockItem::formatQty($item->minimum_level) }}</td>
                            <td>
                                @if (! $item->is_active)
                                    <span class="badge text-bg-secondary">Inactive</span>
                                @elseif ($item->isLowStock($onHand))
                                    <span class="badge text-bg-danger">Low Stock</span>
                                @else
                                    <span class="badge text-bg-success">OK</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">No stock items found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($items->hasPages())
            <div class="card-footer bg-white">{{ $items->links() }}</div>
        @endif
    </div>
@endsection
