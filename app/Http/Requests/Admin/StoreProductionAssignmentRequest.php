<?php

namespace App\Http\Requests\Admin;

use App\Enums\RateBasis;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductionAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasPermission('production.manage');
    }

    public function rules(): array
    {
        return [
            'artisan_id' => ['required', 'integer', 'exists:artisans,id'],
            'assigned_quantity' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'agreed_rate' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'currency' => ['required', 'string', 'size:3', Rule::in(array_keys(config('msems.supported_currencies')))],
            'rate_basis' => ['required', Rule::enum(RateBasis::class)],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
