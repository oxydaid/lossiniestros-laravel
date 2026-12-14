<?php

namespace App\Services;

use App\Models\Division;
use App\Models\Member;
use App\Models\Rank;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrganizationLookupService
{
    public const CACHE_DIVISIONS = 'faction.lookups.divisions';

    public const CACHE_RANKS = 'faction.lookups.ranks';

    public const CACHE_MEMBER_DIVISIONS = 'faction.lookups.member_divisions';

    public function __construct(
        private readonly SiteContentService $siteContent,
    ) {}

    /**
     * @return list<array{id: int, name: string, description: string, display_order: int}>
     */
    public function listDivisions(): array
    {
        /** @var list<array{id: int, name: string, description: string, display_order: int}> */
        return Cache::memo()->rememberForever(self::CACHE_DIVISIONS, function (): array {
            return Division::query()
                ->ordered()
                ->get(['id', 'name', 'description', 'display_order'])
                ->map(fn (Division $d): array => [
                    'id' => $d->id,
                    'name' => $d->name,
                    'description' => (string) ($d->description ?? ''),
                    'display_order' => $d->display_order,
                ])
                ->all();
        });
    }

    /**
     * @return list<array{id: int, name: string, hierarchy_level: int, description: string}>
     */
    public function listRanks(): array
    {
        /** @var list<array{id: int, name: string, hierarchy_level: int, description: string}> */
        return Cache::memo()->rememberForever(self::CACHE_RANKS, function (): array {
            return Rank::query()
                ->ordered()
                ->get(['id', 'name', 'hierarchy_level', 'description'])
                ->map(fn (Rank $r): array => [
                    'id' => $r->id,
                    'name' => $r->name,
                    'hierarchy_level' => $r->hierarchy_level,
                    'description' => (string) ($r->description ?? ''),
                ])
                ->all();
        });
    }

    /**
     * Combined unique list of configured divisions + any division names currently assigned to members.
     *
     * @return list<string>
     */
    public function listMemberFilterDivisions(): array
    {
        /** @var list<string> */
        return Cache::memo()->rememberForever(self::CACHE_MEMBER_DIVISIONS, function (): array {
            $configured = array_column($this->listDivisions(), 'name');
            $assigned = Member::query()
                ->where('division', '!=', '')
                ->distinct()
                ->orderBy('division')
                ->pluck('division')
                ->all();

            return array_values(array_unique(array_merge($configured, $assigned)));
        });
    }

    /**
     * @param  'division'|'rank'  $type
     * @param  array{name: string, description?: ?string, display_order?: int, hierarchy_level?: int}  $data
     */
    public function create(string $type, array $data): Division|Rank
    {
        return DB::transaction(function () use ($type, $data): Division|Rank {
            $name = trim($data['name']);
            $this->assertUniqueName($type, $name);

            if ($type === 'division') {
                return Division::query()->create([
                    'name' => $name,
                    'description' => trim((string) ($data['description'] ?? '')),
                    'display_order' => (int) ($data['display_order'] ?? 100),
                ]);
            }

            return Rank::query()->create([
                'name' => $name,
                'description' => trim((string) ($data['description'] ?? '')),
                'hierarchy_level' => (int) ($data['hierarchy_level'] ?? 100),
            ]);
        });
    }

    /**
     * @param  'division'|'rank'  $type
     * @param  array{name: string, description?: ?string, display_order?: int, hierarchy_level?: int}  $data
     */
    public function update(string $type, Division|Rank $model, array $data): Division|Rank
    {
        return DB::transaction(function () use ($type, $model, $data): Division|Rank {
            $locked = $model instanceof Division
                ? Division::query()->whereKey($model->id)->lockForUpdate()->firstOrFail()
                : Rank::query()->whereKey($model->id)->lockForUpdate()->firstOrFail();

            $newName = trim($data['name']);
            $this->assertUniqueName($type, $newName, $locked->id);
            $oldName = $locked->name;

            if ($locked instanceof Division) {
                $locked->update([
                    'name' => $newName,
                    'description' => trim((string) ($data['description'] ?? '')),
                    'display_order' => (int) ($data['display_order'] ?? 100),
                ]);
            } else {
                $locked->update([
                    'name' => $newName,
                    'description' => trim((string) ($data['description'] ?? '')),
                    'hierarchy_level' => (int) ($data['hierarchy_level'] ?? 100),
                ]);
            }

            if ($oldName !== $newName) {
                $column = $type === 'division' ? 'division' : 'rank';
                Member::query()->where($column, $oldName)->update([$column => $newName]);
                $this->siteContent->forgetHighCommandCache();
            }

            return $locked->refresh();
        });
    }

    public function delete(Division|Rank $model): void
    {
        $model->delete();
    }

    public function forgetMemberDivisionsCache(): void
    {
        Cache::memo()->forget(self::CACHE_MEMBER_DIVISIONS);
    }

    public function forgetAllCaches(): void
    {
        Cache::memo()->forget(self::CACHE_DIVISIONS);
        Cache::memo()->forget(self::CACHE_RANKS);
        Cache::memo()->forget(self::CACHE_MEMBER_DIVISIONS);
    }

    /**
     * @param  'division'|'rank'  $type
     */
    private function assertUniqueName(string $type, string $name, ?int $ignoreId = null): void
    {
        $query = $type === 'division' ? Division::query() : Rank::query();

        $exists = $query
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists();

        if ($exists) {
            $label = $type === 'division' ? 'Nama divisi sudah ada.' : 'Nama jabatan sudah ada.';
            throw ValidationException::withMessages(['name' => $label]);
        }
    }
}
