@extends('layouts.admin')

@section('title', 'Record Stock Movement')
@section('heading', 'Record Stock Movement')

@section('content')
    @php($canAdjust = auth()->user()->hasPermission('inventory.adjust'))

    <div class="card border-0 shadow-sm" style="max-width: 760px;">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('admin.inventory.movements.store') }}" x-data="{ op: @js(old('operation', $selectedOperation)) }">
                @csrf

                <div class="mb-3">
                    <label for="operation" class="form-label small fw-semibold">Movement Type *</label>
                    <select id="operation" name="operation" class="form-select" x-model="op" required>
                        <option value="receipt">Receipt — stock received into a location</option>
                        <option value="issue">Issue — stock issued out of a location</option>
                        <option value="return">Return — previously issued stock returned</option>
                        <option value="transfer">Transfer — move stock between locations</option>
                        <option value="wastage">Wastage — damaged or lost stock</option>
                        @if ($canAdjust)
                            <option value="adjustment">Adjustment — audited stock-count correction</option>
                        @endif
                    </select>
                </div>

                <div class="mb-3">
                    <label for="stock_item_id" class="form-label small fw-semibold">Stock Item *</label>
                    <select id="stock_item_id" name="stock_item_id" class="form-select" required>
                        <option value="">Select item...</option>
                        @foreach ($items as $item)
                            <option value="{{ $item->id }}" @selected((int) old('stock_item_id', $selectedItemId) === $item->id)>
                                {{ $item->code }} — {{ $item->name }} ({{ $item->unit }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="stock_location_id" class="form-label small fw-semibold">
                            <span x-text="op === 'transfer' ? 'From Location *' : 'Location *'">Location *</span>
                        </label>
                        <select id="stock_location_id" name="stock_location_id" class="form-select" required>
                            <option value="">Select location...</option>
                            @foreach ($locations as $location)
                                <option value="{{ $location->id }}" @selected((int) old('stock_location_id') === $location->id)>{{ $location->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6" x-show="op === 'transfer'" x-cloak>
                        <label for="destination_location_id" class="form-label small fw-semibold">To Location *</label>
                        <select id="destination_location_id" name="destination_location_id" class="form-select">
                            <option value="">Select destination...</option>
                            @foreach ($locations as $location)
                                <option value="{{ $location->id }}" @selected((int) old('destination_location_id') === $location->id)>{{ $location->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @if ($canAdjust)
                        <div class="col-md-6" x-show="op === 'adjustment'" x-cloak>
                            <label for="adjustment_direction" class="form-label small fw-semibold">Adjustment Direction *</label>
                            <select id="adjustment_direction" name="adjustment_direction" class="form-select">
                                <option value="">Select...</option>
                                <option value="in" @selected(old('adjustment_direction') === 'in')>Increase (+)</option>
                                <option value="out" @selected(old('adjustment_direction') === 'out')>Decrease (−)</option>
                            </select>
                        </div>
                    @endif
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="quantity" class="form-label small fw-semibold">Quantity *</label>
                        <input type="number" step="0.001" min="0.001" id="quantity" name="quantity" value="{{ old('quantity') }}" class="form-control" required>
                    </div>
                    <div class="col-md-6" x-show="op === 'receipt'">
                        <label for="unit_cost" class="form-label small fw-semibold">Unit Cost (optional)</label>
                        <input type="number" step="0.01" min="0" id="unit_cost" name="unit_cost" value="{{ old('unit_cost') }}" class="form-control">
                    </div>
                </div>

                <div class="mb-4">
                    <label for="reason" class="form-label small fw-semibold">
                        Reason / Notes <span x-show="op === 'adjustment' || op === 'wastage'" class="text-danger">* (required)</span>
                    </label>
                    <textarea id="reason" name="reason" rows="2" class="form-control" placeholder="e.g. Supplier delivery note #123, issued for production trial, stock count variance">{{ old('reason') }}</textarea>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-ms-primary">Post Movement</button>
                    <a href="{{ url()->previous() }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection
