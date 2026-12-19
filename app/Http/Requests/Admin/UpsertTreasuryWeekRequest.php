<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpsertTreasuryWeekRequest extends FormRequest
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
        $target = ['required', 'integer', 'min:0', 'max:999999999999'];

        return [
            'name' => ['required', 'string', 'max:60'],
            'recap_on' => ['required', 'date_format:Y-m-d'],
            'target_cash' => $target,
            'target_material' => $target,
            'target_leather' => $target,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama minggu wajib diisi.',
            'recap_on.required' => 'Tanggal rekap wajib diisi.',
            'recap_on.date_format' => 'Format tanggal tidak valid.',
            'required' => 'Target wajib diisi, isi 0 jika tidak diwajibkan.',
            'integer' => 'Target harus berupa angka bulat.',
            'min' => 'Target tidak boleh negatif.',
        ];
    }
}
