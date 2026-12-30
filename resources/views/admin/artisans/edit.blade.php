@extends('layouts.admin')

@section('title', 'Edit Artisan')
@section('heading', 'Edit Artisan: ' . $artisan->artisan_no)

@section('content')
    <div class="card border-0 shadow-sm" style="max-width: 820px;">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('admin.artisans.update', $artisan) }}">
                @csrf
                @method('PUT')
                @include('admin.artisans._form', ['artisan' => $artisan])
                <div class="d-flex gap-2 mt-4">
                    <button type="submit" class="btn btn-ms-primary">Update Artisan</button>
                    <a href="{{ route('admin.artisans.show', $artisan) }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection
