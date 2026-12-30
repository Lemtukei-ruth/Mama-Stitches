<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStockMovementRequest extends FormRequest
{
    public const OPERATIONS = ['receipt', 'issue', 'return', 'transfer', 'adjustment', 'wastage'];

    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user) {
            return false;
        }

        // Adjustments are a controlled correction and need a dedicated permission.
        if ($this->input('operation') === 'adjustment') {
            return $user->hasPermission('inventory.adjust');
        }

        return $user->hasPermission('inventory.manage');
    }

    public function rules(): array
    {
        return [
            'operation' => ['required', Rule::in(self::OPERATIONS)],
            'stock_item_id' => ['required', 'integer', Rule::exists('stock_items', 'id')->where('is_active', true)],
            'stock_location_id' => ['required', 'integer', Rule::exists('stock_locations', 'id')->where('is_active', true)],
            'destination_location_id' => [
                'nullable',
                'required_if:operation,transfer',
                'integer',
                Rule::exists('stock_locations', 'id')->where('is_active', true),
                'different:stock_location_id',
            ],
            'adjustment_direction' => ['nullable', 'required_if:operation,adjustment', Rule::in(['in', 'out'])],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:99999999999'],
            'unit_cost' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'reason' => ['nullable', 'required_if:operation,adjustment,wastage', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'reason.required_if' => 'A reason is required for stock adjustments and wastage.',
            'destination_location_id.required_if' => 'Select a destination location for the transfer.',
            'destination_location_id.different' => 'Destination must be different from the source location.',
        ];
    }
}
