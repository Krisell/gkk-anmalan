<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushMessage;

/**
 * A notification to a member, shown in the list at /notifications and on the member's phone or computer, where
 * public/sw.js shows it and opens the page. Sent with PushNotifications::send().
 */
class PushMessage extends Notification
{
    /** @param  User|null  $sender  The admin who wrote it */
    public function __construct(
        public readonly string $title,
        public readonly string $body,
        public readonly string $url,
        public readonly ?User $sender = null,
        public readonly bool $isTest = false,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'title' => $this->title,
            'body' => $this->body,
            'url' => $this->url,
            'sent_by' => $this->sender?->id,
            'is_test' => $this->isTest,
        ];
    }

    public function toWebPush(): WebPushMessage
    {
        return (new WebPushMessage)
            ->title($this->title)
            ->body($this->body)
            ->icon('/img/app/icon-192.png')
            // Tells the notifications on the phone apart.
            ->tag($this->id)
            ->data(['url' => $this->url])
            // A phone that has been off for longer than a day doesn't get it.
            ->options(['TTL' => 24 * 60 * 60]);
    }
}
