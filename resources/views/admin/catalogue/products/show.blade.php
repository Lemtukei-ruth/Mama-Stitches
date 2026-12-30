@extends('layouts.admin')

@section('title', $product->name)
@section('heading', $product->name)

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="d-flex align-items-center gap-2">
            <span class="badge {{ $product->status->badgeClass() }}">{{ $product->status->label() }}</span>
            <span class="small text-muted">{{ $product->category?->name ?? 'Uncategorised' }}</span>
        </div>
        <div class="d-flex gap-2">
            @if (auth()->user()->hasPermission('catalogue.publish'))
                @if ($product->status->value === 'published')
                    <form method="POST" action="{{ route('admin.catalogue.products.unpublish', $product) }}">
                        @csrf
                        <button type="submit" class="btn btn-outline-warning btn-sm">Unpublish</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('admin.catalogue.products.publish', $product) }}">
                        @csrf
                        <button type="submit" class="btn btn-ms-primary btn-sm">Publish to Shop</button>
                    </form>
                @endif
            @endif
            @if (auth()->user()->hasPermission('catalogue.manage'))
                <a href="{{ route('admin.catalogue.products.edit', $product) }}" class="btn btn-outline-secondary btn-sm">Edit</a>
            @endif
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h2 class="h6 mb-0 fw-semibold">Variants &amp; Stock Links</h2>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>SKU</th>
                        <th>Variant</th>
                        <th>Linked Finished Stock Item</th>
                        <th class="text-end">Price</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($product->variants as $variant)
                        <tr>
                            <td><code>{{ $variant->sku }}</code></td>
                            <td>{{ $variant->variant_name ?? 'Standard' }}</td>
                            <td class="text-muted">{{ $variant->stockItem ? $variant->stockItem->code.' — '.$variant->stockItem->name : 'Not linked' }}</td>
                            <td class="text-end">{{ $variant->currency }} {{ number_format((float) $variant->price, 2) }}</td>
                            <td><span class="badge text-bg-{{ $variant->is_active ? 'success' : 'secondary' }}">{{ $variant->is_active ? 'Active' : 'Inactive' }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-3">No variants added yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if (auth()->user()->hasPermission('catalogue.manage'))
            <div class="card-footer bg-white">
                <form method="POST" action="{{ route('admin.catalogue.products.variants.store', $product) }}" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-md-2">
                        <label class="form-label small text-muted mb-1">SKU *</label>
                        <input type="text" name="sku" class="form-control form-control-sm" placeholder="e.g. BAG-ALM-01" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small text-muted mb-1">Variant Name</label>
                        <input type="text" name="variant_name" class="form-control form-control-sm" placeholder="e.g. Pearl White">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Finished Stock Item</label>
                        <select name="stock_item_id" class="form-select form-select-sm">
                            <option value="">Optional stock link...</option>
                            @foreach ($finishedStockItems as $si)
                                <option value="{{ $si->id }}">{{ $si->code }} — {{ $si->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small text-muted mb-1">Price *</label>
                        <input type="number" step="0.01" min="0" name="price" value="{{ $product->base_price }}" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-1">
                        <label class="form-label small text-muted mb-1">Curr.</label>
                        <select name="currency" class="form-select form-select-sm" required>
                            @foreach ($currencies as $code => $label)
                                <option value="{{ $code }}" @selected($code === $product->currency)>{{ $code }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 d-grid">
                        <button type="submit" class="btn btn-ms-primary btn-sm">Add Variant</button>
                    </div>
                </form>
            </div>
        @endif
    </div>
@endsection
