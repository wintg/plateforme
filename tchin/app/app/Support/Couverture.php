<?php

namespace App\Support;

use App\Models\PaymentMethod;
use App\Services\Catalogue;
use Illuminate\Support\Collection;

/**
 * Ce que montre le bloc « couverture » de l'accueil.
 *
 * Sous chaque drapeau, tout ce que le pays accepte : ses réseaux Mobile Money,
 * la carte et la crypto quand elles sont ouvertes, et le compte Tchin.
 *
 * Le globe « International » s'y ajoute dès que la carte ou la crypto est
 * ouverte : ce sont les seuls moyens qui servent aussi hors de nos pays. Il ne
 * montre donc qu'elles — pas le compte Tchin, qui ne sert que dans un pays.
 *
 * Tout se déduit de l'administration (types ouverts, moyens affichés) : rien
 * n'est écrit en dur, rien ne peut contredire la page Tarifs.
 */
class Couverture
{
    /** Les types qui servent aussi hors de nos pays : ils ont en plus leur globe. */
    public const SANS_FRONTIERE = ['card', 'crypto'];

    /** La clé du globe dans les données du bloc. */
    public const MONDE = 'INT';

    /** Le compte Tchin : proposé dans chaque pays, jamais sous le globe. */
    public const COMPTE_TCHIN = ['nom' => 'Compte Tchin', 'img' => '/images/moyens/tchin.jpg'];

    /**
     * `[code pays => entrée, 'INT' => entrée]`. Une entrée : nom, intro
     * (« Au Togo », « En Côte d’Ivoire »…), devise, familles (ce qui encaisse),
     * versement (les familles qui versent).
     */
    public static function donnees(): array
    {
        $ouverts = self::ouverts();
        $parPays = $ouverts->groupBy('country');
        $xaf = (array) config('tchin.xaf_countries', ['CM']);

        // Seulement les pays où Tchin travaille (App\Support\Pays).
        $donnees = Pays::actifs()->mapWithKeys(function ($p) use ($parPays, $xaf) {
            $moyens = collect($parPays->get($p['code'], collect()));

            return [$p['code'] => [
                'nom'       => $p['name'],
                'intro'     => self::preposition($p['code']).' '.$p['name'],
                'devise'    => in_array($p['code'], $xaf, true) ? 'XAF (F CFA)' : 'XOF (F CFA)',
                'familles'  => [...self::familles($moyens), self::compteTchin()],
                // Le sens inverse : ce que le marchand peut verser d'ici.
                'sortie'    => [...self::familles($moyens, 'payout'), self::compteTchin('payout')],
                'versement' => self::versements($moyens),
                'encaisse'  => self::sens($moyens, 'payin'),
            ]];
        })->all();

        if ($monde = self::monde($ouverts)) {
            $donnees[self::MONDE] = $monde;
        }

        return $donnees;
    }

    /** Le globe : la carte et la crypto ouvertes, rien d'autre. Null si aucune des deux ne l'est. */
    public static function monde(?Collection $ouverts = null): ?array
    {
        // Un même moyen existe dans chaque pays : on ne le montre qu'une fois.
        $moyens = ($ouverts ?? self::ouverts())
            ->filter(fn ($m) => self::sansFrontiere($m->type))
            ->unique('code')->values();

        $familles = self::familles($moyens);
        if (! $familles) {
            return null;
        }

        return [
            'nom'       => 'International',
            'intro'     => 'Depuis l’étranger',
            'devise'    => 'Selon le moyen de paiement',
            'familles'  => $familles,
            'sortie'    => self::familles($moyens, 'payout'),
            'versement' => self::versements($moyens),
            'encaisse'  => self::sens($moyens, 'payin'),
        ];
    }

    /**
     * Combien de moyens annoncer : chaque réseau Mobile Money, puis la carte et
     * la crypto une seule fois — Visa compte pour un, pas pour sept —, et le
     * compte Tchin.
     */
    public static function nombre(): int
    {
        $ouverts = self::ouverts();
        $locaux = $ouverts->reject(fn ($m) => self::sansFrontiere($m->type))->count();
        $sansFrontiere = $ouverts->filter(fn ($m) => self::sansFrontiere($m->type))->unique('code')->count();

        return $locaux + $sansFrontiere + 1;
    }

    public static function sansFrontiere(string $type): bool
    {
        return in_array($type, self::SANS_FRONTIERE, true);
    }

    /** Les moyens affichés, d'un type ouvert au public, dans un pays où Tchin travaille. */
    protected static function ouverts(): Collection
    {
        return PaymentMethod::where('active', true)
            ->orderBy('position')->orderBy('id')
            ->get()
            ->filter(fn ($m) => Catalogue::typeActif($m->type) && Pays::actif($m->country))
            ->values();
    }

    /** La famille « Compte Tchin », telle que le bloc l'affiche. */
    protected static function compteTchin(string $sens = 'payin'): array
    {
        return [
            'cle'     => 'tchin',
            'libelle' => 'Compte Tchin',
            'court'   => 'Tchin',
            // Recevoir d'un compte Tchin, ou envoyer vers un autre : deux
            // tarifs distincts, réglés tous deux dans l'administration.
            'taux'    => Tarifs::pourcent($sens === 'payin' ? Tarifs::compte() : Tarifs::transfertComptes()),
            'moyens'  => [['nom' => self::COMPTE_TCHIN['nom'], 'img' => Logo::url(self::COMPTE_TCHIN['img'])]],
        ];
    }

    /** Ce qui encaisse, famille par famille, dans l'ordre des types. */
    /**
     * Ce qui encaisse (`payin`) ou ce qui verse (`payout`), famille par
     * famille, avec le tarif du sens demandé.
     */
    protected static function familles(Collection $moyens, string $sens = 'payin'): array
    {
        $parType = $moyens->groupBy('type');

        return collect(PaymentMethod::TYPES)
            ->map(fn ($libelle, $cle) => [
                'cle'     => $cle,
                'libelle' => $libelle,
                // Sur téléphone chaque famille dispose d'environ 50 px :
                // « Mobile Money » n'y rentre pas, « Mobile » oui.
                'court'   => ['mobile_money' => 'Mobile', 'card' => 'Carte', 'bank' => 'Virement'][$cle] ?? $libelle,
                // Ce que coûte un encaissement dans cette famille, ici : un
                // chiffre si tous les réseaux s'accordent, une fourchette
                // sinon. Les pages qui ne montrent pas les tarifs l'ignorent.
                'taux'    => Tarifs::fourchette(collect($parType->get($cle, collect()))
                    ->where($sens, true)->pluck($sens.'_fee')->all()),
                'moyens'  => collect($parType->get($cle, collect()))
                    ->where($sens, true)
                    ->map(fn ($m) => ['nom' => $m->name, 'img' => Logo::url($m->img)])
                    ->values()->all(),
            ])
            ->filter(fn ($f) => count($f['moyens']))
            ->values()->all();
    }

    /**
     * Vers quoi on verse : les familles, pas les moyens un par un. La liste se
     * calcule, donc une carte — qui ne verse jamais — n'y apparaît pas.
     */
    protected static function versements(Collection $moyens): array
    {
        return self::sens($moyens, 'payout');
    }

    /** Les familles qui savent faire ce sens, par leur nom seulement. */
    protected static function sens(Collection $moyens, string $sens): array
    {
        $parType = $moyens->groupBy('type');

        return collect(PaymentMethod::TYPES)
            ->filter(fn ($libelle, $cle) => collect($parType->get($cle, collect()))->where($sens, true)->isNotEmpty())
            ->values()->all();
    }

    /** « Au Togo », mais « En Côte d’Ivoire ». */
    protected static function preposition(string $code): string
    {
        return $code === 'CI' ? 'En' : 'Au';
    }
}
