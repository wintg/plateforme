<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/**
 * Les graphiques du tableau de bord, en SVG dessiné côté serveur (aucun script : compatible avec la politique CSP).
 * Monochrome comme le modèle : blanc plein, hachures (motifs #hach-v et #hach-d définis dans la page), gris.
 * Chaque barre ou point porte un <title> : sa valeur s'affiche au survol. Les textes (axes, légendes) sont en HTML à côté.
 */
class Graphe
{
    private static function e(string $t): string
    {
        return htmlspecialchars($t, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** Courbe pleine (tuiles) : une valeur par tranche, null = pas de mesure. */
    public static function aire(array $valeurs, float $max, array $titres = [], int $l = 120, int $h = 40): HtmlString
    {
        $n = count($valeurs);
        if ($n < 2 || ! array_filter($valeurs, fn ($v) => $v !== null)) {
            return new HtmlString('<svg viewBox="0 0 '.$l.' '.$h.'" class="graphe" aria-hidden="true"><line x1="0" y1="'.($h - 0.5).'" x2="'.$l.'" y2="'.($h - 0.5).'" stroke="#2a2a2a" stroke-width="1" vector-effect="non-scaling-stroke"/></svg>');
        }
        $max = max($max, 0.0001);
        $pas = $l / ($n - 1);
        $pts = [];
        $prec = null;
        foreach ($valeurs as $i => $v) {
            $v ??= $prec;
            if ($v === null) {
                continue;
            }
            $prec = $v;
            $pts[] = [round($i * $pas, 2), round($h - 2 - min(1, $v / $max) * ($h - 6), 2)];
        }
        $ligne = 'M'.implode(' L', array_map(fn ($p) => $p[0].','.$p[1], $pts));
        $aire = $ligne.' L'.end($pts)[0].','.$h.' L'.$pts[0][0].','.$h.' Z';
        $survol = '';
        foreach ($valeurs as $i => $v) {
            $x = max(0, $i * $pas - $pas / 2);
            $survol .= '<rect x="'.round($x, 2).'" y="0" width="'.round($pas, 2).'" height="'.$h.'" fill="transparent"><title>'.self::e($titres[$i] ?? '').'</title></rect>';
        }

        return new HtmlString('<svg viewBox="0 0 '.$l.' '.$h.'" preserveAspectRatio="none" class="graphe" role="img">'
            .'<path d="'.$aire.'" fill="url(#hach-v)"/>'
            .'<path d="'.$ligne.'" fill="none" stroke="#f3f3f3" stroke-width="1.5" vector-effect="non-scaling-stroke" stroke-linejoin="round"/>'
            .$survol.'</svg>');
    }

    /** Petites barres (tuiles de trafic). */
    public static function miniBarres(array $valeurs, array $titres = [], int $l = 120, int $h = 40): HtmlString
    {
        $n = max(1, count($valeurs));
        $max = max(0.0001, ...array_map(fn ($v) => (float) $v, $valeurs ?: [0]));
        $pas = $l / $n;
        $svg = '';
        foreach ($valeurs as $i => $v) {
            $hb = $v > 0 ? max(1.5, $v / $max * ($h - 2)) : 0.8;
            $svg .= '<g><title>'.self::e($titres[$i] ?? '').'</title>'
                .'<rect x="'.round($i * $pas + $pas * 0.18, 2).'" y="'.round($h - $hb, 2).'" width="'.round($pas * 0.64, 2).'" height="'.round($hb, 2).'" rx="0.6" fill="'.($v > 0 ? '#e9e9e9' : '#2a2a2a').'"/>'
                .'<rect x="'.round($i * $pas, 2).'" y="0" width="'.round($pas, 2).'" height="'.$h.'" fill="transparent"/></g>';
        }

        return new HtmlString('<svg viewBox="0 0 '.$l.' '.$h.'" preserveAspectRatio="none" class="graphe" role="img">'.$svg.'</svg>');
    }

    /**
     * Barres groupées (bande passante, comparaison de périodes). $series = [[valeurs, 'plein'|'hachure'|'gris'], …].
     * La plus haute tranche de la première série est mise en avant (blanche) ; les autres sont grises.
     */
    public static function barres(array $series, array $titres, float $max, int $l = 600, int $h = 200, bool $avant = true): HtmlString
    {
        $n = count($series[0][0] ?? []);
        if (! $n) {
            return new HtmlString('');
        }
        $max = max($max, 0.0001);
        $pas = $l / $n;
        $k = count($series);
        $largeur = $pas * 0.78 / $k;
        $iMax = $avant ? array_search(max($series[0][0]), $series[0][0]) : -1;
        $svg = '';
        foreach ([0.25, 0.5, 0.75] as $g) {
            $y = round($h - $g * $h, 2);
            $svg .= '<line x1="0" y1="'.$y.'" x2="'.$l.'" y2="'.$y.'" stroke="#262626" stroke-width="1" stroke-dasharray="2 3" vector-effect="non-scaling-stroke"/>';
        }
        for ($i = 0; $i < $n; $i++) {
            $svg .= '<g><title>'.self::e($titres[$i] ?? '').'</title>';
            foreach ($series as $s => [$valeurs, $style]) {
                $v = (float) ($valeurs[$i] ?? 0);
                $hb = $v > 0 ? max(2, $v / $max * ($h - 4)) : 1;
                $x = $i * $pas + $pas * 0.11 + $s * $largeur;
                $fill = match ($style) {
                    'hachure' => 'url(#hach-d)',
                    'gris' => '#3a3a3a',
                    default => ($i === $iMax ? '#f3f3f3' : '#6b6b6b'),
                };
                $svg .= '<rect x="'.round($x, 2).'" y="'.round($h - $hb, 2).'" width="'.round($largeur - 1, 2).'" height="'.round($hb, 2).'" rx="1.5" fill="'.$fill.'"/>';
            }
            $svg .= '<rect x="'.round($i * $pas, 2).'" y="0" width="'.round($pas, 2).'" height="'.$h.'" fill="transparent"/></g>';
        }

        return new HtmlString('<svg viewBox="0 0 '.$l.' '.$h.'" preserveAspectRatio="none" class="graphe" role="img">'.$svg.'</svg>');
    }

    /** Anneau (répartition) : segments [[valeur, couleur, titre], …] sur un total ; le reste est vide. */
    public static function anneau(array $segments, float $total): HtmlString
    {
        $total = max($total, 0.0001);
        $svg = '<circle cx="21" cy="21" r="15.915" fill="none" stroke="#1d1d1d" stroke-width="5"/>';
        $debut = 25; // départ en haut
        foreach ($segments as [$valeur, $couleur, $titre]) {
            $part = max(0, $valeur / $total * 100);
            if ($part < 0.2) {
                continue;
            }
            $trait = max(0.1, $part - 0.6); // petit écart entre les segments
            $svg .= '<circle cx="21" cy="21" r="15.915" fill="none" stroke="'.$couleur.'" stroke-width="5" stroke-dasharray="'.round($trait, 2).' '.round(100 - $trait, 2).'" stroke-dashoffset="'.round($debut, 2).'"><title>'.self::e($titre).'</title></circle>';
            $debut -= $part;
        }

        return new HtmlString('<svg viewBox="0 0 42 42" class="size-full" role="img">'.$svg.'</svg>');
    }

    /** Une valeur lisible : octets en Go/Mo, avec la virgule française. */
    public static function octets(float $o, int $dec = 1): string
    {
        $unites = ['o', 'Ko', 'Mo', 'Go', 'To'];
        $i = 0;
        while ($o >= 1024 && $i < 4) {
            $o /= 1024;
            $i++;
        }

        return number_format($o, $o >= 100 || $i === 0 ? 0 : $dec, ',', ' ').' '.$unites[$i];
    }

    public static function pct(?float $v, int $dec = 0): string
    {
        return $v === null ? '-' : number_format($v, $dec, ',', ' ').' %';
    }

    /** Écart avec la période d'avant, en points ou en pourcentage. */
    public static function ecart(?float $maintenant, ?float $avant): ?float
    {
        if ($maintenant === null || $avant === null || $avant == 0) {
            return null;
        }

        return ($maintenant - $avant) / $avant * 100;
    }
}
