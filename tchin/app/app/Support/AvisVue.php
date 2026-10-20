<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Str;

/**
 * L'affichage d'une notification (28 sept. 2026) : son icône selon son genre,
 * le groupe où elle se range (Aujourd'hui, Hier, Cette semaine, le mois) et
 * l'heure écrite sur sa carte — le tout à l'heure du marchand (->fuseau()).
 *
 * Sert à la liste des notifications (pages/_avis-liste) : la page, le panneau
 * de l'ordinateur, et l'écran de droite de l'ordinateur large, qui montre la
 * page en version téléphone (components/colonne-ecran).
 */
class AvisVue
{
    public const GENRES = [
        'encaissement' => ['icone' => 'money-in',     'fond' => 'bg-green-50 text-green-700'],
        'recu'         => ['icone' => 'money-in',     'fond' => 'bg-green-50 text-green-700'],
        'retrait'      => ['icone' => 'withdraw',     'fond' => 'bg-brand-50 text-ink'],
        'recharge'     => ['icone' => 'ui-depot',     'fond' => 'bg-brand-50 text-ink'],
        'transfert'    => ['icone' => 'ui-deplacer',  'fond' => 'bg-brand-50 text-ink'],
        'envoi'        => ['icone' => 'ui-envoyer',   'fond' => 'bg-brand-50 text-ink'],
        'epargne'      => ['icone' => 'coffre',       'fond' => 'bg-brand-50 text-ink'],
        'ajustement'   => ['icone' => 'transaction',  'fond' => 'bg-brand-50 text-ink'],
        'mouvement'    => ['icone' => 'transaction',  'fond' => 'bg-brand-50 text-ink'],
        // Les diffusions de l'administration.
        'message'      => ['icone' => 'notification', 'fond' => 'bg-brand-50 text-ink'],
        'promotion'    => ['icone' => 'price-label-11435474', 'fond' => 'bg-brand-300/40 text-ink'],
        'echec'        => ['icone' => null,           'fond' => 'bg-red-50 text-red-600'],
        'verification'         => ['sceau' => 'verifie',     'fond' => 'bg-brand-50'],
        'verification_refusee' => ['sceau' => 'non_verifie', 'fond' => 'bg-brand-50'],
        'partenaire'           => ['sceau' => 'partenaire',  'fond' => 'bg-brand-50'],
    ];

    /** Les tracés des boutons : corbeille, cloche barrée, cloche. */
    public const TRAIT = 'fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"';

    public const CORBEILLE = '<path d="M4 7h16M10 11v6M14 11v6M5.5 7l1 12a2 2 0 0 0 2 2h7a2 2 0 0 0 2-2l1-12M9 7V4.5A1.5 1.5 0 0 1 10.5 3h3A1.5 1.5 0 0 1 15 4.5V7"/>';

    public const CLOCHE_BARREE = '<path d="M6 8a6 6 0 0 1 9.8-4.6M18 8c0 7 3 9 3 9H9M13.7 21a2 2 0 0 1-3.4 0M3 3l18 18"/>';

    public const CLOCHE = '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9M13.7 21a2 2 0 0 1-3.4 0"/>';

    public static function genre(array $data): array
    {
        return self::GENRES[$data['genre'] ?? ''] ?? self::GENRES['mouvement'];
    }

    /** « Aujourd'hui », « Hier », « Cette semaine », puis « Septembre 2026 ». */
    public static function groupe(CarbonInterface $date): string
    {
        $maintenant = now()->fuseau();
        $d = $date->copy()->fuseau()->locale('fr');

        return match (true) {
            $d->isSameDay($maintenant)                                      => 'Aujourd’hui',
            $d->isSameDay($maintenant->copy()->subDay())                    => 'Hier',
            $d->greaterThan($maintenant->copy()->subDays(7)->startOfDay()) => 'Cette semaine',
            default                                                         => Str::ucfirst($d->isoFormat('MMMM YYYY')),
        };
    }

    /** « à l'instant », « 11:42 », « Lun. 09:15 », « 3 sept., 14:02 ». */
    public static function heure(CarbonInterface $date): string
    {
        $maintenant = now()->fuseau();
        $d = $date->copy()->fuseau()->locale('fr');
        if ($d->isSameDay($maintenant)) {
            return $maintenant->diffInMinutes($d, true) < 60
                ? $d->diffForHumans(['options' => CarbonInterface::JUST_NOW])
                : $d->format('H:i');
        }
        if ($d->isSameDay($maintenant->copy()->subDay())) {
            return $d->format('H:i');
        }

        return $d->greaterThan($maintenant->copy()->subDays(7)->startOfDay())
            ? Str::ucfirst($d->isoFormat('ddd HH:mm'))
            : $d->isoFormat('D MMM, HH:mm');
    }
}
