<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * An admin can choose to see the site as a member does. They then have no role during the request, so that every page,
 * menu and check treats them as a member.
 */
class ViewAsMemberMiddleware
{
    public const SESSION_KEY = 'viewing_as_member';

    /**
     * Handle an incoming request.
     *
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        if ($request->session()->has(self::SESSION_KEY)) {
            // Synced, so that the role is not removed from the account when the user is saved during the request.
            $request->user()?->setAttribute('role', null)->syncOriginalAttribute('role');
        }

        return $next($request);
    }
}
