<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Avis d'écheance pour un service tiers : hébergement, serveur, nom de domaine.
 *
 * Volontairement sans habillage Tchin. Ce message ne parle pas de Tchin, il ne
 * doit donc en porter ni le logo ni les couleurs, et il ne se signe pas. En
 * revanche l'en-tête `From` n'est pas touché : le destinataire voit toujours
 * l'adresse réelle qui a expédié le courrier.
 */
class AvisRenouvellement extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $nom,
        public string $service,
        public string $delai,
        public string $echeance,
        public int $mensuel,
        public int $annuel,
        public int $mensuelApres,
        public string $devise = 'INR',
    ) {}

    public function build()
    {
        return $this->subject('Renouvellement de votre '.$this->service.' — échéance et tarif préférentiel')
            ->view('emails.avis-renouvellement');
    }
}
