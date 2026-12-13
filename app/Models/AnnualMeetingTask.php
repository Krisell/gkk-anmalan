<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A checked off preparation for an annual meeting.
 *
 * @property string $key
 * @property Carbon $created_at
 */
class AnnualMeetingTask extends Model
{
    protected $guarded = [];

    /** @return BelongsTo<User, $this> */
    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }
}
