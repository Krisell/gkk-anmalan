<?php

namespace App\Http\Controllers;

use App\Models\AnnualMeeting;
use App\Models\AnnualMeetingTask;
use Illuminate\Http\Request;

class AnnualMeetingController extends Controller
{
    public function index()
    {
        return view('admin.annual-meeting', [
            'meetings' => AnnualMeeting::with('tasks.completedBy')
                ->orderBy('year')
                ->get()
                ->map(fn (AnnualMeeting $meeting) => $this->present($meeting)),
        ]);
    }

    public function update(Request $request, int $year)
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', "after_or_equal:{$year}-01-01", "before_or_equal:{$year}-12-31"],
        ]);

        return $this->present(AnnualMeeting::updateOrCreate(['year' => $year], $data));
    }

    public function updateTask(Request $request, int $year, string $key)
    {
        $completed = $request->validate(['completed' => 'required|boolean'])['completed'];
        $meeting = AnnualMeeting::firstOrCreate(['year' => $year]);

        if ($completed) {
            // Keeps who checked it off first, if two people do it at the same time.
            $meeting->tasks()->firstOrCreate(['key' => $key], ['completed_by' => auth()->id()]);
        } else {
            $meeting->tasks()->where('key', $key)->delete();
        }

        return $this->present($meeting);
    }

    private function present(AnnualMeeting $meeting): array
    {
        $meeting->load('tasks.completedBy');

        return [
            'year' => $meeting->year,
            'date' => $meeting->date?->format('Y-m-d'),
            'tasks' => $meeting->tasks->map(fn (AnnualMeetingTask $task) => [
                'key' => $task->key,
                'completed_by' => $task->completedBy ? "{$task->completedBy->first_name} {$task->completedBy->last_name}" : null,
                'completed_at' => $task->created_at->toIso8601String(),
            ])->values()->all(),
        ];
    }
}
