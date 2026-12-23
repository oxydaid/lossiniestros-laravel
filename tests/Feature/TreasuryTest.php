<?php

use App\Models\Member;
use App\Models\TreasuryDeposit;
use App\Models\TreasuryTransaction;
use App\Models\TreasuryWeek;
use App\Models\User;
use App\Services\BackupService;
use App\Services\TreasuryService;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    Cache::flush();
    $this->withoutVite();
});

function weekInput(array $overrides = []): array
{
    return ['name' => 'Minggu 1', 'recap_on' => '2026-12-19', 'target_cash' => 15000, 'target_material' => 0, 'target_leather' => 0, ...$overrides];
}

function transactionInput(array $overrides = []): array
{
    return ['kind' => 'cash', 'direction' => 'in', 'amount' => 132000, 'happened_on' => '2026-12-19', 'category' => 'Iuran', 'description' => 'Kas ALL mem', ...$overrides];
}

function officer(?Member $member = null): User
{
    return User::factory()->create(['role' => 'officer', 'member_id' => $member?->id]);
}

it('opens a week with every active member on the general target', function (): void {
    Member::factory()->create(['ic_name' => 'Second', 'display_order' => 2]);
    Member::factory()->create(['ic_name' => 'First', 'display_order' => 1]);
    Member::factory()->retired()->create();

    $this->actingAs(officer())->post(route('admin.treasury.weeks.store'), weekInput())->assertSessionHasNoErrors();

    expect(TreasuryDeposit::query()->orderBy('id')->pluck('target_cash', 'member_name')->all())
        ->toBe(['First' => 15000, 'Second' => 15000]);
});

it('moves members to a new general target but keeps personal targets', function (): void {
    Member::factory()->create(['ic_name' => 'Normal']);
    $special = Member::factory()->create(['ic_name' => 'Special']);
    $this->actingAs(officer())->post(route('admin.treasury.weeks.store'), weekInput());
    $week = TreasuryWeek::sole();
    $week->deposits()->where('member_id', $special->id)->update(['target_cash' => 0, 'target_material' => 200]);

    $this->put(route('admin.treasury.weeks.update', $week), weekInput(['target_cash' => 20000]))->assertSessionHasNoErrors();

    expect($week->deposits()->pluck('target_cash', 'member_name')->all())->toEqual(['Normal' => 20000, 'Special' => 0]);
});

it('adds a member who joined later without touching the others', function (): void {
    Member::factory()->create();
    $this->actingAs(officer())->post(route('admin.treasury.weeks.store'), weekInput());
    $week = TreasuryWeek::sole();
    $week->deposits()->update(['cash' => 15000]);
    Member::factory()->create();

    $this->post(route('admin.treasury.weeks.members', $week));
    $this->post(route('admin.treasury.weeks.members', $week));

    expect($week->deposits()->count())->toBe(2)
        ->and((int) $week->deposits()->sum('cash'))->toBe(15000);
});

it('saves deposits of its own week only and shows who has paid', function (): void {
    Member::factory()->count(2)->create();
    $this->actingAs(officer());
    $this->post(route('admin.treasury.weeks.store'), weekInput());
    $this->post(route('admin.treasury.weeks.store'), weekInput(['name' => 'Minggu 2', 'recap_on' => '2026-12-26']));
    [$first, $second] = TreasuryWeek::query()->orderBy('id')->get()->all();
    $row = fn (TreasuryDeposit $deposit, int $cash): array => [
        'id' => $deposit->id, 'target_cash' => 15000, 'target_material' => 0, 'target_leather' => 0,
        'cash' => $cash, 'material' => 0, 'leather' => 0, 'note' => null,
    ];
    $own = $first->deposits()->orderBy('id')->first();
    $foreign = $second->deposits()->first();

    $this->put(route('admin.treasury.weeks.deposits', $first), ['rows' => [$row($own, 15000), $row($foreign, 999)]])
        ->assertSessionHasNoErrors();

    expect($foreign->fresh()->cash)->toBe(0);
    $this->get(route('treasury.deposits', ['week' => $first->id]))->assertInertia(fn (Assert $page) => $page
        ->component('Treasury/Deposits')
        ->where('week.name', 'Minggu 1')
        ->where('deposits.0.is_paid', true)
        ->where('deposits.1.is_paid', false));
    $this->get(route('treasury.deposits'))->assertInertia(fn (Assert $page) => $page->where('week.name', 'Minggu 2'));
    $this->get(route('treasury.deposits', ['week' => 999999]))->assertNotFound();

    $this->put(route('admin.treasury.weeks.deposits', $first), ['rows' => [$row($own, -1)]])
        ->assertSessionHasErrors('rows.0.cash');
});

it('adds deposits and the ledger up to one balance per item', function (): void {
    $week = TreasuryWeek::create(weekInput());
    $week->deposits()->forceCreate(['member_name' => 'A', 'cash' => 105000, 'material' => 200]);
    $this->actingAs(officer());
    foreach ([
        [],
        ['direction' => 'out', 'amount' => 37000],
        ['kind' => 'inventory', 'item' => 'material', 'amount' => 5000],
        ['kind' => 'inventory', 'item' => 'AK-47', 'amount' => 3],
        ['kind' => 'inventory', 'item' => ' ak-47', 'amount' => 1, 'direction' => 'out'],
    ] as $overrides) {
        $this->post(route('admin.treasury.transactions.store'), transactionInput($overrides))->assertSessionHasNoErrors();
    }

    expect(app(TreasuryService::class)->balances())->toBe([
        'cash' => ['item' => 'Kas', 'in' => 132000, 'deposits' => 105000, 'out' => 37000, 'balance' => 200000],
        'inventory' => [
            ['item' => 'Material', 'in' => 5000, 'deposits' => 200, 'out' => 0, 'balance' => 5200],
            ['item' => 'Kulit', 'in' => 0, 'deposits' => 0, 'out' => 0, 'balance' => 0],
            ['item' => 'AK-47', 'in' => 3, 'deposits' => 0, 'out' => 1, 'balance' => 2],
        ],
    ]);
});

it('refuses bad transactions', function (array $input, string $field): void {
    $this->actingAs(officer())->post(route('admin.treasury.transactions.store'), transactionInput($input))
        ->assertSessionHasErrors($field);
    expect(TreasuryTransaction::count())->toBe(0);
})->with([
    'zero amount' => [['amount' => 0], 'amount'],
    'unknown direction' => [['direction' => 'x'], 'direction'],
    'goods without a name' => [['kind' => 'inventory'], 'item'],
    'money booked as goods' => [['kind' => 'inventory', 'item' => 'kas'], 'item'],
]);

it('records the character name, never the login name', function (): void {
    $member = Member::factory()->create(['ic_name' => 'Alex Mukidi']);
    $this->actingAs(officer($member))->post(route('admin.treasury.transactions.store'), transactionInput());
    $this->actingAs(User::factory()->create(['name' => 'secret.login', 'role' => 'admin']))
        ->post(route('admin.treasury.transactions.store'), transactionInput());

    expect(TreasuryTransaction::query()->orderBy('id')->pluck('recorded_by')->all())->toBe(['Alex Mukidi', 'Admin']);
});

it('shows the books to visitors, each ledger on its own page', function (): void {
    foreach (['cash' => 'Kas', 'inventory' => 'Kulit'] as $kind => $item) {
        TreasuryTransaction::create([...transactionInput(['kind' => $kind]), 'item' => $item, 'recorded_by' => 'Admin']);
    }

    $this->get(route('treasury.index'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Treasury/Index')->where('week', null)->has('latest', 2));
    $this->get(route('treasury.deposits'))->assertOk();
    $this->get(route('treasury.cash'))->assertInertia(fn (Assert $page) => $page
        ->component('Treasury/Ledger')->has('transactions.data', 1)->where('transactions.data.0.item', 'Kas'));
    $this->get(route('treasury.inventory', ['q' => 'kul']))->assertInertia(fn (Assert $page) => $page
        ->has('transactions.data', 1)->where('transactions.data.0.item', 'Kulit'));
    $this->get(route('treasury.cash', ['direction' => 'out']))->assertInertia(fn (Assert $page) => $page->has('transactions.data', 0));
});

it('lists the latest transactions by date, not by entry order', function (): void {
    foreach ([['cash', '2026-12-18'], ['inventory', '2026-12-19'], ['cash', '2026-12-19'], ['inventory', '2026-12-01']] as [$kind, $date]) {
        TreasuryTransaction::create([...transactionInput(['kind' => $kind, 'happened_on' => $date, 'description' => "{$kind} {$date}"]), 'item' => 'X', 'recorded_by' => 'Admin']);
    }

    expect(app(TreasuryService::class)->latest(3)->pluck('description')->all())
        ->toBe(['cash 2026-12-19', 'inventory 2026-12-19', 'cash 2026-12-18']);
});

it('lets officers write but only admins erase', function (): void {
    $week = TreasuryWeek::create(weekInput());
    $transaction = TreasuryTransaction::create([...transactionInput(), 'item' => 'Kas', 'recorded_by' => 'Admin']);

    $this->post(route('admin.treasury.transactions.store'), transactionInput())->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create(['role' => 'member']))
        ->post(route('admin.treasury.transactions.store'), transactionInput())->assertForbidden();

    $this->actingAs(officer());
    foreach (['weeks.index', 'cash', 'inventory'] as $page) {
        $this->get(route("admin.treasury.{$page}"))->assertOk();
    }
    $this->delete(route('admin.treasury.transactions.destroy', $transaction))->assertForbidden();
    $this->delete(route('admin.treasury.weeks.destroy', $week))->assertForbidden();

    $this->actingAs(User::factory()->create(['role' => 'admin']));
    $this->delete(route('admin.treasury.transactions.destroy', $transaction));
    $this->delete(route('admin.treasury.weeks.destroy', $week));
    expect(TreasuryTransaction::count() + TreasuryWeek::count())->toBe(0);
});

it('carries the books through a backup, and an older backup leaves them alone', function (): void {
    $week = TreasuryWeek::create(weekInput());
    $week->deposits()->forceCreate(['member_name' => 'A', 'cash' => 15000, 'note' => 'ok']);
    TreasuryTransaction::create([...transactionInput(), 'item' => 'Kas', 'recorded_by' => 'Admin']);
    $service = app(BackupService::class);
    $export = json_decode((string) json_encode($service->export()), true);
    $before = app(TreasuryService::class)->balances();

    TreasuryWeek::query()->delete();
    TreasuryTransaction::query()->delete();
    $service->restore($export);
    expect(app(TreasuryService::class)->balances())->toBe($before)
        ->and(TreasuryWeek::sole()->recap_on->toDateString())->toBe('2026-12-19');

    unset($export['data']['treasury']);
    $service->restore($export);
    expect(app(TreasuryService::class)->balances())->toBe($before);
});

it('records who edited a transaction, and keeps the original recorder', function (): void {
    $author = Member::factory()->create(['ic_name' => 'Alex Mukidi']);
    $editor = Member::factory()->create(['ic_name' => 'Bella Rossi']);
    $this->actingAs(officer($author))->post(route('admin.treasury.transactions.store'), transactionInput());
    $transaction = TreasuryTransaction::sole();
    expect($transaction->edited_by)->toBeNull();

    $this->actingAs(officer($editor))
        ->put(route('admin.treasury.transactions.update', $transaction), transactionInput(['amount' => 500]))
        ->assertSessionHasNoErrors();

    expect($transaction->refresh()->recorded_by)->toBe('Alex Mukidi')
        ->and($transaction->edited_by)->toBe('Bella Rossi');
});
