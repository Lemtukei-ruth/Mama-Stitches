@extends('layouts.public')

@section('title', 'Products — Mama Stitches')

@section('content')
    {{-- Hero Banner (matching Screenshot 3) --}}
    <section class="ms-hero py-5">
        <div class="container py-3 text-center">
            <div class="ms-hero-card mx-auto" style="max-width: 680px;">
                <h1 class="h2 fw-semibold mb-2">Products</h1>
                <p class="small opacity-90 mb-3">Get our pieces.. Crafted with love</p>
                <a href="{{ route('public.about-us') }}" class="btn btn-ms-terracotta btn-sm px-4 text-uppercase fw-semibold">Our Story &raquo;</a>
            </div>
        </div>
    </section>

    <section class="py-5">
        <div class="container">
            <h2 class="h4 fw-bold text-center mb-4">Products</h2>

            <div class="row g-4">
                {{-- Left Sidebar: Breadcrumb, Search Product & Categories (matching Screenshot 3) --}}
                <aside class="col-lg-3">
                    <nav aria-label="breadcrumb" class="small mb-3">
                        <a href="{{ route('public.home') }}" class="text-ms-terracotta text-decoration-none"><i class="bi bi-house-door me-1"></i>Home</a>
                        <span class="text-muted mx-1">&raquo;</span>
                        <span class="text-secondary">Products</span>
                    </nav>

                    <form method="GET" action="{{ route('public.shop.index') }}" class="mb-4">
                        <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm rounded-pill px-3 mb-2" placeholder="Search Product">
                        @if ($activeCategory)
                            <input type="hidden" name="category" value="{{ $activeCategory }}">
                        @endif
                    </form>

                    @if ($categories->isNotEmpty())
                        <div class="small fw-bold mb-2">Categories</div>
                        <div class="list-group list-group-flush small">
                            <a href="{{ route('public.shop.index') }}" class="list-group-item list-group-item-action px-0 {{ ! $activeCategory ? 'fw-semibold text-ms-terracotta' : '' }}">All Categories</a>
                            @foreach ($categories as $category)
                                <a href="{{ route('public.shop.index', ['category' => $category->slug]) }}" class="list-group-item list-group-item-action px-0 {{ $activeCategory === $category->slug ? 'fw-semibold text-ms-terracotta' : '' }}">
                                    {{ $category->name }}
                                </a>
                            @endforeach
                        </div>
                    @endif
                </aside>

                {{-- Right 3-Column Product Grid (matching Screenshot 3) --}}
                <div class="col-lg-9">
                    @if ($products->isEmpty())
                        <div class="card border shadow-sm">
                            <div class="card-body p-4 text-center text-secondary small">
                                No products are currently available in this collection.
                            </div>
                        </div>
                    @else
                        <div class="row g-4">
                            @foreach ($products as $product)
                                @php($firstVariant = $product->variants->where('is_active', true)->first())
                                <div class="col-sm-6 col-md-4">
                                    <div class="card h-100 border shadow-sm position-relative">
                                        @if ($firstVariant?->compare_at_price && (float) $firstVariant->compare_at_price > (float) $firstVariant->price)
                                            <span class="badge text-bg-danger position-absolute top-0 start-0 m-2">Sale!</span>
                                        @endif
                                        <img src="{{ asset($product->featured_image_path ?: 'images/cat-bead-bags.jpg') }}" alt="{{ $product->name }}" class="w-100 object-fit-cover" style="height: 210px;">
                                        <div class="card-body text-center d-flex flex-column p-3">
                                            <h3 class="h6 fw-semibold mb-1">{{ $product->name }}</h3>
                                            <div class="small mb-3">
                                                @if ($firstVariant?->compare_at_price && (float) $firstVariant->compare_at_price > (float) $firstVariant->price)
                                                    <span class="text-muted text-decoration-line-through me-1">KSh {{ number_format((float) $firstVariant->compare_at_price, 2) }}</span>
                                                @endif
                                                <span class="fw-bold">KSh {{ number_format((float) $product->base_price, 2) }}</span>
                                            </div>
                                            <a href="{{ route('public.shop.show', $product->slug) }}" class="btn btn-ms-dark btn-sm mt-auto text-uppercase">
                                                <i class="bi bi-cart me-1"></i>Add to Cart
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection
