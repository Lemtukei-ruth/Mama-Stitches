<div class="card border shadow-sm mt-3" style="max-width: 440px;" x-data="{ channel: 'mpesa', amount: 1000 }">
    <div class="card-header bg-white p-0 border-bottom">
        <div class="row g-0 text-center small fw-semibold">
            <div class="col-6">
                <button type="button" class="btn btn-link w-100 py-2 text-decoration-none rounded-0"
                    :class="channel === 'mpesa' ? 'border-bottom border-2 border-success text-success' : 'text-secondary'"
                    @click="channel = 'mpesa'">
                    M-Pesa
                </button>
            </div>
            <div class="col-6">
                <button type="button" class="btn btn-link w-100 py-2 text-decoration-none rounded-0"
                    :class="channel === 'paypal' ? 'border-bottom border-2 border-primary text-primary' : 'text-secondary'"
                    @click="channel = 'paypal'">
                    PayPal
                </button>
            </div>
        </div>
    </div>
    <div class="card-body p-3">
        <h3 class="h6 fw-bold mb-2">Make a Donation</h3>
        <div class="d-flex flex-wrap gap-1 mb-3">
            @foreach ([500, 1000, 2500, 5000] as $preset)
                <button type="button" class="btn btn-sm"
                    :class="amount == {{ $preset }} ? 'btn-ms-terracotta' : 'btn-outline-secondary'"
                    @click="amount = {{ $preset }}">
                    KES {{ number_format($preset) }}
                </button>
            @endforeach
        </div>

        <form method="POST" action="{{ route('public.contact.submit') }}">
            @csrf
            <input type="hidden" name="subject" :value="'Donation Pledge (' + channel.toUpperCase() + ') — KES ' + amount">
            <input type="hidden" name="name" value="Community Supporter">
            <input type="hidden" name="email" value="donations@mamastitches.com">
            <div class="mb-2" x-show="channel === 'mpesa'">
                <label class="form-label small text-muted mb-1">Phone Number</label>
                <input type="text" name="phone" class="form-control form-control-sm" placeholder="07XX XXX XXX">
            </div>
            <div class="mb-3">
                <label class="form-label small text-muted mb-1">Amount (KES)</label>
                <input type="number" name="message" x-model="amount" min="100" class="form-control form-control-sm" required>
            </div>
            <button type="submit" class="btn btn-ms-terracotta btn-sm w-100 text-uppercase fw-semibold"
                x-text="channel === 'mpesa' ? 'Donate via M-Pesa' : 'Donate via PayPal'">
                Donate via M-Pesa
            </button>
            <div class="text-muted text-center mt-2" style="font-size: 0.7rem;" x-show="channel === 'mpesa'">
                Secured by M-Pesa Daraja API
            </div>
        </form>
    </div>
</div>
