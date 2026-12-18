<?php

namespace App\Models;

use Database\Factories\RecruitmentApplicationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $ic_name
 * @property int|null $ooc_age
 * @property string $discord_tag
 * @property string $whatsapp
 * @property string $active_hours
 * @property string $rp_experience
 * @property string $reason
 * @property string $status
 * @property string $admin_notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['ic_name', 'ooc_age', 'discord_tag', 'whatsapp', 'active_hours', 'rp_experience', 'reason', 'status', 'admin_notes'])]
class RecruitmentApplication extends Model
{
    /** @use HasFactory<RecruitmentApplicationFactory> */
    use HasFactory;

    public const STATUSES = ['pending', 'interview', 'accepted', 'rejected'];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
        'admin_notes' => '',
        'active_hours' => '',
        'rp_experience' => '',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ooc_age' => 'integer',
        ];
    }
}
