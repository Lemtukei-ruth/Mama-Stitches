@extends('layouts.admin')

@section('title', 'CMS Pages')
@section('heading', 'Website Pages (CMS)')

@section('content')
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Title / URL</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($pages as $page)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $page->title }}</div>
                                        <div class="text-muted"><code>/pages/{{ $page->slug }}</code></div>
                                    </td>
                                    <td><span class="badge {{ $page->status->badgeClass() }}">{{ $page->status->label() }}</span></td>
                                    <td class="text-end">
                                        @if (auth()->user()->hasPermission('cms.publish'))
                                            @if ($page->status->value === 'published')
                                                <form method="POST" action="{{ route('admin.cms.pages.unpublish', $page) }}" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-outline-warning btn-sm">Unpublish</button>
                                                </form>
                                            @else
                                                <form method="POST" action="{{ route('admin.cms.pages.publish', $page) }}" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-ms-primary btn-sm">Publish</button>
                                                </form>
                                            @endif
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted py-4">No custom CMS pages yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3"><h2 class="h6 mb-0 fw-semibold">Create Page (Draft)</h2></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.cms.pages.store') }}">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Title *</label>
                            <input type="text" name="title" class="form-control form-control-sm" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Slug (optional)</label>
                            <input type="text" name="slug" class="form-control form-control-sm" placeholder="auto-generated-from-title">
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Body *</label>
                            <textarea name="body" rows="4" class="form-control form-control-sm" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Meta Description</label>
                            <input type="text" name="meta_description" class="form-control form-control-sm">
                        </div>
                        <button type="submit" class="btn btn-ms-primary btn-sm">Save Draft</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
