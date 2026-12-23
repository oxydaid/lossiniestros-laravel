<?php

namespace App\Services;

use App\Models\Member;
use App\Models\User;
use Illuminate\Support\Str;

class MemberAccountService
{
    /**
     * Create the member's login, or give the existing one a new password: the admin's own,
     * or a random one (bulk command). The plain password is only available from this return value.
     *
     * @return array{username: string, password: string}
     */
    public function issue(Member $member, ?string $password = null): array
    {
        $user = User::query()->firstWhere('member_id', $member->id);
        if ($user === null) {
            $username = $this->freeUsername($member->ic_name);
            $user = new User(['member_id' => $member->id, 'role' => 'member', 'name' => $username, 'email' => "{$username}@member.local"]);
        }

        $password ??= Str::password(12, symbols: false);
        $user->password = $password;
        $user->setRememberToken(Str::random(60));
        $user->save();

        return ['username' => $user->name, 'password' => $password];
    }

    private function freeUsername(string $icName): string
    {
        $base = Str::limit(Str::slug($icName, '.') ?: 'member', 40, '');
        $username = $base;

        for ($i = 2; User::query()->where('name', $username)->orWhere('email', "{$username}@member.local")->exists(); $i++) {
            $username = $base.$i;
        }

        return $username;
    }
}
