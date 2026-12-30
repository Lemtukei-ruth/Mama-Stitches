@extends('layouts.admin')

@section('title', $partner->name)
@section('heading', $partner->name)

@section('content')
    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3"><h2 class="h6 mb-0 fw-semibold">Contacts</h2></div>
                <div class="list-group list-group-flush small">
                    @forelse ($partner->contacts as $contact)
                        <div class="list-group-item">
                            <div class="fw-semibold">{{ $contact->name }} @if ($contact->is_primary)<span class="badge text-bg-light border">Primary</span>@endif</div>
                            <div class="text-muted">{{ collect([$contact->designation, $contact->email, $contact->phone])->filter()->implode(' • ') }}</div>
                        </div>
                    @empty
                        <div class="list-group-item text-muted">No contacts recorded.</div>
                    @endforelse
                </div>
                <div class="card-footer bg-white">
                    <form method="POST" action="{{ route('admin.partnerships.partners.contacts.store', $partner) }}" class="row g-2">
                        @csrf
                        <div class="col-6"><input type="text" name="name" class="form-control form-control-sm" placeholder="Name *" required></div>
                        <div class="col-6"><input type="text" name="designation" class="form-control form-control-sm" placeholder="Role / Title"></div>
                        <div class="col-6"><input type="email" name="email" class="form-control form-control-sm" placeholder="Email"></div>
                        <div class="col-6"><input type="text" name="phone" class="form-control form-control-sm" placeholder="Phone"></div>
                        <div class="col-12"><button type="submit" class="btn btn-ms-primary btn-sm">Add Contact</button></div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3"><h2 class="h6 mb-0 fw-semibold">Engagement History</h2></div>
                <div class="list-group list-group-flush small">
                    @forelse ($partner->engagements as $eng)
                        <div class="list-group-item">
                            <div class="d-flex justify-content-between">
                                <strong>{{ $eng->subject }}</strong>
                                <span class="text-muted">{{ $eng->engagement_date->format('d M Y') }} ({{ $eng->channel }})</span>
                            </div>
                            <p class="mb-1 text-secondary">{{ $eng->summary }}</p>
                            @if ($eng->next_action)
                                <div class="text-muted">Next: {{ $eng->next_action }}</div>
                            @endif
                        </div>
                    @empty
                        <div class="list-group-item text-muted">No engagements logged yet.</div>
                    @endforelse
                </div>
                <div class="card-footer bg-white">
                    <form method="POST" action="{{ route('admin.partnerships.partners.engagements.store', $partner) }}" class="row g-2">
                        @csrf
                        <div class="col-md-4"><input type="date" name="engagement_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required></div>
                        <div class="col-md-4"><input type="text" name="channel" class="form-control form-control-sm" placeholder="Channel (Email, Call, Meeting) *" required></div>
                        <div class="col-md-4"><input type="text" name="subject" class="form-control form-control-sm" placeholder="Subject *" required></div>
                        <div class="col-12"><textarea name="summary" rows="2" class="form-control form-control-sm" placeholder="Summary *" required></textarea></div>
                        <div class="col-12"><button type="submit" class="btn btn-ms-primary btn-sm">Log Engagement</button></div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
