<?php

namespace App\Services;

use App\Models\PaymentLink;
use App\Models\Transaction;
use App\Models\User;
use App\Support\NomUtilisateur;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Payer dans une conversation avec une IA (20 oct. 2026) : ChatGPT, Claude et tout hôte de la norme MCP Apps.
 *
 * Le client demande à l'IA de payer (un lien Tchin, ou un Tchin ID et un montant). Le serveur MCP de Tchin
 * (McpController, https://tchin.tech/mcp) prépare le paiement et l'hôte affiche, DANS la conversation, la
 * feuille de paiement Tchin (la vraie page /pay/{token}, dans un cadre). Le client y choisit Mobile Money,
 * son compte Tchin ou la crypto et valide lui-même : sur son téléphone (code secret de l'opérateur), avec son
 * Tchin PIN, ou depuis son portefeuille. L'IA ne voit ni le numéro, ni le PIN : seulement l'état du paiement.
 *
 * Un paiement à un Tchin ID crée un lien « conversation » au nom du marchand (un montant fixe, les frais à la
 * charge du client comme pour ses liens) ; il n'apparaît pas dans sa page Liens, mais ses ventes oui.
 */
class PaiementsConversation
{
    public const MIN = 200;

    public const MAX = 1_000_000;

    /** Payer un lien de paiement Tchin (son adresse ou son code). */
    public static function lien(string $saisie): array
    {
        $token = self::tokenDe($saisie);
        $l = $token ? PaymentLink::with('user')->where('token', $token)->first() : null;
        if (! $l || ! $l->active || ! $l->user || $l->user->blocked || $l->user->closed_at) {
            throw new \DomainException('Ce lien de paiement Tchin n’existe pas ou n’est plus actif.');
        }

        return self::fiche($l);
    }

    /** Payer un Tchin ID : un montant fixe, un motif. */
    public static function tchinId(string $tchinId, int $montant, ?string $motif = null): array
    {
        $nom = NomUtilisateur::normaliser($tchinId);
        if (! preg_match('/^[a-z0-9._]{3,30}$/', $nom)) {
            throw new \DomainException('Ce n’est pas un Tchin ID (exemple : boutique@tchin).');
        }
        $u = User::where('username', $nom)->first();
        if (! $u || $u->closed_at || $u->blocked) {
            throw new \DomainException('Aucun compte Tchin avec ce Tchin ID.');
        }
        if (($u->kyc_status ?? 'none') !== 'approved') {
            throw new \DomainException('Ce compte Tchin n’est pas encore vérifié : il ne peut pas recevoir de paiement.');
        }
        if ($montant < self::MIN || $montant > self::MAX) {
            throw new \DomainException('Le montant doit être entre '.number_format(self::MIN, 0, ',', ' ').' F et '.number_format(self::MAX, 0, ',', ' ').' F.');
        }
        $motif = self::propre((string) $motif, 80);
        $titre = $motif !== '' ? $motif : 'Paiement à '.self::nom($u);

        // La même demande dans les 15 dernières minutes, pas encore payée : on la reprend (pas de doublons).
        $l = PaymentLink::where('user_id', $u->id)->where('kind', 'conversation')->where('amount', $montant)
            ->where('title', $titre)->where('active', true)->where('created_at', '>', now()->subMinutes(15))
            ->whereDoesntHave('transactions', fn ($q) => $q->where('status', 'completed'))
            ->latest()->first();
        // Pas plus de 300 demandes par jour vers un même compte (abus).
        if (! $l && PaymentLink::where('user_id', $u->id)->where('kind', 'conversation')->where('created_at', '>', now()->subDay())->count() >= 300) {
            throw new \DomainException('Ce compte reçoit trop de demandes de paiement pour le moment. Réessayez plus tard.');
        }
        if (! $l) {
            do {
                $token = Str::lower(Str::random(12));
            } while (PaymentLink::where('token', $token)->exists());
            $l = $u->paymentLinks()->create([
                'token'            => $token,
                'title'            => $titre,
                'description'      => 'Demandé depuis une conversation avec une IA.',
                'is_fixed'         => true,
                'amount'           => $montant,
                'fees_on_customer' => true,
                'payment_methods'  => 'both',
                'env'              => 'live',
                'kind'             => 'conversation',
                'referer'          => 'ia',
                'active'           => true,
            ]);
            Log::info('ia.paiement.cree', ['lien' => $l->id, 'marchand' => $u->id, 'montant' => $montant]);
        }
        $l->setRelation('user', $u);

        return self::fiche($l);
    }

    /** L'état d'un paiement préparé dans la conversation. */
    public static function etat(string $saisie): array
    {
        $token = self::tokenDe($saisie);
        $l = $token ? PaymentLink::with('user')->where('token', $token)->first() : null;
        if (! $l || ! $l->user || $l->user->closed_at) {
            throw new \DomainException('Paiement introuvable.');
        }

        return self::fiche($l);
    }

    /** Ce que l'IA et la feuille reçoivent : jamais de numéro, d'adresse e-mail ni de PIN. */
    private static function fiche(PaymentLink $l): array
    {
        // Un lien réutilisable (un produit, payé par beaucoup de clients) n'est jamais « payé » pour tout le monde :
        // seuls les paiements à usage unique (API, conversation, échéance d'abonnement) ont un état global.
        $unique = (bool) $l->api_app_id || in_array($l->kind, ['conversation', 'abonnement'], true);
        $tx = $unique ? Transaction::where('payment_link_id', $l->id)->whereIn('status', ['completed', 'pending'])
            ->orderByRaw("status = 'completed' desc")->latest('id')->first() : null;
        $statut = match ($tx?->status) {
            'completed' => 'paye',
            'pending'   => 'en_cours',
            default     => 'a_payer',
        };
        $moyens = [];
        if ($l->payment_methods !== 'crypto') {
            $moyens[] = 'Mobile Money (Togo, Bénin, Burkina Faso)';
        }
        if (in_array($l->payment_methods, ['both', 'crypto'], true)) {
            $moyens[] = 'crypto (USDT, TRX, BNB, SOL)';
        }
        if (PaiementsTchin::accepte($l)) {
            $moyens[] = 'compte Tchin';
        }

        // Créé par l'API d'un marchand : c'est son application (nom, image) que le client connaît.
        $app = $l->api_app_id ? \App\Models\ApiApp::find($l->api_app_id) : null;

        return [
            'token'    => $l->token,
            'url'      => $l->url(),
            'feuille'  => $l->url().'?embed=1&vue=feuille&source=ia',
            'marchand' => [
                'nom'      => self::propre($app?->name ?: self::nom($l->user), 60),
                'tchin_id' => $app ? null : $l->user->tchinId(),
                'image'    => $l->logoUrl() ?: ($app?->logoUrl() ?: $l->user->avatarUrl()),
                'verifie'  => ($l->user->kyc_status ?? 'none') === 'approved',
            ],
            'titre'    => self::propre((string) $l->title, 80),
            'montant'  => $l->is_fixed ? (int) $l->amount : null,
            'devise'   => 'XOF',
            'moyens'   => $moyens,
            'test'     => $l->isSandbox(),
            'statut'   => $statut,
            'reutilisable' => ! $unique,
            // Dans ChatGPT : « feuille » (dans la conversation) ou « lien » (bouton vers tchin.tech, exigé pour l'annuaire).
            'chatgpt'  => \App\Models\Setting::get('mcp_chatgpt', 'feuille') === 'lien' ? 'lien' : 'feuille',
            'paye_le'  => $statut === 'paye' ? $tx->updated_at?->toIso8601String() : null,
        ];
    }

    /** « https://tchin.tech/pay/abc123 », « tchin.tech/pay/abc123?x=1 » ou « abc123 ». */
    public static function tokenDe(string $saisie): ?string
    {
        $s = trim($saisie);
        if (preg_match('#/pay/([A-Za-z0-9]{6,40})#', $s, $m)) {
            return $m[1];
        }

        return preg_match('/^[A-Za-z0-9]{6,40}$/', $s) ? $s : null;
    }

    /** Un texte écrit par un marchand, sur une ligne et court : il part vers l'IA (pas de consignes cachées). */
    private static function propre(string $t, int $max): string
    {
        $t = (string) preg_replace('/[\x{0000}-\x{001F}\x{007F}\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}]+/u', ' ', strip_tags($t));

        return trim(Str::limit((string) preg_replace('/\s+/u', ' ', $t), $max, '…'));
    }

    private static function nom(User $u): string
    {
        return (string) ($u->business_name ?: $u->name ?: $u->tchinId());
    }
}
