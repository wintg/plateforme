<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Le rapport du soir des liens de paiement (18 oct. 2026), PDF + CSV joints. */
class RapportLiens extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public User $u, public array $d, public ?string $conseils, public string $pdf, public string $csv) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Vos liens de paiement aujourd’hui : '.number_format($this->d['total']['encaisse'], 0, ',', ' ').' F encaissés');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.rapport-liens');
    }

    public function attachments(): array
    {
        $jour = $this->d['jour']->toDateString();

        return [
            Attachment::fromData(fn () => $this->pdf, 'rapport-liens-'.$jour.'.pdf')->withMime('application/pdf'),
            Attachment::fromData(fn () => $this->csv, 'transactions-liens-'.$jour.'.csv')->withMime('text/csv'),
        ];
    }
}
