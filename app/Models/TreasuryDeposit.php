<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

/**
 * One member's dues in one week. Name and rank are copied, so old weeks stay correct.
 *
 * @property int $id
 * @property int $week_id
 * @property int|null $member_id
 * @property string $member_name
 * @property string $member_rank
 * @property int $target_cash
 * @property int $target_material
 * @property int $target_leather
 * @property int $cash
 * @property int $material
 * @property int $leather
 * @property string $note
 * @property-read bool $is_paid
 */
#[Fillable(['target_cash', 'target_material', 'target_leather', 'cash', 'material', 'leather', 'note', 'edited_by'])]
#[Appends(['is_paid'])]
class TreasuryDeposit extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return array_fill_keys(
            ['target_cash', 'target_material', 'target_leather', 'cash', 'material', 'leather'],
            'integer',
        );
    }

    /**
     * @return Attribute<bool, never>
     */
    protected function isPaid(): Attribute
    {
        return Attribute::get(fn (): bool => $this->cash >= $this->target_cash
            && $this->material >= $this->target_material
            && $this->leather >= $this->target_leather);
    }
}
