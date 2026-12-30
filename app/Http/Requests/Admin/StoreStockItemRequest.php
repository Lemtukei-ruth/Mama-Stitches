<?php

namespace App\Http\Requests\Admin;

use App\Enums\StockItemType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStockItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasPermission('inventory.manage');
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('code')) {
            $this->merge(['code' => strtoupper(trim((string) $this->input('code')))]);
        }
    }

    public function rules(): array
    {
        $itemId = $this->route('item')?->id;

        return [
            'code' => ['required', 'string', 'max:80', Rule::unique('stock_items', 'code')->ignore($itemId)],
            'name' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:2000'],
            'item_type' => ['required', Rule::enum(StockItemType::class)],
            'unit' => ['required', 'string', 'max:30'],
            'minimum_level' => ['required', 'numeric', 'min:0', 'max:99999999999'],
            'standard_cost' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'currency' => ['required', 'string', 'size:3', Rule::in(array_keys(config('msems.supported_currencies')))],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
