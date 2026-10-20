<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Message libre écrit depuis le panneau admin, adressé à un marchand.
 *
 * Le corps est du texte brut : la vue l'échappe et n'en restitue que les sauts
 * de ligne. Un administrateur ne devrait pas pouvoir injecter du HTML dans un
 * mail qui part sous notre nom, ne serait-ce que par accident de copier-coller.
 */
class MessageAdmin extends Mailable
{
    use Queueable, SerializesModels, Prenom;

    public function __construct(
        public User $user,
        public string $titre,
        public string $corps,
        public ?string $url = null,
        public string $urlTexte = 'Ouvrir Tchin',
    ) {}

    public function build()
    {
        return $this->subject($this->titre)->view('emails.message-admin', [
            'prenom'   => $this->prenom($this->user),
            'titre'    => $this->titre,
            'corps'    => $this->corps,
            'url'      => $this->url,
            'urlTexte' => $this->urlTexte,
        ]);
    }
}
