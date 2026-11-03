<?php

namespace App\Mail;

use App\Models\PaymentLink;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Un lien de paiement envoyé à un client par Letou, au nom du marchand (3 nov. 2026). */
class DemandePaiementMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public PaymentLink $lien, public string $mot = '', public string $client = '') {}

    public function envelope(): Envelope
    {
        $de = $this->lien->user?->business_name ?: 'Un marchand Tchin';

        return new Envelope(subject: $de.' vous envoie une demande de paiement'.($this->lien->env === 'live' ? '' : ' (test)'));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.demande-paiement');
    }
}
