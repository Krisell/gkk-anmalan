<?php

namespace Database\Factories;

use App\Models\CleaningPeriod;
use Illuminate\Database\Eloquent\Factories\Factory;

/** An active period that starts this week. */
class CleaningPeriodFactory extends Factory
{
    protected $model = CleaningPeriod::class;

    public function definition()
    {
        return [
            'starts_on' => today()->startOfWeek(),
            'ends_on' => today()->startOfWeek()->addDays(13),
            'activated_at' => now(),
        ];
    }

    public function draft()
    {
        return $this->state(fn () => ['activated_at' => null]);
    }

    /** Starts the given number of days from now, whichever weekday that is. */
    public function startsIn(int $days)
    {
        return $this->state(fn () => [
            'starts_on' => today()->addDays($days),
            'ends_on' => today()->addDays($days + 13),
        ]);
    }
}
