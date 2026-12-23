<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** A notification counts as read when the member opens the page that it is about, no matter how they got there. */
class MarkNotificationsAsRead
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user() && $request->isMethod('GET') && ! $request->expectsJson()
            && ! $request->session()->has('original_impersonating_user')) {
            $request->user()->unreadNotifications()
                ->where('data->url', $request->getPathInfo())
                ->update(['read_at' => now()]);
        }

        return $next($request);
    }
}
