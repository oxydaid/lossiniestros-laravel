<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpsertTreasuryTransactionRequest;
use App\Models\Member;
use App\Models\TreasuryTransaction;
use App\Models\User;
use App\Services\SeoMetaBuilder;
use App\Services\SiteContentService;
use App\Services\TreasuryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TreasuryTransactionController extends Controller
{
    public function __construct(
        private readonly SiteContentService $siteContent,
        private readonly SeoMetaBuilder $seo,
        private readonly TreasuryService $treasury,
    ) {}

    public function cash(Request $request): Response
    {
        return $this->ledger($request, 'cash', 'Arus Kas');
    }

    public function inventory(Request $request): Response
    {
        return $this->ledger($request, 'inventory', 'Arus Inventaris');
    }

    public function store(UpsertTreasuryTransactionRequest $request): RedirectResponse
    {
        TreasuryTransaction::query()->create([
            ...$request->transactionAttributes(),
            'recorded_by' => $this->recorderName($request->user()),
        ]);

        return back()->with('toast', ['type' => 'success', 'message' => 'Transaksi dicatat.']);
    }

    public function update(UpsertTreasuryTransactionRequest $request, TreasuryTransaction $transaction): RedirectResponse
    {
        $transaction->update($request->transactionAttributes());

        return back()->with('toast', ['type' => 'success', 'message' => 'Transaksi diperbarui.']);
    }

    public function destroy(TreasuryTransaction $transaction): RedirectResponse
    {
        $transaction->delete();

        return back()->with('toast', ['type' => 'success', 'message' => 'Transaksi dihapus.']);
    }

    private function ledger(Request $request, string $kind, string $title): Response
    {
        $seo = $this->seo->forAdmin($this->siteContent->getContent(), $title);
        $filters = $this->treasury->filters($request);

        return Inertia::render('Admin/TreasuryLedger', [
            'kind' => $kind,
            'balances' => $this->treasury->balances(),
            'transactions' => $this->treasury->transactions($kind, $filters),
            'categories' => TreasuryTransaction::query()->where('kind', $kind)->distinct()->orderBy('category')->pluck('category'),
            'filters' => $filters,
            'seo' => $seo,
        ])->withViewData(['seo' => $seo]);
    }

    /**
     * Shown to the public, so never the login name: the character's name, or just the role.
     */
    private function recorderName(User $user): string
    {
        return Member::query()->whereKey($user->member_id)->value('ic_name') ?? ucfirst($user->role);
    }
}
