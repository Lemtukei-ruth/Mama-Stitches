<div class="row g-3 mb-3">
    <div class="col-md-4">
        <label for="code" class="form-label small fw-semibold">Item Code *</label>
        <input type="text" id="code" name="code" value="{{ old('code', $item?->code) }}" class="form-control" placeholder="e.g. MAT-BEAD-RED" required>
    </div>
    <div class="col-md-8">
        <label for="name" class="form-label small fw-semibold">Name *</label>
        <input type="text" id="name" name="name" value="{{ old('name', $item?->name) }}" class="form-control" required>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <label for="item_type" class="form-label small fw-semibold">Item Type *</label>
        <select id="item_type" name="item_type" class="form-select" required>
            @foreach ($itemTypes as $type)
                <option value="{{ $type->value }}" @selected(old('item_type', $item?->item_type?->value ?? 'material') === $type->value)>{{ $type->label() }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4">
        <label for="unit" class="form-label small fw-semibold">Unit of Measure *</label>
        <input type="text" id="unit" name="unit" value="{{ old('unit', $item?->unit) }}" class="form-control" placeholder="pcs, g, kg, m, roll" required>
    </div>
    <div class="col-md-4">
        <label for="minimum_level" class="form-label small fw-semibold">Minimum Stock Level *</label>
        <input type="number" step="0.001" min="0" id="minimum_level" name="minimum_level" value="{{ old('minimum_level', $item ? (float) $item->minimum_level : 0) }}" class="form-control" required>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <label for="standard_cost" class="form-label small fw-semibold">Standard Unit Cost</label>
        <input type="number" step="0.01" min="0" id="standard_cost" name="standard_cost" value="{{ old('standard_cost', $item?->standard_cost) }}" class="form-control">
        <div class="form-text">Used for stock valuation estimates.</div>
    </div>
    <div class="col-md-4">
        <label for="currency" class="form-label small fw-semibold">Currency *</label>
        <select id="currency" name="currency" class="form-select" required>
            @foreach ($currencies as $code => $label)
                <option value="{{ $code }}" @selected(old('currency', $item?->currency ?? config('msems.default_currency', 'KES')) === $code)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4 d-flex align-items-end">
        <div class="form-check mb-2">
            <input type="hidden" name="is_active" value="0">
            <input class="form-check-input" type="checkbox" value="1" id="is_active" name="is_active" @checked(old('is_active', $item ? ($item->is_active ? '1' : '0') : '1') == '1')>
            <label class="form-check-label small" for="is_active">Item is active</label>
        </div>
    </div>
</div>

<div class="mb-3">
    <label for="description" class="form-label small fw-semibold">Description</label>
    <textarea id="description" name="description" rows="2" class="form-control">{{ old('description', $item?->description) }}</textarea>
</div>
