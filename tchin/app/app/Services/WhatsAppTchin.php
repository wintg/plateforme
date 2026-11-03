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

    /** La demande de paiement d'un lien (modèle tchin_demande_paiement : boutique, montant, titre ; bouton = jeton du lien). */
    public static function demandePaiement(string $numero, PaymentLink $l): string
    {
        $montant = $l->is_fixed && $l->amount ? number_format((int) $l->amount, 0, ',', ' ').' F' : 'le montant de votre choix';

        return self::modele($numero, 'tchin_demande_paiement', [$l->user?->business_name ?: 'Un marchand Tchin', $montant, $l->title ?: 'votre achat'], [$l->token]);
    }
}
