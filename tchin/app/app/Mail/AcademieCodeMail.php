<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Le code de connexion à Wintg Académie : envoyé par la boîte de connexion de Tchin, au logo de l'Académie. */
class AcademieCodeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $code) {}

    public function envelope(): Envelope
    {
        $de = config('mail.mailers.connexion.from.address') ?? config('mail.from.address');

        return new Envelope(
            from: new Address((string) $de, 'Wintg Académie'),
            subject: 'Votre code Wintg Académie : '.$this->code,
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.academie-code', with: [
            'emailLogo' => 'wintg_academie_email_logo.png',
            'emailLogoAlt' => 'Wintg Académie',
            'emailLien' => 'https://'.\App\Http\Controllers\AcademieController::domaine(),
            'emailSite' => \App\Http\Controllers\AcademieController::domaine(),
            'emailPile' => '',
            'emailSignature' => 'Wintg Académie',
            'emailRaison' => 'Vous recevez ce message car vous vous connectez à Wintg Académie avec votre compte Tchin.',
        ]);
    }
}
