@extends('layouts.admin')

@section('title', 'Edit Training Programme')
@section('heading', 'Edit Programme')

@section('content')
    <div class="card border-0 shadow-sm" style="max-width: 720px;">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('admin.training.programmes.update', $programme) }}">
                @csrf
                @method('PUT')
                <div class="mb-3">
                    <label for="title" class="form-label small fw-semibold">Programme Title *</label>
                    <input type="text" id="title" name="title" value="{{ old('title', $programme->title) }}" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label for="skill_focus" class="form-label small fw-semibold">Skill Focus</label>
                    <input type="text" id="skill_focus" name="skill_focus" value="{{ old('skill_focus', $programme->skill_focus) }}" class="form-control">
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label for="start_date" class="form-label small fw-semibold">Start Date</label>
                        <input type="date" id="start_date" name="start_date" value="{{ old('start_date', $programme->start_date?->format('Y-m-d')) }}" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label for="end_date" class="form-label small fw-semibold">End Date</label>
                        <input type="date" id="end_date" name="end_date" value="{{ old('end_date', $programme->end_date?->format('Y-m-d')) }}" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label for="status" class="form-label small fw-semibold">Status *</label>
                        <select id="status" name="status" class="form-select" required>
                            @foreach ($statuses as $status)
                                <option value="{{ $status->value }}" @selected(old('status', $programme->status->value) === $status->value)>{{ $status->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="mb-4">
                    <label for="description" class="form-label small fw-semibold">Objectives &amp; Description</label>
                    <textarea id="description" name="description" rows="3" class="form-control">{{ old('description', $programme->description) }}</textarea>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-ms-primary">Save Changes</button>
                    <a href="{{ route('admin.training.programmes.show', $programme) }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection
