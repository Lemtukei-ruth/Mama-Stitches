@extends('layouts.admin')

@section('title', 'Prepare Artisan Payment')
@section('heading', 'Prepare Artisan Payment')

@section('content')
    <div class="card border-0 shadow-sm mb-4" style="max-width: 780px;">
        <div class="card-body p-4">
            <form method="GET" action="{{ route('admin.finance.payments.create') }}" class="row g-2 align-items-end mb-4">
                <div class="col-md-8">
                    <label class="form-label small fw-semibold">Select Artisan</label>
                    <select name="artisan_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Choose artisan...</option>
                        @foreach ($artisans as $artisan)
                            <option value="{{ $artisan->id }}" @selected($selectedArtisan?->id === $artisan->id)>
                                {{ $artisan->artisan_no }} — {{ $artisan->full_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-outline-secondary btn-sm">Load Unpaid Work</button>
                </div>
            </form>

            @if ($selectedArtisan)
                @if ($unpaidInspections->isEmpty())
                    <div class="alert alert-light border small mb-0">
                        No unpaid accepted quality inspections found for <strong>{{ $selectedArtisan->full_name }}</strong>.
                    </div>
                @else
                    <form method="POST" action="{{ route('admin.finance.payments.store') }}">
                        @csrf
                        <input type="hidden" name="artisan_id" value="{{ $selectedArtisan->id }}">

                        <div class="table-responsive mb-3">
                            <table class="table table-sm align-middle small">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 36px;"></th>
                                        <th>Inspection</th>
                                        <th>Order / Product</th>
                                        <th class="text-end">Accepted Qty</th>
                                        <th class="text-end">Rate</th>
                                        <th class="text-end">Amount Due</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($unpaidInspections as $insp)
                                        <tr>
                                            <td><input type="checkbox" name="inspection_ids[]" value="{{ $insp->id }}" checked></td>
                                            <td>#{{ $insp->id }} ({{ $insp->inspected_at->format('d M Y') }})</td>
                                            <td><code>{{ $insp->assignment->order->order_no }}</code> — {{ $insp->assignment->order->finishedStockItem->name }}</td>
                                            <td class="text-end">{{ \App\Models\StockItem::formatQty($insp->accepted_quantity) }}</td>
                                            <td class="text-end">{{ $insp->assignment->currency }} {{ number_format((float) $insp->assignment->agreed_rate, 2) }}</td>
                                            <td class="text-end fw-semibold">{{ $insp->assignment->currency }} {{ number_format($insp->calculatedPayableAmount(), 2) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Notes</label>
                            <textarea name="notes" rows="2" class="form-control form-control-sm" placeholder="Optional payment preparation notes">{{ old('notes') }}</textarea>
                        </div>

                        <button type="submit" class="btn btn-ms-primary btn-sm">Prepare Payment Batch</button>
                    </form>
                @endif
            @endif
        </div>
    </div>
@endsection
