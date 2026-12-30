<?php

namespace App\Http\Requests\Admin;

use App\Enums\ArtisanStage;
use App\Enums\ArtisanStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateArtisanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasPermission('artisans.manage');
    }

    public function rules(): array
    {
        $artisanId = $this->route('artisan')?->id;

        return [
            'artisan_no' => ['required', 'string', 'max:30', Rule::unique('artisans', 'artisan_no')->ignore($artisanId)],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:190'],
            'community' => ['nullable', 'string', 'max:100'],
            'location' => ['nullable', 'string', 'max:190'],
            'private_notes' => ['nullable', 'string', 'max:5000'],
            'stage' => ['required', Rule::enum(ArtisanStage::class)],
            'status' => ['required', Rule::enum(ArtisanStatus::class)],
            'public_display_name' => ['nullable', 'string', 'max:150'],
            'public_bio' => ['nullable', 'string', 'max:3000'],
            'public_consent_at' => ['nullable', 'date'],
        ];
    }
}
