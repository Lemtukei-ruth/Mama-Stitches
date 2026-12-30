@extends('layouts.admin')

@section('title', 'Record Order')
@section('heading', 'Record Order')

@section('content')
    <div class="card border-0 shadow-sm" style="max-width: 720px;">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('admin.sales.orders.store') }}">
                @csrf
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Customer</label>
                        <select name="customer_id" class="form-select">
                            <option value="">Walk-in / Unregistered</option>
                            @foreach ($customers as $customer)
                                <option value="{{ $customer->id }}">{{ $customer->name }} {{ $customer->phone ? '('.$customer->phone.')' : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Sales Channel *</label>
                        <select name="source" class="form-select" required>
                            @foreach ($sources as $source)
                                <option value="{{ $source->value }}">{{ $source->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Product Variant *</label>
                        <select name="product_variant_id" class="form-select" required>
                            <option value="">Select product variant...</option>
                            @foreach ($variants as $variant)
                                <option value="{{ $variant->id }}">{{ $variant->sku }} — {{ $variant->displayLabel() }} ({{ $variant->currency }} {{ number_format((float) $variant->price, 2) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Quantity *</label>
                        <input type="number" step="0.001" min="0.001" name="quantity" value="{{ old('quantity', 1) }}" class="form-control" required>
                    </div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Fulfilment Store</label>
                        <select name="stock_location_id" class="form-select">
                            @foreach ($locations as $loc)
                                <option value="{{ $loc->id }}" @selected($loc->location_type->value === 'finished_goods')>{{ $loc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Discount</label>
                        <input type="number" step="0.01" min="0" name="discount" value="{{ old('discount', 0) }}" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Delivery Fee</label>
                        <input type="number" step="0.01" min="0" name="delivery_fee" value="{{ old('delivery_fee', 0) }}" class="form-control">
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label small fw-semibold">Order / Delivery Notes</label>
                    <textarea name="customer_notes" rows="2" class="form-control">{{ old('customer_notes') }}</textarea>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-ms-primary">Create Pending Order</button>
                    <a href="{{ route('admin.sales.orders.index') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection
