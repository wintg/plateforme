<?php

namespace App\Mail;

use App\Models\LienRetrait;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Le lien de retrait envoyé au bénéficiaire (18 oct. 2026). */
class LienRetraitMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public LienRetrait $lien) {}

    public function envelope(): Envelope
    {
        $de = $this->lien->user?->business_name ?: 'Un marchand Tchin';

        return new Envelope(subject: $de.' vous envoie '.$this->lien->montantTexte().($this->lien->test() ? ' (test)' : ''));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.lien-retrait');
    }
}
