@extends('layouts.admin')

@section('title', 'Operating Expenses')
@section('heading', 'Operating Expenses')

@section('content')
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Date</th>
                                <th>Category</th>
                                <th>Description</th>
                                <th>Fund Type</th>
                                <th class="text-end">Amount</th>
                                <th>Receipt</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($expenses as $expense)
                                <tr>
                                    <td class="text-nowrap">{{ $expense->incurred_on->format('d M Y') }}</td>
                                    <td>{{ $expense->category->name }}</td>
                                    <td>{{ $expense->description }}</td>
                                    <td>
                                        <span class="badge text-bg-{{ $expense->is_restricted_project ? 'warning' : 'light border text-dark' }}">
                                            {{ $expense->is_restricted_project ? 'Restricted Project' : 'Enterprise' }}
                                        </span>
                                    </td>
                                    <td class="text-end fw-semibold">{{ $expense->currency }} {{ number_format((float) $expense->amount, 2) }}</td>
                                    <td>
                                        @if ($expense->receipt_path)
                                            <a href="{{ route('admin.finance.expenses.receipt', $expense) }}">Download</a>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-4">No expenses recorded yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($expenses->hasPages())
                    <div class="card-footer bg-white">{{ $expenses->links() }}</div>
                @endif
            </div>
        </div>

        @if (auth()->user()->hasPermission('finance.manage'))
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3"><h2 class="h6 mb-0 fw-semibold">Record Expense</h2></div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('admin.finance.expenses.store') }}" enctype="multipart/form-data">
                            @csrf
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Category *</label>
                                <select name="category_id" class="form-select form-select-sm" required>
                                    @foreach ($categories as $cat)
                                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Description *</label>
                                <input type="text" name="description" class="form-control form-control-sm" required>
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-7">
                                    <label class="form-label small fw-semibold">Amount *</label>
                                    <input type="number" step="0.01" min="0.01" name="amount" class="form-control form-control-sm" required>
                                </div>
                                <div class="col-5">
                                    <label class="form-label small fw-semibold">Currency *</label>
                                    <select name="currency" class="form-select form-select-sm" required>
                                        @foreach ($currencies as $code => $label)
                                            <option value="{{ $code }}" @selected($code === 'KES')>{{ $code }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Date Incurred *</label>
                                <input type="date" name="incurred_on" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Receipt (Private Storage)</label>
                                <input type="file" name="receipt" class="form-control form-control-sm">
                            </div>
                            <div class="form-check mb-3">
                                <input type="checkbox" class="form-check-input" id="is_restricted_project" name="is_restricted_project" value="1">
                                <label class="form-check-label small" for="is_restricted_project">Restricted grant / project expenditure</label>
                            </div>
                            <button type="submit" class="btn btn-ms-primary btn-sm">Save Expense</button>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection
