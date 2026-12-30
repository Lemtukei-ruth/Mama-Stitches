@extends('layouts.admin')

@section('title', 'Register Artisan')
@section('heading', 'Register Artisan')

@section('content')
    <div class="card border-0 shadow-sm" style="max-width: 820px;">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('admin.artisans.store') }}">
                @csrf
                @include('admin.artisans._form', ['artisan' => null])
                <div class="d-flex gap-2 mt-4">
                    <button type="submit" class="btn btn-ms-primary">Save Artisan</button>
                    <a href="{{ route('admin.artisans.index') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection
