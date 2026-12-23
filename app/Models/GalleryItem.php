<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $title
 * @property string $image_url
 * @property string $category
 * @property Carbon|null $taken_at
 * @property bool $is_visible
 */
#[Fillable(['title', 'image_url', 'category', 'taken_at', 'is_visible'])]
class GalleryItem extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'taken_at' => 'date:Y-m-d',
            'is_visible' => 'boolean',
        ];
    }
}
