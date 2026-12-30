@extends('layouts.admin')

@section('title', 'Dashboard')
@section('heading', 'Overview Dashboard')

@section('content')
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Active Artisans</div>
                    <div class="fs-3 fw-semibold mt-1">{{ $stats['active_artisans'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Training Programmes</div>
                    <div class="fs-3 fw-semibold mt-1">{{ $stats['training_programmes'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Default Currency</div>
                    <div class="fs-3 fw-semibold mt-1">{{ $stats['default_currency'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Low-Stock Items</div>
                    <div class="fs-3 fw-semibold mt-1 {{ $stats['low_stock_items'] > 0 ? 'text-danger' : '' }}">{{ $stats['low_stock_items'] }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h2 class="h6 mb-0 fw-semibold">Recent Activity</h2>
                    @if (auth()->user()->hasPermission('audit.view'))
                        <a href="{{ route('admin.audit-logs.index') }}" class="btn btn-sm btn-outline-secondary">View All</a>
                    @endif
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>When</th>
                                <th>Actor</th>
                                <th>Action</th>
                                <th>IP</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentActivity as $log)
                                <tr>
                                    <td class="text-nowrap">{{ $log->created_at?->format('d M Y H:i') }}</td>
                                    <td>{{ $log->actor?->name ?? 'System / Guest' }}</td>
                                    <td><code>{{ $log->action }}</code></td>
                                    <td class="text-muted">{{ $log->ip_address ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">No audit events recorded yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h2 class="h6 mb-0 fw-semibold">MSEMS Delivery Status</h2>
                </div>
                <div class="list-group list-group-flush small">
                    <div class="list-group-item d-flex justify-content-between align-items-center">
                        <span>Phase 1 — Foundation, Auth, RBAC &amp; Audit</span>
                        <span class="badge text-bg-success">Active</span>
                    </div>
                    <div class="list-group-item d-flex justify-content-between align-items-center">
                        <span>Phase 2 — Artisans &amp; Training</span>
                        <span class="badge text-bg-success">Active</span>
                    </div>
                    <div class="list-group-item d-flex justify-content-between align-items-center">
                        <span>Phase 3 — Ledger-Backed Inventory</span>
                        <span class="badge text-bg-success">Active</span>
                    </div>
                    <div class="list-group-item d-flex justify-content-between align-items-center">
                        <span>Phase 4 — Production &amp; Quality Control</span>
                        <span class="badge text-bg-success">Active</span>
                    </div>
                    <div class="list-group-item d-flex justify-content-between align-items-center">
                        <span>Phase 5–8 — Catalogue, Finance, Funding &amp; CMS</span>
                        <span class="badge text-bg-success">Active</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
