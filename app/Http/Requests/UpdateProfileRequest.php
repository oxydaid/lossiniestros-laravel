<?php

namespace App\Http\Requests;

use App\Rules\ImagePixels;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\File;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->member_id !== null;
    }

    /**
     * Rank, division, status and ordering are deliberately absent: only admins change those.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'ic_name' => ['required', 'string', 'max:120'],
            'bio' => ['nullable', 'string', 'max:20000'],
            'avatar' => ['nullable', File::types(['jpg', 'jpeg', 'png', 'webp', 'avif'])->max((int) config('media.presets.default.max_kb', 4096)), new ImagePixels],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ic_name.required' => 'Nama IC wajib diisi.',
            'avatar.max' => 'Ukuran foto melebihi batas maksimal 4 MB.',
            'avatar.mimes' => 'Foto harus berformat JPG, PNG, WebP, atau AVIF.',
        ];
    }
}
