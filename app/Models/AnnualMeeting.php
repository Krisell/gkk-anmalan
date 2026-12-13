<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * The club's annual meeting (årsmöte) for a year, with the preparations the board has checked off.
 *
 * @property int $year
 * @property ?Carbon $date
 */
class AnnualMeeting extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'date' => 'date:Y-m-d',
        ];
    }

    /** @return HasMany<AnnualMeetingTask, $this> */
    public function tasks(): HasMany
    {
        return $this->hasMany(AnnualMeetingTask::class);
    }
}
