<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\YearPlanItem;
use App\Services\YearPlan;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * The club's plan for the year (årshjulet). Every change is in the activity log and answers with all items as they are
 * after it.
 */
class YearPlanController extends Controller
{
    public function index()
    {
        return Inertia::render('Admin/YearPlan', ['initialItems' => YearPlan::items()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        return $this->logged('year-plan-created', new YearPlanItem, fn (YearPlanItem $item) => $item->fill($data)->save());
    }

    public function update(Request $request, YearPlanItem $item)
    {
        $data = $this->validated($request);

        return $this->logged('year-plan-updated', $item, function () use ($item, $data) {
            $item->update($data);

            // An item for a single year has its date on the item itself.
            if (! $item->repeats_yearly) {
                $item->dates()->delete();
            }
        });
    }

    public function destroy(YearPlanItem $item)
    {
        return $this->logged('year-plan-deleted', $item, fn () => $item->delete());
    }

    /** Sets the date decided for one year. */
    public function decide(Request $request, YearPlanItem $item, int $year)
    {
        abort_unless($item->repeats_yearly, 422, 'Bara det som återkommer varje år kan få ett datum per år.');

        $dates = $this->validatedDates($request);
        $startYear = Carbon::parse($dates['starts_on'])->year;

        if ($startYear !== $year && ! ($item->crossesNewYear() && $startYear === $year + 1)) {
            throw ValidationException::withMessages(['starts_on' => "Datumet måste vara under {$year}."]);
        }

        return $this->logged(
            'year-plan-date-decided',
            $item,
            fn () => $item->dates()->updateOrCreate(['year' => $year], $dates),
            $year,
        );
    }

    /** Goes back to the usual time of the year. */
    public function undecide(YearPlanItem $item, int $year)
    {
        return $this->logged(
            'year-plan-date-removed',
            $item,
            fn () => $item->dates()->where('year', $year)->delete(),
            $year,
        );
    }

    public function complete(YearPlanItem $item, int $year)
    {
        abort_unless($item->datesIn($year) !== null, 422, 'Det är inte planerat det året.');

        return $this->logged('year-plan-completed', $item, function () use ($item, $year) {
            $status = $item->statuses()->firstOrNew(['year' => $year]);

            // Keeps who checked it off first, if two people do it at the same time.
            if (! $status->completed_at) {
                $status->fill(['completed_at' => now(), 'completed_by' => auth()->id()])->save();
            }
        }, $year);
    }

    public function uncomplete(YearPlanItem $item, int $year)
    {
        return $this->logged(
            'year-plan-uncompleted',
            $item,
            fn () => $item->statuses()->where('year', $year)->update(['completed_at' => null, 'completed_by' => null]),
            $year,
        );
    }

    /**
     * Makes the change and logs it with the item as it was before and after, unless nothing changed.
     *
     * @param  callable(YearPlanItem): mixed  $change
     * @param  ?int  $year  If the change is only about one year
     * @return list<array<string, mixed>>
     */
    private function logged(string $action, YearPlanItem $item, callable $change, ?int $year = null): array
    {
        DB::transaction(function () use ($action, $item, $change, $year) {
            $before = $item->exists ? $item->snapshot() : null;
            $change($item);
            $after = $item->exists ? $item->snapshot() : null;

            if ($before === $after) {
                return;
            }

            ActivityLog::create([
                'performed_by' => auth()->id(),
                'action' => $action,
                'data' => \json_encode([
                    'item_id' => $item->id,
                    'title' => $item->title,
                    'year' => $year,
                    'before' => $before,
                    'after' => $after,
                ]),
            ]);
        });

        return YearPlan::items();
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return [
            ...$request->validate([
                'title' => 'required|string|max:255',
                'category' => ['required', Rule::in(YearPlanItem::CATEGORIES)],
                'description' => 'nullable|string|max:5000',
                'repeats_yearly' => 'required|boolean',
                'approximate' => 'required|boolean',
                'remind_days_before' => 'nullable|integer|between:1,60',
            ], ['title.required' => 'Fyll i vad det gäller.']),
            ...$this->validatedDates($request),
        ];
    }

    /** @return array{starts_on: string, ends_on: string} */
    private function validatedDates(Request $request): array
    {
        $dates = $request->validate([
            'starts_on' => 'required|date_format:Y-m-d',
            'ends_on' => 'required|date_format:Y-m-d|after_or_equal:starts_on',
        ], [
            'starts_on.*' => 'Fyll i ett startdatum.',
            'ends_on.after_or_equal' => 'Slutet kan inte vara före början.',
            'ends_on.*' => 'Fyll i ett slutdatum.',
        ]);

        // Otherwise one year's would run into the next.
        if (Carbon::parse($dates['ends_on'])->gte(Carbon::parse($dates['starts_on'])->addYear())) {
            throw ValidationException::withMessages(['ends_on' => 'Perioden måste vara kortare än ett år.']);
        }

        return $dates;
    }
}
