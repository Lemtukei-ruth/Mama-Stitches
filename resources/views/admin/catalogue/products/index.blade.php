@extends('layouts.admin')

@section('title', 'Products')
@section('heading', 'Product Catalogue')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <p class="text-secondary small mb-0">Manage Mama Stitches products, variants, SKUs and public shop visibility.</p>
        @if (auth()->user()->hasPermission('catalogue.manage'))
            <a href="{{ route('admin.catalogue.products.create') }}" class="btn btn-ms-primary btn-sm">
                <i class="bi bi-plus-lg me-1"></i>New Product
            </a>
        @endif
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Product</th>
                        <th>Category</th>
                        <th class="text-end">Base Price</th>
                        <th>Variants</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $product)
                        <tr>
                            <td class="fw-semibold">
                                <a href="{{ route('admin.catalogue.products.show', $product) }}" class="text-decoration-none">{{ $product->name }}</a>
                                <div class="text-muted"><code>/{{ $product->slug }}</code></div>
                            </td>
                            <td class="text-muted">{{ $product->category?->name ?? '—' }}</td>
                            <td class="text-end">{{ $product->currency }} {{ number_format((float) $product->base_price, 2) }}</td>
                            <td>{{ $product->variants->count() }}</td>
                            <td><span class="badge {{ $product->status->badgeClass() }}">{{ $product->status->label() }}</span></td>
                            <td class="text-end">
                                <a href="{{ route('admin.catalogue.products.show', $product) }}" class="btn btn-outline-secondary btn-sm">Manage</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No products added yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($products->hasPages())
            <div class="card-footer bg-white">{{ $products->links() }}</div>
        @endif
    </div>
@endsection
