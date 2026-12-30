<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductionOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasPermission('production.manage');
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('order_no')) {
            $this->merge(['order_no' => strtoupper(trim((string) $this->input('order_no')))]);
        }
    }

    public function rules(): array
    {
        return [
            'order_no' => ['required', 'string', 'max:40', 'unique:production_orders,order_no'],
            'finished_stock_item_id' => ['required', 'integer', Rule::exists('stock_items', 'id')->where('is_active', true)],
            'target_quantity' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'due_date' => ['nullable', 'date'],
            'specifications' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
