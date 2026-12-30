<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasPermission('settings.manage');
    }

    public function rules(): array
    {
        return [
            'business_name' => ['required', 'string', 'max:150'],
            'business_tagline' => ['nullable', 'string', 'max:255'],
            'business_contact_email' => ['required', 'email', 'max:190'],
            'currency_default' => ['required', 'string', 'size:3', Rule::in(array_keys(config('msems.supported_currencies')))],
            'stock_reserve_on_order_confirm' => ['nullable', 'boolean'],
            'stock_allow_negative_stock' => ['nullable', 'boolean'],
            'orders_public_mode' => ['required', 'string', Rule::in(['enquiry', 'whatsapp', 'checkout'])],
        ];
    }
}
