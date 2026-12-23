<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpsertStoryRequest extends FormRequest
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
            'story_date' => ['nullable', 'date_format:Y-m-d'],
            'participants' => ['nullable', 'string', 'max:500'],
            'narrative' => ['nullable', 'string', 'max:5000'],
            'panels' => ['required', 'array', 'list', 'max:60'],
            'panels.*.image_url' => ['required', 'string', 'max:500', 'regex:#^(https?://|/)#'],
            'panels.*.text' => ['nullable', 'string', 'max:5000'],
            'panels.*.text_bottom' => ['nullable', 'string', 'max:5000'],
            // Chat size over the screenshot, in percent of the default.
            'panels.*.chat_scale' => ['nullable', 'integer', 'between:50,130', 'multiple_of:10'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul cerita wajib diisi.',
            'story_date.date_format' => 'Format tanggal tidak valid.',
            'narrative.max' => 'Narasi maksimal 5000 karakter.',
            'panels.required' => 'Cerita butuh minimal satu panel.',
            'panels.max' => 'Maksimal 60 panel per cerita.',
            'panels.*.image_url.required' => 'Setiap panel wajib punya gambar.',
            'panels.*.image_url.regex' => 'Gambar panel harus berupa upload atau URL http/https.',
            'panels.*.text.max' => 'Teks panel maksimal 5000 karakter.',
            'panels.*.text_bottom.max' => 'Teks bawah panel maksimal 5000 karakter.',
        ];
    }

    /**
     * @return array{title: string, story_date: ?string, participants: string, narrative: string, panels: list<array{image_url: string, text: string, text_bottom: string, chat_scale: int}>}
     */
    public function storyAttributes(): array
    {
        /** @var array<string, mixed> $validated */
        $validated = $this->validated();
        /** @var list<array{image_url: string, text?: ?string, text_bottom?: ?string, chat_scale?: ?int}> $panels */
        $panels = $validated['panels'];

        return [
            'title' => (string) $validated['title'],
            'story_date' => isset($validated['story_date']) ? (string) $validated['story_date'] : null,
            'participants' => (string) ($validated['participants'] ?? ''),
            'narrative' => (string) ($validated['narrative'] ?? ''),
            'panels' => array_map(fn (array $panel): array => [
                'image_url' => $panel['image_url'],
                'text' => (string) ($panel['text'] ?? ''),
                'text_bottom' => (string) ($panel['text_bottom'] ?? ''),
                'chat_scale' => (int) ($panel['chat_scale'] ?? 100),
            ], $panels),
        ];
    }
}
