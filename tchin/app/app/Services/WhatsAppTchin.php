<?php

namespace App\Services;

use App\Models\PaymentLink;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Les messages WhatsApp de Tchin (3 nov. 2026), depuis le numéro +228 73 38 49 90 (WABA Wintg). Seulement des modèles
 * approuvés par Meta (travail/whatsapp-modeles/modeles.php) : un message par événement important, chaque message coûte.
 * Le jeton est le même que celui de l'Espace Wintg, rangé chiffré dans les réglages (wa_token).
 */
class WhatsAppTchin
{
    public const COMPTE = '1055457767530797';
    public const NUMERO = '1381345331725975';
    private const GRAPH = 'https://graph.facebook.com/v21.0/';

    public static function pret(): bool
    {
        return filled(Setting::getSecret('wa_token'));
    }

    /** Le modèle est-il approuvé par Meta ? (relu toutes les 10 minutes) */
    public static function approuve(string $modele): bool
    {
        if (! self::pret()) {
            return false;
        }

        return Cache::remember('wa_modele:'.$modele, 600, function () use ($modele) {
            $r = Http::withToken((string) Setting::getSecret('wa_token'))->timeout(15)
                ->get(self::GRAPH.self::COMPTE.'/message_templates', ['name' => $modele, 'fields' => 'name,status', 'limit' => 5]);

            return collect($r->json('data') ?? [])->contains(fn ($m) => ($m['name'] ?? '') === $modele && ($m['status'] ?? '') === 'APPROVED');
        });
    }

    /** Envoie un modèle approuvé ; lève une erreur lisible sinon. */
    public static function modele(string $numero, string $modele, array $corps, array $bouton = []): string
    {
        if (! self::approuve($modele)) {
            throw new \DomainException('L’envoi par WhatsApp arrive très bientôt : Meta valide encore notre message. Envoyez-le par e-mail en attendant.');
        }
        $composants = [['type' => 'body', 'parameters' => array_map(fn ($t) => ['type' => 'text', 'text' => (string) $t], $corps)]];
        if ($bouton) {
            $composants[] = ['type' => 'button', 'sub_type' => 'url', 'index' => '0', 'parameters' => array_map(fn ($t) => ['type' => 'text', 'text' => (string) $t], $bouton)];
        }
        $r = Http::withToken((string) Setting::getSecret('wa_token'))->timeout(20)->post(self::GRAPH.self::NUMERO.'/messages', [
            'messaging_product' => 'whatsapp', 'to' => preg_replace('/\D/', '', $numero), 'type' => 'template',
            'template' => ['name' => $modele, 'language' => ['code' => 'fr'], 'components' => $composants],
        ]);
        if (! $r->successful()) {
            throw new \DomainException('WhatsApp n’a pas accepté l’envoi'.(($r->json('error.code') ?? 0) == 131026 ? ' : ce numéro n’a pas WhatsApp.' : '. Réessayez dans un instant.'));
        }

        return (string) ($r->json('messages.0.id') ?? '');
    }

    /**
     * Le suivi d'un message (9 nov. 2026) : Meta envoie l'état (sent, delivered, read, failed) au webhook de l'Espace Wintg,
     * qui le passe à Tchin (/interne/assistance, « statut_whatsapp » → cache wa-statut:{wamid}). On l'attend quelques
     * secondes ; $suivi (discussion, titre, a) sert à prévenir le marchand si l'échec arrive plus tard.
     */
    public static function suivre(string $wamid, array $suivi = [], float $secondes = 8.0): ?array
    {
        if ($wamid === '') {
            return null;
        }
        $fin = microtime(true) + $secondes;
        $vu = null;
        do {
            $s = Cache::get('wa-statut:'.$wamid);
            if (is_array($s)) {
                $vu = $s;
                if (in_array($s['statut'] ?? '', ['delivered', 'read', 'failed'], true)) {
                    return $s;
                }
            }
            usleep(500000);
        } while (microtime(true) < $fin);
        // Pas encore de réponse finale : le suivi continue, un échec plus tardif sera écrit dans la discussion.
        Cache::put('wa-envoi:'.$wamid, $suivi, now()->addDays(2));
        $s = Cache::get('wa-statut:'.$wamid);
        if (is_array($s) && ($s['statut'] ?? '') === 'failed') {
            Cache::forget('wa-envoi:'.$wamid);

            return $s;
        }

        return $vu;
    }

    /** Pourquoi WhatsApp n'a pas remis un message, en clair. */
    public static function raison(array $s): string
    {
        return match ((int) ($s['code'] ?? 0)) {
            130429, 131056 => 'WhatsApp limite les envois pour le moment (trop de messages en peu de temps). Réessayez dans quelques minutes.',
            131026 => 'ce numéro ne peut pas recevoir ce message (pas de WhatsApp, ou une version trop ancienne).',
            131049, 131050 => 'WhatsApp a retenu ce message pour ce client (il reçoit déjà beaucoup de messages d’entreprises, ou il les a refusés).',
            131047 => 'la conversation avec ce client est fermée depuis plus de 24 h.',
            131051 => 'ce type de message n’est pas pris en charge.',
            131053 => 'le média n’a pas pu être envoyé.',
            139000, 130497 => 'WhatsApp refuse les messages vers ce pays ou ce numéro pour le moment.',
            default => trim((string) ($s['titre'] ?? 'WhatsApp a refusé le message').(! empty($s['details']) ? ' ('.$s['details'].')' : '')).'.',
        };
    }

    /** Un échec arrivé après la réponse de Letou : il est écrit dans la discussion, pour que le marchand le sache. */
    public static function echecEnvoi(array $suivi, array $s): void
    {
        if (empty($suivi['discussion']) || ! ($d = \App\Models\LetouDiscussion::find((int) $suivi['discussion']))) {
            return;
        }
        \App\Models\LetouMessage::create(['discussion_id' => $d->id, 'role' => 'letou', 'humeur' => 'gene',
            'texte' => 'Le lien « '.($suivi['titre'] ?? 'de paiement').' » n’a finalement pas été remis sur WhatsApp'.(! empty($suivi['a']) ? ' au '.$suivi['a'] : '').' : '
                .self::raison($s).' Voulez-vous que je l’envoie par e-mail ?']);
        $d->touch();
    }

    /**
     * Un message texte simple (9 nov. 2026) : permis seulement si la personne a écrit à notre numéro dans les dernières
     * 24 h (sinon Meta le refuse). Sert de relève quand le modèle est refusé. Rend l'identifiant du message.
     */
    public static function texte(string $numero, string $corps): string
    {
        $r = Http::withToken((string) Setting::getSecret('wa_token'))->timeout(20)->post(self::GRAPH.self::NUMERO.'/messages', [
            'messaging_product' => 'whatsapp', 'to' => preg_replace('/\D/', '', $numero), 'type' => 'text', 'text' => ['preview_url' => true, 'body' => $corps],
        ]);
        if (! $r->successful()) {
            throw new \DomainException('WhatsApp n’a pas accepté le message texte ('.($r->json('error.code') ?? $r->status()).').');
        }

        return (string) ($r->json('messages.0.id') ?? '');
    }

    /** La demande de paiement d'un lien (modèle tchin_demande_paiement : boutique, montant, titre ; bouton = jeton du lien). */
    public static function demandePaiement(string $numero, PaymentLink $l): string
    {
        $montant = $l->is_fixed && $l->amount ? number_format((int) $l->amount, 0, ',', ' ').' F' : 'le montant de votre choix';

        return self::modele($numero, 'tchin_demande_paiement', [$l->user?->business_name ?: 'Un marchand Tchin', $montant, $l->title ?: 'votre achat'], [$l->token]);
    }
}
