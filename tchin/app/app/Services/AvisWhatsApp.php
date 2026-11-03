<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Les messages WhatsApp aux marchands sur les événements importants (3 nov. 2026, nuit), avec les modèles soumis à Meta
 * (travail/whatsapp-modeles/modeles.php). Un modèle ne part que quand Meta l'a approuvé (WhatsAppTchin::approuve) : en
 * attendant, rien ne part et rien ne casse. Le message part après la validation de la transaction (un essai annulé
 * n'envoie rien) et après la réponse (jamais lent), une seule fois par compte, modèle et sujet (chaque message coûte).
 * Branché sur : App\Observers\UserObserver (identité, compte, e-mail, numéro, suppression), TransactionObserver (retrait
 * échoué), Coffres::surPaiement (dépôt du coffre), DemandesCompte (changements), tropheesavertir (trophées).
 */
class AvisWhatsApp
{
    /** Ce qui a été demandé dans cette requête (pour les essais). */
    public static array $journal = [];

    public static function envoyer(User $u, string $modele, array $corps = [], array $bouton = [], string $sujet = '', ?string $numero = null): void
    {
        $numero = preg_replace('/\D/', '', (string) ($numero ?: ($u->whatsapp ?: $u->phone)));
        if (strlen($numero) < 11 || app()->runningUnitTests()) {
            return;
        }
        // Meta refuse les retours à la ligne et les longues suites d'espaces dans les variables.
        $corps = array_map(fn ($t) => \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/u', ' ', (string) $t)), 250, '…') ?: '-', $corps);
        self::$journal[] = [$u->id, $modele, $corps];
        $cle = 'wa_avis:'.$u->id.':'.$modele.':'.md5($sujet);
        $id = $u->id;
        DB::afterCommit(function () use ($id, $numero, $modele, $corps, $bouton, $cle) {
            $envoi = function () use ($id, $numero, $modele, $corps, $bouton, $cle) {
                try {
                    if (! WhatsAppTchin::approuve($modele) || ! Cache::add($cle, 1, now()->addDay())) {
                        return;
                    }
                    $m = WhatsAppTchin::modele($numero, $modele, $corps, $bouton);
                    Log::info('WhatsApp '.$modele.' #'.$id.' envoyé ('.$m.')');
                } catch (\Throwable $e) {
                    Log::info('WhatsApp '.$modele.' #'.$id.' : '.$e->getMessage());
                }
            };
            // En console (tâches planifiées, file d'attente) : tout de suite ; sur le web : après la réponse.
            app()->runningInConsole() ? $envoi() : dispatch($envoi)->afterResponse();
        });
    }

    /**
     * « Bonjour Kodjo » : le prénom du titulaire (« AYESSAN Kodjo » → Kodjo : le nom de famille est en capitales ; tout en
     * capitales → le dernier mot, NOM Prénom), sinon le nom de la boutique.
     */
    public static function prenom(User $u): string
    {
        $mots = preg_split('/\s+/u', trim((string) $u->owner_name), -1, PREG_SPLIT_NO_EMPTY);
        if ($mots) {
            $prenoms = array_values(array_filter($mots, fn ($m) => $m !== mb_strtoupper($m)));
            $p = $prenoms[0] ?? (count($mots) > 1 ? end($mots) : $mots[0]);

            return mb_convert_case(mb_strtolower($p), MB_CASE_TITLE);
        }

        return trim((string) $u->business_name) ?: (trim((string) $u->username) ?: 'cher client');
    }

    /** aw•••@gmail.com */
    public static function masquerEmail(string $e): string
    {
        [$a, $d] = array_pad(explode('@', $e, 2), 2, '');

        return mb_substr($a, 0, 2).'•••@'.$d;
    }

    public static function f(int $n): string
    {
        return number_format($n, 0, ',', ' ').' F';
    }
}
