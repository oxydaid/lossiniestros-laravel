<?php

namespace App\Http\Controllers;

use App\Services\SeoMetaBuilder;
use App\Services\SiteContentService;
use App\Services\TreasuryService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The faction's books, open to everyone and read-only.
 */
class TreasuryController extends Controller
{
    public function __construct(
        private readonly SiteContentService $siteContent,
        private readonly SeoMetaBuilder $seo,
        private readonly TreasuryService $treasury,
    ) {}

    public function index(): Response
    {
        $week = $this->treasury->weeks()->first();

        return $this->page('Treasury/Index', '/treasury', 'Dashboard Kas', [
            'balances' => $this->treasury->balances(),
            'week' => $week,
            'deposits' => $this->treasury->deposits($week),
            'latest' => $this->treasury->latest(6),
        ]);
    }

    public function deposits(Request $request): Response
    {
        $weeks = $this->treasury->weeks();
        $week = $request->has('week') ? $weeks->firstWhere('id', $request->integer('week')) : $weeks->first();
        abort_if($request->has('week') && $week === null, 404);

        return $this->page('Treasury/Deposits', '/treasury/deposits', 'Setoran Mingguan', [
            'weeks' => $weeks,
            'week' => $week,
            'deposits' => $this->treasury->deposits($week),
        ]);
    }

    public function cash(Request $request): Response
    {
        return $this->ledger($request, 'cash', '/treasury/cash', 'Arus Kas');
    }

    public function inventory(Request $request): Response
    {
        return $this->ledger($request, 'inventory', '/treasury/inventory', 'Arus Inventaris');
    }

    private function ledger(Request $request, string $kind, string $path, string $title): Response
    {
        $filters = $this->treasury->filters($request);

        return $this->page('Treasury/Ledger', $path, $title, [
            'kind' => $kind,
            'balances' => $this->treasury->balances(),
            'transactions' => $this->treasury->transactions($kind, $filters),
            'filters' => $filters,
        ]);
    }

    /**
     * @param  array<string, mixed>  $props
     */
    private function page(string $component, string $path, string $title, array $props): Response
    {
        $content = $this->siteContent->getPublicContent();
        $brand = (string) data_get($content, 'brand.name');
        $seo = $this->seo->forPage($content, $path, "{$title} — {$brand}", "{$title} {$brand}, terbuka untuk anggota dan publik.");

        return Inertia::render($component, [...$props, 'seo' => $seo])->withViewData(['seo' => $seo]);
    }
}
