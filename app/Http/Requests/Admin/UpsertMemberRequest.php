<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpsertMemberRequest extends FormRequest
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
            'ic_name' => ['required', 'string', 'max:120'],
            'avatar_url' => ['nullable', 'string', 'max:500'],
            'division' => ['required', 'string', 'max:120'],
            'rank' => ['required', 'string', 'max:120'],
            'bio' => ['nullable', 'string', 'max:20000'],
            'is_high_command' => ['required', 'boolean'],
            'display_order' => ['required', 'integer', 'min:1', 'max:99999'],
            'status' => ['required', 'string', 'in:Active,Inactive,Retired'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ic_name.required' => 'Nama IC wajib diisi.',
            'division.required' => 'Divisi wajib diisi.',
            'rank.required' => 'Jabatan wajib diisi.',
            'status.in' => 'Status anggota tidak valid.',
        ];
    }

    /**
     * @return array{ic_name: string, avatar_url: string, division: string, rank: string, bio: string, is_high_command: bool, display_order: int, status: string}
     */
    public function memberAttributes(?string $fallbackAvatarUrl = null): array
    {
        /** @var array<string, mixed> $validated */
        $validated = $this->validated();

        $avatar = trim((string) ($validated['avatar_url'] ?? ''));
        if ($avatar === '') {
            $avatar = $fallbackAvatarUrl
                ?: 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?q=85&w=700&auto=format&fit=crop';
        }

        return [
            'ic_name' => trim((string) $validated['ic_name']),
            'avatar_url' => $avatar,
            'division' => trim((string) $validated['division']),
            'rank' => trim((string) $validated['rank']),
            'bio' => (string) ($validated['bio'] ?? ''),
            'is_high_command' => (bool) $validated['is_high_command'],
            'display_order' => (int) $validated['display_order'],
            'status' => (string) $validated['status'],
        ];
    }
}
