@extends('layouts.public')

@section('title', ($page->meta_title ?: $page->title) . ' — Mama Stitches')
@if ($page->meta_description)
    @section('meta_description', $page->meta_description)
@endif

@section('content')
    <section class="py-5">
        <div class="container" style="max-width: 820px;">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4 p-md-5">
                    <h1 class="h2 fw-semibold mb-4">{{ $page->title }}</h1>
                    <div class="text-secondary" style="white-space: pre-line;">{{ $page->body }}</div>
                </div>
            </div>
        </div>
    </section>
@endsection
