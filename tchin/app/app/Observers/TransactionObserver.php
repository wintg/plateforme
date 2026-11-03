<?php

namespace App\Observers;

use App\Mail\MouvementCompte;
use App\Mail\PaymentReceived;
use App\Models\Transaction;
use App\Notifications\Avis;
use App\Services\NotificationEquipe;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Prévient le marchand et l'équipe à chaque mouvement.
 *
 * Un observateur plutôt que des appels dispersés dans les contrôleurs : il
 * attrape TOUS les types de transaction, quel que soit le chemin qui les crée
 * — encaissement, retrait, recharge, transfert, épargne — y compris ceux qu'on
 * ajoutera plus tard sans y penser.
 *
 * Rien n'est bloquant : un mail ou un bot en panne ne doit jamais faire échouer
 * un paiement.
 */
class TransactionObserver
{
    /** Les états où l'affaire est jouée, et où le marchand veut être prévenu. */
    protected const TERMINES = ['completed', 'failed', 'cancelled'];

    public function created(Transaction $tx): void
    {
        $this->equipe($tx);

        if (in_array($tx->status, self::TERMINES, true)) {
            $this->marchand($tx);
        }
    }

    public function updated(Transaction $tx): void
    {
        // `confirm()` sauvegarde deux fois de suite (statut, puis `credited`) :
        // sans ce garde, le marchand recevrait deux mails identiques.
        if (! $tx->wasChanged('status')) {
            return;
        }

        $this->equipe($tx);

        if (in_array($tx->status, self::TERMINES, true)) {
            $this->marchand($tx);
        }
    }

    /** L'avis au marchand. Le bac à sable ne déclenche rien. */
    protected function marchand(Transaction $tx): void
    {
        if ($tx->env !== 'live') {
            return;
        }

        // Ses préférences (Paramètres, Notifications) : encaissements et
        // décaissements se coupent chacun ; tout coupé, plus rien ne part.
        if (! $this->veut($tx)) {
            return;
        }

        // La cloche de l'espace connecté, avant le mail : elle n'a pas besoin
        // d'une adresse valide.
        $this->cloche($tx);

        // Un retrait qui échoue : WhatsApp aussi (modèle approuvé par Meta) ; l'argent est revenu sur son solde.
        if (($tx->type ?? null) === 'payout' && $tx->status === 'failed' && $tx->user) {
            \App\Services\AvisWhatsApp::envoyer($tx->user, 'tchin_retrait_echoue', [\App\Services\AvisWhatsApp::prenom($tx->user), \App\Services\AvisWhatsApp::f((int) $tx->amount)], [], 'tx:'.$tx->id);
        }

        // Une recharge, il l'a faite lui-même : la notification suffit, pas de
        // mail (demandé le 26 sept. 2026).
        if (($tx->type ?? null) === 'deposit') {
            return;
        }

        $u = $tx->user;
        if (! $u || ! filter_var((string) $u->email, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        // Les e-mails (3 nov. 2026, décidé avec l'utilisateur) : l'encaissement réussi, et l'épargne. Tout le reste
        // (retraits, transferts, argent reçu, échecs, ajustements) : la cloche et la notification suffisent.
        $type = $tx->type ?? 'payment';
        if (in_array($type, ['payment', 'payin'], true) && $tx->status === 'completed') {
            $mail = new PaymentReceived($tx);
        } elseif (in_array($type, ['savings_in', 'savings_out'], true)) {
            $mail = new MouvementCompte($tx);
        } else {
            return;
        }

        try {

            Mail::to($u->email)->send($mail);
        } catch (\Throwable $e) {
            Log::warning('Avis marchand tx#'.$tx->id.' : '.$e->getMessage());
        }
    }

    /** Le marchand veut-il être prévenu de ce mouvement ? Dans le doute, oui. */
    protected function veut(Transaction $tx): bool
    {
        try {
            $u = $tx->user;
            if (! $u) {
                return true;
            }

            $type = $tx->type ?: 'payment';
            $categorie = match (true) {
                in_array($type, ['payment', 'payin'], true)       => 'encaissement',
                in_array($type, ['payout', 'transfer_out'], true) => 'decaissement',
                default                                           => null,
            };

            return $categorie ? $u->veut($categorie) : (bool) ($u->notif_actives ?? true);
        } catch (\Throwable $e) {
            return true;
        }
    }

    /**
     * La notification dans l'espace du marchand : le même titre que le mail,
     * le montant, et un lien vers ses transactions.
     */
    protected function cloche(Transaction $tx): void
    {
        try {
            [$titre, $texte] = (new MouvementCompte($tx))->libelles();
            $reussi = $tx->status === 'completed';
            $type = $tx->type ?: 'payment';

            $genre = ! $reussi ? 'echec' : match ($type) {
                'payment', 'payin'          => 'encaissement',
                'payout'                    => 'retrait',
                'deposit'                   => 'recharge',
                'transfer'                  => 'transfert',
                'transfer_out'              => 'envoi',
                'transfer_in'               => 'recu',
                'savings_in', 'savings_out' => 'epargne',
                'adjustment'                => 'ajustement',
                default                     => 'mouvement',
            };

            // L'argent arrive sur le solde (+) ou en part (-) ; un échec ne bouge rien.
            $sens = ! $reussi ? '' : match ($type) {
                'payment', 'payin', 'deposit', 'transfer_in', 'savings_out' => '+',
                'payout', 'transfer_out', 'savings_in'                      => '-',
                default                                                     => '',
            };

            // Une recharge : ce qui arrive sur le solde, et lequel (celui rechargé,
            // même payé depuis un autre pays). Le montant affiché est ce crédit.
            $montant = (int) $tx->amount;
            if ($genre === 'recharge') {
                $croisee = $tx->destination && $tx->destination !== $tx->country;
                $pays = $croisee ? $tx->destination : $tx->country;
                $montant = (int) $tx->net - (int) ($croisee ? $tx->frais_transfert : 0);
                $nom = collect(config('operators.countries', []))->firstWhere('code', $pays)['name'] ?? $pays;
                $titre = 'Recharge réussie';
                $texte = number_format($montant, 0, ',', ' ')."\u{00A0}FCFA crédités sur votre solde ".$nom.($tx->method_name ? ', via '.$tx->method_name : '').'.';
            }

            // Un encaissement dit ce qui arrive vraiment sur le solde, frais déduits.
            if ($genre === 'encaissement') {
                $net = (int) ($tx->net ?? $tx->amount);
                $texte = number_format($net, 0, ',', ' ')."\u{00A0}FCFA crédités sur votre solde"
                    .($tx->method_name ? ', via '.$tx->method_name : '').'.';
            }

            // Reçu d'un autre compte Tchin : de qui, sur quel solde, et sa photo (l'avis
            // en direct la montre en haut de l'écran, components/avis-direct).
            $image = null;
            if ($genre === 'recu' && $tx->method === 'user-transfer') {
                $autre = $tx->customer_email ? \App\Models\User::where('email', $tx->customer_email)->first() : null;
                $image = $autre?->avatarUrl();
                $pays = collect(config('operators.countries', []))->firstWhere('code', $tx->country)['name'] ?? $tx->country;
                $titre = 'Argent reçu';
                $texte = number_format($montant, 0, ',', ' ')."\u{00A0}FCFA reçus de ".($tx->customer_name ?: 'un autre compte Tchin').' sur votre solde '.$pays.'.';
            }

            // Son type de préférence : glisser la notification vers la droite le coupe.
            $categorie = match (true) {
                in_array($type, ['payment', 'payin'], true)       => 'encaissement',
                in_array($type, ['payout', 'transfer_out'], true) => 'decaissement',
                default                                           => null,
            };

            Avis::envoyer($tx->user, new Avis($genre, $titre, $texte, $montant, $sens, route('transactions'), $categorie, $image));
        } catch (\Throwable $e) {
            Log::warning('Cloche marchand tx#'.$tx->id.' : '.$e->getMessage());
        }
    }

    protected function equipe(Transaction $tx): void
    {
        // Un essai n'engage aucun argent : l'équipe n'a pas à être alertée
        // chaque fois qu'un marchand teste son intégration.
        if ($tx->env !== 'live') {
            return;
        }

        try {
            app(NotificationEquipe::class)->transaction($tx);
        } catch (\Throwable $e) {
            Log::warning('Notification equipe tx#'.$tx->id.' : '.$e->getMessage());
        }
    }
}
