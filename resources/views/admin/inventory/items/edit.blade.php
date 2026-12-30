@extends('layouts.admin')

@section('title', 'Edit Stock Item')
@section('heading', 'Edit Stock Item: ' . $item->code)

@section('content')
    <div class="card border-0 shadow-sm" style="max-width: 820px;">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('admin.inventory.items.update', $item) }}">
                @csrf
                @method('PUT')
                @include('admin.inventory.items._form', ['item' => $item])
                <div class="alert alert-light border small mb-0">
                    Quantities cannot be edited here. Use stock movements (receipts, issues, adjustments) so every change is recorded in the ledger.
                </div>
                <div class="d-flex gap-2 mt-4">
                    <button type="submit" class="btn btn-ms-primary">Save Changes</button>
                    <a href="{{ route('admin.inventory.items.show', $item) }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection
