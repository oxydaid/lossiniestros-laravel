<?php

use App\Models\User;

function staff(string $role = 'admin'): User
{
    return User::factory()->create(['role' => $role]);
}

it('keeps user management admin-only', function (): void {
    $this->actingAs(staff('officer'))->get(route('admin.users.index'))->assertForbidden();
});

it('creates, updates and deletes a staff user', function (): void {
    $admin = staff();

    $this->actingAs($admin)->post(route('admin.users.store'), [
        'name' => 'budi', 'email' => 'budi@example.com', 'role' => 'officer', 'password' => 'secret-pass-1',
    ])->assertRedirect();
    $user = User::query()->where('name', 'budi')->firstOrFail();

    $this->put(route('admin.users.update', $user), ['name' => 'budi', 'email' => 'budi@example.com', 'role' => 'admin', 'password' => ''])
        ->assertRedirect();
    expect($user->refresh()->role)->toBe('admin');

    $this->delete(route('admin.users.destroy', $user))->assertRedirect();
    expect(User::query()->find($user->id))->toBeNull();
});

it('refuses to delete yourself or demote the last admin', function (): void {
    $admin = staff();

    $this->actingAs($admin)->delete(route('admin.users.destroy', $admin));
    $this->put(route('admin.users.update', $admin), ['name' => $admin->name, 'email' => $admin->email, 'role' => 'officer']);

    expect($admin->refresh()->role)->toBe('admin')->and(User::query()->find($admin->id))->not->toBeNull();
});

it('does not touch member accounts', function (): void {
    $member = User::factory()->create(['role' => 'member', 'member_id' => 99]);

    $this->actingAs(staff())->delete(route('admin.users.destroy', $member))->assertNotFound();
});
