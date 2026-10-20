<?php

namespace App\Mail;

use App\Models\Subscription;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * L'échéance d'un abonnement, 3 jours avant (19 oct. 2026). Sans compte Tchin : le lien pour payer ($url).
 * Avec un compte ($url null) : « payez-la dans Tchin › Prélèvements ».
 */
class EcheanceAbonnement extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Subscription $sub, public ?string $url, public string $date, public string $limite) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Votre abonnement '.$this->sub->plan_name.' se renouvelle le '.$this->date);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.echeance-abonnement');
    }
}
