@extends('layouts.admin')

@section('title', $application->title)
@section('heading', $application->title)

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="d-flex align-items-center gap-2">
            <span class="badge {{ $application->status->badgeClass() }}">{{ $application->status->label() }}</span>
            <span class="small text-muted">Requested: <strong>{{ $application->currency }} {{ number_format((float) $application->requested_amount, 2) }}</strong></span>
        </div>
        <a href="{{ route('admin.funding.applications.index') }}" class="btn btn-outline-secondary btn-sm">All Applications</a>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3"><h2 class="h6 mb-0 fw-semibold">Private Supporting Documents</h2></div>
                <div class="list-group list-group-flush small">
                    @forelse ($application->documents as $doc)
                        <div class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <strong>{{ $doc->title }}</strong>
                                <span class="text-muted">({{ $doc->document_type }} {{ $doc->version }})</span>
                            </div>
                            <a href="{{ route('admin.funding.documents.download', $doc) }}" class="btn btn-outline-secondary btn-sm">Download</a>
                        </div>
                    @empty
                        <div class="list-group-item text-muted">No private documents uploaded yet.</div>
                    @endforelse
                </div>
                <div class="card-footer bg-white">
                    <form method="POST" action="{{ route('admin.funding.applications.documents.store', $application) }}" enctype="multipart/form-data" class="row g-2">
                        @csrf
                        <div class="col-md-4"><input type="text" name="title" class="form-control form-control-sm" placeholder="Document title *" required></div>
                        <div class="col-md-3"><input type="text" name="document_type" class="form-control form-control-sm" placeholder="Type (Proposal, Budget) *" required></div>
                        <div class="col-md-3"><input type="file" name="file" class="form-control form-control-sm" required></div>
                        <div class="col-md-2 d-grid"><button type="submit" class="btn btn-ms-primary btn-sm">Upload</button></div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3"><h2 class="h6 mb-0 fw-semibold">Application Status</h2></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.funding.applications.status', $application) }}">
                        @csrf
                        @method('PATCH')
                        <div class="mb-2">
                            <select name="status" class="form-select form-select-sm" required>
                                @foreach ($statuses as $st)
                                    <option value="{{ $st->value }}" @selected($application->status === $st)>{{ $st->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <input type="text" name="reference" value="{{ $application->reference }}" class="form-control form-control-sm" placeholder="Submission reference">
                        </div>
                        <button type="submit" class="btn btn-outline-primary btn-sm">Update Status</button>
                    </form>
                </div>
            </div>

            @if ($application->fundedProject)
                <div class="alert alert-success small">
                    Converted to Funded Project:
                    <a href="{{ route('admin.funding.projects.show', $application->fundedProject) }}" class="fw-semibold">
                        {{ $application->fundedProject->project_code }}
                    </a>
                </div>
            @elseif ($application->status->value === 'approved')
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3"><h2 class="h6 mb-0 fw-semibold">Convert to Funded Project</h2></div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('admin.funding.applications.convert', $application) }}">
                            @csrf
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Project Code *</label>
                                <input type="text" name="project_code" class="form-control form-control-sm" placeholder="e.g. PRJ-2026-001" required>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Approved Amount ({{ $application->currency }}) *</label>
                                <input type="number" step="0.01" min="0.01" name="approved_amount" value="{{ $application->requested_amount }}" class="form-control form-control-sm" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Award Conditions</label>
                                <textarea name="conditions" rows="2" class="form-control form-control-sm"></textarea>
                            </div>
                            <button type="submit" class="btn btn-ms-primary btn-sm">Convert to Funded Project</button>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
