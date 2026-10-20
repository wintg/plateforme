<?php

namespace App\Mail;

use App\Models\Transaction;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * « Votre dépôt a réussi » (29 sept. 2026, demandé : un e-mail après chaque
 * dépôt, en plus de la notification). Mobile Money comme crypto ; il dit aussi
 * les Tchin gagnés en cashback. Envoyé par App\Services\Cashbacks::apresDepot,
 * en file d'attente (la confirmation du paiement n'attend pas le serveur mail).
 */
class DepotReussi extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Transaction $tx, public int $tchin = 0) {}

    public function build()
    {
        $tx = $this->tx;
        $crypto = $tx->source === 'crypto';
        $pays = collect(config('operators.countries', []))->pluck('name', 'code');
        $solde = $crypto ? 'Solde crypto' : 'Solde '.($pays[$tx->destination ?: $tx->country] ?? ($tx->destination ?: $tx->country));
        $fraisTransfert = $crypto ? 0 : (int) ($tx->frais_transfert ?? 0);

        return $this->subject('Dépôt réussi · Tchin')
            ->view('emails.depot-reussi', [
                'tx'       => $tx,
                'crypto'   => $crypto,
                'solde'    => $solde,
                // Ce qui est arrivé sur le solde : le montant en crypto, ou en francs.
                'credite'  => $crypto ? (float) $tx->crypto_montant : (int) $tx->net - $fraisTransfert,
                'devise'   => $crypto ? ($tx->crypto_devise ?: 'TRX') : 'FCFA',
                'xof'      => $crypto ? (int) $tx->net : null,
                'frais'    => (int) $tx->fee + $fraisTransfert,
                'paye'     => (int) $tx->amount,
                'moyen'    => $tx->method_name ?: ($crypto ? 'Crypto' : 'Mobile Money'),
                'tchin'    => $this->tchin,
            ]);
    }
}
