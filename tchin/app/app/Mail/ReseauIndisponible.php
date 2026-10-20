<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Prévient les marchands qu'un réseau ne répond plus — ou qu'il est revenu.
 *
 * Un réseau a deux canaux indépendants : encaisser et verser. L'un peut tomber
 * pendant que l'autre fonctionne, et le marchand n'a aucun moyen de le deviner :
 * il voit seulement des paiements qui échouent. Ce mail lui dit exactement quoi
 * est touché, et ce qu'il peut faire en attendant.
 */
class ReseauIndisponible extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels, Prenom;

    /**
     * @param  string  $reseau  nom affichable, « Orange Money (Burkina Faso) »
     * @param  string  $canal   'in' (encaissement) ou 'out' (versement)
     * @param  bool    $retabli true quand le réseau refonctionne
     */
    public function __construct(
        public string $reseau,
        public string $canal,
        public bool $retabli,
        public User $destinataire,
    ) {}

    public function build()
    {
        $quoi = $this->canal === 'out' ? 'les retraits et versements' : 'les encaissements';

        $sujet = $this->retabli
            ? $this->reseau.' fonctionne à nouveau'
            : $this->reseau.' : '.$quoi.' sont interrompus';

        return $this->subject($sujet)->view('emails.reseau-indisponible', [
            'prenom'  => $this->prenom($this->destinataire),
            'reseau'  => $this->reseau,
            'quoi'    => $quoi,
            'canal'   => $this->canal,
            'retabli' => $this->retabli,
            'url'     => url('/tableau-de-bord'),
        ]);
    }
}
