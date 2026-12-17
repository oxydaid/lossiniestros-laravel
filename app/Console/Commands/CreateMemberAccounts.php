<?php

namespace App\Console\Commands;

use App\Models\Member;
use App\Models\User;
use App\Services\MemberAccountService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('members:accounts')]
#[Description('Create a login for every member that has none and print the passwords once')]
class CreateMemberAccounts extends Command
{
    public function handle(MemberAccountService $accounts): int
    {
        $members = Member::query()
            ->whereNotIn('id', User::query()->whereNotNull('member_id')->select('member_id'))
            ->ordered()
            ->get();

        if ($members->isEmpty()) {
            $this->info('Semua anggota sudah punya akun.');

            return self::SUCCESS;
        }

        $this->table(
            ['Anggota', 'Username', 'Password'],
            $members->map(fn (Member $member): array => [$member->ic_name, ...array_values($accounts->issue($member))])->all(),
        );
        $this->warn('Catat sekarang: password tidak bisa ditampilkan lagi.');

        return self::SUCCESS;
    }
}
