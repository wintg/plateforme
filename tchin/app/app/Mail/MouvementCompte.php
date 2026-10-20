<?php

namespace App\Mail;

use App\Models\Transaction;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Avis de mouvement sur le compte d'un marchand.
 *
 * Couvre tous les types SAUF l'encaissement réussi, qui garde son mail dédié
 * (`PaymentReceived`) : celui-là existait déjà, il est soigné, et les marchands
 * le connaissent.
 *
 * Mis en file d'attente : ces mails partent depuis le webhook PayDunya, et un
 * SMTP lent y ferait traîner la confirmation de paiement.
 */
class MouvementCompte extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Transaction $tx) {}

    /** Un titre et une phrase par type de mouvement, selon qu'il aboutit ou non. */
    public function libelles(): array
    {
        $reussi = $this->tx->status === 'completed';
        $type   = $this->tx->type ?: 'payment';

        return match (true) {
            in_array($type, ['payment', 'payin'], true) => $reussi
                ? ['Paiement reçu', 'Un paiement vient d’être encaissé sur votre compte.']
                : ['Paiement échoué', 'Un paiement n’a pas abouti. Rien n’a été crédité sur votre compte.'],

            $type === 'payout' => $reussi
                ? ['Retrait effectué', 'Votre retrait a été envoyé vers votre numéro Mobile Money.']
                : ['Retrait échoué', 'Votre retrait n’a pas abouti. La somme reste sur votre solde.'],

            $type === 'deposit' => $reussi
                ? ['Recharge effectuée', 'Votre compte a été rechargé.']
                : ['Recharge échouée', 'Votre recharge n’a pas abouti. Rien n’a été prélevé.'],

            $type === 'transfer' => $reussi
                ? ['Transfert entre vos soldes', 'Votre argent a changé de pays.']
                : ['Transfert échoué', 'Le transfert entre vos soldes n’a pas abouti.'],

            $type === 'transfer_out' => $reussi
                ? ['Envoi effectué', 'Votre envoi vers un autre compte Tchin est parti.']
                : ['Envoi échoué', 'Votre envoi n’a pas abouti. Rien n’a quitté votre solde.'],

            $type === 'transfer_in' => ['Argent reçu', 'Un autre compte Tchin vous a envoyé de l’argent.'],

            $type === 'savings_in'  => ['Dépôt sur votre épargne', 'Votre versement a été placé.'],
            $type === 'savings_out' => ['Retrait de votre épargne', 'Votre argent est revenu sur votre solde.'],
            $type === 'adjustment'  => ['Ajustement sur votre compte', 'Notre équipe a corrigé une écriture sur votre compte.'],

            default => $reussi
                ? ['Mouvement sur votre compte', 'Une opération vient d’avoir lieu sur votre compte.']
                : ['Opération échouée', 'Une opération n’a pas abouti.'],
        };
    }

    public function build()
    {
        [$titre, $phrase] = $this->libelles();

        return $this->subject($titre.' · Tchin')
            ->view('emails.mouvement', [
                'tx'     => $this->tx,
                'titre'  => $titre,
                'phrase' => $phrase,
                'reussi' => $this->tx->status === 'completed',
            ]);
    }
}
