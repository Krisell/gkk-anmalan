<?php

namespace App\Http\Controllers;

use App\Services\PushNotifications;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $notifications = $user->notifications()->reorder('id', 'desc')->limit(50)->get()
            ->map(fn (DatabaseNotification $notification) => [
                'id' => $notification->id,
                'title' => $notification->data['title'],
                'body' => $notification->data['body'],
                'url' => $notification->data['url'],
                'unread' => $notification->unread(),
                'sent_at' => $notification->created_at,
            ]);

        // An admin who looks at the site as the member doesn't read them for the member.
        if (! $request->session()->has('original_impersonating_user')) {
            $user->unreadNotifications()->update(['read_at' => now()]);
        }

        return view('notifications', [
            'notifications' => $notifications,
            'pushKey' => PushNotifications::availableTo($user) ? config('webpush.vapid.public_key') : null,
            'view' => 'notifications',
        ]);
    }
}
