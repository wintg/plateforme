<?php

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * Les pays où Tchin travaille.
 *
 * Depuis le 28 sept. 2026 : Togo, Bénin et Burkina Faso
 * (`config('operators.actifs')`, dans cet ordre). `config('operators.countries')`
 * garde les sept : il sert encore à nommer les anciens soldes et les anciennes
 * transactions. Tout ce qui PROPOSE ou ANNONCE un pays passe par ici.
 */
class Pays
{
    /** « du Togo », « de la Côte d'Ivoire » — et « au Togo », « en Côte d'Ivoire ». */
    protected const FORMES = [
        'TG' => ['de' => 'du Togo',         'a' => 'au Togo'],
        'BJ' => ['de' => 'du Bénin',        'a' => 'au Bénin'],
        'BF' => ['de' => 'du Burkina Faso', 'a' => 'au Burkina Faso'],
        'CI' => ['de' => 'de la Côte d’Ivoire', 'a' => 'en Côte d’Ivoire'],
        'SN' => ['de' => 'du Sénégal',      'a' => 'au Sénégal'],
        'ML' => ['de' => 'du Mali',         'a' => 'au Mali'],
        'CM' => ['de' => 'du Cameroun',     'a' => 'au Cameroun'],
    ];

    /** Les codes des pays actifs, dans l'ordre d'affichage. */
    public static function codes(): array
    {
        $tous = collect(config('operators.countries', []))->pluck('code')->all();

        return array_values(array_intersect((array) config('operators.actifs', $tous), $tous));
    }

    /** Les pays actifs (code, name, flag, dial), dans l'ordre d'affichage. */
    public static function actifs(): Collection
    {
        $parCode = collect(config('operators.countries', []))->keyBy('code');

        return collect(self::codes())->map(fn ($c) => $parCode[$c])->values();
    }

    public static function actif(?string $code): bool
    {
        return in_array(strtoupper((string) $code), self::codes(), true);
    }

    /**
     * Les pays d'un compte : ceux où Tchin travaille, puis un ancien pays tant
     * qu'il y garde de l'argent — pour qu'il puisse encore le voir, le retirer
     * ou le déplacer. Un ancien pays vide disparaît.
     */
    public static function pour(?\App\Models\User $u): Collection
    {
        $actifs = self::actifs();
        if (! $u) {
            return $actifs;
        }
        $avecArgent = \App\Models\CountryBalance::where('user_id', $u->id)->where('balance', '>', 0)->pluck('country')->all();

        return $actifs->concat(collect(config('operators.countries', []))
            ->filter(fn ($p) => ! self::actif($p['code']) && in_array($p['code'], $avecArgent, true)))
            ->values();
    }

    /** Les codes qu'un formulaire peut accepter pour ce compte : les pays actifs, et le sien s'il est ancien. */
    public static function codesPour(?\App\Models\User $u): array
    {
        return array_values(array_unique(array_filter([...self::codes(), $u?->country ? strtoupper($u->country) : null])));
    }

    /**
     * Les pays actifs en toutes lettres : `phrase('de')` → « du Togo, du Bénin,
     * du Burkina Faso et de la Côte d'Ivoire » ; `phrase('a')` → « au Togo, …
     * et en Côte d'Ivoire ».
     */
    public static function phrase(string $forme = 'de'): string
    {
        $mots = self::actifs()->map(fn ($p) => self::FORMES[$p['code']][$forme] ?? $p['name'])->all();
        $dernier = array_pop($mots);

        return $mots ? implode(', ', $mots).' et '.$dernier : (string) $dernier;
    }
}
