<?php

namespace App\Services;

use App\Http\Controllers\Admin\TransactionController as TC;
use App\Models\Envoi;
use App\Models\Transaction;
use Illuminate\Support\Facades\Log;

/**
 * Ce que l'équipe Tchin voit passer, sur le bot Telegram.
 *
 * Deux flux distincts arrivent dans le même salon : les mouvements des comptes
 * marchands, et les envois publics de réseau à réseau. Un pictogramme en tête
 * de ligne suffit à les distinguer d'un coup d'œil.
 *
 * Rien ici n'est bloquant : le bot qui tombe ne doit jamais faire échouer un
 * paiement.
 */
class NotificationEquipe
{
    public function __construct(protected Telegram $bot) {}

    protected static function argent(int $n): string
    {
        return number_format($n, 0, ',', ' ').' FCFA';
    }

    /** Le symbole dit l'essentiel avant même qu'on lise la ligne. */
    protected static function marque(string $statut): string
    {
        return match ($statut) {
            'completed', 'termine', 'verse' => '✅',
            'failed', 'echoue', 'cancelled' => '❌',
            'a_rembourser'                  => '🚨',
            default                         => '⏳',
        };
    }

    /** Une alerte de sécurité (contrôle d'intégrité, retrait bloqué…). */
    public function alerte(string $texte): void
    {
        $this->envoyer($texte);
    }

    /** Un mouvement sur un compte marchand. */
    public function transaction(Transaction $tx): void
    {
        if ($tx->env !== 'live') {
            return;   // le bac à sable n'intéresse personne
        }

        $u       = $tx->user;
        $marchand = $u ? ($u->business_name ?: $u->email) : 'compte #'.$tx->user_id;
        $type    = TC::TYPE_LABELS[$tx->type ?? 'payment'] ?? 'Mouvement';

        $lignes = [
            self::marque((string) $tx->status).' <b>'.e($type).'</b> — '.e(mb_strtoupper((string) $tx->status)),
            '💰 '.self::argent((int) $tx->amount)
                .((int) $tx->fee > 0 ? '  (frais '.self::argent((int) $tx->fee).')' : ''),
            '🏪 '.e($marchand),
        ];

        if ($tx->method_name || $tx->country) {
            $lignes[] = '📱 '.e(trim(($tx->method_name ?? '').' '.($tx->country ? '· '.$tx->country : '')));
        }
        if ($tx->customer_phone || $tx->customer_name) {
            $lignes[] = '👤 '.e($tx->customer_name ?: $tx->customer_phone);
        }
        if ($tx->provider_token) {
            $lignes[] = '🔖 <code>'.e($tx->provider_token).'</code>';
        }

        $this->envoyer(implode("\n", $lignes));
    }

    /** Un envoi public, de réseau à réseau. */
    public function envoi(Envoi $e): void
    {
        $pays = collect(config('operators.countries'))->pluck('name', 'code');
        $nom  = collect(config('operators.methods'))->flatten(1)->pluck('name', 'code');

        $lignes = [
            self::marque($e->status).' <b>Envoi réseau à réseau</b> — '.e(mb_strtoupper($e->libelle())),
            '💰 '.self::argent((int) $e->amount).'  →  reçu '.self::argent((int) $e->net)
                .'  (frais '.self::argent((int) $e->fee).')',
            '📤 '.e(($nom[$e->from_method] ?? $e->from_method).' · '.($pays[$e->from_country] ?? $e->from_country).' · '.$e->from_phone),
            '📥 '.e(($nom[$e->to_method] ?? $e->to_method).' · '.($pays[$e->to_country] ?? $e->to_country).' · '.$e->to_phone),
            '🔖 <code>'.e($e->reference).'</code>',
        ];

        if ($e->status === Envoi::A_REMBOURSER) {
            $lignes[] = '';
            $lignes[] = '⚠️ <b>Encaissé sans versement — l’argent est chez nous.</b>';
            if ($e->motif) {
                $lignes[] = e(\Illuminate\Support\Str::limit($e->motif, 180));
            }
        }

        $this->envoyer(implode("\n", $lignes));
    }

    /** Le bot est un confort, jamais une dépendance. */
    protected function envoyer(string $texte): void
    {
        try {
            $this->bot->message($texte);
        } catch (\Throwable $e) {
            Log::warning('Notification equipe : '.$e->getMessage());
        }
    }
}
