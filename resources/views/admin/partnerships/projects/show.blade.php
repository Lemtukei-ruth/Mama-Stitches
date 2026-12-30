@extends('layouts.admin')

@section('title', $project->project_code)
@section('heading', 'Funded Project: ' . $project->project_code)

@section('content')
    <div class="row g-3 mb-4">
        <div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body">
            <div class="text-muted small">Approved Budget</div>
            <div class="fs-4 fw-semibold">{{ $project->currency }} {{ number_format((float) $project->approved_amount, 2) }}</div>
        </div></div></div>
        <div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body">
            <div class="text-muted small">Restricted Spent</div>
            <div class="fs-4 fw-semibold">{{ $project->currency }} {{ number_format($project->totalSpent(), 2) }}</div>
        </div></div></div>
        <div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body">
            <div class="text-muted small">Remaining Budget</div>
            <div class="fs-4 fw-semibold text-success">{{ $project->currency }} {{ number_format($project->remainingBudget(), 2) }}</div>
        </div></div></div>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3"><h2 class="h6 mb-0 fw-semibold">Milestones</h2></div>
                <div class="list-group list-group-flush small">
                    @forelse ($project->milestones as $m)
                        <div class="list-group-item d-flex justify-content-between">
                            <span>{{ $m->title }}</span>
                            <span class="badge text-bg-light border text-dark">{{ ucfirst($m->status) }}</span>
                        </div>
                    @empty
                        <div class="list-group-item text-muted">No milestones added yet.</div>
                    @endforelse
                </div>
                <div class="card-footer bg-white">
                    <form method="POST" action="{{ route('admin.funding.projects.milestones.store', $project) }}" class="row g-2">
                        @csrf
                        <div class="col-6"><input type="text" name="title" class="form-control form-control-sm" placeholder="Milestone *" required></div>
                        <div class="col-3">
                            <select name="status" class="form-select form-select-sm">
                                <option value="pending">Pending</option>
                                <option value="in_progress">In Progress</option>
                                <option value="completed">Completed</option>
                            </select>
                        </div>
                        <div class="col-3 d-grid"><button type="submit" class="btn btn-ms-primary btn-sm">Add</button></div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3"><h2 class="h6 mb-0 fw-semibold">Restricted Project Expenditures</h2></div>
                <div class="list-group list-group-flush small">
                    @forelse ($project->expenditures as $exp)
                        <div class="list-group-item d-flex justify-content-between">
                            <div><strong>{{ $exp->category }}</strong> — {{ $exp->description }}</div>
                            <span>{{ $exp->currency }} {{ number_format((float) $exp->amount, 2) }}</span>
                        </div>
                    @empty
                        <div class="list-group-item text-muted">No expenditures recorded yet.</div>
                    @endforelse
                </div>
                <div class="card-footer bg-white">
                    <form method="POST" action="{{ route('admin.funding.projects.expenditures.store', $project) }}" class="row g-2">
                        @csrf
                        <div class="col-4"><input type="text" name="category" class="form-control form-control-sm" placeholder="Category *" required></div>
                        <div class="col-4"><input type="text" name="description" class="form-control form-control-sm" placeholder="Description *" required></div>
                        <div class="col-4"><input type="number" step="0.01" min="0.01" name="amount" class="form-control form-control-sm" placeholder="Amount *" required></div>
                        <div class="col-6"><input type="date" name="spent_on" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required></div>
                        <div class="col-6 d-grid"><button type="submit" class="btn btn-ms-primary btn-sm">Record Spend</button></div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
