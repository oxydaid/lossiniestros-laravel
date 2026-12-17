<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GenerateStoryRequest extends FormRequest
{
    public const VIBES = ['raw', 'cold', 'og'];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Length limits also bound how much of the AI quota one request can spend.
     *
     * @return array<string, array<int, ValidationRule|string|\Stringable>>
     */
    public function rules(): array
    {
        return [
            'mode' => ['required', Rule::in(['guided', 'raw'])],
            'name' => ['required', 'string', 'max:80'],
            'alias' => ['nullable', 'string', 'max:80'],
            'origin' => ['nullable', 'string', 'max:120'],
            'vibe' => ['required', Rule::in(self::VIBES)],
            'quote' => ['nullable', 'string', 'max:200'],
            'background' => ['required_if:mode,guided', 'nullable', 'string', 'max:1500'],
            'turning' => ['nullable', 'string', 'max:1000'],
            'traits' => ['nullable', 'string', 'max:300'],
            'goal' => ['nullable', 'string', 'max:800'],
            'draft' => ['required_if:mode,raw', 'nullable', 'string', 'max:6000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap IC wajib diisi.',
            'background.required_if' => 'Latar belakang wajib diisi.',
            'draft.required_if' => 'Tempelkan draf cerita terlebih dahulu.',
            'max' => 'Maksimal :max karakter.',
        ];
    }
}
