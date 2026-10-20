<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Le code qui confirme la suppression d'un compte. Il part de la boîte des
 * codes de connexion (mailer « connexion »), comme l'OTP.
 */
class CodeSuppression extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $code) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Suppression de votre compte Tchin : '.$this->code);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.code-suppression');
    }
}
