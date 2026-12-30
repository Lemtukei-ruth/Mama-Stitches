@extends('layouts.admin')

@section('title', 'Roles & Permissions')
@section('heading', 'Roles & Permissions')

@section('content')
    <div class="row g-4">
        @foreach ($roles as $role)
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                        <div>
                            <h2 class="h6 mb-0 fw-semibold">{{ $role->name }}</h2>
                            <div class="small text-muted">Slug: <code>{{ $role->slug }}</code></div>
                        </div>
                        <span class="badge text-bg-light border">{{ $role->users_count }} {{ Str::plural('user', $role->users_count) }}</span>
                    </div>
                    <div class="card-body">
                        <p class="small text-secondary mb-3">{{ $role->description }}</p>
                        <div class="d-flex flex-wrap gap-1">
                            @foreach ($role->permissions as $permission)
                                <span class="badge text-bg-light border text-dark fw-normal">{{ $permission->slug }}</span>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endsection
