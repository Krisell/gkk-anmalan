<?php

namespace App\Http\Controllers;

use App\Exceptions\DatabaseMaintenanceException;
use App\Models\AnnualMeeting;
use App\Models\BoardMember;
use App\Models\CleaningPeriod;
use App\Models\CompetitionAdminTask;
use App\Models\Event;
use App\Models\NewsItem;
use App\Models\User;

class HomeController extends Controller
{
    public function index()
    {
        try {
            $annualMeeting = AnnualMeeting::forLandingPage();
        } catch (DatabaseMaintenanceException) {
            // The rest of the page needs no database, so it stays up during maintenance, without the annual meeting.
            $annualMeeting = null;
        }

        return view('landing', ['site' => 'landing', 'annualMeeting' => $annualMeeting]);
    }

    public function dm2026()
    {
        return view('dm2026', ['site' => 'dm']);
    }

    public function dmInvitation()
    {
        return response()->file(resource_path('files/dm-2026-inbjudan.pdf'));
    }

    public function dm2025()
    {
        return view('dm2025', ['site' => 'dm']);
    }

    public function gm2024()
    {
        return view('gm2024', ['site' => 'gm']);
    }

    public function powerlifting()
    {
        return view('powerlifting', ['site' => 'powerlifting']);
    }

    public function about()
    {
        try {
            $board = BoardMember::ordered()->get();
        } catch (DatabaseMaintenanceException) {
            // The rest of the page needs no database, so it stays up during maintenance, without the board.
            $board = collect();
        }

        return view('about', ['site' => 'about', 'board' => $board]);
    }

    public function member()
    {
        return view('member', ['site' => 'member']);
    }

    public function documents()
    {
        return view('documents', ['site' => 'documents']);
    }

    public function training()
    {
        return view('training', ['site' => 'training']);
    }

    public function inside()
    {
        $news = auth()->id() ? NewsItem::forMembers()->recent()->get() : [];

        $unanswered = [
            'events' => auth()->user() ? $this->unansweredEventsCount(auth()->user()) : 0,
            'competitions' => 0, // Intentionally skip, as not all competitions are relevant for all users
        ];

        if (auth()->user() && \in_array(auth()->user()->role, ['admin', 'superadmin'])) {
            $unanswered['ungranted'] = User::whereGrantedBy(0)->count();
            $adminTasks = CompetitionAdminTask::with('competition:id,name,date')
                ->where('status', 'pending')
                ->whereHas('competition')
                ->orderBy('created_at')
                ->get();
        } else {
            $adminTasks = [];
        }

        return view('inside', [
            'user' => auth()->user(),
            // Tells if the member meets the requirement to help. It is not loaded on the user, who is in the page several times.
            'helperRegistrations' => auth()->user()?->eventRegistrations()
                ->where('presence_confirmed', true)
                ->with('event:id,date')
                ->get(['id', 'event_id', 'presence_confirmed']) ?? [],
            'unanswered' => $unanswered,
            'adminTasks' => $adminTasks,
            'hasPendingPayment' => auth()->user()?->hasPendingPayment() ?? false,
            'cleaning' => auth()->user() ? CleaningPeriod::overviewFor(auth()->user()) : null,
            'news' => $news,
            'olderNewsCount' => auth()->id() ? NewsItem::older()->count() : 0,
            'view' => 'inside',
        ]);
    }

    public function exclamation()
    {
        return redirect('');
    }

    /**
     * The last registration day is checked in the same way as when an answer is saved.
     */
    private function unansweredEventsCount(User $user): int
    {
        return Event::visible()
            ->whereDoesntHave('registrations', fn ($query) => $query->where('user_id', $user->id))
            ->where(fn ($query) => $query
                ->whereNull('last_registration_at')
                ->orWhere('last_registration_at', '>=', now()->toDateString()))
            ->count();
    }
}
