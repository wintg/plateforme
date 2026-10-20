<?php

namespace App\Mail;

use App\Models\Subscription;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class SubscriptionReminder extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Subscription $sub, public int $days = 3) {}

    public function build()
    {
        $marchand = $this->sub->user?->business_name ?: config('tchin.name', 'Tchin');

        return $this->subject('Prélèvement de votre abonnement '.$this->sub->plan_name.' dans '.$this->days.' jours')
            ->view('emails.subscription-reminder', [
                'sub'      => $this->sub,
                'days'     => $this->days,
                'marchand' => $marchand,
            ]);
    }
}
