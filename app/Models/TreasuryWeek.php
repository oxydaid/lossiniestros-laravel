<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property Carbon $recap_on
 * @property int $target_cash
 * @property int $target_material
 * @property int $target_leather
 */
#[Fillable(['name', 'recap_on', 'target_cash', 'target_material', 'target_leather'])]
class TreasuryWeek extends Model
{
    public const TARGETS = ['target_cash', 'target_material', 'target_leather'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'recap_on' => 'date:Y-m-d',
            'target_cash' => 'integer',
            'target_material' => 'integer',
            'target_leather' => 'integer',
        ];
    }

    /**
     * @return HasMany<TreasuryDeposit, $this>
     */
    public function deposits(): HasMany
    {
        return $this->hasMany(TreasuryDeposit::class, 'week_id');
    }

    /**
     * @param  Builder<TreasuryWeek>  $query
     */
    #[Scope]
    protected function newest(Builder $query): void
    {
        $query->orderByDesc('recap_on')->orderByDesc('id');
    }

    /**
     * Give every active member who has no row in this week one, with the week's targets.
     */
    public function addMissingMembers(): int
    {
        $now = now();
        $rows = Member::query()
            ->where('status', 'Active')
            ->whereNotIn('id', $this->deposits()->whereNotNull('member_id')->select('member_id'))
            ->ordered()
            ->get(['id', 'ic_name', 'rank'])
            ->map(fn (Member $member): array => [
                'week_id' => $this->id,
                'member_id' => $member->id,
                'member_name' => $member->ic_name,
                'member_rank' => $member->rank,
                ...$this->only(self::TARGETS),
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->all();

        // Ignore: two admins adding members at once must not fail on the unique index.
        return TreasuryDeposit::query()->insertOrIgnore($rows);
    }
}
