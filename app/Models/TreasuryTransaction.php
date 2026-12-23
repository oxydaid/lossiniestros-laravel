<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One line in the books: money (kind cash) or goods (kind inventory) coming in or going out.
 *
 * @property int $id
 * @property string $kind
 * @property string $item
 * @property string $direction
 * @property int $amount
 * @property Carbon $happened_on
 * @property string $category
 * @property string $description
 * @property string $note
 * @property string $recorded_by
 * @property string|null $edited_by
 */
#[Fillable(['kind', 'item', 'direction', 'amount', 'happened_on', 'category', 'description', 'note', 'recorded_by', 'edited_by'])]
class TreasuryTransaction extends Model
{
    public const KINDS = ['cash', 'inventory'];

    public const DIRECTIONS = ['in', 'out'];

    /** What the public and admin pages show. */
    public const COLUMNS = ['id', 'kind', 'item', 'direction', 'amount', 'happened_on', 'category', 'description', 'note', 'recorded_by', 'edited_by'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'happened_on' => 'date:Y-m-d',
        ];
    }
}
