@extends('layouts.admin')

@section('title', 'Customers')
@section('heading', 'Customers')

@section('content')
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Name</th>
                                <th>Phone</th>
                                <th>Email</th>
                                <th>Orders</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($customers as $customer)
                                <tr>
                                    <td class="fw-semibold">{{ $customer->name }}</td>
                                    <td>{{ $customer->phone ?? '—' }}</td>
                                    <td class="text-muted">{{ $customer->email ?? '—' }}</td>
                                    <td>{{ $customer->orders_count }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-4">No customers recorded yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($customers->hasPages())
                    <div class="card-footer bg-white">{{ $customers->links() }}</div>
                @endif
            </div>
        </div>

        @if (auth()->user()->hasPermission('orders.manage'))
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3"><h2 class="h6 mb-0 fw-semibold">Add Customer</h2></div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('admin.sales.customers.store') }}">
                            @csrf
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Name *</label>
                                <input type="text" name="name" class="form-control form-control-sm" required>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Phone</label>
                                <input type="text" name="phone" class="form-control form-control-sm">
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Email</label>
                                <input type="email" name="email" class="form-control form-control-sm">
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Delivery Notes</label>
                                <textarea name="delivery_notes" rows="2" class="form-control form-control-sm"></textarea>
                            </div>
                            <button type="submit" class="btn btn-ms-primary btn-sm">Add Customer</button>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection
