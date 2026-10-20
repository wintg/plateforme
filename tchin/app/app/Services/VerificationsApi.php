<?php

namespace App\Services;

use App\Models\ApiApp;
use App\Models\CountryBalance;
use App\Models\KycApiVerification;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Kyc;
use App\Support\Sceau;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * La vérification d'identité vendue par l'API (17 oct. 2026).
 *
 * Le marchand crée une vérification (POST /api/v1/kyc/verifications) avec ses clés
 * Tchin ; son site l'ouvre avec notre script (js/tchin-kyc.js) : sur téléphone, une
 * bottom sheet qui contient le même formulaire par étapes que le KYC Tchin ; sur
 * ordinateur, notre code QR, qui ouvre ce formulaire sur le téléphone. Le design est
 * le nôtre (une iframe) : le marchand ne peut pas le changer.
 *
 * Le dossier passe par le même moteur que le KYC Tchin (scripts/kyc/verifier.py,
 * lancé par `kyc:verifier`) ; le verdict part au callback_url de la requête, signé
 * comme les autres webhooks. Chaque dossier envoyé coûte self::prix() FCFA, pris sur
 * le solde du marchand à l'envoi (en test : rien n'est pris, le verdict est simulé).
 */
class VerificationsApi
{
    /** Une vérification ouverte mais jamais envoyée expire au bout de 24 heures. */
    public const DUREE_HEURES = 24;

    /** Les photos des clients du marchand sont effacées 30 jours après le verdict. */
    public const JOURS_PHOTOS = 30;

    /** Le prix d'une vérification, en FCFA (réglable : setting kyc_api_prix). */
    public static function prix(): int
    {
        return max(0, (int) Setting::get('kyc_api_prix', 150));
    }

    public static function creer(ApiApp $app, array $d): KycApiVerification
    {
        do {
            $jeton = 'kyc_'.Str::random(28);
        } while (KycApiVerification::where('jeton', $jeton)->exists());

        return KycApiVerification::create([
            'jeton'        => $jeton,
            'api_app_id'   => $app->id,
            'user_id'      => $app->user_id,
            'env'          => ($d['env'] ?? 'live') === 'test' ? 'test' : 'live',
            'reference'    => $d['reference'] ?? null,
            // Les applications d'avant le 17 oct. 2026 gardent leur webhook en repli.
            'callback_url' => $d['callback_url'] ?? $app->webhook_url,
            'statut'       => 'cree',
            'expire_le'    => now()->addHours(self::DUREE_HEURES),
        ]);
    }

    /** Le solde du marchand couvre-t-il une vérification (dans un de ses pays) ? */
    public static function soldeSuffisant(int $userId): bool
    {
        $prix = self::prix();

        return $prix === 0 || CountryBalance::where('user_id', $userId)->where('balance', '>=', $prix)->exists();
    }

    /**
     * Le prix, pris sur le solde du marchand quand son client envoie le dossier : le
     * solde de son pays s'il suffit, sinon le plus garni. Une ligne scellée au relevé,
     * sans mail ni notification (une par vérification, ce serait du bruit).
     */
    public static function facturer(KycApiVerification $v): void
    {
        $prix = self::prix();
        if ($v->env !== 'live' || $prix === 0 || $v->transaction_id) {
            return;
        }
        DB::transaction(function () use ($v, $prix) {
            $u = User::whereKey($v->user_id)->lockForUpdate()->first();
            $solde = CountryBalance::where('user_id', $v->user_id)->where('balance', '>=', $prix)
                ->orderByRaw('country = ? desc', [(string) $u?->country])->orderByDesc('balance')
                ->lockForUpdate()->first();
            if (! $u || ! $solde) {
                throw new \DomainException('solde');
            }
            $pris = CountryBalance::whereKey($solde->id)->where('balance', '>=', $prix)->decrement('balance', $prix);
            if (! $pris) {
                throw new \DomainException('solde');
            }
            User::whereKey($u->id)->decrement('balance', $prix);

            $tx = Transaction::withoutEvents(fn () => Transaction::create([
                'user_id'        => $u->id,
                'api_app_id'     => $v->api_app_id,
                'type'           => 'transfer_out',
                'country'        => $solde->country,
                'method'         => 'kyc-api',
                'method_name'    => 'Vérification d’identité'.($v->reference ? ' · '.Str::limit($v->reference, 40, '') : ''),
                'amount'         => $prix,
                'fee'            => $prix,
                'net'            => 0,
                'status'         => 'completed',
                'env'            => 'live',
                'provider_token' => $v->jeton,
                'credited'       => true,
                'source'         => 'kyc',
            ]));
            Sceau::sceller($tx->id);

            $v->forceFill(['frais' => $prix, 'transaction_id' => $tx->id])->save();
        });
    }

    /** Le moteur a parlé (ou n'a pas pu) : le verdict, rangé puis envoyé au marchand. */
    public static function analyser(KycApiVerification $v): void
    {
        $rapport = VerificationAuto::analyser($v, true, $erreur);
        if ($rapport === null) {
            Log::warning('KYC API #'.$v->id.' : analyse impossible — '.$erreur);
            self::conclure($v, 'a_revoir', null, 'analyse automatique impossible', ['erreur' => $erreur]);

            return;
        }
        $statut = ['approuver' => 'approuve', 'refuser' => 'refuse'][$rapport['decision']] ?? 'a_revoir';
        self::conclure($v, $statut, (int) ($rapport['score'] ?? 0), $statut === 'approuve' ? null : ($rapport['motif'] ?? null), $rapport);
    }

    /** En test : pas de moteur, un verdict simulé tout de suite. Un nom qui contient « REFUS » est refusé. */
    public static function simuler(KycApiVerification $v): void
    {
        $refus = str_contains(Str::upper(Str::ascii($v->nom.' '.$v->prenom)), 'REFUS');
        self::conclure($v, $refus ? 'refuse' : 'approuve', $refus ? 12 : 96,
            $refus ? 'simulation : refus demandé (le nom contient « REFUS »)' : null, ['simulation' => true]);
    }

    public static function conclure(KycApiVerification $v, string $statut, ?int $score, ?string $motif, array $rapport): void
    {
        $v->forceFill([
            'statut'       => $statut,
            'score'        => $score,
            'motif'        => $motif ? Str::limit($motif, 495, '') : null,
            'auto_rapport' => $rapport,
            'termine_le'   => now(),
        ])->save();
        self::notifier($v);
    }

    /** Le verdict au marchand : au callback_url de la requête, signé avec sa clé secrète. */
    public static function notifier(KycApiVerification $v): void
    {
        if (! $v->callback_url) {
            return;
        }
        try {
            // token, amount et net : les champs que couvre la signature des webhooks (Payments::signaturePayload).
            Payments::notify($v->callback_url, ['kind' => 'kyc', 'event' => 'kyc.'.$v->statutApi(), 'token' => $v->jeton,
                'amount' => (int) $v->frais, 'net' => 0] + self::resultat($v), (string) optional($v->apiApp)->secret_key);
        } catch (\Throwable $e) {
            Log::warning('KYC API #'.$v->id.' : rappel non envoyé — '.$e->getMessage());
        }
    }

    /** Ce que l'API rend (et ce que le callback envoie). */
    public static function resultat(KycApiVerification $v): array
    {
        $controles = collect($v->auto_rapport['controles'] ?? [])
            ->map(fn ($c) => ['check' => $c['cle'], 'label' => $c['libelle'], 'result' => $c['etat']])->values()->all();

        return [
            'id'          => $v->jeton,
            'reference'   => $v->reference,
            'status'      => $v->statutApi(),
            'mode'        => $v->env === 'live' ? 'live' : 'test',
            'url'         => route('kyc.api.page', $v->jeton),
            'score'       => $v->score,
            'reason'      => $v->motif,
            'person'      => $v->nom ? [
                'last_name'  => $v->nom,
                'first_name' => $v->prenom,
                'birth_date' => $v->date_naissance?->toDateString(),
            ] : null,
            'document'    => $v->doc_type ? [
                'type'        => $v->doc_type,
                'number'      => $v->doc_numero,
                'expiry_date' => $v->doc_expiration?->toDateString(),
            ] : null,
            'liveness'    => $v->vivacite && $v->vivacite !== 'non',
            'checks'      => $controles,
            'fee'         => (int) $v->frais,
            'currency'    => 'XOF',
            'created_at'  => $v->created_at?->toIso8601String(),
            'submitted_at' => $v->soumis_le?->toIso8601String(),
            'completed_at' => $v->termine_le?->toIso8601String(),
            'expires_at'  => in_array($v->statut, ['cree', 'ouvert'], true) ? $v->expire_le?->toIso8601String() : null,
        ];
    }

    /** L'entretien, à chaque passage de `kyc:verifier` : les vérifications oubliées expirent, les vieilles photos partent. */
    public static function entretenir(): void
    {
        KycApiVerification::whereIn('statut', ['cree', 'ouvert'])->where('expire_le', '<', now())->limit(200)->get()
            ->each(function (KycApiVerification $v) {
                $v->forceFill(['statut' => 'expire', 'termine_le' => now()])->save();
                self::notifier($v);
            });

        KycApiVerification::whereNull('photos_effacees_le')->whereNotNull('termine_le')
            ->where('termine_le', '<', now()->subDays(self::JOURS_PHOTOS))->limit(100)->get()
            ->each(function (KycApiVerification $v) {
                Storage::disk('local')->deleteDirectory('kyc-api/'.$v->id);
                $v->forceFill(['doc_recto' => null, 'doc_verso' => null, 'selfie' => null, 'photos_effacees_le' => now()])->save();
            });
    }
}
