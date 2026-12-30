@extends('layouts.admin')

@section('title', 'Craft Skills')
@section('heading', 'Craft Skills Catalogue')

@section('content')
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Skill</th>
                                <th>Description</th>
                                <th>Artisans</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($skills as $skill)
                                <tr>
                                    <td class="fw-semibold">{{ $skill->name }}</td>
                                    <td class="text-muted">{{ $skill->description ?? '—' }}</td>
                                    <td>{{ $skill->artisans_count }}</td>
                                    <td>
                                        <span class="badge text-bg-{{ $skill->is_active ? 'success' : 'secondary' }}">
                                            {{ $skill->is_active ? 'Active' : 'Inactive' }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        @if (auth()->user()->hasPermission('artisans.manage'))
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3">
                        <h2 class="h6 mb-0 fw-semibold">Add Skill</h2>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('admin.skills.store') }}">
                            @csrf
                            <div class="mb-3">
                                <label for="name" class="form-label small fw-semibold">Skill Name *</label>
                                <input type="text" id="name" name="name" value="{{ old('name') }}" class="form-control form-control-sm" required>
                            </div>
                            <div class="mb-3">
                                <label for="description" class="form-label small fw-semibold">Description</label>
                                <textarea id="description" name="description" rows="2" class="form-control form-control-sm">{{ old('description') }}</textarea>
                            </div>
                            <button type="submit" class="btn btn-ms-primary btn-sm">Add Skill</button>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection
