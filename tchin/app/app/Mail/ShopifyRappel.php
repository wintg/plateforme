<?php

namespace App\Mail;

use App\Models\ShopifyCommande;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;

/**
 * Shopify (4 nov. 2026) : le client a choisi « Tchin » à la caisse d'une boutique Shopify mais n'a pas encore payé.
 * Le lien « Payer avec Tchin » lui est renvoyé (30 min après la commande, puis 24 h après). Voir Shopify::relancer().
 */
class ShopifyRappel extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public ShopifyCommande $commande, public ?Carbon $limite = null, public bool $dernier = false) {}

    public function envelope(): Envelope
    {
        $b = $this->commande->boutique;
        $boutique = $b?->nom ?: ($b?->domaine ?? 'la boutique');
        $sujet = ($this->dernier && $this->limite ? 'Dernier rappel : ' : '').'Votre commande '.$this->commande->nom.' chez '.$boutique.' attend son paiement';

        return new Envelope(subject: $sujet.($this->commande->mode === 'live' ? '' : ' (test)'));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.shopify-rappel');
    }
}
