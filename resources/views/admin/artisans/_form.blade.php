<h2 class="h6 fw-semibold mb-3">Private Operational Record</h2>
<div class="row g-3 mb-3">
    <div class="col-md-4">
        <label for="artisan_no" class="form-label small fw-semibold">Artisan Number *</label>
        <input type="text" id="artisan_no" name="artisan_no" value="{{ old('artisan_no', $artisan?->artisan_no) }}" class="form-control" placeholder="e.g. MS-0001" required>
    </div>
    <div class="col-md-4">
        <label for="first_name" class="form-label small fw-semibold">First Name *</label>
        <input type="text" id="first_name" name="first_name" value="{{ old('first_name', $artisan?->first_name) }}" class="form-control" required>
    </div>
    <div class="col-md-4">
        <label for="last_name" class="form-label small fw-semibold">Last Name</label>
        <input type="text" id="last_name" name="last_name" value="{{ old('last_name', $artisan?->last_name) }}" class="form-control">
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-6">
        <label for="phone" class="form-label small fw-semibold">Phone (Private)</label>
        <input type="text" id="phone" name="phone" value="{{ old('phone', $artisan?->phone) }}" class="form-control">
    </div>
    <div class="col-md-6">
        <label for="email" class="form-label small fw-semibold">Email (Private)</label>
        <input type="email" id="email" name="email" value="{{ old('email', $artisan?->email) }}" class="form-control">
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <label for="community" class="form-label small fw-semibold">Community</label>
        <input type="text" id="community" name="community" value="{{ old('community', $artisan?->community) }}" class="form-control" placeholder="e.g. Pokot, Turkana, Samburu, Maasai">
    </div>
    <div class="col-md-4">
        <label for="location" class="form-label small fw-semibold">Location</label>
        <input type="text" id="location" name="location" value="{{ old('location', $artisan?->location) }}" class="form-control">
    </div>
    <div class="col-md-2">
        <label for="stage" class="form-label small fw-semibold">Stage *</label>
        <select id="stage" name="stage" class="form-select" required>
            @foreach ($stages as $stage)
                <option value="{{ $stage->value }}" @selected(old('stage', $artisan?->stage?->value ?? 'learner') === $stage->value)>{{ $stage->label() }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2">
        <label for="status" class="form-label small fw-semibold">Status *</label>
        <select id="status" name="status" class="form-select" required>
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected(old('status', $artisan?->status?->value ?? 'active') === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
    </div>
</div>

<div class="mb-4">
    <label for="private_notes" class="form-label small fw-semibold">Private Operational Notes</label>
    <textarea id="private_notes" name="private_notes" rows="2" class="form-control">{{ old('private_notes', $artisan?->private_notes) }}</textarea>
    <div class="form-text">Never displayed on public website pages.</div>
</div>

<hr class="my-4">
<h2 class="h6 fw-semibold mb-1">Public Profile &amp; Consent</h2>
<p class="small text-secondary mb-3">Public fields remain hidden until consent is recorded and the Founder approves publication.</p>

<div class="row g-3 mb-3">
    <div class="col-md-6">
        <label for="public_display_name" class="form-label small fw-semibold">Public Display Name</label>
        <input type="text" id="public_display_name" name="public_display_name" value="{{ old('public_display_name', $artisan?->public_display_name) }}" class="form-control">
    </div>
    <div class="col-md-6">
        <label for="public_consent_at" class="form-label small fw-semibold">Public Consent Recorded Date</label>
        <input type="date" id="public_consent_at" name="public_consent_at" value="{{ old('public_consent_at', $artisan?->public_consent_at?->format('Y-m-d')) }}" class="form-control">
    </div>
</div>

<div class="mb-3">
    <label for="public_bio" class="form-label small fw-semibold">Public Bio / Story</label>
    <textarea id="public_bio" name="public_bio" rows="3" class="form-control">{{ old('public_bio', $artisan?->public_bio) }}</textarea>
</div>
