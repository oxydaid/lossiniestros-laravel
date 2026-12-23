<?php

use App\Models\Member;
use App\Models\User;
use App\Services\BackupService;
use App\Services\MemberAccountService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => Cache::flush());

function memberAccount(Member $member): User
{
    $login = app(MemberAccountService::class)->issue($member);

    return User::query()->where('name', $login['username'])->firstOrFail();
}

it('creates one login per member and the printed password works', function (): void {
    $member = Member::factory()->create(['ic_name' => 'Jack Guns']);

    $login = app(MemberAccountService::class)->issue($member);
    $this->artisan('members:accounts')->assertSuccessful();

    expect($login['username'])->toBe('jack.guns')
        ->and(User::query()->where('member_id', $member->id)->count())->toBe(1);
    $this->post(route('admin.login.store'), ['login' => 'jack.guns', 'password' => $login['password']])
        ->assertRedirect(route('profile.show'));
});

it('keeps member accounts out of the admin area', function (string $routeName): void {
    $this->actingAs(memberAccount(Member::factory()->create()))
        ->get(route($routeName))
        ->assertForbidden();
})->with(['admin.dashboard', 'admin.members.index', 'admin.backup.index', 'admin.backup.download']);

it('lets a member change their own name, bio and photo but not their rank', function (): void {
    Storage::fake('public');
    $member = Member::factory()->create(['rank' => 'Insider']);
    $other = Member::factory()->create(['ic_name' => 'Orang Lain']);
    $user = memberAccount($member);

    $this->actingAs($user)->get(route('profile.show'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Profile')->where('member.id', $member->id));
    $this->actingAs($user)->post(route('profile.update'), [
        'id' => $other->id,
        'ic_name' => 'Nama Baru',
        'bio' => 'Halo',
        'rank' => 'El Patrón',
        'avatar' => UploadedFile::fake()->image('a.jpg', 100, 120),
    ])->assertSessionHasNoErrors();

    expect($member->fresh())->ic_name->toBe('Nama Baru')->rank->toBe('Insider')
        ->and($member->fresh()->avatar_url)->toStartWith('/storage/uploads/')
        ->and($other->fresh()->ic_name)->toBe('Orang Lain');
});

it('changes the password only with the current one', function (): void {
    $user = memberAccount(Member::factory()->create());
    $user->update(['password' => 'lama-rahasia']);
    $new = ['password' => 'baru-rahasia', 'password_confirmation' => 'baru-rahasia'];

    $this->actingAs($user)->put(route('profile.password'), ['current_password' => 'salah', ...$new])
        ->assertSessionHasErrors('current_password');
    $this->actingAs($user)->put(route('profile.password'), ['current_password' => 'lama-rahasia', ...$new])
        ->assertSessionHasNoErrors();

    expect(Hash::check('baru-rahasia', $user->fresh()->password))->toBeTrue();
});

it('lets an admin issue a login and removes it with the member', function (): void {
    $member = Member::factory()->create();

    $this->actingAs(User::factory()->create())
        ->post(route('admin.members.account', $member), ['password' => 'pilihan-admin'])
        ->assertSessionHas('account.password', 'pilihan-admin');
    $this->assertDatabaseHas('users', ['member_id' => $member->id]);
    $this->post(route('admin.members.account', $member), ['password' => 'pendek'])->assertSessionHasErrors('password');

    $member->delete();
    $this->assertDatabaseMissing('users', ['member_id' => $member->id]);
});

it('lets an officer run the panel but nothing else', function (): void {
    // One browser session per user, or AuthenticateSession signs the next one out.
    $as = function (User $user) {
        $this->flushSession();

        return $this->actingAs($user);
    };
    $member = Member::factory()->create();
    $user = memberAccount($member);
    $admin = User::factory()->create();

    $as($user)->get(route('admin.gallery.index'))->assertForbidden();
    $as($admin)->put(route('admin.members.role', $member), ['role' => 'admin'])->assertSessionHasErrors('role');
    $as($admin)->put(route('admin.members.role', $member), ['role' => 'officer'])->assertSessionHasNoErrors();

    $officer = $user->fresh();
    foreach (['admin.gallery.index', 'admin.ssrp.index', 'admin.recruitment.index'] as $allowed) {
        $as($officer)->get(route($allowed))->assertOk();
    }
    foreach (['admin.dashboard', 'admin.members.index', 'admin.backup.download', 'admin.content'] as $denied) {
        $as($officer)->get(route($denied))->assertForbidden();
    }
    $as($officer)->put(route('admin.members.role', $member), ['role' => 'member'])->assertForbidden();
});

it('keeps an account after restore only when the id is still the same character', function (): void {
    $kept = Member::factory()->create(['ic_name' => 'Tetap']);
    $swapped = Member::factory()->create(['ic_name' => 'Lama']);
    memberAccount($kept);
    memberAccount($swapped);

    $backup = app(BackupService::class)->export();
    $backup['data']['members'][1]['ic_name'] = 'Orang Berbeda';
    app(BackupService::class)->restore($backup);

    $this->assertDatabaseHas('users', ['member_id' => $kept->id]);
    $this->assertDatabaseMissing('users', ['member_id' => $swapped->id]);
});

it('asks members for 8 characters but keeps the strict rules for admins', function (): void {
    // What production uses (minus the breach lookup, which needs the network).
    Password::defaults(fn () => Password::min(12)->mixedCase()->numbers()->symbols());
    // Static, so reset it for the tests that run after this one.
    $this->beforeApplicationDestroyed(fn () => Password::$defaultCallback = null);
    $member = Member::factory()->create();
    $admin = User::factory()->create(['role' => 'admin', 'password' => 'lama-rahasia']);

    $this->actingAs($admin)->post(route('admin.members.account', $member), ['password' => 'simpel88'])
        ->assertSessionHasNoErrors();
    $this->put(route('profile.password'), ['current_password' => 'lama-rahasia', 'password' => 'simpel88', 'password_confirmation' => 'simpel88'])
        ->assertSessionHasErrors('password');
    $this->post(route('admin.users.store'), ['name' => 'opsir', 'email' => 'opsir@example.com', 'role' => 'officer', 'password' => 'simpel88'])
        ->assertSessionHasNoErrors();
    $this->post(route('admin.users.store'), ['name' => 'bos', 'email' => 'bos@example.com', 'role' => 'admin', 'password' => 'simpel88'])
        ->assertSessionHasErrors('password');

    $user = User::query()->where('member_id', $member->id)->sole();
    $this->actingAs($user)->put(route('profile.password'), ['current_password' => 'simpel88', 'password' => 'baru1234', 'password_confirmation' => 'baru1234'])
        ->assertSessionHasNoErrors();
});
