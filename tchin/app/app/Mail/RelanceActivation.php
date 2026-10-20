<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Relance d'un compte resté inactif.
 *
 * Deux motifs, deux textes : la vérification d'identité jamais terminée, ou
 * un compte vérifié qui n'a encore ni application ni transaction. Les deux
 * blocages n'appellent pas le même geste, donc pas le même mail.
 */
class RelanceActivation extends Mailable
{
    use Queueable, SerializesModels, Prenom;

    public const KYC = 'kyc';
    public const INTEGRATION = 'integration';

    public function __construct(public User $user, public string $raison = self::KYC) {}

    public function build()
    {
        $sujet = $this->raison === self::KYC
            ? 'Votre vérification d’identité n’est pas terminée'
            : 'Il ne manque qu’une application pour encaisser';

        return $this->subject($sujet)->view('emails.relance-activation', [
            'prenom' => $this->prenom($this->user),
            'raison' => $this->raison,
            'url'    => $this->raison === self::KYC ? route('verification') : route('api'),
        ]);
    }
}
