<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpsertGalleryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:160'],
            'image_url' => ['required', 'string', 'max:500', 'regex:#^(https?://|/)#'],
            'category' => ['nullable', 'string', 'max:80'],
            'taken_at' => ['nullable', 'date_format:Y-m-d'],
            'is_visible' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul foto wajib diisi.',
            'image_url.required' => 'Gambar wajib diisi.',
            'image_url.regex' => 'Gambar harus berupa upload atau URL http/https.',
            'taken_at.date_format' => 'Format tanggal tidak valid.',
        ];
    }

    /**
     * @return array{title: string, image_url: string, category: string, taken_at: ?string, is_visible: bool}
     */
    public function galleryAttributes(): array
    {
        /** @var array<string, mixed> $validated */
        $validated = $this->validated();

        return [
            'title' => (string) $validated['title'],
            'image_url' => (string) $validated['image_url'],
            'category' => (string) ($validated['category'] ?? ''),
            'taken_at' => isset($validated['taken_at']) ? (string) $validated['taken_at'] : null,
            'is_visible' => (bool) ($validated['is_visible'] ?? true),
        ];
    }
}
