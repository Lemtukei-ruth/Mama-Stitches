<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreQualityInspectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasPermission('production.manage');
    }

    public function rules(): array
    {
        $allowedMimes = implode(',', config('msems.uploads.allowed_document_mimes', ['pdf', 'jpg', 'jpeg', 'png']));
        $maxKb = (int) config('msems.uploads.max_document_kb', 10240);

        return [
            'submitted_quantity' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'accepted_quantity' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'rejected_quantity' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'rework_quantity' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'evidence' => ['nullable', 'file', "mimes:{$allowedMimes}", "max:{$maxKb}"],
        ];
    }
}
