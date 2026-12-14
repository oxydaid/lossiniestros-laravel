<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SubmitApplicationRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            // Honeypot: hidden in the form, so only bots fill it in.
            'hp_check' => ['prohibited'],
            'ic_name' => ['required', 'string', 'min:2', 'max:80'],
            'ooc_age' => ['nullable', 'integer', 'between:10,99'],
            'discord_tag' => ['required', 'string', 'min:2', 'max:80'],
            'active_hours' => ['nullable', 'string', 'max:120'],
            'rp_experience' => ['nullable', 'string', 'max:1000'],
            'reason' => ['required', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'hp_check.prohibited' => 'Lamaran ditolak.',
            'ic_name.required' => 'Nama In-Character wajib diisi.',
            'ic_name.min' => 'Nama In-Character minimal 2 karakter.',
            'ooc_age.between' => 'Umur OOC harus antara 10 hingga 99.',
            'discord_tag.required' => 'Username / Tag Discord wajib diisi.',
            'reason.required' => 'Alasan ingin bergabung wajib diisi.',
        ];
    }

    /**
     * @return array{ic_name: string, ooc_age: ?int, discord_tag: string, active_hours: string, rp_experience: string, reason: string}
     */
    public function applicationAttributes(): array
    {
        /** @var array<string, mixed> $data */
        $data = $this->validated();

        return [
            'ic_name' => (string) $data['ic_name'],
            'ooc_age' => isset($data['ooc_age']) ? (int) $data['ooc_age'] : null,
            'discord_tag' => (string) $data['discord_tag'],
            'active_hours' => (string) ($data['active_hours'] ?? ''),
            'rp_experience' => (string) ($data['rp_experience'] ?? ''),
            'reason' => (string) $data['reason'],
        ];
    }
}
