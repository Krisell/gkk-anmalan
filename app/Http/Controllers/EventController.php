<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Competition;
use App\Models\Event;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

class EventController extends Controller
{
    public function index()
    {
        $events = Event::visible()->get();

        foreach ($events as $event) {
            if ($event->publish_count) {
                $event->append('publish_count_value');
            }
        }

        return Inertia::render('Member/Events', [
            'events' => $events,
            'userRegistrations' => auth()->user()->eventRegistrations,
            'user' => auth()->user(),
        ]);
    }

    public function show(Event $event)
    {
        if ($event->publish_list) {
            $event->append('publish_list_value');
        }

        return Inertia::render('Member/Event', [
            'event' => $event,
            'user' => auth()->user(),
            'initialRegistration' => auth()->user()->eventRegistrations()->whereEventId($event->id)->first(),
        ]);
    }

    public function store(Request $request)
    {
        Event::create($this->validated($request));

        return back();
    }

    public function update(Request $request, Event $event)
    {
        $event->update($this->validated($request));

        return back();
    }

    public function adminIndex(Request $request)
    {
        $events = Event::with('registrations');

        if (! $request->has('all')) {
            $events->where('date', '>', now()->subDays(7));
        }

        return Inertia::render('Admin/Events', [
            'events' => $events->latest()->get(),
            'showingOld' => $request->has('all'),
        ]);
    }

    public function admin(Event $event)
    {
        // Figure out competing users same day, to mark in admin UI
        // This only works for one or two day competitions currently.
        $competitions = collect([
            ...Competition::where('date', $event->date)->get(),
            ...Competition::where('end_date', $event->date)->get(),
        ]);

        $competingUsers = $competitions
            ->map(fn ($competition) => $competition->registrations()->whereStatus(1)->pluck('user_id'))
            ->flatten()->unique()->values();

        $remainingUsers = User::query()
            ->whereNotIn('id', $event->registrations->pluck('user_id'))
            ->orderBy('first_name', 'asc')
            ->get();

        return Inertia::render('Admin/Event', [
            'event' => $event->load('registrations.user'),
            'competingUsers' => $competingUsers,
            'remainingUsers' => $remainingUsers,
        ]);
    }

    public function destroy(Event $event)
    {
        $event->delete();

        return back();
    }

    public function add(Event $event, Request $request)
    {
        $request->validate(['user_id' => 'required|exists:users,id']);

        $event->registrations()->updateOrCreate([
            'user_id' => request('user_id'),
        ], [
            'status' => true,
            'comment' => 'Tillagd av admin',
            'presence_confirmed' => 1,
        ]);

        ActivityLog::create([
            'performed_by' => auth()->id(),
            'action' => 'event-registration',
            'user_id' => request('user_id'),
            'data' => \json_encode([
                'event_id' => $event->id,
            ]),
        ]);

        return back();
    }

    private function validated(Request $request)
    {
        return $request->validate([
            'name' => 'required',
            'time' => 'nullable',
            'date' => 'nullable',
            'end_date' => 'nullable',
            'location' => 'nullable',
            'description' => 'nullable',
            'publish_count' => 'nullable',
            'publish_list' => 'nullable',
            'last_registration_at' => 'nullable',
            'show_status' => 'required',
        ]);
    }
}
