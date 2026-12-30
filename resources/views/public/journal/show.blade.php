@extends('layouts.public')

@section('title', $post->title . ' — Mama Stitches')

@section('content')
    <article class="py-5">
        <div class="container" style="max-width: 780px;">
            <a href="{{ route('public.journal.index') }}" class="small text-secondary text-decoration-none">&larr; Back to Journal</a>
            <div class="card border-0 shadow-sm mt-3">
                <div class="card-body p-4 p-md-5">
                    <div class="small text-muted mb-2">{{ $post->published_at?->format('d M Y') }}</div>
                    <h1 class="h2 fw-semibold mb-4">{{ $post->title }}</h1>
                    <div class="text-secondary" style="white-space: pre-line;">{{ $post->body }}</div>
                </div>
            </div>
        </div>
    </article>
@endsection
