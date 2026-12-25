<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpsertUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('admin') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $user = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:80', Rule::unique('users', 'name')->ignore($user)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'role' => ['required', Rule::in(['admin', 'officer', 'author'])],
            // Required for a new user; blank on edit keeps the current password.
            // Strict rules for admins; officers only need 8 characters.
            'password' => [$user ? 'nullable' : 'required', 'string', $this->input('role') === 'admin' ? Password::defaults() : Password::min(8)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.unique' => 'Username sudah dipakai.',
            'email.unique' => 'Email sudah dipakai.',
            'password.required' => 'Password wajib diisi untuk user baru.',
        ];
    }
}
