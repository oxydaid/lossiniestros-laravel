<?php

namespace App\Models;

use Database\Factories\LeaveRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A notice a member sent to High Command; kept so the history survives Discord.
 *
 * @property int $id
 * @property int|null $member_id
 * @property string $member_name
 * @property Carbon $starts_on
 * @property Carbon $ends_on
 * @property string $reason
 * @property string|null $proof_url
 * @property Carbon|null $created_at
 */
#[Fillable(['member_id', 'member_name', 'starts_on', 'ends_on', 'reason', 'proof_url'])]
class LeaveRequest extends Model
{
    /** @use HasFactory<LeaveRequestFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_on' => 'date:Y-m-d',
            'ends_on' => 'date:Y-m-d',
        ];
    }
}
