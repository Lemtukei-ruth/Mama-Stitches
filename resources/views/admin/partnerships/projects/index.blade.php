@extends('layouts.admin')

@section('title', 'Funded Projects')
@section('heading', 'Funded Projects')

@section('content')
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Code</th>
                        <th>Project Title</th>
                        <th class="text-end">Approved Budget</th>
                        <th>Milestones</th>
                        <th>Status</th>
                        <th class="text-end"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($projects as $project)
                        <tr>
                            <td class="fw-semibold"><code>{{ $project->project_code }}</code></td>
                            <td>{{ $project->title }}</td>
                            <td class="text-end">{{ $project->currency }} {{ number_format((float) $project->approved_amount, 2) }}</td>
                            <td>{{ $project->milestones_count }}</td>
                            <td><span class="badge text-bg-success">{{ ucfirst($project->status) }}</span></td>
                            <td class="text-end"><a href="{{ route('admin.funding.projects.show', $project) }}" class="btn btn-outline-secondary btn-sm">Open</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No funded projects yet. Convert an approved funding application to create one.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
