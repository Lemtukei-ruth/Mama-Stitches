@extends('layouts.admin')

@section('title', 'Stock Locations')
@section('heading', 'Stock Locations')

@section('content')
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Location</th>
                                <th>Type</th>
                                <th>Artisan</th>
                                <th>Items Held</th>
                                <th>Status</th>
                                <th class="text-end"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($locations as $location)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $location->name }}</div>
                                        @if ($location->address_or_description)
                                            <div class="text-muted">{{ $location->address_or_description }}</div>
                                        @endif
                                    </td>
                                    <td>{{ $location->location_type->label() }}</td>
                                    <td>
                                        @if ($location->artisan)
                                            <a href="{{ route('admin.artisans.show', $location->artisan) }}" class="text-decoration-none">
                                                {{ $location->artisan->artisan_no }} — {{ $location->artisan->full_name }}
                                            </a>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td>{{ $location->stocked_items_count }}</td>
                                    <td>
                                        <span class="badge text-bg-{{ $location->is_active ? 'success' : 'secondary' }}">{{ $location->is_active ? 'Active' : 'Inactive' }}</span>
                                    </td>
                                    <td class="text-end">
                                        @if (auth()->user()->hasPermission('inventory.manage'))
                                            <form method="POST" action="{{ route('admin.inventory.locations.toggle-active', $location) }}" class="d-inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-outline-{{ $location->is_active ? 'danger' : 'success' }} btn-sm">
                                                    {{ $location->is_active ? 'Deactivate' : 'Activate' }}
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-4">No stock locations configured.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        @if (auth()->user()->hasPermission('inventory.manage'))
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3">
                        <h2 class="h6 mb-0 fw-semibold">Add Location</h2>
                    </div>
                    <div class="card-body" x-data="{ type: @js(old('location_type', 'central')) }">
                        <form method="POST" action="{{ route('admin.inventory.locations.store') }}">
                            @csrf
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Name *</label>
                                <input type="text" name="name" value="{{ old('name') }}" class="form-control form-control-sm" required>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Type *</label>
                                <select name="location_type" class="form-select form-select-sm" x-model="type" required>
                                    @foreach ($locationTypes as $type)
                                        <option value="{{ $type->value }}">{{ $type->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-2" x-show="type === 'artisan'" x-cloak>
                                <label class="form-label small fw-semibold">Artisan Holding Stock *</label>
                                <select name="artisan_id" class="form-select form-select-sm">
                                    <option value="">Select artisan...</option>
                                    @foreach ($artisans as $artisan)
                                        <option value="{{ $artisan->id }}" @selected((int) old('artisan_id') === $artisan->id)>{{ $artisan->artisan_no }} — {{ $artisan->full_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Address / Description</label>
                                <input type="text" name="address_or_description" value="{{ old('address_or_description') }}" class="form-control form-control-sm">
                            </div>
                            <button type="submit" class="btn btn-ms-primary btn-sm">Add Location</button>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection
