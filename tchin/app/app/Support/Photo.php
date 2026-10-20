<?php

namespace App\Support;

/**
 * Une photo de profil prête à servir : le plus grand carré centré, ramené à
 * `$cote` pixels, redressée si le téléphone l'a prise couchée, en WebP.
 * Sert aux photos des marchands comme aux photos par défaut de l'admin.
 */
class Photo
{
    /** Le binaire WebP, ou null si le fichier n'est pas une image lisible. */
    public static function carre(string $chemin, ?string $mime = null, int $cote = 320): ?string
    {
        $source = @imagecreatefromstring((string) file_get_contents($chemin));
        if (! $source) {
            return null;
        }

        // Une photo prise au téléphone peut arriver couchée : on la redresse.
        if (function_exists('exif_read_data') && $mime === 'image/jpeg') {
            $orientation = (int) (@exif_read_data($chemin)['Orientation'] ?? 1);
            $angle = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;
            if ($angle) {
                $source = imagerotate($source, $angle, 0);
            }
        }

        // Le plus grand carré centré, sur fond blanc (un PNG transparent ne
        // devient pas noir).
        $l = imagesx($source);
        $h = imagesy($source);
        $c = min($l, $h);
        $photo = imagecreatetruecolor($cote, $cote);
        imagefill($photo, 0, 0, imagecolorallocate($photo, 255, 255, 255));
        imagecopyresampled($photo, $source, 0, 0, intdiv($l - $c, 2), intdiv($h - $c, 2), $cote, $cote, $c, $c);

        ob_start();
        imagewebp($photo, null, 82);

        return ob_get_clean();
    }

    /**
     * Une bannière, ramenée à `$largeur` × `$hauteur` (1600 × 400), en WebP.
     *
     *  - Image pleine (photo, JPG) : le plus grand rectangle centré au bon
     *    rapport — une image au bon format passe entière, une autre perd ses
     *    bords, pas son centre.
     *  - Image sans fond (PNG ou WebP transparent) : la transparence est gardée
     *    (pas de fond blanc, demandé le 25 sept. 2026), ses bords vides sont
     *    retirés, puis elle est agrandie au plus grand dans le cadre, centrée,
     *    sans rien couper.
     */
    public static function banniere(string $chemin, ?string $mime, int $largeur, int $hauteur): ?string
    {
        $source = @imagecreatefromstring((string) file_get_contents($chemin));
        if (! $source) {
            return null;
        }
        if (! imageistruecolor($source)) {
            imagepalettetotruecolor($source);
        }

        $l = imagesx($source);
        $h = imagesy($source);
        $image = imagecreatetruecolor($largeur, $hauteur);

        $cadre = in_array($mime, ['image/png', 'image/webp'], true) ? self::visible($source) : null;
        if ($cadre) {
            // Sans fond : fond transparent, contenu recadré sur ce qui se voit, puis agrandi.
            [$x0, $y0, $lv, $hv] = $cadre;
            imagealphablending($image, false);
            imagesavealpha($image, true);
            imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
            $echelle = min($largeur / $lv, $hauteur / $hv);
            $ld = (int) round($lv * $echelle);
            $hd = (int) round($hv * $echelle);
            imagealphablending($image, true);
            imagecopyresampled($image, $source, intdiv($largeur - $ld, 2), intdiv($hauteur - $hd, 2), $x0, $y0, $ld, $hd, $lv, $hv);
            imagealphablending($image, false);
        } else {
            $rapport = $largeur / $hauteur;
            if ($l / $h > $rapport) {
                $lc = (int) round($h * $rapport);
                $hc = $h;
            } else {
                $lc = $l;
                $hc = (int) round($l / $rapport);
            }
            imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
            imagecopyresampled($image, $source, 0, 0, intdiv($l - $lc, 2), intdiv($h - $hc, 2), $largeur, $hauteur, $lc, $hc);
        }

        ob_start();
        imagewebp($image, null, 86);

        return ob_get_clean();
    }

    /**
     * Le rectangle de ce qui se voit dans une image transparente, [x, y, l, h],
     * ou null si l'image n'a pas de transparence (ni coin transparent, ni bord
     * vide) : elle se traite alors comme une photo.
     */
    private static function visible(\GdImage $im): ?array
    {
        $l = imagesx($im);
        $h = imagesy($im);
        $voit = fn (int $x, int $y) => ((imagecolorat($im, $x, $y) >> 24) & 0x7F) < 110;

        $haut = 0;
        while ($haut < $h && ! self::ligneVisible($voit, $haut, $l)) { $haut++; }
        if ($haut === $h) {
            return null; // tout est transparent : on n'y touche pas
        }
        $bas = $h - 1;
        while ($bas > $haut && ! self::ligneVisible($voit, $bas, $l)) { $bas--; }
        $gauche = 0;
        while ($gauche < $l && ! self::colonneVisible($voit, $gauche, $haut, $bas)) { $gauche++; }
        $droite = $l - 1;
        while ($droite > $gauche && ! self::colonneVisible($voit, $droite, $haut, $bas)) { $droite--; }

        $coinTransparent = ! $voit(0, 0) || ! $voit($l - 1, 0) || ! $voit(0, $h - 1) || ! $voit($l - 1, $h - 1);
        $bordsVides = $haut > 0 || $gauche > 0 || $bas < $h - 1 || $droite < $l - 1;
        if (! $coinTransparent && ! $bordsVides) {
            return null;
        }

        return [$gauche, $haut, $droite - $gauche + 1, $bas - $haut + 1];
    }

    private static function ligneVisible(\Closure $voit, int $y, int $l): bool
    {
        for ($x = 0; $x < $l; $x++) {
            if ($voit($x, $y)) {
                return true;
            }
        }

        return false;
    }

    private static function colonneVisible(\Closure $voit, int $x, int $y0, int $y1): bool
    {
        for ($y = $y0; $y <= $y1; $y++) {
            if ($voit($x, $y)) {
                return true;
            }
        }

        return false;
    }
}
