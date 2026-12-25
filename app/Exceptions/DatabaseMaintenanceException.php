<?php

namespace App\Exceptions;

use App\Http\Middleware\HandleInertiaRequests;
use App\Support\PageHead;
use Illuminate\Http\Request;
use Inertia\Inertia;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Thrown for any database query while DATABASE_MAINTENANCE is on. Rendered as the maintenance page, also when thrown
 * while rendering a view (ViewException delegates to render() and report()).
 */
class DatabaseMaintenanceException extends RuntimeException
{
    public const RETRY_AFTER_SECONDS = 600;

    public function __construct()
    {
        parent::__construct('The database is unavailable during maintenance.');
    }

    public function render(Request $request): Response
    {
        $headers = ['Retry-After' => self::RETRY_AFTER_SECONDS];

        // A form that is sent is answered with an error, so that the page stays, with what was filled in.
        if ($request->expectsJson() || ($request->inertia() && ! $request->isMethodSafe())) {
            return response()->json([
                'message' => 'Vi flyttar till en ny server. Försök igen om en stund.',
            ], 503, $headers);
        }

        // May run before the middleware that prepares Inertia, and without a session.
        $middleware = new HandleInertiaRequests;
        Inertia::setRootView($middleware->rootView($request));
        Inertia::version($middleware->version($request));

        $response = Inertia::render('Maintenance', [
            'errors' => (object) [],
            'auth' => ['user' => null],
            'impersonating' => false,
            'head' => PageHead::make(noindex: true),
        ])->toResponse($request);

        $response->setStatusCode(503);
        $response->headers->add($headers);

        return $response;
    }

    /**
     * Expected during maintenance, so it is neither logged nor sent to Sentry.
     */
    public function report(): void {}
}
