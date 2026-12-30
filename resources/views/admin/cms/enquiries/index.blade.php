@extends('layouts.admin')

@section('title', 'Contact Enquiries')
@section('heading', 'Public Contact Enquiries')

@section('content')
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>From</th>
                        <th>Subject / Message</th>
                        <th>Status</th>
                        <th class="text-end">Update</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($enquiries as $enquiry)
                        <tr>
                            <td class="text-nowrap">{{ $enquiry->created_at?->format('d M Y H:i') }}</td>
                            <td>
                                <div class="fw-semibold">{{ $enquiry->name }}</div>
                                <div class="text-muted">{{ $enquiry->email }} {{ $enquiry->phone ? '• '.$enquiry->phone : '' }}</div>
                            </td>
                            <td>
                                @if ($enquiry->subject)<div class="fw-semibold">{{ $enquiry->subject }}</div>@endif
                                <div class="text-secondary">{{ $enquiry->message }}</div>
                            </td>
                            <td><span class="badge text-bg-light border text-dark">{{ ucfirst(str_replace('_', ' ', $enquiry->status)) }}</span></td>
                            <td class="text-end">
                                <form method="POST" action="{{ route('admin.cms.enquiries.status', $enquiry) }}" class="d-inline-flex gap-1">
                                    @csrf
                                    @method('PATCH')
                                    <select name="status" class="form-select form-select-sm" style="width: auto;">
                                        <option value="new" @selected($enquiry->status === 'new')>New</option>
                                        <option value="in_progress" @selected($enquiry->status === 'in_progress')>In Progress</option>
                                        <option value="closed" @selected($enquiry->status === 'closed')>Closed</option>
                                    </select>
                                    <button type="submit" class="btn btn-outline-secondary btn-sm">Save</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">No public enquiries received yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($enquiries->hasPages())
            <div class="card-footer bg-white">{{ $enquiries->links() }}</div>
        @endif
    </div>
@endsection
