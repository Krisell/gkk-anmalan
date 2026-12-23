<?php

namespace App\Http\Controllers;

use App\Mail\NewsMail;
use App\Models\Competition;
use App\Models\Event;
use App\Models\NewsItem;
use App\Models\User;
use App\Services\MemberEmails;
use App\Services\PushNotifications;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Emails to members about an event or a competition they can register for. */
class RegistrationEmailController extends Controller
{
    private const MODELS = ['events' => Event::class, 'competitions' => Competition::class];

    public function show(string $type, int $id)
    {
        $registrable = $this->find($type, $id);

        return view('admin.registration-email', [
            'item' => [
                'id' => $registrable->id,
                'title' => ($type === 'events' ? 'Funktionärsanmälan: ' : 'Tävlingsanmälan: ').$registrable->name,
                'body' => $this->body($type, $registrable),
            ],
            'registration' => ['type' => $type, 'name' => $registrable->name],
            'view' => $type === 'events' ? 'event' : 'competition',
        ]);
    }

    public function recipients(string $type, int $id)
    {
        $registrable = $this->find($type, $id);
        $answered = $registrable->registrations()->pluck('user_id');
        // Notifications are only about competitions.
        $notified = $type === 'competitions' ? PushNotifications::receivers()->pluck('id') : collect();

        $users = User::active()
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get(['id', 'first_name', 'last_name', 'email']);

        return response()->json([
            'recipients' => MemberEmails::recipients($registrable, $users)
                ->map(fn (array $recipient) => [
                    ...$recipient,
                    'answered' => $answered->contains($recipient['id']),
                    'gets_notifications' => $notified->contains($recipient['id']),
                ]),
        ]);
    }

    public function send(Request $request, string $type, int $id)
    {
        $registrable = $this->find($type, $id);

        $data = $request->validate([
            'title' => 'required|string',
            'body' => 'required|string',
            'user_ids' => 'required|array',
            'user_ids.*' => 'integer|exists:users,id',
        ]);

        $users = User::active()->whereIn('id', $data['user_ids'])->get();
        $item = new NewsItem(['title' => $data['title'], 'body' => $data['body']]); // Never saved, only for the email

        return response()->json(MemberEmails::send($registrable, $users, fn () => new NewsMail($item)));
    }

    private function find(string $type, int $id): Event|Competition
    {
        return self::MODELS[$type]::findOrFail($id);
    }

    /** What the email says before the admin edits it. On one line, since the email's Markdown gives line breaks a meaning. */
    private function body(string $type, Event|Competition $registrable): string
    {
        $events = $type === 'competitions'
            ? collect(\json_decode($registrable->events ?? '', true))->filter()->keys()->map(\strtoupper(...))->join(', ')
            : null;

        $details = collect([
            'Datum' => \implode(' – ', \array_filter([$this->date($registrable->date), $this->date($registrable->end_date)])),
            'Tid' => $registrable->time,
            'Plats' => $registrable->location,
            'Grenar' => $events,
            'Sista anmälningsdag' => $this->date($registrable->last_registration_at),
        ])->filter()->map(fn (string $value, string $label) => "<strong>{$label}:</strong> ".e($value))->join('<br>');

        $intro = $type === 'events'
            ? 'Klubben behöver funktionärer till '.e($registrable->name).'. Svara gärna oavsett om du kan hjälpa till eller inte.'
            : 'Du kan nu anmäla dig till '.e($registrable->name).'.';

        $description = \preg_replace('/\R/u', '<br>', e(\trim($registrable->description ?? '')));

        $link = '<a href="'.e(url("/{$type}/{$registrable->id}")).'">Till anmälan på Insidan</a>';

        return '<div>'.collect([$intro, $details, $description, $link])->filter()->join('<br><br>').'</div>';
    }

    private function date(mixed $date): ?string
    {
        return $date ? Carbon::parse($date)->locale('sv')->isoFormat('dddd D MMMM YYYY') : null;
    }
}
