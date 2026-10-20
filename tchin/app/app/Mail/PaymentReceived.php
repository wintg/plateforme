<?php

namespace App\Mail;

use App\Models\Transaction;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PaymentReceived extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Transaction $tx)
    {
    }

    public function build()
    {
        return $this->subject('Vous avez reçu un paiement · Tchin')
            ->view('emails.payment', ['tx' => $this->tx]);
    }
}
