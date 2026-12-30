@extends('layouts.public')

@section('title', 'Our Artisans — Mama Stitches')

@section('content')
    <section class="py-5 bg-white border-bottom">
        <div class="container">
            <span class="badge text-bg-light border text-uppercase mb-2">Community &amp; Craft</span>
            <h1 class="h2 fw-semibold mb-2">Our Artisans</h1>
            <p class="text-secondary mb-0" style="max-width: 680px;">
                Meet the women behind Mama Stitches. Only consented, approved public stories are featured here.
            </p>
        </div>
    </section>

    <section class="py-5">
        <div class="container">
            @if ($artisans->isEmpty())
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4 text-center text-secondary">
                        Public artisan stories will appear here once consented and approved.
                    </div>
                </div>
            @else
                <div class="row g-4">
                    @foreach ($artisans as $artisan)
                        <div class="col-md-6 col-lg-4">
                            <div class="card h-100 border-0 shadow-sm">
                                <div class="card-body p-4">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <h2 class="h5 fw-semibold mb-0">{{ $artisan->public_display_name }}</h2>
                                        @if ($artisan->community)
                                            <span class="badge text-bg-light border">{{ $artisan->community }}</span>
                                        @endif
                                    </div>
                                    @if ($artisan->public_bio)
                                        <p class="text-secondary small mb-3">{{ $artisan->public_bio }}</p>
                                    @endif
                                    <div class="d-flex flex-wrap gap-1">
                                        @foreach ($artisan->skills as $skill)
                                            <span class="badge text-bg-secondary fw-normal">{{ $skill->name }}</span>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endsection
