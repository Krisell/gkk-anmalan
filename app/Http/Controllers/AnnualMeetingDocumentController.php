<?php

namespace App\Http\Controllers;

use App\Models\AnnualMeeting;
use App\Models\AnnualMeetingDocument;
use App\Models\Document;
use App\Support\PageHead;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/** The documents for an annual meeting (handlingar), and the page that gathers them. */
class AnnualMeetingDocumentController extends Controller
{
    /** Open to everyone with the link once the notice is published. Until then admins can preview it. */
    public function index(int $year)
    {
        $meeting = AnnualMeeting::with('documents.document')->firstWhere('year', $year);
        $isAdmin = \in_array(auth()->user()?->role, ['admin', 'superadmin']);

        abort_unless($meeting?->date && ($meeting->notice_published_at || $isAdmin), 404);

        return Inertia::render('Site/AnnualMeeting', [
            'year' => $meeting->year,
            'when' => Str::ucfirst($meeting->when()),
            'location' => $meeting->location,
            'noticePublished' => $meeting->notice_published_at !== null,
            'noticeUrl' => $meeting->noticeIsComplete() ? $meeting->noticeUrl() : null,
            'documents' => $meeting->documents->map(fn (AnnualMeetingDocument $item) => $item->document->only(['name', 'url'])),
            'documentsDeadline' => $meeting->date->isFuture()
                ? $meeting->documentsDeadline()->locale('sv')->isoFormat('D MMMM YYYY')
                : null,
            'head' => PageHead::make(
                "Årsmöte {$meeting->year}",
                "Kallelse och handlingar till årsmötet i Göteborg Kraftsportklubb {$meeting->when()}.",
            ),
        ]);
    }

    /** Adds an uploaded file under Dokument and on the meeting's page, and checks off the task it was for. */
    public function store(Request $request, int $year)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'url' => 'required|url:http,https|max:2048',
            'document_folder_id' => ['required', 'integer', Rule::exists('document_folders', 'id')->where(fn ($query) => $query->where('only_administrators', false))],
            'task_key' => ['required', 'string', 'max:64', 'regex:/^[a-z-]+$/'],
        ]);

        $meeting = DB::transaction(function () use ($data, $year) {
            $meeting = AnnualMeeting::firstOrCreate(['year' => $year]);
            $document = Document::create(collect($data)->except('task_key')->all());
            $meeting->documents()->create(['document_id' => $document->id, 'task_key' => $data['task_key']]);
            $meeting->tasks()->firstOrCreate(['key' => $data['task_key']], ['completed_by' => auth()->id()]);

            return $meeting;
        });

        return $meeting->present();
    }

    public function destroy(int $year, AnnualMeetingDocument $document)
    {
        $meeting = AnnualMeeting::where('year', $year)->firstOrFail();
        abort_unless($document->annual_meeting_id === $meeting->id, 404);

        DB::transaction(function () use ($document) {
            $file = $document->document;
            $document->delete();
            $file?->delete();
        });

        return $meeting->present();
    }
}
