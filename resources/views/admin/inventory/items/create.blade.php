@extends('layouts.admin')

@section('title', 'New Stock Item')
@section('heading', 'New Stock Item')

@section('content')
    <div class="card border-0 shadow-sm" style="max-width: 820px;">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('admin.inventory.items.store') }}">
                @csrf
                @include('admin.inventory.items._form', ['item' => null])
                <div class="d-flex gap-2 mt-4">
                    <button type="submit" class="btn btn-ms-primary">Create Item</button>
                    <a href="{{ route('admin.inventory.items.index') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection
