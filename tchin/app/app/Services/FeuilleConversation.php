<?php

namespace App\Services;

use App\Http\Controllers\PaymentLinkController;
use App\Models\PaiementCrypto;
use App\Models\PaymentLink;
use App\Support\Pays;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * La feuille de paiement DESSINÉE DANS la conversation (20 oct. 2026). Claude (et d'autres hôtes MCP Apps)
 * interdisent d'y afficher une page externe : la vue Tchin construit donc elle-même la feuille et appelle ces
 * outils réservés à la vue (visibilité « app », invisibles pour l'IA) : la configuration, lancer un Mobile Money,
 * suivre, payer en crypto. Ils réutilisent exactement les services de la page /pay (Checkout, PaiementsCrypto,
 * frais, réduction du jour).
 *
 * Jamais de secret dans la conversation : le code Mobile Money se tape sur le téléphone, le Tchin PIN et les
 * réseaux à code à usage unique (Orange Money) se finissent sur tchin.tech.
 */
class FeuilleConversation
{
    private const DRAPEAUX = ['TG' => '🇹🇬', 'BJ' => '🇧🇯', 'BF' => '🇧🇫', 'CI' => '🇨🇮', 'SN' => '🇸🇳', 'ML' => '🇲🇱', 'CM' => '🇨🇲'];

    /** Ce que la feuille affiche : marchand, montant, et pour chaque pays les réseaux et le total à payer. */
    public static function config(string $token): array
    {
        $l = self::lien($token);
        $fiche = PaiementsConversation::etat($token);
        $montant = $l->is_fixed ? (int) $l->amount : null;
        $momo = in_array((string) $l->payment_methods, ['', 'momo', 'both'], true) && $l->kind !== 'formulaire';

        $pays = [];
        if ($momo) {
            $actifs = $l->api_app_id ? collect(config('operators.countries')) : Pays::actifs();
            $permis = $l->api_app_id && $l->apiApp ? $l->apiApp->paysPermis() : null;
            foreach ($actifs as $c) {
                if ($permis !== null && ! in_array($c['code'], $permis, true)) {
                    continue;
                }
                $reseaux = [];
                foreach (config('operators.methods.'.$c['code'], []) as $m) {
                    if (! OperatorStatus::available($m['code'], (bool) $m['active'])) {
                        continue;
                    }
                    if ($l->kind === 'abonnement' && ($m['flow'] ?? 'push') !== 'push') {
                        continue;
                    }
                    $reseaux[] = ['code' => $m['code'], 'nom' => $m['name'], 'flux' => $m['flow'] ?? 'push',
                        'image' => self::integree('mcp/reseaux/'.pathinfo((string) ($m['img'] ?? ''), PATHINFO_FILENAME).'.png')];
                }
                if (! $reseaux) {
                    continue;
                }
                $plan = \App\Support\NumerosMobile::PLAN[$c['code']] ?? null;
                $pays[] = [
                    'code' => $c['code'], 'nom' => $c['name'], 'indicatif' => '+'.ltrim((string) $c['dial'], '+'),
                    // Pour reconnaître le réseau au numéro, comme la page de paiement.
                    'longueur' => (int) ($plan['longueur'] ?? 0),
                    'prefixes' => $plan ? collect($plan['operateurs'])->map(fn ($o) => $o['prefixes'])->all() : new \stdClass,
                    'drapeau' => self::DRAPEAUX[$c['code']] ?? '', 'image' => self::drapeau((string) ($c['flag'] ?? '')), 'reseaux' => $reseaux,
                    'total' => $montant !== null ? self::totalMomo($l, $montant, $c['code']) : null,
                ];
            }
        }

        $cryptos = [];
        if ($l->kind !== 'formulaire' && PaiementsCrypto::accepte($l)) {
            foreach (PaiementsCrypto::ouvertes() as $d) {
                $cryptos[] = ['code' => $d, 'nom' => DepotsCrypto::DEVISES[$d]['nom'] ?? $d, 'image' => self::integree('mcp/cryptos/'.strtolower($d).'.svg'),
                    'reseau' => ['USDT' => 'TRON (TRC-20)', 'TRX' => 'TRON', 'BNB' => 'BNB Smart Chain', 'SOL' => 'Solana', 'GRAM' => 'TON'][$d] ?? $d];
            }
        }

        return [
            'token'    => $l->token,
            'url'      => $l->url(),
            'titre'    => $fiche['titre'],
            'marchand' => ['nom' => $fiche['marchand']['nom'], 'image' => self::imageEnLigne($l)],
            'montant'  => $montant,
            'test'     => $l->isSandbox(),
            'statut'   => $fiche['statut'],
            'formulaire' => $l->kind === 'formulaire',
            'pays'     => $pays,
            'cryptos'  => $cryptos,
            'tchin'    => PaiementsTchin::accepte($l),
            // La réduction du jour (-0,25 %) : le moyen tiré pour ce lien, comme le badge de la page de paiement.
            'promo'    => Promo::pourPage($l),
            'chatgpt'  => $fiche['chatgpt'] ?? 'feuille',
        ];
    }

    /** Lancer un paiement Mobile Money : le client valide ensuite avec son code secret, sur son téléphone. */
    public static function mobileMoney(string $token, string $pays, string $reseau, string $numero, ?string $email, ?int $montantLibre): array
    {
        $l = self::lien($token);
        if ($l->kind === 'formulaire') {
            throw new \DomainException('Ce paiement a un formulaire à remplir : finissez sur tchin.tech.');
        }
        if ($l->isSandbox()) {
            throw new \DomainException('Ce lien est en mode test : le Mobile Money de test se fait sur tchin.tech. En crypto, vous pouvez simuler le paiement ici.');
        }
        $pays = strtoupper($pays);
        $cfg = collect(self::config($token)['pays'])->firstWhere('code', $pays);
        $m = $cfg ? collect($cfg['reseaux'])->firstWhere('code', $reseau) : null;
        if (! $m) {
            throw new \DomainException('Choisissez un pays et un réseau proposés.');
        }
        if ($m['flux'] === 'otp') {
            throw new \DomainException($m['nom'].' demande un code à usage unique : pour le garder hors de la conversation, finissez ce paiement sur tchin.tech.');
        }
        $chiffres = preg_replace('/\D/', '', $numero);
        if (strlen($chiffres) < 8 || strlen($chiffres) > 15) {
            throw new \DomainException('Ce numéro de téléphone n’est pas valable.');
        }
        $email = $email !== null && filter_var(trim($email), FILTER_VALIDATE_EMAIL) ? trim($email) : null;
        if (! $l->is_fixed && ($montantLibre === null || $montantLibre < 100 || $montantLibre > 100_000_000)) {
            throw new \DomainException('Indiquez le montant à payer.');
        }

        $data = ['country' => $pays, 'method' => $reseau, 'phone' => $chiffres, 'amount' => $l->is_fixed ? null : $montantLibre];
        $remise = PaymentLinkController::remiseMomo($l, $data);
        $r = app(Checkout::class)->charge($l, $data + [
            'otp' => null, 'password' => null, 'name' => null, 'email' => $email, 'remise' => $remise,
            'return_url' => url('/pay/'.$l->token.'?status=success'),
            'cancel_url' => url('/pay/'.$l->token.'?status=cancel'),
        ]);
        if ($remise > 0 && ! empty($r['invoice_token'])) {
            Promo::noter($l->id, (string) $r['invoice_token'], (int) $remise, $email, false);
        }
        Log::info('ia.feuille.momo', ['lien' => $l->id, 'pays' => $pays, 'reseau' => $reseau, 'ok' => $r['ok'] ?? false]);

        if (! ($r['ok'] ?? false)) {
            throw new \DomainException((string) ($r['message'] ?? 'Paiement refusé par l’opérateur.'));
        }

        return [
            'suivi'   => (string) ($r['invoice_token'] ?? ''),
            'statut'  => ($r['status'] ?? '') === 'completed' ? 'paye' : 'en_cours',
            'message' => (string) ($r['message'] ?? 'Validez avec votre code secret sur votre téléphone.'),
            // Wave et les autres réseaux « redirection » : la page de l'opérateur s'ouvre hors de la conversation.
            'ouvrir'  => ($r['action'] ?? null) === 'redirect' && ! empty($r['redirect_url']) && str_starts_with((string) $r['redirect_url'], 'https://') ? $r['redirect_url'] : null,
        ];
    }

    /** L'état d'un paiement Mobile Money lancé depuis la feuille. */
    public static function suivi(string $token, string $suivi): array
    {
        $l = self::lien($token);
        $tx = PaymentLinkController::transactionEnAttente($l, $suivi);
        $etat = $tx ? PaymentLinkController::etat($tx) : 'pending';

        return ['statut' => ['completed' => 'paye', 'failed' => 'echec'][$etat] ?? 'en_cours'];
    }

    /** Payer en crypto : l'adresse et le montant exact. */
    public static function crypto(string $token, string $devise, ?int $montantLibre): array
    {
        $l = self::lien($token);
        if ($l->kind === 'formulaire' || ! PaiementsCrypto::accepte($l) || ! in_array($devise, PaiementsCrypto::ouvertes(), true)) {
            throw new \DomainException('Cette crypto n’est pas proposée pour ce paiement.');
        }
        if (! $l->is_fixed && ($montantLibre === null || $montantLibre < 100)) {
            throw new \DomainException('Indiquez le montant à payer.');
        }
        $p = PaiementsCrypto::creer($l, $devise, $l->is_fixed ? null : $montantLibre);

        return self::crypte(PaiementsCrypto::etat($p));
    }

    public static function cryptoEtat(string $token, string $jeton, bool $simuler = false): array
    {
        $l = self::lien($token);
        $p = PaiementCrypto::where('payment_link_id', $l->id)->where('jeton', $jeton)->first();
        if (! $p) {
            throw new \DomainException('Paiement crypto introuvable.');
        }
        if ($simuler) {
            if (! $l->isSandbox()) {
                throw new \DomainException('La simulation n’existe qu’en mode test.');
            }
            $p = PaiementsCrypto::simuler($p);
        } else {
            $p = PaiementsCrypto::verifier($p);
        }

        return self::crypte(PaiementsCrypto::etat($p));
    }

    private static function crypte(array $e): array
    {
        return [
            'jeton' => $e['payment_id'], 'statut' => ['completed' => 'paye', 'pending' => 'en_cours'][$e['status']] ?? 'expire',
            'devise' => $e['currency'], 'reseau' => $e['network'], 'adresse' => $e['address'], 'memo' => $e['memo'],
            'montant' => $e['amount'], 'montant_xof' => $e['amount_xof'], 'expire' => $e['expires_at'], 'test' => $e['mode'] === 'test',
        ];
    }

    /** Le total Mobile Money d'un pays (frais à la charge du client compris, moins la réduction du jour). */
    private static function totalMomo(PaymentLink $l, int $montant, string $pays): int
    {
        $q = FeeSchedule::quotePayin($montant, $pays, $l->user_id, (bool) $l->fees_on_customer);
        $remise = Promo::pour(Promo::moyenDuLien($l), 'momo', (int) $q['charged'], (int) $q['fee'], $l->isSandbox());

        return max(0, (int) $q['charged'] - (int) $remise);
    }

    /** L'image du marchand, intégrée (data:) : la vue ne peut charger aucune image extérieure dans certains hôtes. */
    private static function imageEnLigne(PaymentLink $l): ?string
    {
        $chemin = $l->logo ?: ($l->api_app_id && $l->apiApp ? $l->apiApp->logo : null);
        if (! $chemin && $l->user && $l->user->avatar && ! str_starts_with((string) $l->user->avatar, 'defaut:')) {
            $chemin = $l->user->avatar;
        }
        if (! $chemin || ! Storage::disk('public')->exists($chemin) || Storage::disk('public')->size($chemin) > 120_000) {
            return null;
        }
        $mime = Storage::disk('public')->mimeType($chemin);
        if (! in_array($mime, ['image/png', 'image/jpeg', 'image/webp', 'image/gif'], true)) {
            return null;
        }

        return 'data:'.$mime.';base64,'.base64_encode(Storage::disk('public')->get($chemin));
    }

    /** Une petite image de resources/ (logo de réseau, de crypto), intégrée (data:). */
    private static function integree(string $chemin): ?string
    {
        $p = resource_path(str_replace('..', '', $chemin));
        if (! is_file($p) || filesize($p) > 20_000) {
            return null;
        }
        $mime = str_ends_with($p, '.svg') ? 'image/svg+xml' : 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($p));
    }

    /** Le drapeau du pays, intégré (data:), comme sur la page de paiement. */
    private static function drapeau(string $fichier): ?string
    {
        $p = resource_path('mcp/drapeaux/'.basename($fichier));
        if ($fichier === '' || ! is_file($p) || filesize($p) > 20_000) {
            return null;
        }

        return 'data:image/png;base64,'.base64_encode((string) file_get_contents($p));
    }

    private static function lien(string $token): PaymentLink
    {
        $t = PaiementsConversation::tokenDe($token);
        $l = $t ? PaymentLink::with(['user', 'apiApp'])->where('token', $t)->first() : null;
        if (! $l || ! $l->active || ! $l->user || $l->user->blocked || $l->user->closed_at) {
            throw new \DomainException('Ce paiement n’existe pas ou n’est plus actif.');
        }

        return $l;
    }
}
