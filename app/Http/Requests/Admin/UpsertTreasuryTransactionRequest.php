<?php

namespace App\Http\Requests\Admin;

use App\Models\TreasuryTransaction;
use App\Services\TreasuryService;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpsertTreasuryTransactionRequest extends FormRequest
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
        return [
            'kind' => ['required', Rule::in(TreasuryTransaction::KINDS)],
            'item' => [
                'required_if:kind,inventory', 'nullable', 'string', 'max:60',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($this->input('kind') === 'inventory' && is_string($value) && mb_strtolower(trim($value)) === mb_strtolower(TreasuryService::CASH)) {
                        $fail('Uang dicatat di menu Arus Kas, bukan di inventaris.');
                    }
                },
            ],
            'direction' => ['required', Rule::in(TreasuryTransaction::DIRECTIONS)],
            'amount' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'happened_on' => ['required', 'date_format:Y-m-d'],
            'category' => ['required', 'string', 'max:60'],
            'description' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'item.required_if' => 'Nama barang wajib diisi.',
            'direction.required' => 'Pilih masuk atau keluar.',
            'amount.required' => 'Jumlah wajib diisi.',
            'amount.integer' => 'Jumlah harus berupa angka bulat.',
            'amount.min' => 'Jumlah minimal 1.',
            'happened_on.required' => 'Tanggal wajib diisi.',
            'happened_on.date_format' => 'Format tanggal tidak valid.',
            'category.required' => 'Kategori wajib diisi.',
            'description.required' => 'Keterangan wajib diisi.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function transactionAttributes(): array
    {
        /** @var array<string, mixed> $data */
        $data = $this->validated();

        return [
            ...$data,
            'item' => $data['kind'] === 'cash' ? TreasuryService::CASH : $this->knownSpelling(trim((string) $data['item'])),
            'note' => (string) ($data['note'] ?? ''),
        ];
    }

    /**
     * "kulit" and "Kulit" are one item: reuse the spelling already in the books.
     */
    private function knownSpelling(string $item): string
    {
        foreach (TreasuryService::DEPOSIT_ITEMS as $known) {
            if (mb_strtolower($known) === mb_strtolower($item)) {
                return $known;
            }
        }

        return TreasuryTransaction::query()
            ->where('kind', 'inventory')
            ->whereRaw('LOWER(item) = ?', [mb_strtolower($item)])
            ->value('item') ?? $item;
    }
}
