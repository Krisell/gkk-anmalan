<?php

namespace App\Http\Controllers;

use App\Models\AnnualMeeting;
use App\Models\Document;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** The formal notice (kallelse) to the annual meeting. */
class AnnualMeetingNoticeController extends Controller
{
    /** Open to everyone with the link once it is published. Until then admins can preview it. */
    public function show(int $year)
    {
        $meeting = AnnualMeeting::firstWhere('year', $year);
        $isAdmin = \in_array(auth()->user()?->role, ['admin', 'superadmin']);

        abort_unless($meeting?->notice_published_at || ($isAdmin && $meeting?->noticeIsComplete()), 404);

        return view('annual-meeting-notice', ['meeting' => $meeting, 'isAdmin' => $isAdmin]);
    }

    public function update(Request $request, int $year)
    {
        $data = $request->validate([
            'time' => 'required|date_format:H:i',
            'location' => 'required|string|max:255',
            'documents_location' => 'required|string|max:255',
            'matters' => 'present|array',
            'matters.*' => 'nullable|string|max:1000',
        ]);
        $data['matters'] = collect($data['matters'])->map(fn ($matter) => \trim((string) $matter))->filter()->values()->all();

        $meeting = AnnualMeeting::where('year', $year)->firstOrFail();
        abort_if($meeting->notice_published_at !== null, 409, 'Avpublicera kallelsen för att göra ändringar.');

        $meeting->update($data);

        return $meeting->present();
    }

    public function publish(Request $request, int $year)
    {
        $data = $request->validate([
            // The notice is for every member, so it can't be put in a folder only admins see.
            'document_folder_id' => ['required', 'integer', Rule::exists('document_folders', 'id')->where(fn ($query) => $query->where('only_administrators', false))],
            'name' => 'required|string|max:255',
        ]);

        $meeting = AnnualMeeting::where('year', $year)->firstOrFail();
        abort_if($meeting->notice_published_at !== null, 409, 'Kallelsen är redan publicerad.');
        abort_unless($meeting->noticeIsComplete(), 422, 'Fyll i alla uppgifter i kallelsen först.');

        DB::transaction(function () use ($meeting, $data) {
            $document = Document::create([...$data, 'url' => $meeting->noticeUrl()]);
            $meeting->update(['notice_published_at' => now(), 'notice_document_id' => $document->id]);
        });

        return $meeting->present();
    }

    public function unpublish(int $year)
    {
        $meeting = AnnualMeeting::where('year', $year)->firstOrFail();

        DB::transaction(function () use ($meeting) {
            $meeting->noticeDocument?->delete();
            $meeting->update(['notice_published_at' => null, 'notice_document_id' => null]);
        });

        return $meeting->present();
    }
}
