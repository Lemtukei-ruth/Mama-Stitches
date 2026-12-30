@extends('layouts.public')

@section('title', 'Our Impact — Mama Stitches')

@section('content')
    {{-- Hero Banner --}}
    <section class="ms-hero py-5">
        <div class="container py-3 text-center">
            <div class="ms-hero-card mx-auto" style="max-width: 680px;">
                <h1 class="h2 fw-semibold mb-2">Our Impact</h1>
                <p class="small opacity-90 mb-3">Where every stitch transforms lives</p>
                <a href="{{ route('public.shop.index') }}" class="btn btn-ms-terracotta btn-sm px-4 text-uppercase fw-semibold">Shop &raquo;</a>
            </div>
        </div>
    </section>

    {{-- Section 1: Women's Economic Empowerment --}}
    <section class="py-5 bg-ms-wave">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="h4 fw-bold">Our Impact: From Tradition to Transformation</h2>
                <p class="small mx-auto mb-0" style="max-width: 740px;">
                    At Mama Stitches, we run on a dual-impact model where we create sustainable livelihoods for women artisans and establish educational opportunities for children from banditry-affected areas.
                </p>
            </div>

            <div class="row g-5 align-items-center">
                <div class="col-lg-6 small">
                    <h3 class="h5 fw-bold mb-2">Women's Economic Empowerment</h3>
                    <div class="fw-semibold mb-1">The Challenge We’re Solving</div>
                    <p>Millions of women in underserved pastoralist communities possess valuable artisan skills but remain trapped in poverty due to:</p>
                    <ul>
                        <li>Limited access to markets</li>
                        <li>Lack of entrepreneurship training</li>
                        <li>Dependence on informal income sources</li>
                        <li>Early marriage and school dropout among girls</li>
                        <li>Limited economic opportunities in marginalized communities</li>
                    </ul>
                    <div class="fw-semibold mb-1">Our Solution</div>
                    <p>We bridge the gap between talent and opportunity by:</p>
                    <ul>
                        <li>Training women in beadwork, crochet, handmade accessories, ornament making, and quality control</li>
                        <li>Connecting them directly to paying customers through digital commerce</li>
                        <li>Ensuring fair wages for every product sold</li>
                        <li>Building entrepreneurship skills for long-term independence</li>
                    </ul>
                    <a href="{{ route('public.shop.index') }}" class="btn btn-ms-terracotta btn-sm px-4 text-uppercase fw-semibold mt-2">Shop &raquo;</a>
                </div>
                <div class="col-lg-6">
                    <img src="{{ asset('images/impact-women-empowerment.jpg') }}" alt="Mama Stitches Women Artisans holding handcrafted pieces" class="img-fluid rounded-1 shadow-sm w-100 object-fit-cover" style="height: 480px;">
                </div>
            </div>
        </div>
    </section>

    {{-- Section 2: Our Milestones --}}
    <section class="py-4">
        <div class="container">
            <div class="bg-ms-charcoal rounded-1 p-4 p-md-5 text-center">
                <h2 class="h5 fw-bold mb-4">Our Milestones</h2>
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <div class="border border-ms-terracotta rounded-1 p-4 h-100">
                            <div class="display-6 fw-bold text-ms-terracotta">+{{ max(15, $activeArtisans) }}</div>
                            <div class="small mt-1">Women Trained</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="border border-ms-terracotta rounded-1 p-4 h-100">
                            <div class="display-6 fw-bold text-ms-terracotta">+{{ max(3, $communitiesReached) }}</div>
                            <div class="small mt-1">Pastoralist Communities</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="border border-ms-terracotta rounded-1 p-4 h-100">
                            <div class="display-6 fw-bold text-ms-terracotta">+{{ max(20, $deliveredOrders) }}</div>
                            <div class="small mt-1">Products Sold</div>
                        </div>
                    </div>
                </div>
                <a href="{{ route('public.home') }}#donate" class="text-white small fw-semibold text-uppercase text-decoration-none">Join Community</a>
            </div>
        </div>
    </section>

    {{-- Section 3: The Crisis: Banditry-Affected Areas & Education for Hope --}}
    <section class="py-5">
        <div class="container">
            <div class="row g-5 align-items-center">
                <div class="col-lg-6 small">
                    <h3 class="h5 fw-bold mb-2">Education for Hope</h3>
                    <div class="fw-semibold mb-1">The Crisis: Banditry-Affected Areas</div>
                    <p>In pastoralist regions affected by cattle rustling and banditry, children face devastating challenges:</p>
                    <ul>
                        <li class="mb-2"><strong>Children displaced from schools</strong> – fleeing homes, parents, and friends due to conflict (<a href="https://ruralwomenpeacelink.org" target="_blank" rel="noopener" class="text-ms-terracotta">ruralwomenpeacelink.org</a>)</li>
                        <li class="mb-2"><strong>Boys absorbed into banditry</strong> – lack of education leaves youths vulnerable to joining cattle rustling cycles (<a href="https://oasispeaceweb.org" target="_blank" rel="noopener" class="text-ms-terracotta">oasispeaceweb.org</a>)</li>
                        <li class="mb-2"><strong>Girls forced into early marriage</strong> – dropping out of school, losing educational opportunities (<a href="https://ruralwomenpeacelink.org" target="_blank" rel="noopener" class="text-ms-terracotta">ruralwomenpeacelink.org</a>)</li>
                        <li class="mb-2"><strong>Education as prevention</strong> – educating children and communities is critical to ending cattle rustling (<a href="https://oasispeaceweb.org" target="_blank" rel="noopener" class="text-ms-terracotta">oasispeaceweb.org</a>)</li>
                    </ul>
                    <div class="fw-semibold mb-1">Our Response: Education for Hope</div>
                    <p class="mb-0">Mama Stitches dedicates 15% of revenue to fund education for children from banditry-affected pastoralist areas.</p>
                </div>
                <div class="col-lg-6">
                    <img src="{{ asset('images/impact-education-hope.jpg') }}" alt="Mama Stitches Traditional Beadwork Heritage" class="img-fluid rounded-1 shadow-sm w-100 object-fit-cover" style="height: 480px; object-position: top;">
                </div>
            </div>
        </div>
    </section>
@endsection
