@extends('layouts.admin')

@section('title', 'Stock Movements')
@section('heading', 'Stock Movement Ledger')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <p class="text-secondary small mb-0">Immutable ledger of all stock changes. Errors are corrected with adjustments, never edits.</p>
        @if (auth()->user()->hasPermission('inventory.manage'))
            <a href="{{ route('admin.inventory.movements.create') }}" class="btn btn-ms-primary btn-sm">
                <i class="bi bi-plus-lg me-1"></i>Record Movement
            </a>
        @endif
    </div>

    <form method="GET" action="{{ route('admin.inventory.movements.index') }}" class="card border-0 shadow-sm mb-3">
        <div class="card-body py-3">
            <div class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small text-muted mb-1">Item</label>
                    <select name="stock_item_id" class="form-select form-select-sm">
                        <option value="">All Items</option>
                        @foreach ($items as $item)
                            <option value="{{ $item->id }}" @selected(($filters['stock_item_id'] ?? '') == $item->id)>{{ $item->code }} — {{ $item->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small text-muted mb-1">Location</label>
                    <select name="stock_location_id" class="form-select form-select-sm">
                        <option value="">All Locations</option>
                        @foreach ($locations as $location)
                            <option value="{{ $location->id }}" @selected(($filters['stock_location_id'] ?? '') == $location->id)>{{ $location->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small text-muted mb-1">Type</label>
                    <select name="movement_type" class="form-select form-select-sm">
                        <option value="">All Types</option>
                        @foreach ($movementTypes as $type)
                            <option value="{{ $type->value }}" @selected(($filters['movement_type'] ?? '') === $type->value)>{{ $type->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small text-muted mb-1">From</label>
                    <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-2">
                    <label class="form-label small text-muted mb-1">To</label>
                    <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-1 d-grid">
                    <button type="submit" class="btn btn-outline-secondary btn-sm">Filter</button>
                </div>
            </div>
        </div>
    </form>

    <div class="card border-0 shadow-sm">
        @include('admin.inventory.movements._table', ['movements' => $movements, 'showItem' => true])
        @if ($movements->hasPages())
            <div class="card-footer bg-white">{{ $movements->links() }}</div>
        @endif
    </div>
@endsection
