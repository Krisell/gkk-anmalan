<?php

namespace App\Mail;

use App\Models\ProvaPaRegistration;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Confirms a registration for the prova på competition to the person who registered, with how to pay. The address is
 * not verified, so the email leaves out the name: otherwise the form could send anyone a text of the sender's choice.
 */
class ProvaPaConfirmationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public ProvaPaRegistration $registration) {}

    public function build()
    {
        return $this->subject('Välkommen till prova på-tävlingen 28 februari!')
            ->replyTo('info@gkk-styrkelyft.se')
            ->markdown('emails.prova-pa-confirmation');
    }
}
