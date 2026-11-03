<?php

namespace App\Support;

use App\Models\Transaction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Le sceau des transactions (26 sept. 2026).
 *
 * Chaque transaction porte une empreinte HMAC-SHA256 de ce qui compte :
 * compte, type, pays, montants, frais, statut, crédité, référence, date. La
 * clé (TCHIN_CLE_SCEAU, dans .env) n'est PAS dans la base : quelqu'un qui
 * modifierait une ligne directement en base (injection, accès volé à la base)
 * ne peut pas refaire un sceau valide. Le sceau est recalculé à chaque
 * enregistrement légitime (modèle Transaction, et les rares mises à jour
 * directes du code qui l'appellent elles-mêmes).
 *
 * `tchin:integrite` vérifie tous les sceaux toutes les 10 minutes et prévient
 * l'équipe ; `compteSain()` bloque le retrait d'un compte dont une transaction
 * a été trafiquée, ou dont le solde ne correspond plus à ses soldes pays.
 *
 * ⚠️ Ne jamais changer ni perdre TCHIN_CLE_SCEAU : tous les sceaux deviendraient
 * invalides (le contrôle se met alors en veille et prévient l'équipe, il ne
 * bloque personne).
 */
class Sceau
{
    public const CHAMPS = [
        'id', 'user_id', 'type', 'country', 'destination', 'method', 'amount', 'fee', 'net',
        'status', 'env', 'provider_token', 'credited', 'crypto_montant', 'crypto_devise', 'created_at',
    ];

    public static function cle(): ?string
    {
        $cle = (string) config('tchin.cle_sceau', '');
        if (str_starts_with($cle, 'base64:')) {
            $cle = (string) base64_decode(substr($cle, 7), true);
        }

        return strlen($cle) >= 32 ? $cle : null;
    }

    public static function actif(): bool
    {
        return self::cle() !== null;
    }

    /** Le message signé : les champs, dans un ordre fixe, sous une forme stable. */
    public static function message(array $l): string
    {
        $parts = [];
        foreach (self::CHAMPS as $c) {
            $v = $l[$c] ?? null;
            $v = match (true) {
                $v === null                                      => '',
                $c === 'credited'                                => (string) (int) (bool) $v,
                in_array($c, ['id', 'user_id', 'amount', 'fee', 'net'], true) => (string) (int) $v,
                $c === 'crypto_montant'                          => number_format((float) $v, 6, '.', ''),
                $c === 'created_at'                              => Carbon::parse($v)->format('Y-m-d H:i:s'),
                default                                          => (string) $v,
            };
            $parts[] = $c.'='.str_replace(['|', "\n", "\r"], '', $v);
        }

        return implode('|', $parts);
    }

    public static function calculer(array $l): ?string
    {
        $cle = self::cle();

        return $cle ? hash_hmac('sha256', self::message($l), $cle) : null;
    }

    /** (Re)scelle une transaction à partir de ce qui est EN BASE. */
    public static function sceller(?int $id): void
    {
        if (! $id || ! self::actif()) {
            return;
        }
        try {
            $l = DB::table('transactions')->where('id', $id)->first();
            if ($l) {
                DB::table('transactions')->where('id', $id)->update(['sceau' => self::calculer((array) $l)]);
            }
        } catch (\Throwable $e) {
            Log::warning('Sceau #'.$id.' : '.$e->getMessage());
        }
    }

    public static function valide(object|array $l): bool
    {
        $l = (array) $l;
        $attendu = self::calculer($l);

        return $attendu !== null && is_string($l['sceau'] ?? null) && hash_equals($attendu, $l['sceau']);
    }

    /**
     * Le compte est-il sain ? Toutes ses transactions ont un sceau valide, et son
     * solde global égale la somme de ses soldes pays. Sinon : retrait bloqué et
     * équipe prévenue (une fois par heure). Sans clé : on ne bloque personne.
     */
    /** Comptes de démonstration (18 oct. 2026) : soldes fictifs crédités pour les essais, AUCUNE sortie possible (retraits, envois, déplacements). fredi = #134. */
    // samiu = #133 (19 oct. 2026, demandé) : la boutique démo y encaisse ; il paie et est payé par fredi en réel, sans sortie possible.
    public const COMPTES_DEMO = [134, 133];

    public static function compteSain(int $userId): bool
    {
        if (in_array($userId, self::COMPTES_DEMO, true) || Relecture::est($userId)) {
            return false; // comptes de démonstration et de relecture des annuaires : aucune sortie
        }
        if (! self::actif()) {
            return true;
        }
        $mauvaises = [];
        DB::table('transactions')->where('user_id', $userId)->orderBy('id')
            ->chunk(500, function ($lignes) use (&$mauvaises) {
                foreach ($lignes as $l) {
                    if (! self::valide($l)) {
                        $mauvaises[] = $l->id;
                    }
                }
            });
        $global = (int) DB::table('users')->where('id', $userId)->value('balance');
        $pays = (int) DB::table('country_balances')->where('user_id', $userId)->sum('balance');
        if (! $mauvaises && $global === $pays) {
            return true;
        }
        $texte = '🚨 Retrait bloqué — compte #'.$userId.' : '
            .($mauvaises ? count($mauvaises).' transaction(s) au sceau invalide (#'.implode(', #', array_slice($mauvaises, 0, 8)).')' : '')
            .($mauvaises && $global !== $pays ? ' ; ' : '')
            .($global !== $pays ? 'solde global '.$global.' ≠ soldes pays '.$pays : '');
        Log::critical($texte);
        if (Cache::add('sceau_alerte_compte_'.$userId, 1, now()->addHour())) {
            app(\App\Services\NotificationEquipe::class)->alerte($texte);
        }

        return false;
    }
}
