<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreTrainingSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasPermission('training.manage');
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:180'],
            'session_date' => ['required', 'date'],
            'location' => ['nullable', 'string', 'max:190'],
            'trainer_name' => ['nullable', 'string', 'max:150'],
            'objectives' => ['nullable', 'string', 'max:3000'],
        ];
    }
}
