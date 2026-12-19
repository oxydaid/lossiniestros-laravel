<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTreasuryDepositsRequest extends FormRequest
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
        $number = ['required', 'integer', 'min:0', 'max:999999999999'];

        return [
            'rows' => ['required', 'array', 'list', 'max:500'],
            'rows.*.id' => ['required', 'integer', 'distinct'],
            'rows.*.target_cash' => $number,
            'rows.*.target_material' => $number,
            'rows.*.target_leather' => $number,
            'rows.*.cash' => $number,
            'rows.*.material' => $number,
            'rows.*.leather' => $number,
            'rows.*.note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rows.required' => 'Tidak ada perubahan untuk disimpan.',
            'required' => 'Jumlah wajib diisi, isi 0 jika belum ada.',
            'integer' => 'Jumlah harus berupa angka bulat.',
            'min' => 'Jumlah tidak boleh negatif.',
        ];
    }
}
