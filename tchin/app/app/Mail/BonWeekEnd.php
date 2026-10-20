<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class BonWeekEnd extends Mailable
{
    use Queueable, SerializesModels, Prenom;

    public function __construct(public User $user) {}

    public function build()
    {
        return $this->subject('Bon week-end de la part de Tchin')
            ->view('emails.bon-week-end', [
                'prenom' => $this->prenom($this->user),
                'url'    => route('dashboard'),
            ]);
    }
}
