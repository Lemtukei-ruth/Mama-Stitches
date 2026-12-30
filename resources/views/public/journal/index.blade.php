@extends('layouts.public')

@section('title', 'Journal — Mama Stitches')

@section('content')
    {{-- Hero Banner --}}
    <section class="ms-hero py-5">
        <div class="container py-3 text-center">
            <div class="ms-hero-card mx-auto" style="max-width: 680px;">
                <h1 class="h2 fw-semibold mb-2">Journal</h1>
                <p class="small opacity-90 mb-0">
                    Stories, craft reflections, artisan training updates, and milestones from Mama Stitches communities.
                </p>
            </div>
        </div>
    </section>

    {{-- Published Journal Stories --}}
    <section class="py-5">
        <div class="container">
            @if ($posts->isEmpty())
                <div class="card border shadow-sm mx-auto text-center" style="max-width: 640px;">
                    <div class="card-body p-5 small">
                        <h2 class="h5 fw-bold mb-2">Stories Coming Soon</h2>
                        <p class="mb-3">Published journal articles and impact stories from our MSEMS editorial team will appear here.</p>
                        <a href="{{ route('public.about-us') }}" class="btn btn-ms-terracotta btn-sm px-4 text-uppercase fw-semibold">Read Our Story &raquo;</a>
                    </div>
                </div>
            @else
                <div class="row g-4">
                    @foreach ($posts as $post)
                        <div class="col-md-6 col-lg-4">
                            <div class="card h-100 border border-ms-terracotta shadow-sm">
                                <div class="card-body p-4 d-flex flex-column">
                                    <div class="small fw-semibold text-ms-terracotta mb-1">{{ $post->published_at?->format('d M Y') }}</div>
                                    <h2 class="h5 fw-bold mb-2">{{ $post->title }}</h2>
                                    <p class="small flex-grow-1">{{ $post->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($post->body), 140) }}</p>
                                    <a href="{{ route('public.journal.show', $post->slug) }}" class="small fw-semibold text-ms-terracotta text-decoration-none">Read story &raquo;</a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="mt-4">{{ $posts->links() }}</div>
            @endif
        </div>
    </section>
@endsection
