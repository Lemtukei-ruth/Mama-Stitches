@extends('layouts.public')

@section('title', 'Partnerships — Mama Stitches')

@section('content')
    <section class="bg-ms-charcoal py-5">
        <div class="container py-3">
            <h1 class="h2 fw-semibold mb-2">Partner With Mama Stitches</h1>
            <p class="opacity-75 mb-0" style="max-width: 680px;">
                Collaborate with us to expand artisan training, sponsor starter kits, fund community cohorts or open new retail markets.
            </p>
        </div>
    </section>

    <section class="py-5">
        <div class="container">
            <div class="row g-4 mb-4">
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm h-100"><div class="card-body p-4">
                        <h2 class="h6 fw-semibold">Sponsor Artisan Training</h2>
                        <p class="small text-secondary mb-0">Fund hands-on beadwork, crochet and quality finishing cohorts in pastoralist communities.</p>
                    </div></div>
                </div>
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm h-100"><div class="card-body p-4">
                        <h2 class="h6 fw-semibold">Retail &amp; Wholesale Buyers</h2>
                        <p class="small text-secondary mb-0">Stock authentic, quality-inspected Mama Stitches pieces in your boutique or online store.</p>
                    </div></div>
                </div>
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm h-100"><div class="card-body p-4">
                        <h2 class="h6 fw-semibold">Grants &amp; Institutional Funding</h2>
                        <p class="small text-secondary mb-0">Partner on restricted, transparently tracked community livelihood and education projects.</p>
                    </div></div>
                </div>
            </div>
            <a href="{{ route('public.contact') }}" class="btn btn-ms-terracotta px-4">Discuss a Partnership</a>
        </div>
    </section>
@endsection
