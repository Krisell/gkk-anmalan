<?php

namespace App\Support;

use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Sentry\Event;

class SentryEvents
{
    /** Sentry gets what was sent to the page that failed. On the page for email replies, that is somebody's email. */
    public static function withoutEmails(Event $event): Event
    {
        if (! Str::contains($event->getRequest()['url'] ?? '', '/admin/email-replies')) {
            return $event;
        }

        $event->setRequest(Arr::except($event->getRequest(), 'data'));

        // The arguments of the functions that were called.
        foreach ($event->getExceptions() as $exception) {
            foreach ($exception->getStacktrace()?->getFrames() ?? [] as $frame) {
                $frame->setVars([]);
            }
        }

        return $event;
    }
}
