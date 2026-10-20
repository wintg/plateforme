<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Le code de connexion quand on se connecte depuis letou (22 oct. 2026) : même code, même compte Tchin,
 * mais l'e-mail est celui du kit letou v2.0 (email/letou_email_code.html). Les images sont servies par letou.
 */
class LetouOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $code, public ?string $prenom = null) {}

    public function envelope(): Envelope
    {
        $de = config('mail.mailers.connexion.from.address') ?: config('mail.from.address');

        return new Envelope(
            from: $de ? new Address($de, 'letou') : null,
            subject: 'Ton code letou : '.$this->code,
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.letou-code', with: [
            'images' => rtrim((string) config('tchin.letou_url'), '/').'/kit/email',
        ]);
    }
}
