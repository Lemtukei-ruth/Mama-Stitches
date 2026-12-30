@extends('layouts.admin')

@section('title', 'New Production Order')
@section('heading', 'New Production Order')

@section('content')
    <div class="card border-0 shadow-sm" style="max-width: 720px;">
        <div class="card-body p-4">
            @if ($finishedItems->isEmpty())
                <div class="alert alert-warning small">
                    No active <strong>Finished Product</strong> stock items exist yet.
                    <a href="{{ route('admin.inventory.items.create') }}">Create a Finished Product stock item</a> first.
                </div>
            @endif

            <form method="POST" action="{{ route('admin.production.orders.store') }}">
                @csrf
                <div class="row g-3 mb-3">
                    <div class="col-md-5">
                        <label for="order_no" class="form-label small fw-semibold">Order Number *</label>
                        <input type="text" id="order_no" name="order_no" value="{{ old('order_no', $suggestedOrderNo) }}" class="form-control" required>
                    </div>
                    <div class="col-md-7">
                        <label for="finished_stock_item_id" class="form-label small fw-semibold">Finished Product *</label>
                        <select id="finished_stock_item_id" name="finished_stock_item_id" class="form-select" required>
                            <option value="">Select finished product...</option>
                            @foreach ($finishedItems as $item)
                                <option value="{{ $item->id }}" @selected((int) old('finished_stock_item_id') === $item->id)>
                                    {{ $item->code }} — {{ $item->name }} ({{ $item->unit }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="target_quantity" class="form-label small fw-semibold">Target Quantity *</label>
                        <input type="number" step="0.001" min="0.001" id="target_quantity" name="target_quantity" value="{{ old('target_quantity') }}" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label for="due_date" class="form-label small fw-semibold">Due Date</label>
                        <input type="date" id="due_date" name="due_date" value="{{ old('due_date') }}" class="form-control">
                    </div>
                </div>

                <div class="mb-4">
                    <label for="specifications" class="form-label small fw-semibold">Product Specifications &amp; Quality Notes</label>
                    <textarea id="specifications" name="specifications" rows="3" class="form-control" placeholder="Colourway, bead size, dimensions, finishing criteria...">{{ old('specifications') }}</textarea>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-ms-primary">Create Production Order</button>
                    <a href="{{ route('admin.production.orders.index') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection
