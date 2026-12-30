@extends('layouts.public')

@section('title', $product->name . ' — Mama Stitches')

@section('content')
    @php($activeVariants = $product->variants->where('is_active', true)->values())
    @php($primaryVariant = $activeVariants->first())

    <section class="py-5">
        <div class="container" style="max-width: 1020px;">
            {{-- Breadcrumb (matching Screenshot 6) --}}
            <nav aria-label="breadcrumb" class="small text-muted mb-4">
                <a href="{{ route('public.home') }}" class="text-secondary text-decoration-none">Home</a>
                <span class="mx-1">/</span>
                <a href="{{ route('public.shop.index', $product->category ? ['category' => $product->category->slug] : []) }}" class="text-secondary text-decoration-none">
                    {{ $product->category?->name ?? 'Products' }}
                </a>
                <span class="mx-1">/</span>
                <span>{{ $product->name }}</span>
            </nav>

            {{-- 2-Column Product Detail (matching Screenshot 6) --}}
            <div class="row g-5 mb-5">
                <div class="col-md-6">
                    <div class="card border shadow-sm position-relative overflow-hidden">
                        @if ($primaryVariant?->compare_at_price && (float) $primaryVariant->compare_at_price > (float) $primaryVariant->price)
                            <span class="badge bg-ms-terracotta rounded-pill position-absolute top-0 start-0 m-3 px-3 py-2">Sale!</span>
                        @endif
                        <img src="{{ asset($product->featured_image_path ?: 'images/cat-bead-bags.jpg') }}" alt="{{ $product->name }}" class="w-100 object-fit-cover" style="height: 380px;">
                    </div>
                </div>

                <div class="col-md-6">
                    <h1 class="h2 fw-semibold mb-2">{{ $product->name }}</h1>
                    <div class="fs-5 mb-3">
                        @if ($primaryVariant?->compare_at_price && (float) $primaryVariant->compare_at_price > (float) $primaryVariant->price)
                            <span class="text-muted text-decoration-line-through me-2">KSh {{ number_format((float) $primaryVariant->compare_at_price, 2) }}</span>
                        @endif
                        <span class="fw-bold text-ms-terracotta">KSh {{ number_format((float) $product->base_price, 2) }}</span>
                    </div>

                    @if ($activeVariants->count() > 1)
                        <ul class="small text-secondary mb-3">
                            @foreach ($activeVariants as $variant)
                                <li>{{ $variant->variant_name ?? 'Standard' }} — <code>{{ $variant->sku }}</code> (KSh {{ number_format((float) $variant->price, 2) }})</li>
                            @endforeach
                        </ul>
                    @else
                        <ul class="small text-secondary mb-3">
                            <li>Handcrafted to Mama Stitches quality standards</li>
                        </ul>
                    @endif

                    <div class="d-flex align-items-center gap-2 mb-4">
                        <input type="number" min="1" value="1" class="form-control form-control-sm text-center" style="width: 72px;" aria-label="Quantity">
                        <a href="{{ route('public.contact') }}" class="btn btn-ms-terracotta btn-sm px-4">Add to cart / Enquire</a>
                    </div>

                    <div class="small text-muted border-top pt-3">
                        @if ($primaryVariant)
                            <span class="me-3">SKU: <strong class="text-dark">{{ $primaryVariant->sku }}</strong></span>
                        @endif
                        <span>Category: <strong class="text-ms-terracotta">{{ $product->category?->name ?? 'Collection' }}</strong></span>
                    </div>
                </div>
            </div>

            {{-- Description & Reviews Tabs (matching Screenshot 6) --}}
            <div class="mb-5" x-data="{ tab: 'description' }">
                <ul class="nav nav-tabs small fw-semibold">
                    <li class="nav-item">
                        <button type="button" class="nav-link" :class="tab === 'description' ? 'active text-ms-terracotta' : 'text-secondary'" @click="tab = 'description'">Description</button>
                    </li>
                    <li class="nav-item">
                        <button type="button" class="nav-link" :class="tab === 'reviews' ? 'active text-ms-terracotta' : 'text-secondary'" @click="tab = 'reviews'">Reviews (0)</button>
                    </li>
                </ul>
                <div class="border border-top-0 bg-white p-4 small text-secondary">
                    <div x-show="tab === 'description'">
                        <h2 class="h5 fw-semibold text-dark mb-2">Description</h2>
                        <div style="white-space: pre-line;">{{ $product->description ?: 'Handcrafted by Mama Stitches artisans using quality materials.' }}</div>
                    </div>
                    <div x-show="tab === 'reviews'" x-cloak>
                        <p class="mb-0">No customer reviews yet.</p>
                    </div>
                </div>
            </div>

            {{-- Related Products (matching Screenshot 6) --}}
            @if ($relatedProducts->isNotEmpty())
                <div>
                    <h2 class="h4 fw-semibold mb-4">Related products</h2>
                    <div class="row g-4">
                        @foreach ($relatedProducts as $related)
                            <div class="col-6 col-md-3">
                                <div class="card h-100 border shadow-sm">
                                    <img src="{{ asset($related->featured_image_path ?: 'images/cat-bead-bags.jpg') }}" alt="{{ $related->name }}" class="w-100 object-fit-cover" style="height: 160px;">
                                    <div class="card-body p-3 d-flex flex-column">
                                        <h3 class="h6 fw-semibold text-ms-terracotta mb-1">{{ $related->name }}</h3>
                                        <div class="small fw-semibold mb-2">KSh {{ number_format((float) $related->base_price, 2) }}</div>
                                        <a href="{{ route('public.shop.show', $related->slug) }}" class="btn btn-outline-secondary btn-sm mt-auto">Add to cart</a>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </section>
@endsection
