<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

/** A notification on the member's phone or computer. public/sw.js shows it and opens the page. */
class PushMessage extends Notification
{
    /** Tells the notifications on the phone apart. */
    public readonly string $tag;

    public function __construct(
        public readonly string $title,
        public readonly string $body,
        public readonly string $url,
    ) {
        $this->tag = (string) Str::uuid();
    }

    /** @return list<class-string> */
    public function via(): array
    {
        return [WebPushChannel::class];
    }

    public function toWebPush(): WebPushMessage
    {
        return (new WebPushMessage)
            ->title($this->title)
            ->body($this->body)
            ->icon('/img/app/icon-192.png')
            ->tag($this->tag)
            ->data(['url' => $this->url])
            // A phone that has been off for longer than a day doesn't get it.
            ->options(['TTL' => 24 * 60 * 60]);
    }
}
