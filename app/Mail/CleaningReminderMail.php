<?php

namespace App\Mail;

use App\Models\CleaningPeriod;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class CleaningReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public CleaningPeriod $period, public User $user) {}

    public function build(): static
    {
        return $this->subject("Din tur att städa klubblokalen, vecka {$this->period->weeks()}")
            ->markdown('emails.cleaning-reminder');
    }
}
