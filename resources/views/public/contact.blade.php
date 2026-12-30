@extends('layouts.public')

@section('title', 'Contact Us — Mama Stitches')

@section('content')
    <section class="bg-ms-charcoal py-5">
        <div class="container py-3">
            <h1 class="h2 fw-semibold mb-2">Contact Mama Stitches</h1>
            <p class="opacity-75 mb-0">Reach out for product enquiries, wholesale orders, partnerships or community support.</p>
        </div>
    </section>

    <section class="py-5">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body p-4">
                            @if (session('status'))
                                <div class="alert alert-success small">{{ session('status') }}</div>
                            @endif
                            @if ($errors->any())
                                <div class="alert alert-danger small">{{ $errors->first() }}</div>
                            @endif

                            <form method="POST" action="{{ route('public.contact.submit') }}">
                                @csrf
                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Full Name *</label>
                                        <input type="text" name="name" value="{{ old('name') }}" class="form-control" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Email Address *</label>
                                        <input type="email" name="email" value="{{ old('email') }}" class="form-control" required>
                                    </div>
                                </div>
                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Phone / WhatsApp</label>
                                        <input type="text" name="phone" value="{{ old('phone') }}" class="form-control">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Subject</label>
                                        <input type="text" name="subject" value="{{ old('subject') }}" class="form-control" placeholder="Order, Partnership, General">
                                    </div>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label small fw-semibold">Message *</label>
                                    <textarea name="message" rows="4" class="form-control" required>{{ old('message') }}</textarea>
                                </div>
                                <button type="submit" class="btn btn-ms-terracotta px-4">Send Message</button>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body p-4 small">
                            <h2 class="h6 fw-semibold mb-3">Direct Contact</h2>
                            <p class="mb-2"><i class="bi bi-telephone me-2"></i>+254718062689</p>
                            <p class="mb-2"><i class="bi bi-envelope me-2"></i>{{ $contactEmail }}</p>
                            <p class="text-secondary mb-0">We respond to all customer, wholesale and partnership enquiries within 1–2 business days.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
