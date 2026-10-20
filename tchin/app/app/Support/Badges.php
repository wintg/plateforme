<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Les badges posés à côté du nom, dans l'en-tête de l'espace connecté.
 *
 *  - Le drapeau du pays, pendant la fête de son indépendance : de trois jours
 *    avant la date à un jour après.
 *  - Un sceau, un seul : doré pour une entreprise partenaire de Tchin, bleu
 *    pour une identité vérifiée et à jour, rouge tant qu'elle ne l'est pas.
 *
 * Chaque badge porte de quoi remplir la feuille qui s'ouvre quand on le touche :
 * son titre, et pourquoi on le voit.
 */
class Badges
{
    /**
     * Le jour de l'indépendance de chaque pays : mois, jour, année, et le
     * fuseau du pays — la fête commence à minuit chez lui, pas à Londres.
     */
    public const INDEPENDANCE = [
        'CM' => [1, 1, 1960, 'Africa/Douala'],
        'SN' => [4, 4, 1960, 'Africa/Dakar'],
        'TG' => [4, 27, 1960, 'Africa/Lome'],
        'BJ' => [8, 1, 1960, 'Africa/Porto-Novo'],
        'BF' => [8, 5, 1960, 'Africa/Ouagadougou'],
        'CI' => [8, 7, 1960, 'Africa/Abidjan'],
        'ML' => [9, 22, 1960, 'Africa/Bamako'],
    ];

    /** Le drapeau paraît trois jours avant la fête et part le lendemain soir. */
    public const AVANT = 3;

    public const APRES = 1;

    private const ARTICLES = [
        'SN' => 'le Sénégal', 'CI' => 'la Côte d’Ivoire', 'BJ' => 'le Bénin', 'BF' => 'le Burkina Faso',
        'TG' => 'le Togo', 'ML' => 'le Mali', 'CM' => 'le Cameroun',
    ];

    private const MOIS = [
        1 => 'janvier', 'février', 'mars', 'avril', 'mai', 'juin',
        'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre',
    ];

    /** Les badges d'un compte, dans l'ordre où ils s'affichent. */
    public static function pour(User $u, ?Carbon $jour = null): array
    {
        return array_values(array_filter([
            self::independance($u->country, $jour),
            self::sceau($u),
        ]));
    }

    /**
     * Le drapeau, si le pays est en pleine fête de son indépendance ce jour-là.
     * On regarde aussi la fête de l'an dernier et celle de l'an prochain : celle
     * du Cameroun, le 1er janvier, commence le 29 décembre.
     */
    public static function independance(?string $pays, ?Carbon $jour = null): ?array
    {
        if (! isset(self::INDEPENDANCE[$pays])) {
            return null;
        }

        [$mois, $j, $annee, $fuseau] = self::INDEPENDANCE[$pays];
        $aujourdhui = ($jour ?? now())->copy()->setTimezone($fuseau)->startOfDay();

        foreach ([$aujourdhui->year - 1, $aujourdhui->year, $aujourdhui->year + 1] as $an) {
            $fete = Carbon::create($an, $mois, $j, 0, 0, 0, $fuseau);
            $debut = $fete->copy()->subDays(self::AVANT);
            $fin = $fete->copy()->addDays(self::APRES);

            if (! $aujourdhui->betweenIncluded($debut, $fin)) {
                continue;
            }

            $c = collect(config('operators.countries'))->firstWhere('code', $pays);
            $nom = self::ARTICLES[$pays];

            return [
                'cle'   => 'drapeau',
                'type'  => 'drapeau',
                'img'   => asset('images/country/'.$c['flag']),
                'titre' => 'Bonne fête de l’indépendance'."\u{202F}!",
                'texte' => 'Le '.self::date($fete).', '.$nom.' fête ses '.($an - $annee).' ans d’indépendance. '
                    .'Tchin la fête avec vous : le drapeau reste à côté de votre nom '
                    .self::periode($debut, $fin).'.',
            ];
        }

        return null;
    }

    /**
     * Le sceau : doré pour un partenaire, bleu pour une identité vérifiée et à
     * jour, rouge sinon — avec, en rouge, le chemin pour le faire passer au bleu.
     */
    public static function sceau(User $u): array
    {
        $kyc = $u->kyc_status ?? 'none';

        if ($u->partner) {
            return [
                'cle' => 'partenaire', 'type' => 'partenaire',
                'titre' => 'Partenaire Tchin',
                'texte' => 'Votre entreprise est partenaire de Tchin. Ce sceau doré le rappelle à côté de votre nom.',
            ];
        }

        if ($kyc === 'approved' && $u->profileComplete()) {
            return [
                'cle' => 'verifie', 'type' => 'verifie',
                'titre' => 'Compte vérifié',
                'texte' => 'Votre identité a été vérifiée et vos informations sont à jour. Le sceau reste bleu tant qu’elles le sont.',
            ];
        }

        $rouge = ['cle' => 'non-verifie', 'type' => 'non_verifie'];

        // La feuille n'a qu'un bouton, « Fermer » : le texte dit donc lui-même
        // où aller pour faire passer le sceau au bleu.
        return $rouge + match (true) {
            $kyc === 'approved' => [
                'titre' => 'Informations à compléter',
                'texte' => 'Votre identité est vérifiée, mais il manque des informations à votre profil. Complétez-les sur votre profil (touchez votre photo) pour retrouver le sceau bleu.',
            ],
            $kyc === 'pending' => [
                'titre' => 'Vérification en cours',
                'texte' => 'Nous examinons vos documents. Le sceau passera au bleu dès que votre identité sera validée.',
            ],
            $kyc === 'rejected' => [
                'titre' => 'Vérification refusée',
                'texte' => 'Vos documents n’ont pas pu être validés. Envoyez-les à nouveau depuis votre profil (touchez votre photo) pour faire passer ce sceau au bleu.',
            ],
            default => [
                'titre' => 'Compte non vérifié',
                'texte' => 'Vérifiez votre identité depuis votre profil (touchez votre photo) pour débloquer le dépôt, le retrait, votre QR code et toutes les actions. Le sceau passera alors au bleu.',
            ],
        };
    }

    /** « du 19 au 23 septembre », « du 29 juillet au 2 août ». */
    private static function periode(Carbon $debut, Carbon $fin): string
    {
        return $debut->month === $fin->month
            ? 'du '.($debut->day === 1 ? '1er' : $debut->day).' au '.self::date($fin)
            : 'du '.self::date($debut).' au '.self::date($fin);
    }

    /** « 1er août », « 22 septembre ». */
    private static function date(Carbon $d): string
    {
        return ($d->day === 1 ? '1er' : $d->day)."\u{00A0}".self::MOIS[$d->month];
    }
}
