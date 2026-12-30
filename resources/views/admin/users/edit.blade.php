@extends('layouts.admin')

@section('title', 'Edit User')
@section('heading', 'Edit Internal User')

@section('content')
    <div class="card border-0 shadow-sm" style="max-width: 640px;">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('admin.users.update', $user) }}">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label for="name" class="form-label small fw-semibold">Full Name</label>
                    <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label small fw-semibold">Email Address</label>
                    <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label for="role_id" class="form-label small fw-semibold">Role</label>
                    @php($currentRoleId = old('role_id', $user->roles->first()?->id))
                    <select id="role_id" name="role_id" class="form-select" required>
                        @foreach ($roles as $role)
                            <option value="{{ $role->id }}" @selected((int) $currentRoleId === $role->id)>{{ $role->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="password" class="form-label small fw-semibold">New Password <span class="text-muted fw-normal">(optional)</span></label>
                        <input type="password" id="password" name="password" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label for="password_confirmation" class="form-label small fw-semibold">Confirm New Password</label>
                        <input type="password" id="password_confirmation" name="password_confirmation" class="form-control">
                    </div>
                </div>

                <div class="form-check mb-4">
                    <input type="hidden" name="is_active" value="0">
                    <input class="form-check-input" type="checkbox" value="1" id="is_active" name="is_active" @checked(old('is_active', $user->is_active ? '1' : '0') == '1')>
                    <label class="form-check-label small" for="is_active">Account is active</label>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-ms-primary">Save Changes</button>
                    <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection
