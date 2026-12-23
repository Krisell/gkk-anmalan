<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Models\SentPushMessage;
use App\Services\PushNotifications;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use NotificationChannels\WebPush\WebPushChannel;

/** The devices on which a member has turned on push notifications. */
class PushSubscriptionController extends Controller
{
    /** Where the browsers' push services are. The server sends to the address it is given, so it must be one of them. */
    private const PUSH_SERVICES = [
        'web.push.apple.com',
        '*.push.apple.com',
        'fcm.googleapis.com',
        '*.push.services.mozilla.com',
        '*.notify.windows.com',
    ];

    public function store(Request $request)
    {
        abort_unless(PushNotifications::availableTo($request->user()), 403);

        $data = $request->validate([
            'endpoint' => ['required', 'string', 'max:1024', 'url:https', function (string $attribute, string $value, Closure $fail) {
                if (! Str::is(self::PUSH_SERVICES, \parse_url($value, PHP_URL_HOST))) {
                    $fail('Unknown push service.');
                }
            }],
            'keys.p256dh' => 'required|string|max:255',
            'keys.auth' => 'required|string|max:255',
        ]);

        $request->user()->updatePushSubscription($data['endpoint'], $data['keys']['p256dh'], $data['keys']['auth'], 'aes128gcm');

        return response()->noContent();
    }

    public function destroy(Request $request)
    {
        $request->user()->deletePushSubscription($request->validate(['endpoint' => 'required|string'])['endpoint']);

        return response()->noContent();
    }

    /** The latest messages to the member, with how many seconds ago they were sent, since the phone's clock may be wrong. */
    public function messages(Request $request)
    {
        return SentPushMessage::where('user_id', $request->user()->id)
            ->where('created_at', '>', now()->subDay())
            ->orderBy('id')
            ->get()
            ->map(fn (SentPushMessage $message) => [
                'tag' => $message->tag,
                'url' => $message->url,
                'age' => (int) $message->created_at->diffInSeconds(now()),
            ]);
    }

    /** One of each kind, to the member's own devices only. */
    public function test(Request $request, WebPushChannel $channel)
    {
        abort_unless(PushNotifications::availableTo($request->user()), 403);

        $example = collect([new Competition([
            'name' => 'Testtävlingen',
            'location' => 'Göteborg',
            'date' => today()->addMonth(),
            'last_registration_at' => today()->addDays(3),
        ])]);

        foreach ([PushNotifications::newCompetitions($example), PushNotifications::deadlines($example)] as $message) {
            PushNotifications::remember($request->user(), $message);
            $sent = collect($channel->send($request->user(), $message))->contains->isSuccess();
            abort_unless($sent, 422, 'The notification could not be sent.');
        }

        return response()->noContent();
    }
}
