@extends('layouts.public')

@section('title', $pageTitle . ' — Mama Stitches')

@section('content')
    <section class="py-5">
        <div class="container">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4 p-md-5">
                    <span class="badge text-bg-light border mb-2">Public Page Baseline</span>
                    <h1 class="h2 fw-semibold mb-3">{{ $pageTitle }}</h1>
                    <p class="text-secondary mb-4">{{ $pageSummary }}</p>
                    <a href="{{ route('public.home') }}" class="btn btn-outline-secondary btn-sm">Back to Home</a>
                </div>
            </div>
        </div>
    </section>
@endsection
