@extends('layouts.admin')

@section('title', 'Partners')
@section('heading', 'Partner Organisations')

@section('content')
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Partner</th>
                                <th>Category</th>
                                <th>Location</th>
                                <th>Contacts</th>
                                <th>Opportunities</th>
                                <th class="text-end"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($partners as $partner)
                                <tr>
                                    <td class="fw-semibold">{{ $partner->name }}</td>
                                    <td class="text-muted">{{ $partner->category->label() }}</td>
                                    <td class="text-muted">{{ $partner->location ?? '—' }}</td>
                                    <td>{{ $partner->contacts_count }}</td>
                                    <td>{{ $partner->opportunities_count }}</td>
                                    <td class="text-end"><a href="{{ route('admin.partnerships.partners.show', $partner) }}" class="btn btn-outline-secondary btn-sm">Open</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-4">No partner organisations added yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($partners->hasPages())
                    <div class="card-footer bg-white">{{ $partners->links() }}</div>
                @endif
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3"><h2 class="h6 mb-0 fw-semibold">Add Partner</h2></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.partnerships.partners.store') }}">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Organisation Name *</label>
                            <input type="text" name="name" class="form-control form-control-sm" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Category *</label>
                            <select name="category" class="form-select form-select-sm" required>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->value }}">{{ $cat->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Location</label>
                            <input type="text" name="location" class="form-control form-control-sm">
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Website</label>
                            <input type="url" name="website" class="form-control form-control-sm" placeholder="https://...">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Focus Areas</label>
                            <textarea name="focus_areas" rows="2" class="form-control form-control-sm"></textarea>
                        </div>
                        <button type="submit" class="btn btn-ms-primary btn-sm">Add Partner</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
