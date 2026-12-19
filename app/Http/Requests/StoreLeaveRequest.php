<?php

namespace App\Http\Requests;

use App\Rules\ImagePixels;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\File;

class StoreLeaveRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->member_id !== null;
    }

    /**
     * The name is never sent: it comes from the member behind the login.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'starts_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'reason' => ['required', 'string', 'max:1000'],
            'proof' => ['nullable', File::types(['jpg', 'jpeg', 'png', 'webp'])->max((int) config('media.presets.default.max_kb', 4096)), new ImagePixels],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'starts_on.required' => 'Tanggal mulai wajib diisi.',
            'starts_on.after_or_equal' => 'Tanggal mulai tidak boleh sudah lewat.',
            'ends_on.required' => 'Tanggal selesai wajib diisi.',
            'ends_on.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'reason.required' => 'Alasan wajib diisi.',
            'proof.max' => 'Ukuran bukti melebihi batas maksimal 4 MB.',
            'proof.mimes' => 'Bukti harus berformat JPG, PNG, atau WebP.',
        ];
    }
}
