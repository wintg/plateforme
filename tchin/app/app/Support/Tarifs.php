<?php

namespace App\Support;

use App\Models\PaymentMethod;
use App\Models\Setting;
use App\Services\Catalogue;
use App\Services\OperatorStatus;

/**
 * Les tarifs publiés : ceux des moyens de paiement, et ceux des transferts
 * internes.
 *
 * Ils sont saisis dans l'administration (« Moyens de paiement ») et affichés
 * sur la page Tarifs. La facturation ne les lit pas encore — elle garde son
 * barème actuel jusqu'à ce qu'on les y branche.
 */
class Tarifs
{
    /** Transfert vers un autre compte Tchin. */
    public const TRANSFERT_COMPTES = 'tarif_transfert_comptes';

    /** Transfert entre les soldes pays d'un même compte. */
    public const TRANSFERT_SOLDES = 'tarif_transfert_soldes';

    /** Paiement reçu d'un autre compte Tchin. */
    public const COMPTE = 'tarif_compte_tchin';

    /**
     * Ce que coûte un paiement reçu d'un autre compte Tchin.
     *
     * Rien : l'argent ne sort pas de la maison, aucun réseau ne prélève au
     * passage. Le chiffre reste réglable dans l'administration, comme les
     * autres — la page Tarifs ne raconte jamais rien qu'on n'y ait saisi.
     */
    public static function compte(): float
    {
        return (float) Setting::get(self::COMPTE, '0');
    }

    public static function transfertComptes(): float
    {
        return (float) Setting::get(self::TRANSFERT_COMPTES, '0');
    }

    public static function transfertSoldes(): float
    {
        return (float) Setting::get(self::TRANSFERT_SOLDES, '0');
    }

    /** 4 → « 4 % », 3.4 → « 3,4 % », null → null. L'espace est fine et insécable. */
    public static function pourcent(?float $taux): ?string
    {
        if ($taux === null) {
            return null;
        }

        return rtrim(rtrim(number_format($taux, 2, ',', ''), '0'), ',')."\u{202F}%";
    }

    /**
     * Une fourchette lisible : « 4 % » si tous les taux sont égaux, « 3 à 4 % »
     * sinon, null s'il n'y en a aucun. Une promotion sur un seul moyen fait donc
     * apparaître la fourchette d'elle-même.
     */
    public static function fourchette(array $taux): ?string
    {
        $taux = array_values(array_filter($taux, fn ($t) => $t !== null));

        if (! $taux) {
            return null;
        }

        $min = (float) min($taux);
        $max = (float) max($taux);

        if ($min === $max) {
            return self::pourcent($min);
        }

        return rtrim(rtrim(number_format($min, 2, ',', ''), '0'), ',').' à '.self::pourcent($max);
    }

    /**
     * Chaque sens en une ligne, pour un type de moyen publié :
     * `['encaissement' => '4 %', 'decaissement' => '3,4 %']` — null pour un
     * sens que rien ne propose.
     *
     * Le Mobile Money par défaut : c'est le tarif que citent les pages Mobile
     * Money et Retrait, et la FAQ. Mélanger les types y afficherait « 1 à 5 % »
     * dès que la carte et la crypto sont ouvertes.
     */
    public static function resume(string $type = 'mobile_money'): array
    {
        $moyens = collect(self::parPays())->flatMap(fn ($p) => collect($p['types'])
            ->where('type', $type)
            ->flatMap(fn ($t) => $t['moyens']));

        return [
            'encaissement' => self::fourchette($moyens->pluck('taux_encaissement')->all()),
            'decaissement' => self::fourchette($moyens->pluck('taux_decaissement')->all()),
        ];
    }

    /**
     * Les jetons qu'une page peut écrire dans son texte, et leur valeur du
     * jour : {encaissement}, {decaissement}, {epargne}, {pret}.
     *
     * Aucun taux n'est donc écrit en dur dans une page : ils viennent tous de
     * l'administration, et changer un chiffre là-bas change toutes les pages.
     */
    public static function jetons(): array
    {
        return collect(self::resume())
            ->mapWithKeys(fn ($v, $k) => ['{'.$k.'}' => $v ?? '—'])
            ->merge([
                '{epargne}' => self::pourcent(\App\Support\Neobanque::tauxEpargne()),
                '{pret}'    => self::pourcent(\App\Support\Neobanque::tauxPret()),
            ])
            ->all();
    }

    /**
     * Ce que publie la page Tarifs, pays par pays.
     *
     * Seuls les moyens affichés, d'un type ouvert au public. Un décaissement
     * n'est annoncé que si le réseau sait réellement verser : un droit ouvert
     * dans l'administration ne suffit pas quand le fournisseur ne branche rien
     * derrière.
     *
     * `[code pays => ['nom', 'drapeau', 'types' => [['libelle', 'moyens' => [...]]]]]`
     */
    public static function parPays(): array
    {
        $moyens = PaymentMethod::where('active', true)
            ->orderBy('position')->orderBy('id')
            ->get()
            ->filter(fn ($m) => Catalogue::typeActif($m->type));

        $publies = [];

        // Seulement les pays où Tchin travaille (App\Support\Pays).
        foreach (Pays::actifs() as $pays) {
            $types = [];

            foreach (PaymentMethod::TYPES as $type => $libelle) {
                $lignes = $moyens->where('country', $pays['code'])->where('type', $type)
                    ->map(function ($m) {
                        $verse = $m->payout && ($m->type !== 'mobile_money' || OperatorStatus::versementPrisEnCharge($m->code));

                        return [
                            'code'         => $m->code,
                            'nom'          => $m->name,
                            'img'          => Logo::url($m->img),
                            'encaissement' => $m->payin ? self::pourcent($m->payin_fee) : null,
                            'decaissement' => $verse ? self::pourcent($m->payout_fee) : null,
                            'taux_encaissement' => $m->payin ? $m->payin_fee : null,
                            'taux_decaissement' => $verse ? $m->payout_fee : null,
                            // Le dépôt en TRON : 2 %, mais au moins 0,5 TRX (le même
                            // minimum que celui appliqué au dépôt, App\Services\DepotsCrypto).
                            'minimum_encaissement' => $m->payin && $m->code === 'tron' ? \App\Services\DepotsCrypto::FRAIS_MINIMUM : null,
                            // Le retrait en TRON : au moins 0,5 TRX aussi (App\Services\RetraitsCrypto).
                            'minimum_decaissement' => $verse && $m->code === 'tron' ? \App\Services\RetraitsCrypto::FRAIS_MINIMUM : null,
                        ];
                    })
                    ->values()->all();

                if ($lignes) {
                    $types[] = ['type' => $type, 'libelle' => $libelle, 'moyens' => $lignes];
                }
            }

            /*
              * Le compte Tchin, partout.
              *
              * L'accueil l'annonce sous chaque drapeau : la page Tarifs doit
              * donc en donner le prix, pays par pays, sinon les deux pages se
              * contredisent. Il n'a pas de ligne en base — c'est la maison.
              */
            $types[] = [
                'type'    => 'tchin',
                'libelle' => Couverture::COMPTE_TCHIN['nom'],
                'moyens'  => [[
                    'code'              => 'tchin',
                    'nom'               => Couverture::COMPTE_TCHIN['nom'],
                    'img'               => Logo::url(Couverture::COMPTE_TCHIN['img']),
                    'encaissement'      => self::pourcent(self::compte()),
                    'decaissement'      => self::pourcent(self::transfertComptes()),
                    'taux_encaissement' => self::compte(),
                    'taux_decaissement' => self::transfertComptes(),
                ]],
            ];

            $publies[$pays['code']] = ['nom' => $pays['name'], 'drapeau' => $pays['flag'], 'types' => $types];
        }

        return $publies;
    }
}
