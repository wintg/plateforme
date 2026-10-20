<?php

namespace App\Http\Controllers;

use App\Models\DepotCrypto;
use App\Models\Setting;
use App\Services\DepotsCrypto;
use App\Support\Tron;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Les dépôts en crypto sur l'adresse TRON du client — TRX, et l'USDT (TRC-20)
 * depuis le 29 sept. 2026 —, côté marchand : créer le dépôt (et son adresse),
 * suivre son état ; et la page publique ouverte dans le portefeuille pour payer.
 */
class DepotCryptoController extends Controller
{
    /** Le marchand dit combien de TRX il veut sur son solde : on crée l'adresse. */
    public function store(Request $request)
    {
        $u = $request->user();
        if (($u->kyc_status ?? 'none') !== 'approved') {
            return response()->json(['ok' => false, 'message' => 'Vérifiez votre identité pour déposer.'], 403);
        }
        $devise = DepotsCrypto::devise($request->input('devise', 'TRX'));
        // BNB et SOL (29 sept. 2026) : ouverts dès que le portefeuille principal du réseau est réglé.
        $chaine = isset(\App\Services\DepotsChaines::DEVISES[$devise]);
        $ton = $devise === 'GRAM';
        // Et la ligne de la crypto allumée dans les moyens de paiement (29 sept. 2026).
        $ouvert = $ton ? \App\Services\DepotsTon::ouvert()
            : ($chaine ? \App\Services\DepotsChaines::ouvert($devise) : (DepotsCrypto::portefeuille() && DepotsCrypto::ouvert($devise)));
        if (! Setting::get('type_actif:crypto') || ! $ouvert) {
            return response()->json(['ok' => false, 'message' => 'Le dépôt en crypto est fermé pour le moment.'], 503);
        }
        $min = DepotsCrypto::minimum($devise);
        // Réponse JSON avec le message (la fenêtre l'affiche) : hors « api/* », une
        // erreur de validation redirigeait, et le client ne voyait qu'« erreur ».
        $v = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'montant' => 'required|numeric|min:'.$min.'|max:'.DepotsCrypto::MAXIMUM,
            'devise'  => 'nullable|string|in:TRX,USDT,BNB,SOL,GRAM,TON,trx,usdt,bnb,sol,gram,ton',
        ], [
            'montant.min' => 'Le minimum est de '.rtrim(rtrim(number_format($min, 6, ',', ' '), '0'), ',').' '.$devise.'.',
            'montant.max' => 'Le maximum est de '.number_format(DepotsCrypto::MAXIMUM, 0, ',', ' ').' '.$devise.' par dépôt.',
        ]);
        if ($v->fails()) {
            return response()->json(['ok' => false, 'message' => $v->errors()->first()], 422);
        }
        $data = $v->validated();

        // Pas plus de 5 adresses en attente à la fois par marchand.
        $enCours = DepotCrypto::where('user_id', $u->id)->where('statut', 'attente')->where('expire_at', '>', now())->count();
        if ($enCours >= 5) {
            return response()->json(['ok' => false, 'message' => 'Vous avez déjà plusieurs dépôts en attente. Terminez-en un d’abord.'], 429);
        }

        $d = $ton ? \App\Services\DepotsTon::creer($u, (float) $data['montant'])
            : ($chaine ? \App\Services\DepotsChaines::creer($u, (float) $data['montant'], $devise)
            : DepotsCrypto::creer($u, (float) $data['montant'], $devise));

        return response()->json(['ok' => true] + $this->resume($d));
    }

    /** Le cours du moment (la fenêtre le redemande toutes les 30 secondes). */
    public function taux()
    {
        return response()->json([
            'xofParTrx'  => \App\Services\Taux::xofParTrx(),
            'xofParUsdt' => \App\Services\CryptoRate::xofPerUsdt(),
            'cryptos'    => \App\Services\Taux::xofParCryptos(),
            'taux'       => \App\Services\Taux::depuisXof()['taux'],
        ]);
    }

    /** Où en est ce dépôt ? (la fenêtre le demande toutes les 5 secondes) */
    public function etat(Request $request, DepotCrypto $depot)
    {
        abort_unless($depot->user_id === $request->user()->id, 404);
        $statut = self::verifier($depot);
        $depot->refresh();

        $p = DepotsCrypto::DEVISES[DepotsCrypto::devise($depot->devise)];
        $cashback = null;
        if ($statut === 'recu' && $depot->txid) {
            $cashback = \App\Services\Cashbacks::deTransaction(\App\Models\Transaction::where('provider_token', $p['prefixe'].$depot->txid)->value('id'));
        }

        return response()->json([
            'statut'   => $statut,
            'devise'   => DepotsCrypto::devise($depot->devise),
            'credite'  => (float) $depot->credite,
            'solde'    => (float) $request->user()->fresh()->{$p['colonne']},
            // Le cashback de ce dépôt (Tchin), une fois reçu.
            'cashback' => $cashback,
        ]);
    }

    /**
     * WalletConnect, 1 : le portefeuille du client est connecté ; on prépare le
     * virement (de son adresse vers celle du dépôt, le montant exact) qu'il signera.
     */
    public function preparer(Request $request, DepotCrypto $depot)
    {
        abort_unless($depot->user_id === $request->user()->id, 404);
        abort_unless(in_array($depot->devise, ['TRX', 'USDT'], true), 404); // WalletConnect : TRON seulement
        $de = (string) $request->validate(['de' => 'required|string|max:64'])['de'];
        if ($depot->statut !== 'attente') {
            return response()->json(['ok' => false, 'message' => 'Ce dépôt est terminé.'], 422);
        }
        if (! Tron::adresseValide($de)) {
            return response()->json(['ok' => false, 'message' => 'Ce portefeuille n’a pas donné d’adresse TRON.'], 422);
        }
        $tx = $depot->devise === 'USDT'
            ? Tron::preparerVirementJeton($de, $depot->adresse, (int) round((float) $depot->total * Tron::USDT_UNITE), Tron::USDT, false)
            : Tron::preparerVirement($de, $depot->adresse, (int) round((float) $depot->total * Tron::SUN), false);
        if (! $tx) {
            return response()->json(['ok' => false, 'message' => $depot->devise === 'USDT'
                ? 'Votre portefeuille n’a pas assez d’USDT (ou de TRX pour les frais du réseau) pour ce dépôt.'
                : 'Votre portefeuille n’a pas assez de TRX pour ce dépôt.'], 422);
        }

        // 10 minutes pour la valider dans le portefeuille (60 s par défaut).
        return response()->json(['ok' => true, 'tx' => Tron::prolonger($tx, 600)]);
    }

    /**
     * WalletConnect, 2 : la transaction revient signée ; on la diffuse, seulement
     * si c'est bien un virement du bon montant vers l'adresse de CE dépôt.
     */
    public function diffuser(Request $request, DepotCrypto $depot)
    {
        abort_unless($depot->user_id === $request->user()->id, 404);
        abort_unless(in_array($depot->devise, ['TRX', 'USDT'], true), 404);
        $tx = (array) $request->validate(['tx' => 'required|array'])['tx'];
        $c = $tx['raw_data']['contract'][0] ?? [];
        $v = $c['parameter']['value'] ?? [];
        $vers = strtolower((string) ($v['to_address'] ?? ''));
        $depotHex = strtolower((string) Tron::adresseEnHex($depot->adresse));
        if ($depot->devise === 'USDT') {
            // L'appel transfer(adresse du dépôt, montant exact) du contrat USDT officiel, rien d'autre.
            $contrat = strtolower((string) ($v['contract_address'] ?? ''));
            $attendu = 'a9059cbb'.Tron::parametresTransfert($depotHex, (int) round((float) $depot->total * Tron::USDT_UNITE));
            $bonContrat = ($c['type'] ?? '') === 'TriggerSmartContract'
                && in_array($contrat, [strtolower((string) Tron::adresseEnHex(Tron::USDT)), strtolower(Tron::USDT)], true)
                && strtolower((string) ($v['data'] ?? '')) === $attendu
                && (int) ($v['call_value'] ?? 0) === 0;
        } else {
            $bonContrat = ($c['type'] ?? '') === 'TransferContract'
                && in_array($vers, [$depotHex, strtolower($depot->adresse)], true)
                && (int) ($v['amount'] ?? 0) === (int) round((float) $depot->total * Tron::SUN);
        }
        $bon = $bonContrat
            && is_string($tx['raw_data_hex'] ?? null) && ctype_xdigit($tx['raw_data_hex'])
            && hash('sha256', (string) hex2bin($tx['raw_data_hex'])) === ($tx['txID'] ?? null)
            && ! empty($tx['signature']);
        if (! $bon) {
            return response()->json(['ok' => false, 'message' => 'Transaction refusée : elle ne correspond pas à ce dépôt.'], 422);
        }
        [$ok, $code, $message] = Tron::diffuserSignee([
            'txID'         => $tx['txID'],
            'raw_data'     => $tx['raw_data'],
            'raw_data_hex' => $tx['raw_data_hex'],
            'signature'    => array_values((array) $tx['signature']),
            'visible'      => (bool) ($tx['visible'] ?? false),
        ]);
        if (! $ok) {
            Log::info('Dépôt TRON '.$depot->jeton.' refusé par le réseau : '.$code.' '.$message);

            return response()->json(['ok' => false, 'message' => $code === 'CONTRACT_VALIDATE_ERROR'
                ? ($depot->devise === 'USDT' ? 'Votre portefeuille n’a pas assez d’USDT, ou de TRX pour les frais du réseau.' : 'Votre portefeuille n’a pas assez de TRX (montant et frais du réseau).')
                : 'Le réseau TRON a refusé le virement. Réessayez.'], 422);
        }

        return response()->json(['ok' => true, 'txid' => $tx['txID']]);
    }

    /**
     * La page ouverte DANS TronLink (son navigateur n'a pas la session Tchin) :
     * publique, par le jeton du dépôt, sans rien d'autre que l'adresse et le
     * montant. TronLink y signe le virement.
     */
    public function payer(DepotCrypto $depot)
    {
        abort_if($depot->statut === 'expire', 404);
        $devise = DepotsCrypto::devise($depot->devise);
        // BNB et SOL : leur page (le portefeuille EVM ou Solana de la page paie).
        if (isset(\App\Services\DepotsChaines::DEVISES[$devise])) {
            return view('pages.payer-chaine', [
                'depot'  => $depot,
                'devise' => $devise,
                'wei'    => $devise === 'BNB' ? \App\Support\Bsc::enWei((float) $depot->total) : null,
                'lamports' => $devise === 'SOL' ? \App\Support\Solana::enLamports((float) $depot->total) : null,
            ]);
        }

        return view('pages.payer-crypto', [
            'depot'  => $depot,
            'devise' => $devise,
            // En unités de la crypto : sun pour les TRX, 6 décimales pour l'USDT.
            'sun'    => (int) round((float) $depot->total * ($depot->devise === 'USDT' ? Tron::USDT_UNITE : Tron::SUN)),
            'contrat' => $depot->devise === 'USDT' ? Tron::USDT : null,
        ]);
    }

    /**
     * Le journal du paiement vu du téléphone (écran du dépôt, page ouverte dans
     * le portefeuille) : chaque étape, pour savoir où ça bloque quand un client
     * n'arrive pas à payer. Fichier à part : storage/logs/depots-crypto.log.
     */
    public function journal(Request $request, DepotCrypto $depot)
    {
        $propre = fn ($v, int $n) => mb_substr(trim((string) preg_replace('/\s+/u', ' ', (string) $v)), 0, $n);
        Log::build(['driver' => 'single', 'path' => storage_path('logs/depots-crypto.log')])->info(implode(' · ', [
            $depot->jeton,
            $propre($request->input('source'), 20),
            $propre($request->input('etape'), 40),
            $propre($request->input('detail'), 400),
            $propre($request->userAgent(), 200),
        ]));

        return response()->noContent();
    }

    /** L'état vu de la page ouverte dans le portefeuille (publique) : le statut seul. */
    public function etatPublic(DepotCrypto $depot)
    {
        return response()->json(['statut' => self::verifier($depot)]);
    }

    /**
     * Solana Pay, « transaction request » (29 sept. 2026) : le portefeuille (Solflare,
     * Phantom, OKX…) ouvre « solana:https://tchin.tech/solana-pay/{jeton} », demande
     * le nom et l'icône (GET), puis la transaction pour SON compte (POST {account}) :
     * un virement du montant exact vers l'adresse du dépôt, qu'il signe et envoie.
     * Public (le jeton suffit), ouvert aux autres origines (spécification Solana Pay).
     */
    public function solanaPay(Request $request, DepotCrypto $depot)
    {
        $entetes = ['Access-Control-Allow-Origin' => '*', 'Access-Control-Allow-Methods' => 'GET, POST, OPTIONS', 'Access-Control-Allow-Headers' => 'Content-Type'];
        if ($request->isMethod('options')) {
            return response()->noContent(204, $entetes);
        }
        abort_unless($depot->devise === 'SOL', 404);
        if ($request->isMethod('get')) {
            return response()->json(['label' => 'Tchin', 'icon' => asset('images/tchin.png')], 200, $entetes);
        }
        if ($depot->statut !== 'attente') {
            return response()->json(['message' => 'Ce dépôt est terminé.'], 422, $entetes);
        }
        $compte = (string) $request->input('account', '');
        if (! \App\Support\Solana::adresseValide($compte) || $compte === $depot->adresse) {
            return response()->json(['message' => 'Compte Solana invalide.'], 422, $entetes);
        }
        $bh = \App\Support\Solana::appel('getLatestBlockhash', [['commitment' => 'finalized']]);
        $hash = is_array($bh) ? ($bh['value']['blockhash'] ?? null) : null;
        if (! $hash) {
            return response()->json(['message' => 'Le réseau Solana ne répond pas.'], 503, $entetes);
        }
        $message = \App\Support\Solana::messageVirement(\App\Support\Solana::base58decode($compte), \App\Support\Solana::base58decode($depot->adresse),
            \App\Support\Solana::enLamports((float) $depot->total), \App\Support\Solana::base58decode($hash));
        // Une signature vide (64 zéros) : le portefeuille la remplit.
        $tx = \App\Support\Solana::compact(1).str_repeat("\0", 64).$message;

        return response()->json(['transaction' => base64_encode($tx), 'message' => 'Dépôt Tchin : '.rtrim(rtrim(number_format((float) $depot->total, 6, ',', ' '), '0'), ',').' SOL'], 200, $entetes);
    }

    /** La vérification à la demande, selon le réseau de la crypto. */
    private static function verifier(DepotCrypto $depot): string
    {
        if (DepotsCrypto::devise($depot->devise) === 'GRAM') {
            return \App\Services\DepotsTon::verifier($depot);
        }

        return isset(\App\Services\DepotsChaines::DEVISES[DepotsCrypto::devise($depot->devise)])
            ? \App\Services\DepotsChaines::verifier($depot)
            : DepotsCrypto::verifier($depot);
    }

    /**
     * Solana, dans Phantom (29 sept. 2026) : le message du virement (de l'adresse
     * du client vers celle du dépôt, le montant exact), que son portefeuille signe
     * et envoie (« signAndSendTransaction »). Public, par le jeton, comme la page.
     */
    public function messageSol(Request $request, DepotCrypto $depot)
    {
        abort_unless($depot->devise === 'SOL' && $depot->statut === 'attente', 404);
        $de = (string) $request->validate(['de' => 'required|string|max:64'])['de'];
        if (! \App\Support\Solana::adresseValide($de) || $de === $depot->adresse) {
            return response()->json(['ok' => false, 'message' => 'Adresse Solana invalide.'], 422);
        }
        $bh = \App\Support\Solana::appel('getLatestBlockhash', [['commitment' => 'finalized']]);
        $hash = is_array($bh) ? ($bh['value']['blockhash'] ?? null) : null;
        if (! $hash) {
            return response()->json(['ok' => false, 'message' => 'Le réseau Solana ne répond pas. Réessayez.'], 503);
        }
        $message = \App\Support\Solana::messageVirement(\App\Support\Solana::base58decode($de), \App\Support\Solana::base58decode($depot->adresse),
            \App\Support\Solana::enLamports((float) $depot->total), \App\Support\Solana::base58decode($hash));

        return response()->json(['ok' => true, 'message' => \App\Support\Solana::base58($message)]);
    }

    private function resume(DepotCrypto $d): array
    {
        return [
            'jeton'   => $d->jeton,
            'devise'  => DepotsCrypto::devise($d->devise),
            'adresse' => $d->adresse,
            'montant' => (float) $d->montant,
            'frais'   => (float) $d->frais,
            'total'   => (float) $d->total,
            'taux'    => (float) $d->taux_frais,
            'expire'  => $d->expire_at->toIso8601String(),
            'etat'    => route('crypto.depot.etat', $d),
            'payer'   => route('crypto.payer', $d),
            'preparer' => route('crypto.depot.preparer', $d),
            'diffuser' => route('crypto.depot.diffuser', $d),
            'journal'  => route('crypto.journal', $d),
            // 1,1 TRX pris par le réseau au premier virement de TRX vers l'adresse fixe (0 ensuite ; rien pour les autres).
            'deblocage' => $d->devise === 'TRX' ? DepotsCrypto::deblocage($d->user) : 0.0,
            // BNB, SOL : le montant exact en wei / lamports (liens EIP-681 et Solana Pay).
            'wei'      => $d->devise === 'BNB' ? \App\Support\Bsc::enWei((float) $d->total) : null,
            'lamports' => $d->devise === 'SOL' ? \App\Support\Solana::enLamports((float) $d->total) : null,
            'messageSol' => $d->devise === 'SOL' ? route('crypto.payer.sol', $d) : null,
            'solanaPay'  => $d->devise === 'SOL' ? route('solana.pay', $d) : null,
            // TON : le commentaire du client (obligatoire) et le lien ton://transfer, tout rempli.
            'memo'       => DepotsCrypto::devise($d->devise) === 'GRAM' ? \App\Services\DepotsTon::memo($d->user) : null,
            'lienTon'    => DepotsCrypto::devise($d->devise) === 'GRAM' ? \App\Services\DepotsTon::lien($d->adresse, (float) $d->total, \App\Services\DepotsTon::memo($d->user)) : null,
        ];
    }
}
