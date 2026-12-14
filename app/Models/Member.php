<?php

namespace App\Models;

use App\Observers\MemberObserver;
use Database\Factories\MemberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $ic_name
 * @property string $avatar_url
 * @property string $division
 * @property string $rank
 * @property string $bio
 * @property bool $is_high_command
 * @property int $display_order
 * @property string $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Table('members')]
#[Fillable(['ic_name', 'avatar_url', 'division', 'rank', 'bio', 'is_high_command', 'display_order', 'status'])]
#[ObservedBy([MemberObserver::class])]
class Member extends Model
{
    /** @use HasFactory<MemberFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_high_command' => 'boolean',
            'display_order' => 'integer',
        ];
    }

    /**
     * @param  Builder<Member>  $query
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy('display_order')->orderBy('id');
    }

    /**
     * @param  Builder<Member>  $query
     */
    #[Scope]
    protected function highCommand(Builder $query): void
    {
        $query->where('is_high_command', true)->ordered();
    }

    /**
     * Portable case-insensitive search and filter across SQLite, MariaDB, and MySQL.
     *
     * @param  Builder<Member>  $query
     * @param  array{search?: ?string, division?: ?string, status?: ?string}  $filters
     */
    #[Scope]
    protected function filter(Builder $query, array $filters): void
    {
        $division = trim((string) ($filters['division'] ?? ''));
        $status = trim((string) ($filters['status'] ?? ''));
        $search = mb_strtolower(trim((string) ($filters['search'] ?? '')));

        $query
            ->when($division !== '' && $division !== 'ALL', fn (Builder $q): Builder => $q->where('division', $division))
            ->when($status !== '' && $status !== 'ALL', fn (Builder $q): Builder => $q->where('status', $status))
            ->when($search !== '', function (Builder $q) use ($search): void {
                $escaped = addcslashes($search, '%_\\');
                $term = "%{$escaped}%";
                $q->where(function (Builder $sub) use ($term): void {
                    $sub->whereRaw('LOWER(ic_name) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(rank) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(division) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(COALESCE(bio, \'\')) LIKE ?', [$term]);
                });
            });
    }
}
