@extends('layouts.admin')

@section('title', 'Journal Stories')
@section('heading', 'Journal & Impact Stories')

@section('content')
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Story</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($posts as $post)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $post->title }}</div>
                                        <div class="text-muted"><code>/journal/{{ $post->slug }}</code></div>
                                    </td>
                                    <td><span class="badge {{ $post->status->badgeClass() }}">{{ $post->status->label() }}</span></td>
                                    <td class="text-end">
                                        @if (auth()->user()->hasPermission('cms.publish'))
                                            @if ($post->status->value === 'published')
                                                <form method="POST" action="{{ route('admin.cms.posts.unpublish', $post) }}" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-outline-warning btn-sm">Unpublish</button>
                                                </form>
                                            @else
                                                <form method="POST" action="{{ route('admin.cms.posts.publish', $post) }}" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-ms-primary btn-sm">Publish</button>
                                                </form>
                                            @endif
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted py-4">No journal stories written yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3"><h2 class="h6 mb-0 fw-semibold">Write Story (Draft)</h2></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.cms.posts.store') }}">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Title *</label>
                            <input type="text" name="title" class="form-control form-control-sm" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Excerpt</label>
                            <input type="text" name="excerpt" class="form-control form-control-sm">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Story Content *</label>
                            <textarea name="body" rows="4" class="form-control form-control-sm" required></textarea>
                        </div>
                        <button type="submit" class="btn btn-ms-primary btn-sm">Save Draft</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
