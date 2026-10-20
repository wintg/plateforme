<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class DebutDeMois extends Mailable
{
    use Queueable, SerializesModels, Prenom;

    public function __construct(public User $user, public string $mois) {}

    /**
     * « de septembre », mais « d'avril », « d'août », « d'octobre ».
     *
     * Trois mois sur douze commencent par une voyelle : sans cette élision, le
     * mail serait fautif un quart de l'année.
     */
    protected function duMois(): string
    {
        $premiere = mb_strtolower(mb_substr($this->mois, 0, 1));

        return in_array($premiere, ['a', 'e', 'i', 'o', 'u', 'é', 'è', 'ê'], true)
            ? 'd’'.$this->mois
            : 'de '.$this->mois;
    }

    public function build()
    {
        return $this->subject('Bon début '.$this->duMois())
            ->view('emails.debut-de-mois', [
                'prenom' => $this->prenom($this->user),
                'mois'   => $this->mois,
                'duMois' => $this->duMois(),
                'url'    => route('dashboard'),
            ]);
    }
}
