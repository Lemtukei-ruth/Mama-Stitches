@extends('layouts.admin')

@section('title', 'System Settings')
@section('heading', 'System Settings')

@section('content')
    <div class="card border-0 shadow-sm" style="max-width: 720px;">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('admin.settings.update') }}">
                @csrf
                @method('PUT')

                <h2 class="h6 fw-semibold mb-3">Business Profile</h2>
                <div class="mb-3">
                    <label for="business_name" class="form-label small fw-semibold">Enterprise Name</label>
                    <input type="text" id="business_name" name="business_name" value="{{ old('business_name', $settings['business_name']) }}" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label for="business_tagline" class="form-label small fw-semibold">Tagline</label>
                    <input type="text" id="business_tagline" name="business_tagline" value="{{ old('business_tagline', $settings['business_tagline']) }}" class="form-control">
                </div>

                <div class="mb-4">
                    <label for="business_contact_email" class="form-label small fw-semibold">Primary Contact Email</label>
                    <input type="email" id="business_contact_email" name="business_contact_email" value="{{ old('business_contact_email', $settings['business_contact_email']) }}" class="form-control" required>
                </div>

                <hr class="my-4">
                <h2 class="h6 fw-semibold mb-3">Currency &amp; Operational Rules</h2>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="currency_default" class="form-label small fw-semibold">Default Operational Currency</label>
                        <select id="currency_default" name="currency_default" class="form-select" required>
                            @foreach ($currencies as $code => $label)
                                <option value="{{ $code }}" @selected(old('currency_default', $settings['currency_default']) === $code)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <div class="form-text">Funding opportunities and grants retain their own per-record currency codes.</div>
                    </div>

                    <div class="col-md-6">
                        <label for="orders_public_mode" class="form-label small fw-semibold">Public Website Order Mode</label>
                        <select id="orders_public_mode" name="orders_public_mode" class="form-select" required>
                            <option value="enquiry" @selected(old('orders_public_mode', $settings['orders_public_mode']) === 'enquiry')>Enquiry Form</option>
                            <option value="whatsapp" @selected(old('orders_public_mode', $settings['orders_public_mode']) === 'whatsapp')>WhatsApp Ordering</option>
                            <option value="checkout" @selected(old('orders_public_mode', $settings['orders_public_mode']) === 'checkout')>Online Checkout</option>
                        </select>
                    </div>
                </div>

                <div class="form-check mb-2">
                    <input type="hidden" name="stock_reserve_on_order_confirm" value="0">
                    <input class="form-check-input" type="checkbox" value="1" id="stock_reserve_on_order_confirm" name="stock_reserve_on_order_confirm" @checked(old('stock_reserve_on_order_confirm', $settings['stock_reserve_on_order_confirm'] ? '1' : '0') == '1')>
                    <label class="form-check-label small" for="stock_reserve_on_order_confirm">
                        Reserve available finished-goods stock automatically when orders are confirmed
                    </label>
                </div>

                <div class="form-check mb-4">
                    <input type="hidden" name="stock_allow_negative_stock" value="0">
                    <input class="form-check-input" type="checkbox" value="1" id="stock_allow_negative_stock" name="stock_allow_negative_stock" @checked(old('stock_allow_negative_stock', $settings['stock_allow_negative_stock'] ? '1' : '0') == '1')>
                    <label class="form-check-label small" for="stock_allow_negative_stock">
                        Allow negative stock balances (recommended: keep unchecked)
                    </label>
                </div>

                <button type="submit" class="btn btn-ms-primary">Save Settings</button>
            </form>
        </div>
    </div>
@endsection
