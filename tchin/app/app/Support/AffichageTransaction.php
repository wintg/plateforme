<?php

namespace App\Support;

use App\Models\Transaction;
use Illuminate\Support\Str;

/**
 * Comment une transaction se montre (page Transactions, 17 oct. 2026) : la même logique que la
 * liste de l'accueil (pages/dashboard) - l'image (logo de l'opérateur, photo de l'autre compte,
 * drapeaux d'un déplacement, logo Tchin), la pastille (le lien, l'application, Tchin, la crypto),
 * le titre, le sens (+ / −), le statut, le détail des frais.
 */
class AffichageTransaction
{
    public const ENTREES = ['payment', 'payin', 'deposit', 'transfer_in', 'referral_transfer', 'savings_out'];
    public const SORTIES = ['payout', 'transfer_out', 'referral_payout', 'savings_in'];

    public const STATUTS = [
        'completed' => ['Réussi', 'text-green-700'],
        'pending'   => ['En attente', 'text-amber-600'],
        'failed'    => ['Échoué', 'text-red-600'],
        'cancelled' => ['Annulé', 'text-ink/40'],
    ];

    private static ?array $logos = null;

    private static ?array $drapeaux = null;

    private static ?array $noms = null;

    public static function pour(Transaction $tx): array
    {
        self::$logos ??= collect(config('operators.methods'))->flatten(1)->pluck('img', 'code')->all();
        self::$drapeaux ??= collect(config('operators.countries'))->mapWithKeys(fn ($c) => [$c['code'] => asset('images/country/'.$c['flag'])])->all();
        self::$noms ??= collect(config('operators.countries'))->pluck('name', 'code')->all();

        $type = $tx->type ?: 'payment';
        $entree = in_array($type, self::ENTREES, true);
        [$lbl, $cls] = self::STATUTS[$tx->status] ?? ['-', 'text-ink/40'];
        $tchin = asset('images/marque/tchin_qr_rond.svg');
        $initiale = fn ($t) => Str::upper(Str::substr((string) $t ?: '?', 0, 1));
        $logoOp = isset(self::$logos[$tx->method]) ? asset('images/operators/'.self::$logos[$tx->method]) : null;
        $crypto = [
            'crypto-tron' => 'images/moyens/tron-seul.svg', 'crypto-usdt' => 'images/cryptos/usdt.svg', 'crypto-bnb' => 'images/cryptos/bnb.svg',
            'crypto-sol' => 'images/cryptos/sol.svg', 'crypto-ton' => 'images/cryptos/gram.svg',
        ];

        $a = ['image' => $logoOp, 'initiale' => null, 'pastille' => $tchin, 'pInitiale' => null, 'paire' => null];
        $titre = match ($type) {
            'deposit' => 'Dépôt', 'payout' => 'Retrait', 'adjustment' => 'Ajustement Tchin', 'transfer' => 'Déplacement',
            'transfer_out' => 'Envoi', 'transfer_in' => 'Reçu', 'referral_transfer' => 'Gains de parrainage', 'referral_payout' => 'Retrait de gains',
            'savings_in' => 'Vers l’épargne', 'savings_out' => 'Depuis l’épargne', default => 'Paiement',
        };
        $libNet = $entree ? 'Crédité sur votre solde' : 'Reçu par le destinataire';

        if ($tx->paymentLink) {
            $titre = $tx->paymentLink->title;
            $a['pastille'] = $tx->paymentLink->logoUrl();
            $a['pInitiale'] = $a['pastille'] ? null : $initiale($tx->paymentLink->title);
        } elseif ($tx->apiApp) {
            $titre = $type === 'payout' ? 'Retrait' : $tx->apiApp->name;
            $a['pastille'] = $tx->apiApp->logoUrl();
            $a['pInitiale'] = $a['pastille'] ? null : $initiale($tx->apiApp->name);
        }

        if ($tx->method === 'kyc-api') {
            $a = ['image' => $tchin, 'initiale' => null, 'pastille' => $tx->apiApp?->logoUrl(), 'pInitiale' => $tx->apiApp && ! $tx->apiApp->logoUrl() ? $initiale($tx->apiApp->name) : null, 'paire' => null];
            $titre = $tx->method_name ?: 'Vérification d’identité';
        } elseif ($tx->method === 'cashback') {
            $a = ['image' => $tchin, 'initiale' => null, 'pastille' => null, 'pInitiale' => null, 'paire' => null];
            $titre = 'Cashback Tchin';
            $libNet = 'Crédité sur votre solde '.(self::$noms[$tx->country] ?? $tx->country);
        } elseif ($type === 'transfer') {
            $vers = Str::upper(Str::after((string) $tx->method, 'transfer-'));
            $a = ['image' => self::$drapeaux[$tx->country] ?? null, 'initiale' => $tx->country, 'pastille' => null, 'pInitiale' => null, 'paire' => self::$drapeaux[$vers] ?? null];
            $titre = (self::$noms[$tx->country] ?? $tx->country).' → '.(self::$noms[$vers] ?? $vers);
            $libNet = 'Arrivé à destination';
        } elseif (in_array($type, ['transfer_in', 'transfer_out'], true)) {
            $autre = $tx->customer_email ? \App\Models\User::where('email', $tx->customer_email)->first() : null;
            $a['image'] = $autre?->avatarUrl();
            $a['initiale'] = $a['image'] ? null : $initiale($tx->customer_name ?: $tx->customer_email);
            $a['pastille'] = $tchin;
            $titre = $tx->method_name ?: $titre;
        } elseif (isset($crypto[$tx->method])) {
            $a = ['image' => $tchin, 'initiale' => null, 'pastille' => asset($crypto[$tx->method]), 'pInitiale' => null, 'paire' => null];
            $titre = $type === 'payout' ? 'Retrait' : 'Dépôt';
        } elseif (! $a['image']) {
            $a = ['image' => $tchin, 'initiale' => null, 'pastille' => null, 'pInitiale' => null, 'paire' => null];
        }

        // Une commande Shopify (4 nov. 2026) : son titre, le logo Shopify en pastille, « Shopify » dans le détail.
        if ($tx->paymentLink?->kind === 'shopify') {
            $titre = $tx->paymentLink->title;
            $a['pastille'] = asset('images/integrations/shopify.jpg');
            $a['pInitiale'] = null;
            $a['canal'] = 'Shopify';
        }

        $moment = $tx->created_at->fuseau()->locale('fr');
        $detail = array_filter([
            'Canal'      => $a['canal'] ?? null,
            'Moyen'      => $tx->method_name,
            'Pays'       => self::$noms[$tx->country] ?? $tx->country,
            'Client'     => $tx->customer_name,
            'Téléphone'  => $tx->customer_phone,
            'E-mail'     => $tx->customer_email,
            'Crypto'     => $tx->crypto_montant ? rtrim(rtrim(number_format((float) $tx->crypto_montant, 6, ',', ' '), '0'), ',').' '.$tx->crypto_devise : null,
            'Référence'  => $tx->provider_token ? Str::limit($tx->provider_token, 28) : null,
        ], fn ($v) => $v !== null && $v !== '' && $v !== '—');

        return $a + [
            'id'       => $tx->id,
            'tchin'    => $tchin,
            'deplacement' => $type === 'transfer',
            'titre'    => $titre,
            'test'     => $tx->env === 'sandbox',
            'heure'    => $moment->format('H:i'),
            'quand'    => $moment->translatedFormat('j F Y').' à '.$moment->format('H:i'),
            'signe'    => $type === 'transfer' ? '' : ($entree ? '+' : '−'),
            'entree'   => $entree,
            'rate'     => in_array($tx->status, ['failed', 'cancelled'], true),
            'lbl'      => $lbl,
            'cls'      => $cls,
            'montant'  => (int) $tx->amount,
            'frais'    => (int) $tx->fee,
            'net'      => (int) $tx->net,
            'libNet'   => $libNet,
            'detail'   => $detail,
        ];
    }
}
