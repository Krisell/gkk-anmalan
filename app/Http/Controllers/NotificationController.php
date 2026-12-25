<?php

namespace App\Http\Controllers;

use App\Services\PushNotifications;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Inertia\Inertia;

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

        return Inertia::render('Member/Notifications', [
            'notifications' => $notifications,
            'pushKey' => PushNotifications::availableTo($user) ? config('webpush.vapid.public_key') : null,
            'isAdmin' => \in_array($user->role, ['admin', 'superadmin'], true),
        ]);
    }

    /** For the bell, when something may have happened while the page is open. */
    public function unread(Request $request)
    {
        return ['count' => $request->user()->unreadNotifications()->count()];
    }

    /** From a page that was fetched early, and now is shown. */
    public function pageShown(Request $request)
    {
        $data = $request->validate(['path' => 'required|string|max:255']);

        if (! $request->session()->has('original_impersonating_user')) {
            PushNotifications::markPageAsRead($request->user(), $data['path']);
        }

        return $this->unread($request);
    }

    /** Where a push notification leads. */
    public function open(Request $request, string $id)
    {
        $notification = $request->user()->notifications()->find($id);

        // Removed, or sent to another member who was signed in on the same phone
        if (! $notification) {
            return redirect('/notifications');
        }

        if (! $request->session()->has('original_impersonating_user')) {
            $notification->markAsRead();
        }

        return redirect($notification->data['url']);
    }
}
