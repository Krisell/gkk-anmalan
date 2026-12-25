<?php

namespace App\Providers;

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Result;
use App\Models\Slide;
use App\Services\SlideshowSnapshot;
use App\Support\PageHead;
use Illuminate\Auth\SessionGuard;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Events\ScheduledTaskFailed;
use Illuminate\Console\Events\ScheduledTaskFinished;
use Illuminate\Console\Scheduling\Event as ScheduledTask;
use Illuminate\Database\Eloquent\Casts\Json;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Inertia\ExceptionResponse;
use Inertia\Inertia;
use NotificationChannels\WebPush\Events\NotificationFailed;

class AppServiceProvider extends ServiceProvider
{
    /**
     * The path to your application's "home" route.
     *
     * Typically, users are redirected here after authentication.
     *
     * @var string
     */
    public const HOME = '/insidan';

    /** The error pages in the site's own design. Others are Laravel's own. */
    private const ERROR_PAGES = [
        401 => [
            'title' => 'Du har inte åtkomst',
            'text' => 'Ditt konto saknar behörighet till sidan. Kontakta styrelsen om du behöver hjälp.',
        ],
        403 => [
            'title' => 'Du har inte åtkomst',
            'text' => 'Länken kan ha gått ut, eller så saknar ditt konto behörighet till sidan. Kontakta styrelsen om du behöver hjälp.',
        ],
        404 => [
            'title' => 'Sidan finns inte',
            'text' => 'Länken kan vara gammal eller felstavad.',
        ],
        419 => [
            'title' => 'Sidan har gått ut',
            'text' => 'Du har haft sidan öppen för länge. Gå tillbaka, ladda om sidan och försök igen.',
        ],
    ];

    /**
     * Register any application services.
     *
     * @return void
     */
    public function register() {}

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        Json::encodeUsing(
            fn ($value) => \json_encode($value, JSON_UNESCAPED_UNICODE),
        );

        Inertia::handleExceptionsUsing(function (ExceptionResponse $response) {
            $page = self::ERROR_PAGES[$response->statusCode()] ?? null;
            $request = $response->request;

            // When something could not be saved, the page is left as it is and shows a message (failedRequests.js).
            if (! $page || $request->expectsJson() || ($request->inertia() && ! $request->isMethodSafe())) {
                return $response;
            }

            return $response->usingMiddleware(HandleInertiaRequests::class)->withSharedData()->render('Error', [
                ...$page,
                'status' => $response->statusCode(),
                'head' => PageHead::make($page['title']),
            ]);
        });

        // When a whole page is loaded, the browser keeps showing the page that the visitor comes from until the new one's
        // code has started. The first page is shown as soon as possible instead. A page that is fetched early is never the
        // first one, but the browser doesn't tell where the visitor comes from.
        Vite::useScriptTagAttributes(fn () => [
            'blocking' => auth()->check() || request()->prefetch() || request()->header('Sec-Fetch-Site') === 'same-origin' ? 'render' : false,
        ]);

        // As when signing in with "remember", but for someone who is already signed in. Signing in again would replace the
        // session, and the other requests that the page makes at the same time would fail.
        SessionGuard::macro('staySignedIn', function () {
            $this->ensureRememberTokenIsSet($this->user());
            $this->queueRecallerCookie($this->user());
        });

        // PIN attempts for the live overlay's remote control, counted on their own: the overlay polls the feed from
        // the same network (the venue's), which must not use up the attempts.
        RateLimiter::for('live-control-pin', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));

        // New accounts, which also send emails. Several members may register from the same network, e.g. at the gym.
        RateLimiter::for('register', fn (Request $request) => Limit::perHour(20)->by($request->ip())->response(
            fn () => redirect()->route('register')
                ->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['email' => 'För många försök. Vänta en timme och försök igen, eller kontakta styrelsen.']),
        ));

        // The live pages' public data (feed, results, competitions, lifters' bests). Everything at the venue shares one
        // public IP, so the limits are generous: they are only a ceiling against a runaway client or someone looping
        // through ids, since each uncached request makes the server call Powerlifting Live or data.styrkelyft.se, and
        // being blocked by them would take the screens and the broadcast down. Each has its own counter.
        RateLimiter::for('live-feed', fn (Request $request) => Limit::perMinute(2000)->by($request->ip()));
        RateLimiter::for('live-competitions', fn (Request $request) => Limit::perMinute(2000)->by($request->ip()));
        RateLimiter::for('live-lifter-bests', fn (Request $request) => Limit::perMinute(2000)->by($request->ip()));

        // The screen slideshow polls a published snapshot of the slides and club records (see SlideshowSnapshot).
        Slide::saved(fn () => SlideshowSnapshot::publishSoon());
        Slide::deleted(fn () => SlideshowSnapshot::publishSoon());
        Result::saved(fn () => SlideshowSnapshot::publishSoon());
        Result::deleted(fn () => SlideshowSnapshot::publishSoon());
        Result::restored(fn () => SlideshowSnapshot::publishSoon());

        // The push services only answer the server, so without this nobody would know why a notification didn't arrive.
        // Expired ones are devices where it has been turned off, and are removed.
        Event::listen(fn (NotificationFailed $event) => $event->report->isSubscriptionExpired()
            ?: Log::warning("Push notification failed: {$event->report->getReason()}"));

        // The scheduled tasks print nothing themselves, so without this nothing in Laravel Cloud's logs shows that
        // they ran. Find them with: cloud env:logs <app> <environment> --query="Scheduled task"
        Event::listen(function (ScheduledTaskFinished $event) {
            $line = \sprintf('Scheduled task %s finished in %.1f s', self::taskName($event->task), $event->runtime);

            $event->task->exitCode
                ? Log::warning("{$line} with exit code {$event->task->exitCode}")
                : Log::info($line);
        });

        Event::listen(fn (ScheduledTaskFailed $event) => Log::error(
            \sprintf('Scheduled task %s failed: %s', self::taskName($event->task), $event->exception->getMessage()),
        ));
    }

    /**
     * The artisan command without the PHP and artisan paths, for example "gkk:publish-slideshow".
     */
    private static function taskName(ScheduledTask $task): string
    {
        return $task->description ?? \trim(\str_replace(['php artisan', 'artisan'], '', ScheduledTask::normalizeCommand($task->command ?? '')));
    }
}
