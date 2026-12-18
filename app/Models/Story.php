<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * @property int $id
 * @property string $title
 * @property Carbon|null $story_date
 * @property string $participants
 * @property string $narrative
 * @property list<array{image_url: string, text: string}> $panels
 */
#[Fillable(['title', 'story_date', 'participants', 'narrative', 'panels'])]
class Story extends Model
{
    public const SUMMARY_CACHE = 'stories.summaries';

    protected static function booted(): void
    {
        // Covers admin saves and deletes; the 1 h TTL covers a backup restore.
        $flush = fn () => Cache::forget(self::SUMMARY_CACHE);
        static::saved($flush);
        static::deleted($flush);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'story_date' => 'date:Y-m-d',
            'panels' => 'array',
        ];
    }

    /**
     * Newest first; undated stories go last.
     *
     * @param  Builder<Story>  $query
     */
    #[Scope]
    protected function newest(Builder $query): void
    {
        $query->orderByDesc('story_date')->orderByDesc('id');
    }

    /**
     * @return array{id: int, title: string, story_date: ?string, participants: string, cover_url: string, panel_count: int}
     */
    public function summary(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'story_date' => $this->story_date?->format('Y-m-d'),
            'participants' => $this->participants,
            'cover_url' => $this->panels[0]['image_url'] ?? '',
            'panel_count' => count($this->panels),
        ];
    }
}
