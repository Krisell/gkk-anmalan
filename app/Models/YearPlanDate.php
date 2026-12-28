<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * The date decided for one year of a plan item that repeats every year.
 *
 * @property int $year
 * @property Carbon $starts_on
 * @property Carbon $ends_on
 */
class YearPlanDate extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'starts_on' => 'date:Y-m-d',
            'ends_on' => 'date:Y-m-d',
        ];
    }
}
