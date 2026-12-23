<?php

namespace App\Http\Middleware;

use App\Services\PushNotifications;
use Closure;
use Illuminate\Http\Request;

/**
 * A notification about a competition or an event counts as read when the member opens its page, no matter how they got
 * there. One that an admin has written doesn't, since its page says nothing about what the admin wrote.
 */
class MarkNotificationsAsRead
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user() && $request->isMethod('GET') && ! $request->expectsJson()
            && ! $request->session()->has('original_impersonating_user')
            // Fetched when the link was touched, and may never be shown. If it is, the page tells (Header.vue).
            && ! $request->prefetch()) {
            PushNotifications::markPageAsRead($request->user(), $request->getPathInfo());
        }

        return $next($request);
    }
}
