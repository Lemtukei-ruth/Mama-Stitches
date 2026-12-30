@extends('layouts.admin')

@section('title', 'Audit Logs')
@section('heading', 'Audit Logs')

@section('content')
    <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="row g-2 mb-3">
        <div class="col-sm-6 col-md-4">
            <input type="text" name="action" value="{{ $actionFilter }}" class="form-control form-control-sm" placeholder="Filter by action (e.g. auth., user., settings.)">
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-outline-secondary btn-sm">Filter</button>
            @if ($actionFilter !== '')
                <a href="{{ route('admin.audit-logs.index') }}" class="btn btn-link btn-sm text-secondary">Clear</a>
            @endif
        </div>
    </form>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Timestamp</th>
                        <th>Actor</th>
                        <th>Action</th>
                        <th>Entity</th>
                        <th>Details</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td class="text-nowrap">{{ $log->created_at?->format('d M Y H:i:s') }}</td>
                            <td>{{ $log->actor?->name ?? 'System / Guest' }}</td>
                            <td><code>{{ $log->action }}</code></td>
                            <td class="text-muted">
                                @if ($log->entity_type)
                                    {{ class_basename($log->entity_type) }} #{{ $log->entity_id }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="text-muted">
                                @if ($log->metadata)
                                    <code>{{ json_encode($log->metadata) }}</code>
                                @elseif ($log->after_state)
                                    <code>{{ json_encode($log->after_state) }}</code>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="text-muted">{{ $log->ip_address ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">No audit logs found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($logs->hasPages())
            <div class="card-footer bg-white">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
@endsection
