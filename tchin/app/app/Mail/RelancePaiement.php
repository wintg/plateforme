<?php

namespace App\Mail;

use App\Models\PaymentLink;
use App\Models\Transaction;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** La relance d'un client : paiement pas terminé (abandon) ou échoué (18 oct. 2026). */
class RelancePaiement extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public PaymentLink $lien, public string $sorte, public string $url, public float $taux = 0.0, public ?Transaction $tx = null) {}

    public function envelope(): Envelope
    {
        $de = $this->lien->user?->business_name ?: 'Votre marchand';
        $sujet = $this->sorte === 'echec' ? 'Votre paiement à '.$de.' n’a pas abouti' : 'Il ne manque que le paiement : '.$this->lien->title;
        if ($this->taux > 0) {
            $sujet .= ' (-'.rtrim(rtrim(number_format($this->taux * 100, 2, ',', ''), '0'), ',').' %)';
        }

        return new Envelope(subject: $sujet);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.relance-paiement');
    }
}
