<?php

namespace App\Models;

use App\Observers\LookupObserver;
use Database\Factories\RankFactory;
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
 * @property string $name
 * @property int $hierarchy_level
 * @property string $description
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Table('ranks')]
#[Fillable(['name', 'hierarchy_level', 'description'])]
#[ObservedBy([LookupObserver::class])]
class Rank extends Model
{
    /** @use HasFactory<RankFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'hierarchy_level' => 'integer',
        ];
    }

    /**
     * @param  Builder<Rank>  $query
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy('hierarchy_level')->orderBy('id');
    }
}
