<?php

namespace App\Http\Controllers;

use App\Models\CleaningPeriod;
use App\Services\CleaningPicks;
use Inertia\Inertia;

/** The cleaning schedule as the members see it. */
class CleaningController extends Controller
{
    public function index()
    {
        return Inertia::render('Member/Cleaning', [
            'periods' => CleaningPeriod::active()->notEnded()->with('cleaners', 'doneTasks.user')->orderBy('starts_on')->get()->map->summary(),
            'own' => CleaningPeriod::toTickOffBy(auth()->user())?->summary(),
            'picking' => CleaningPicks::forMember(auth()->user()),
            'supplies' => CleaningPeriod::SUPPLIES,
            'user' => auth()->user(),
        ]);
    }

    public function pick(CleaningPeriod $period)
    {
        abort_if(auth()->user()->exempt_from_cleaning, 403);

        $problem = CleaningPicks::pick($period, auth()->user());

        return response()->json(
            ['message' => $problem, 'picking' => CleaningPicks::forMember(auth()->user())],
            $problem ? 409 : 200,
        );
    }

    public function removePick()
    {
        if (CleaningPeriod::openForPicks()->exists()) {
            CleaningPicks::remove(auth()->user());
        }

        return ['picking' => CleaningPicks::forMember(auth()->user())];
    }

    public function tickOff(CleaningPeriod $period, string $task)
    {
        $this->authorizeTasks($period);

        $period->doneTasks()->firstOrCreate(['task' => $task], ['user_id' => auth()->id()]);

        return $period->tasks();
    }

    public function untick(CleaningPeriod $period, string $task)
    {
        $this->authorizeTasks($period);

        $period->doneTasks()->where('task', $task)->delete();

        return $period->tasks();
    }

    /** Only the group itself can say what it has done. */
    private function authorizeTasks(CleaningPeriod $period): void
    {
        abort_unless((bool) CleaningPeriod::toTickOffBy(auth()->user())?->is($period), 403);
    }
}
