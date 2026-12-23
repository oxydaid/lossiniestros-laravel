<?php

namespace App\Services;

use App\Models\Member;
use App\Models\TreasuryDeposit;
use App\Models\TreasuryTransaction;
use App\Models\TreasuryWeek;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Read side of the books, shared by the public pages and the admin panel so both show the same numbers.
 */
class TreasuryService
{
    public const CASH = 'Kas';

    /** Goods the weekly dues are paid in, by deposit column. */
    public const DEPOSIT_ITEMS = ['material' => 'Material', 'leather' => 'Kulit'];

    /**
     * Shown to the public, so never the login name: the character's name, or just the role.
     */
    public function staffName(User $user): string
    {
        return Member::query()->whereKey($user->member_id)->value('ic_name') ?? ucfirst($user->role);
    }

    /**
     * Totals per item over all time. Weekly deposits count as income next to the ledger.
     *
     * @return array{cash: array{item: string, in: int, deposits: int, out: int, balance: int}, inventory: list<array{item: string, in: int, deposits: int, out: int, balance: int}>}
     */
    public function balances(): array
    {
        $deposits = TreasuryDeposit::query()
            ->toBase()
            ->selectRaw('SUM(cash) as cash, SUM(material) as material, SUM(leather) as leather')
            ->first();

        $totals = [self::CASH => ['in' => 0, 'deposits' => (int) $deposits?->cash, 'out' => 0]];
        foreach (self::DEPOSIT_ITEMS as $column => $item) {
            $totals[$item] = ['in' => 0, 'deposits' => (int) $deposits?->{$column}, 'out' => 0];
        }

        $sums = TreasuryTransaction::query()
            ->toBase()
            ->selectRaw('kind, item, direction, SUM(amount) as total')
            ->groupBy('kind', 'item', 'direction')
            ->get();
        foreach ($sums as $row) {
            $totals[$row->item] ??= ['in' => 0, 'deposits' => 0, 'out' => 0];
            $totals[$row->item][$row->direction] += (int) $row->total;
        }

        $rows = [];
        foreach ($totals as $item => $total) {
            $rows[] = [
                'item' => (string) $item,
                'in' => $total['in'],
                'deposits' => $total['deposits'],
                'out' => $total['out'],
                'balance' => $total['in'] + $total['deposits'] - $total['out'],
            ];
        }

        // Cash was put in first.
        return ['cash' => $rows[0], 'inventory' => array_slice($rows, 1)];
    }

    /**
     * Filters of a ledger page, cleaned from the query string.
     *
     * @return array{q: string, direction: string}
     */
    public function filters(Request $request): array
    {
        $direction = $request->string('direction')->toString();

        return [
            'q' => trim($request->string('q')->toString()),
            'direction' => in_array($direction, TreasuryTransaction::DIRECTIONS, true) ? $direction : '',
        ];
    }

    /**
     * @param  array{q: string, direction: string}  $filters
     * @return LengthAwarePaginator<int, TreasuryTransaction>
     */
    public function transactions(string $kind, array $filters): LengthAwarePaginator
    {
        $like = '%'.addcslashes($filters['q'], '%_\\').'%';

        return TreasuryTransaction::query()
            ->where('kind', $kind)
            ->when($filters['direction'] !== '', fn ($query) => $query->where('direction', $filters['direction']))
            ->when($filters['q'] !== '', fn ($query) => $query->whereAny(['item', 'category', 'description', 'recorded_by'], 'like', $like))
            ->orderByDesc('happened_on')
            ->orderByDesc('id')
            ->paginate(25, TreasuryTransaction::COLUMNS)
            ->withQueryString();
    }

    /**
     * Newest transactions of both ledgers by date. One query per kind, so each can read its index in order.
     *
     * @return Collection<int, TreasuryTransaction>
     */
    public function latest(int $limit): Collection
    {
        return collect(TreasuryTransaction::KINDS)
            ->flatMap(fn (string $kind) => TreasuryTransaction::query()
                ->where('kind', $kind)
                ->orderByDesc('happened_on')
                ->orderByDesc('id')
                ->limit($limit)
                ->get(TreasuryTransaction::COLUMNS))
            ->sortBy([['happened_on', 'desc'], ['id', 'desc']])
            ->take($limit)
            ->values();
    }

    /**
     * @return Collection<int, TreasuryWeek>
     */
    public function weeks(): Collection
    {
        return TreasuryWeek::query()->newest()->get(['id', 'name', 'recap_on', ...TreasuryWeek::TARGETS]);
    }

    /**
     * @return Collection<int, TreasuryDeposit>
     */
    public function deposits(?TreasuryWeek $week): Collection
    {
        return $week?->deposits()->orderBy('id')->get([
            'id', 'member_name', 'member_rank', ...TreasuryWeek::TARGETS, 'cash', 'material', 'leather', 'note',
        ]) ?? collect();
    }
}
