<?php

namespace App\Http\Controllers;

use App\Firebase;
use App\Models\AnnualMeeting;
use App\Models\DocumentFolder;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AnnualMeetingController extends Controller
{
    public function index()
    {
        return Inertia::render('Admin/AnnualMeeting', [
            'initialMeetings' => AnnualMeeting::with(['tasks.completedBy', 'noticeDocument', 'documents.document'])
                ->orderBy('year')
                ->get()
                ->map(fn (AnnualMeeting $meeting) => $meeting->present()),
            'jwt' => Firebase::makeAdminJwt(),
            'folders' => DocumentFolder::where('only_administrators', false)->orderBy('order')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, int $year)
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', "after_or_equal:{$year}-01-01", "before_or_equal:{$year}-12-31"],
        ]);

        $meeting = AnnualMeeting::firstOrNew(['year' => $year]);
        abort_if($meeting->notice_published_at !== null, 409, 'Kallelsen är publicerad. Avpublicera den för att byta datum.');

        $meeting->fill($data)->save();

        return $meeting->present();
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

        return $meeting->present();
    }
}
