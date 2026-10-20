<?php

namespace App\Support;

use App\Models\User;

/**
 * Le fuseau horaire dans lequel le site montre les dates à un marchand.
 *
 * La base garde tout en UTC ; seul l'affichage est converti, par la macro
 * `->fuseau()` posée sur les dates (AppServiceProvider). Changer le fuseau
 * ne touche donc aucune donnée.
 *
 * Tous les fuseaux du monde sont proposés (la liste officielle de PHP, ~420),
 * rangés par décalage : la roue de Paramètres les fait défiler.
 */
class Fuseau
{
    /** Sans choix de sa part : l'heure de son pays (le Bénin et le Cameroun sont à GMT+1). */
    private const PAR_PAYS = ['BJ' => 'Africa/Porto-Novo', 'CM' => 'Africa/Douala'];

    private const DEFAUT = 'Africa/Abidjan';

    private const REGIONS = [
        'Africa' => 'Afrique', 'America' => 'Amérique', 'Antarctica' => 'Antarctique', 'Arctic' => 'Arctique',
        'Asia' => 'Asie', 'Atlantic' => 'Atlantique', 'Australia' => 'Australie', 'Europe' => 'Europe',
        'Indian' => 'Océan Indien', 'Pacific' => 'Pacifique', 'UTC' => 'Universel',
    ];

    /** Les villes dont le nom français diffère de l'anglais. */
    private const VILLES = [
        'Lome' => 'Lomé', 'Ndjamena' => 'N’Djamena', 'Sao_Tome' => 'São Tomé', 'Algiers' => 'Alger',
        'Cairo' => 'Le Caire', 'Addis_Ababa' => 'Addis-Abeba', 'El_Aaiun' => 'Laâyoune',
        'London' => 'Londres', 'Brussels' => 'Bruxelles', 'Lisbon' => 'Lisbonne', 'Vienna' => 'Vienne',
        'Warsaw' => 'Varsovie', 'Athens' => 'Athènes', 'Moscow' => 'Moscou', 'Copenhagen' => 'Copenhague',
        'Bucharest' => 'Bucarest', 'Belgrade' => 'Belgrade', 'Kyiv' => 'Kiev',
        'New_York' => 'New York', 'Sao_Paulo' => 'São Paulo', 'Bogota' => 'Bogotá', 'Mexico_City' => 'Mexico',
        'Asuncion' => 'Asunción', 'Havana' => 'La Havane', 'Port-au-Prince' => 'Port-au-Prince',
        'Martinique' => 'Martinique', 'Guadeloupe' => 'Guadeloupe', 'Cayenne' => 'Cayenne',
        'Dubai' => 'Dubaï', 'Riyadh' => 'Riyad', 'Jerusalem' => 'Jérusalem', 'Beirut' => 'Beyrouth',
        'Singapore' => 'Singapour', 'Hong_Kong' => 'Hong Kong', 'Kolkata' => 'Calcutta', 'Tehran' => 'Téhéran',
        'Reunion' => 'La Réunion', 'Mauritius' => 'Maurice', 'Reykjavik' => 'Reykjavik',
    ];

    private static array $retenus = [];

    public static function valide(?string $fuseau): bool
    {
        return $fuseau !== null && in_array($fuseau, \DateTimeZone::listIdentifiers(), true);
    }

    /** Le fuseau d'un compte : son choix, sinon celui de son pays. */
    public static function de(?User $user): string
    {
        if ($user && self::valide($user->timezone)) {
            return $user->timezone;
        }

        return self::PAR_PAYS[$user?->country] ?? self::DEFAUT;
    }

    /** Le fuseau du compte connecté (celui de l'Afrique de l'Ouest hors connexion). */
    public static function actuel(): string
    {
        $user = auth()->user();
        $cle = $user ? $user->id.'|'.$user->timezone.'|'.$user->country : '-';

        return self::$retenus[$cle] ??= self::de($user);
    }

    /** « Porto-Novo », « Buenos Aires », « Lomé ». */
    public static function ville(string $fuseau): string
    {
        $dernier = str_contains($fuseau, '/') ? substr($fuseau, strrpos($fuseau, '/') + 1) : $fuseau;

        return self::VILLES[$dernier] ?? str_replace('_', ' ', $dernier);
    }

    public static function region(string $fuseau): string
    {
        return self::REGIONS[strtok($fuseau, '/')] ?? '';
    }

    /** « Togo », « France » : le pays du fuseau, en français ; null s'il n'en a pas (UTC, Antarctique…). */
    public static function pays(string $fuseau): ?string
    {
        try {
            $code = (string) ((new \DateTimeZone($fuseau))->getLocation()['country_code'] ?? '');
        } catch (\Throwable) {
            return null;
        }
        if ($code === '' || $code === '??' || ! class_exists(\Locale::class)) {
            return null;
        }
        $nom = \Locale::getDisplayRegion('-'.$code, 'fr');

        return $nom !== '' && $nom !== $code ? $nom : null;
    }

    /** « Lomé (Togo) », « UTC (Universel) » : ce que la ligne de Paramètres affiche. */
    public static function lieu(string $fuseau): string
    {
        return self::ville($fuseau).' ('.(self::pays($fuseau) ?? self::region($fuseau)).')';
    }

    /** « GMT », « GMT+1 », « GMT−4 », « GMT+5:30 » — l'écart du jour, heure d'été comprise. */
    public static function decalage(string $fuseau): string
    {
        $minutes = now($fuseau)->utcOffset();
        if ($minutes === 0) {
            return 'GMT';
        }

        $h = intdiv(abs($minutes), 60);
        $m = abs($minutes) % 60;

        return 'GMT'.($minutes > 0 ? '+' : '−').$h.($m ? ':'.str_pad((string) $m, 2, '0', STR_PAD_LEFT) : '');
    }

    /**
     * Tous les fuseaux, rangés par décalage puis par ville, pour la roue. `cle` :
     * ville, pays, région et identifiant, sans accents ni majuscules — la
     * recherche de la roue (« lome », « togo », « paris ») la lit.
     */
    public static function tous(): array
    {
        return collect(\DateTimeZone::listIdentifiers())
            ->map(function ($tz) {
                $ville = self::ville($tz);
                $pays = self::pays($tz);
                $region = self::region($tz);

                return [
                    'tz'     => $tz,
                    'min'    => now($tz)->utcOffset(),
                    'gmt'    => self::decalage($tz),
                    'ville'  => $ville,
                    'pays'   => $pays,
                    'region' => $region,
                    'cle'    => \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii($ville.' '.$pays.' '.$region.' '.str_replace(['/', '_'], ' ', $tz))),
                ];
            })
            ->sortBy([['min', 'asc'], ['ville', 'asc']])
            ->values()
            ->all();
    }
}
