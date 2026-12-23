<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property string $title
 * @property Carbon|null $story_date
 * @property string $participants
 * @property string $narrative
 * @property string $cover_url
 * @property int $panel_count
 * @property int|null $chapter only present on rows read through chaptered()
 * @property list<array{image_url: string, text: string, text_bottom?: string, chat_scale?: int}> $panels text sits at the top of the screenshot, text_bottom at the bottom; chat_scale is the chat size in percent (80-130)
 */
#[Fillable(['title', 'story_date', 'participants', 'narrative', 'panels'])]
class Story extends Model
{
    protected static function booted(): void
    {
        // Keeps the list columns in step with the panels, so lists never have to read the panels.
        static::saving(function (Story $story): void {
            $story->cover_url = (string) ($story->panels[0]['image_url'] ?? '');
            $story->panel_count = count($story->panels);
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'story_date' => 'date:Y-m-d',
            'panels' => 'array',
            'chapter' => 'integer',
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
     * Light list rows (no panels) numbered as chapters: 1 is the oldest story, undated ones come first.
     * The number is counted over all stories, so filtering a list never renumbers it.
     *
     * @return Builder<Story>
     */
    public static function chaptered(): Builder
    {
        $numbered = DB::table('stories')
            ->select(['id', 'title', 'story_date', 'participants', 'cover_url', 'panel_count'])
            ->selectRaw('ROW_NUMBER() OVER (ORDER BY story_date, id) AS chapter');

        return self::query()->fromSub($numbered, 'stories');
    }
}
