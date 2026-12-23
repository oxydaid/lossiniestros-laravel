<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateTreasuryDepositsRequest;
use App\Http\Requests\Admin\UpsertTreasuryWeekRequest;
use App\Models\TreasuryDeposit;
use App\Models\TreasuryWeek;
use App\Services\SeoMetaBuilder;
use App\Services\SiteContentService;
use App\Services\TreasuryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class TreasuryWeekController extends Controller
{
    public function __construct(
        private readonly SiteContentService $siteContent,
        private readonly SeoMetaBuilder $seo,
        private readonly TreasuryService $treasury,
    ) {}

    public function index(Request $request): Response
    {
        $seo = $this->seo->forAdmin($this->siteContent->getContent(), 'Setoran Mingguan');
        $weeks = $this->treasury->weeks();
        // A week that was just deleted may still be in the URL; fall back to the newest one.
        $week = $weeks->firstWhere('id', $request->integer('week')) ?? $weeks->first();

        return Inertia::render('Admin/TreasuryDeposits', [
            'weeks' => $weeks,
            'week' => $week,
            'deposits' => $this->treasury->deposits($week),
            'seo' => $seo,
        ])->withViewData(['seo' => $seo]);
    }

    public function store(UpsertTreasuryWeekRequest $request): RedirectResponse
    {
        $week = DB::transaction(function () use ($request): TreasuryWeek {
            $week = TreasuryWeek::query()->create($request->validated());
            $week->addMissingMembers();

            return $week;
        });

        return redirect()->route('admin.treasury.weeks.index', ['week' => $week->id])
            ->with('toast', ['type' => 'success', 'message' => "{$week->name} dibuat."]);
    }

    public function update(UpsertTreasuryWeekRequest $request, TreasuryWeek $week): RedirectResponse
    {
        DB::transaction(function () use ($request, $week): void {
            $old = $week->only(TreasuryWeek::TARGETS);
            $week->update($request->validated());

            // Members still on the general target follow it; a personal target is left alone.
            foreach ($old as $column => $target) {
                $week->deposits()->where($column, $target)->update([$column => $week->{$column}]);
            }
        });

        return back()->with('toast', ['type' => 'success', 'message' => "{$week->name} diperbarui."]);
    }

    public function destroy(TreasuryWeek $week): RedirectResponse
    {
        $week->delete();

        return redirect()->route('admin.treasury.weeks.index')
            ->with('toast', ['type' => 'success', 'message' => "{$week->name} dihapus."]);
    }

    public function addMembers(TreasuryWeek $week): RedirectResponse
    {
        $added = $week->addMissingMembers();

        return back()->with('toast', [
            'type' => 'success',
            'message' => $added > 0 ? "{$added} anggota ditambahkan." : 'Semua anggota aktif sudah ada.',
        ]);
    }

    /**
     * Receives only the rows that were changed, so two people can fill in the same week.
     */
    public function updateDeposits(UpdateTreasuryDepositsRequest $request, TreasuryWeek $week): RedirectResponse
    {
        $rows = $request->validated('rows');

        $editor = $this->treasury->staffName($request->user());

        DB::transaction(function () use ($rows, $week, $editor): void {
            $deposits = $week->deposits()->whereIn('id', array_column($rows, 'id'))->get()->keyBy('id');
            foreach ($rows as $row) {
                $deposits->get($row['id'])?->update([
                    ...Arr::except($row, 'id'),
                    'note' => (string) ($row['note'] ?? ''),
                    'edited_by' => $editor,
                ]);
            }
        });

        return back()->with('toast', ['type' => 'success', 'message' => 'Setoran disimpan.']);
    }

    public function destroyDeposit(TreasuryWeek $week, TreasuryDeposit $deposit): RedirectResponse
    {
        $deposit->delete();

        return back()->with('toast', ['type' => 'success', 'message' => "{$deposit->member_name} dikeluarkan dari {$week->name}."]);
    }
}
