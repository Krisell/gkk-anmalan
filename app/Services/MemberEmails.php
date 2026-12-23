<?php

namespace App\Services;

use App\Models\EmailSend;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\ExceptionInterface as MailException;
use Symfony\Component\Mime\Exception\ExceptionInterface as MimeException;

/** Emails to many members about something, such as a news item, with a log of who has got them. */
class MemberEmails
{
    /**
     * Sends to one member at a time, and goes on with the others when it fails for someone.
     *
     * @param  iterable<User>  $users
     * @param  Closure(User): Mailable  $mail
     * @return array{count: int, failed: list<array{id: int, name: string}>, message: string}
     */
    public static function send(Model $subject, iterable $users, Closure $mail): array
    {
        $count = 0;
        $failed = [];

        foreach ($users as $user) {
            if (empty($user->email)) {
                continue;
            }

            $mailable = $mail($user);

            try {
                Mail::to($user->email)->send($mailable);
            } catch (MailException|MimeException $exception) { // The latter when the address is not valid
                report($exception);
                $failed[] = ['id' => $user->id, 'name' => $user->fullName()];

                continue;
            }

            EmailSend::create([
                'subject_type' => $subject::class,
                'subject_id' => $subject->getKey(),
                'user_id' => $user->id,
                'email' => $user->email,
                'mailable' => $mailable::class,
                'sent_at' => now(),
            ]);

            $count++;
        }

        $failedCount = \count($failed);

        return [
            'count' => $count,
            'failed' => $failed,
            'message' => "{$count} mail skickade".($failedCount > 0 ? ", {$failedCount} misslyckades." : '.'),
        ];
    }

    /** When each member last got an email about the subject, keyed by user id. */
    public static function sentAt(Model $subject): Collection
    {
        return EmailSend::where('subject_type', $subject::class)
            ->where('subject_id', $subject->getKey())
            ->orderBy('sent_at')
            ->pluck('sent_at', 'user_id');
    }

    /**
     * The members as the page for sending lists them.
     *
     * @param  Collection<int, User>  $users
     */
    public static function recipients(Model $subject, Collection $users): Collection
    {
        $sentAt = self::sentAt($subject);

        return $users->map(fn (User $user) => [
            'id' => $user->id,
            'name' => $user->fullName(),
            'email' => $user->email,
            'sent_at' => $sentAt->get($user->id)?->toIso8601String(),
        ])->values();
    }
}
