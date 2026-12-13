<?php

namespace App\Mail;

use App\Models\ProvaPaRegistration;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Tells the club about a registration for the prova på competition. Plain text, since anyone can fill in the form and
 * markdown or HTML would let them put disguised links in the email.
 */
class ProvaPaRegistrationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public ProvaPaRegistration $registration) {}

    public function build()
    {
        return $this->subject('Anmälan till prova på-tävlingen: '.$this->registration->name)
            ->replyTo($this->registration->email, $this->registration->name)
            ->text('emails.prova-pa-registration');
    }
}
