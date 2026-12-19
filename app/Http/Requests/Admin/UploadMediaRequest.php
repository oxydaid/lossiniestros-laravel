<?php

namespace App\Http\Requests\Admin;

use App\Rules\ImagePixels;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\File;

class UploadMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $preset = $this->input('preset') === 'opengraph' ? 'opengraph' : 'default';
        /** @var array{mimes: list<string>, max_kb: int} $cfg */
        $cfg = config("media.presets.{$preset}", [
            'mimes' => ['jpg', 'jpeg', 'png', 'webp', 'avif'],
            'max_kb' => 4096,
        ]);

        return [
            'preset' => ['sometimes', 'string', 'in:default,opengraph'],
            'previous_url' => ['nullable', 'string', 'max:500'],
            'image' => [
                'required',
                File::types($cfg['mimes'])->max($cfg['max_kb']),
                new ImagePixels,
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'image.required' => 'File gambar wajib dipilih.',
            'image.mimes' => $this->input('preset') === 'opengraph'
                ? 'Gambar Open Graph harus berformat JPG atau PNG agar dikenali sosial media.'
                : 'Format gambar tidak didukung. Gunakan JPG, PNG, WebP, atau AVIF.',
            'image.max' => $this->input('preset') === 'opengraph'
                ? 'Ukuran gambar Open Graph wajib maksimal 200 KB.'
                : 'Ukuran gambar melebihi batas maksimal 4 MB.',
        ];
    }
}
