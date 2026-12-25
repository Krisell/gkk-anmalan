<?php

namespace App\Http\Middleware;

use App\Support\PageHead;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The version of the built frontend. Every Inertia visit sends the version the open page was loaded with, and if
     * a deploy has changed it, the browser loads the next page from scratch and so gets the new files.
     *
     * Always the manifest, which has the content hash of every built file. Inertia would otherwise use ASSET_URL when
     * it is set, and it does not have to change between deploys.
     */
    public function version(Request $request): ?string
    {
        $manifest = public_path('build/manifest.json');

        return \is_file($manifest) ? \hash_file('xxh128', $manifest) : null;
    }

    /**
     * What every page gets. Keep it small, since it is sent with every visit.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => fn () => ['user' => $request->user()?->only(['id', 'email', 'role', 'granted_by'])],
            'impersonating' => fn () => $request->hasSession() && $request->session()->has('original_impersonating_user'),
            'viewingAsMember' => fn () => $request->hasSession() && $request->session()->has(ViewAsMemberMiddleware::SESSION_KEY),
            'unreadNotifications' => fn () => $request->user()?->unreadNotifications()->count() ?? 0,
            // The page was fetched when its link was touched, and its notifications are not marked as read yet.
            'loadedEarly' => fn () => $request->prefetch(),
            'head' => PageHead::make(),
        ];
    }
}
