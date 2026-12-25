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

    /** Marks the notification as read and goes to its page. */
    public static function link(string $id): string
    {
        return "/notifications/{$id}";
    }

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

    public function toWebPush(User $member): WebPushMessage
    {
        return (new WebPushMessage)
            ->title($this->title)
            ->body($this->body)
            ->icon('/img/app/icon-192.png')
            // Tells the notifications on the phone apart.
            ->tag($this->id)
            // The number is for the app's icon.
            ->data(['url' => self::link($this->id), 'unread' => $member->unreadNotifications()->count()])
            // A phone that has been off for longer than a day doesn't get it.
            ->options(['TTL' => 24 * 60 * 60]);
    }
}
