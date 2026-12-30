@extends('layouts.public')

@section('title', $businessName . ' — Where Every Stitch Tells a Story')

@section('content')
    {{-- Hero Section (matching Screenshot 1) --}}
    <section class="ms-hero py-5">
        <div class="container py-4 pb-5">
            <div class="col-lg-6 ms-hero-card">
                <h1 class="h2 fw-semibold mb-3">Mama Stitches — Where Every Stitch Tells a Story</h1>
                <p class="small mb-4 opacity-90">
                    At Mama Stitches, we believe creativity is power. Through beautifully handcrafted designs inspired by our African heritage, we transform fabric into confidence, sustainability, and economic freedom. Whether you're here to learn, create, or be inspired, you're part of a community that celebrates skill, strength, and soulful creation.
                </p>
                <a href="{{ route('public.about-us') }}" class="btn btn-ms-terracotta btn-sm px-4 text-uppercase fw-semibold">Our Story &raquo;</a>
            </div>
        </div>
    </section>

    {{-- Overlapping Product Categories Strip (matching Screenshot 1) --}}
    <section class="container" style="margin-top: -2.25rem; position: relative; z-index: 2;">
        <div class="card border-0 shadow-sm overflow-hidden" style="background-color: #d8c2b4;">
            <div class="text-center py-2 fw-bold text-dark">Product Categories</div>
            <div class="row g-2 p-3 pt-1">
                @php
                    $categoryImages = [
                        'crochet-bead-bags' => 'images/cat-bead-bags.jpg',
                        'crochet-bikini-sets' => 'images/cat-crochet-apparel.jpg',
                        'crochet-accessories' => 'images/cat-accessories.jpg',
                        'crochet-decor' => 'images/cat-decor.jpg',
                    ];
                @endphp
                @foreach ($categories as $cat)
                    @php($catImg = $categoryImages[$cat->slug] ?? 'images/cat-bead-bags.jpg')
                    <div class="col-6 col-md-3">
                        <a href="{{ route('public.shop.index', ['category' => $cat->slug]) }}" class="card h-100 border-0 text-decoration-none overflow-hidden shadow-sm">
                            <img src="{{ asset($catImg) }}" alt="{{ $cat->name }}" class="w-100 object-fit-cover" style="height: 120px;">
                            <div class="text-center py-2 small fw-semibold text-white" style="background-color: #6b4e3d;">
                                {{ $cat->name }}
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Products Grid (matching Screenshot 1) --}}
    <section class="py-5">
        <div class="container">
            <h2 class="h4 fw-bold text-center mb-4">Products</h2>
            @if ($featuredProducts->isEmpty())
                <div class="text-center text-secondary small py-3">
                    Published handcrafted products will appear here.
                    <a href="{{ route('public.shop.index') }}" class="text-ms-terracotta fw-semibold">Browse Shop &raquo;</a>
                </div>
            @else
                <div class="row g-4">
                    @foreach ($featuredProducts as $product)
                        @php($firstVariant = $product->variants->where('is_active', true)->first())
                        <div class="col-6 col-lg-3">
                            <div class="card h-100 border shadow-sm position-relative">
                                @if ($firstVariant?->compare_at_price && (float) $firstVariant->compare_at_price > (float) $firstVariant->price)
                                    <span class="badge text-bg-danger position-absolute top-0 start-0 m-2">Sale!</span>
                                @endif
                                <img src="{{ asset($product->featured_image_path ?: 'images/cat-bead-bags.jpg') }}" alt="{{ $product->name }}" class="w-100 object-fit-cover" style="height: 190px;">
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
    </section>

    {{-- Join Our Community & Dedicated Donation Hub (#donate) --}}
    <section id="donate" class="bg-ms-wave py-5">
        <div class="container">
            <div class="text-center mb-4">
                <span class="badge bg-ms-terracotta text-uppercase mb-2">Support Our Artisans</span>
                <h2 class="h4 fw-bold mb-1">Join Our Community - Stitch Hope Into Someone's Story</h2>
            </div>

            <div class="row g-4 align-items-center">
                <div class="col-lg-6 small">
                    <p>Behind every Mama Stitches piece is more than fabric and thread—there is a woman daring to dream again.</p>
                    <p>There is a young mother learning a skill so she can provide for her child. A girl discovering that her hands can create beauty and income. A woman choosing independence over limitation.</p>
                    <p>When you donate, you place scissors into steady hands, turn fabric into confidence, transform potential into skill and income, and turn survival into dignity.</p>

                    <div class="row g-2 my-3">
                        <div class="col-6">
                            <div class="bg-white border border-ms-terracotta rounded-2 p-3 h-100">
                                <div class="fw-bold text-ms-terracotta mb-1"><i class="bi bi-scissors me-1"></i>Starter Kits &amp; Tools</div>
                                <div>Placing beads, yarn, hooks, and essential tools into steady hands ready to begin.</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="bg-white border border-ms-terracotta rounded-2 p-3 h-100">
                                <div class="fw-bold text-ms-terracotta mb-1"><i class="bi bi-stars me-1"></i>Skills &amp; Mentorship</div>
                                <div>Supporting hands-on beadwork, crochet, and quality finishing cohorts in rural communities.</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="bg-white border border-ms-terracotta rounded-2 p-3 h-100">
                                <div class="fw-bold text-ms-terracotta mb-1"><i class="bi bi-bag-heart me-1"></i>Fair Supplier Pathways</div>
                                <div>Turning traditional artistry into dignified, independent income and global market access.</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="bg-white border border-ms-terracotta rounded-2 p-3 h-100">
                                <div class="fw-bold text-ms-terracotta mb-1"><i class="bi bi-mortarboard me-1"></i>Education for Hope</div>
                                <div>Helping keep children from banditry-affected pastoralist regions safely in school.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6 d-flex justify-content-lg-end">
                    <div class="w-100" style="max-width: 460px;">
                        @include('public.partials.donation-widget')
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- How You Can Help (matching Screenshot 1 charcoal 3-card strip) --}}
    <section class="py-4">
        <div class="container">
            <div class="bg-ms-charcoal rounded-1 p-4 p-md-5 text-center">
                <h2 class="h5 fw-bold mb-4">How You Can Help</h2>
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <div class="border border-ms-terracotta rounded-1 p-4 h-100">
                            <div class="ms-icon-circle mb-3"><i class="bi bi-heart-fill"></i></div>
                            <h3 class="h6 fw-semibold">One-Time Donation</h3>
                            <p class="small opacity-75 mb-0">Make a single contribution to support our current programs.</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="border border-ms-terracotta rounded-1 p-4 h-100">
                            <div class="ms-icon-circle mb-3"><i class="bi bi-box2-heart-fill"></i></div>
                            <h3 class="h6 fw-semibold">Sponsor A Starter-Kit</h3>
                            <p class="small opacity-75 mb-0">Help equip a woman with essential sewing tools to begin her journey.</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="border border-ms-terracotta rounded-1 p-4 h-100">
                            <div class="ms-icon-circle mb-3"><i class="bi bi-people-fill"></i></div>
                            <h3 class="h6 fw-semibold">Monthly Community Supporter</h3>
                            <p class="small opacity-75 mb-0">Become a recurring donor and help us create long-term impact.</p>
                        </div>
                    </div>
                </div>
                <a href="{{ route('public.contact') }}" class="text-white small fw-semibold text-uppercase text-decoration-none">Join Community</a>
            </div>
        </div>
    </section>

    {{-- Our Impact: From Tradition to Transformation (matching Screenshot 1) --}}
    <section class="py-5">
        <div class="container">
            <h2 class="h4 fw-bold text-center mb-4">Our Impact: From Tradition to Transformation</h2>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="card h-100 border border-ms-terracotta shadow-sm p-3">
                        <div class="mb-2"><span class="ms-icon-circle"><i class="bi bi-person-hearts"></i></span></div>
                        <h3 class="h6 fw-bold">Women Empowerment</h3>
                        <p class="small text-secondary mb-2">For generations, many women in pastoralist communities have been held back from realizing their full potential. Their dreams were often limited by early marriage, lack of education, and economic dependence.</p>
                        <p class="small text-secondary mb-0">Mama Stitches is rewriting that story by turning their craft into income—building confidence and the freedom to provide for their families with dignity.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card h-100 border border-ms-terracotta shadow-sm p-3">
                        <div class="mb-2"><span class="ms-icon-circle"><i class="bi bi-coin"></i></span></div>
                        <h3 class="h6 fw-bold">Financial Literacy</h3>
                        <p class="small text-secondary mb-2">Earning income is powerful, but without guidance it can slip through women's hands, leaving families vulnerable when crises hit.</p>
                        <p class="small text-secondary mb-0">We equip women with skills to budget, save, and plan—turning today's earnings into long-term household stability and generational change.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card h-100 border border-ms-terracotta shadow-sm p-3">
                        <div class="mb-2"><span class="ms-icon-circle"><i class="bi bi-mortarboard-fill"></i></span></div>
                        <h3 class="h6 fw-bold">Supporting Children Affected by Banditry</h3>
                        <p class="small text-secondary mb-2">In regions where insecurity and banditry disrupt daily life, children often lose more than safety—they lose their chance at education.</p>
                        <p class="small text-secondary mb-0">Through every purchase and donation, we help keep children in school, providing fees and supplies so their future is shaped by learning, not fear.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
