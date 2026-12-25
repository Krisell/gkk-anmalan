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
use App\Support\PageHead;
use App\Support\StructuredData;
use Inertia\Inertia;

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

        return view('landing', [
            'annualMeeting' => $annualMeeting,
            'head' => PageHead::make(
                'Styrkelyft i Göteborg',
                'Göteborg Kraftsportklubb är en styrkelyftsklubb för både motionärer och elitaktiva. Vi tränar knäböj, bänkpress och marklyft på Friskis & Svettis Majorna.',
                extra: [StructuredData::club()],
            ),
        ]);
    }

    public function dm2026()
    {
        return Inertia::render('Site/Dm2026', [
            'head' => PageHead::make(
                'DM i klassisk styrkelyft 2026',
                'Distriktsmästerskapen i klassisk styrkelyft den 14 november 2026, på Friskis & Svettis Majorna i Göteborg. Här finns startlistor och inbjudan.',
            ),
        ]);
    }

    public function dmInvitation()
    {
        return response()->file(resource_path('files/dm-2026-inbjudan.pdf'));
    }

    public function dm2025()
    {
        return Inertia::render('Site/Dm2025', [
            'head' => PageHead::make(
                'DM i klassisk styrkelyft 2025',
                'Distriktsmästerskapen i klassisk styrkelyft den 15–16 november 2025 hos Göteborg Kraftsportklubb, på Friskis & Svettis i Majorna.',
            ),
        ]);
    }

    public function gm2024()
    {
        return Inertia::render('Site/Gm2024', [
            'head' => PageHead::make(
                'Götalandsmästerskapen 2024',
                'Götalandsmästerskapen i klassisk styrkelyft och bänkpress den 10–12 maj 2024 hos Göteborg Kraftsportklubb. Här finns resultat, startlistor och sändningar.',
            ),
        ]);
    }

    public function powerlifting()
    {
        return Inertia::render('Site/Powerlifting', [
            'head' => PageHead::make(
                'Styrkelyft',
                'I styrkelyft tävlar man i knäböj, bänkpress och marklyft, eller i enbart bänkpress. Läs om grenarna, tävlingsformerna, viktklasserna och invägningen.',
            ),
        ]);
    }

    public function about()
    {
        try {
            $board = BoardMember::ordered()->get();
        } catch (DatabaseMaintenanceException) {
            // The rest of the page needs no database, so it stays up during maintenance, without the board.
            $board = collect();
        }

        return Inertia::render('Site/About', [
            'board' => $board->map(fn (BoardMember $member) => [
                ...$member->only(['id', 'name', 'role', 'photo_url', 'areas', 'email']),
                'initials' => $member->initials(),
            ]),
            // "Vem kontaktar jag om …?" – one row per area, sorted alphabetically.
            'contacts' => $board
                ->flatMap(fn (BoardMember $member) => collect($member->areas)->map(fn (string $area) => [
                    'area' => $area,
                    'name' => $member->name,
                    'email' => $member->email,
                ]))
                ->sortBy('area', SORT_NATURAL | SORT_FLAG_CASE)
                ->values(),
            'head' => PageHead::make(
                'Om GKK',
                'Göteborg Kraftsportklubb bildades 1933 och har omkring 100 medlemmar. Här finns våra kontaktuppgifter, klubbens förtroendevalda och vår historia.',
            ),
        ]);
    }

    public function member()
    {
        return Inertia::render('Site/Member', [
            'head' => PageHead::make(
                'Medlemskap',
                'Så blir du medlem i Göteborg Kraftsportklubb: provträna, registrera dig och betala. Läs också om avgifter, tävlingslicens och vad som gäller för att tävla.',
            ),
        ]);
    }

    public function documents()
    {
        return Inertia::render('Site/Documents', [
            'head' => PageHead::make(
                'Dokument & länkar',
                'Göteborg Kraftsportklubbs stadgar, medlemsavtal, antidopingplan och integritetspolicy. Här finns också klubbens logotyper och länkar till förbundet.',
            ),
        ]);
    }

    public function training()
    {
        return Inertia::render('Site/Training', [
            'head' => PageHead::make(
                'Träning',
                'Gratis träningsprogram för styrkelyft och bänkpress, skrivna av våra medlemmar och andra. Här finns också tips om teknik, progression och återhämtning.',
            ),
        ]);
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

        return Inertia::render('Member/Home', [
            'user' => auth()->user(),
            // Tells if the member meets the requirement to help. Only what is needed for that.
            'helperRegistrations' => auth()->user()?->eventRegistrations()
                ->where('presence_confirmed', true)
                ->with('event:id,date')
                ->get(['id', 'event_id', 'presence_confirmed']) ?? [],
            'unanswered' => $unanswered,
            'adminTasks' => $adminTasks,
            'hasPendingPayments' => auth()->user()?->hasPendingPayment() ?? false,
            'cleaning' => auth()->user() ? CleaningPeriod::overviewFor(auth()->user()) : null,
            'news' => $news,
            'olderNewsCount' => auth()->id() ? NewsItem::older()->count() : 0,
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
