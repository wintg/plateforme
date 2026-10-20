<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Les locaux de Tchin : adresse, position et heures d'ouverture.
 *
 * Tout vit dans les réglages, saisi depuis l'administration (« Locaux »). Tant
 * que l'interrupteur est coupé, rien ne paraît sur le site : on prépare tout à
 * l'avance, et on publie d'un geste le jour de l'ouverture.
 *
 * Ces heures sont celles du LIEU. Le contact en ligne, lui, est ouvert en
 * permanence : la page Contact ne doit jamais laisser croire le contraire.
 */
class Locaux
{
    public const CLE_ACTIF       = 'locaux_actif';
    public const CLE_ADRESSE     = 'locaux_adresse';
    public const CLE_COORDONNEES = 'locaux_coordonnees';
    public const CLE_HORAIRES    = 'locaux_horaires';

    /** Numérotation ISO-8601 : 1 = lundi … 7 = dimanche. */
    public const JOURS = [
        1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi',
        5 => 'Vendredi', 6 => 'Samedi', 7 => 'Dimanche',
    ];

    /** « latitude, longitude » — par exemple « 6.1319, 1.2228 ». */
    public const MOTIF_COORDONNEES = '/^\s*-?\d{1,2}(\.\d+)?\s*,\s*-?\d{1,3}(\.\d+)?\s*$/';

    public static function actif(): bool
    {
        return (bool) Setting::get(self::CLE_ACTIF, '');
    }

    public static function adresse(): string
    {
        return trim((string) Setting::get(self::CLE_ADRESSE, ''));
    }

    public static function coordonnees(): string
    {
        return trim((string) Setting::get(self::CLE_COORDONNEES, ''));
    }

    /**
     * Les heures, jour par jour : `[1 => ['ouvert' => bool, 'de' => '08:30', 'a' => '16:30'], …]`.
     *
     * Tant que rien n'est enregistré, ce sont celles qu'affichait l'ancienne
     * page Contact : l'administrateur part d'une base, pas d'un formulaire vide.
     */
    public static function horaires(): array
    {
        $base = self::parDefaut();
        $enregistre = json_decode((string) Setting::get(self::CLE_HORAIRES, ''), true);

        if (! is_array($enregistre)) {
            return $base;
        }

        foreach ($base as $jour => $defaut) {
            $h = $enregistre[$jour] ?? null;

            if (is_array($h)) {
                $base[$jour] = [
                    'ouvert' => (bool) ($h['ouvert'] ?? false),
                    'de'     => (string) ($h['de'] ?? $defaut['de']),
                    'a'      => (string) ($h['a'] ?? $defaut['a']),
                ];
            }
        }

        return $base;
    }

    public static function parDefaut(): array
    {
        $semaine = ['ouvert' => true,  'de' => '08:30', 'a' => '16:30'];
        $ferme   = ['ouvert' => false, 'de' => '08:30', 'a' => '16:30'];

        return [
            1 => $semaine, 2 => $semaine, 3 => $semaine, 4 => $semaine,
            5 => ['ouvert' => true, 'de' => '08:30', 'a' => '14:30'],
            6 => $ferme, 7 => $ferme,
        ];
    }

    /**
     * La semaine prête à afficher : nom du jour, heures lisibles (null si
     * fermé), et le jour courant.
     *
     * Le jour se lit à l'heure de Lomé — GMT, celle de la plupart des pays
     * couverts. Le serveur, lui, tourne en UTC.
     */
    public static function semaine(): array
    {
        $aujourdhui = (int) now('Africa/Lome')->isoWeekday();

        $semaine = [];
        foreach (self::horaires() as $jour => $h) {
            $semaine[] = [
                'nom'        => self::JOURS[$jour],
                'heures'     => $h['ouvert'] ? self::heure($h['de']).' – '.self::heure($h['a']) : null,
                'aujourdhui' => $jour === $aujourdhui,
            ];
        }

        return $semaine;
    }

    /**
     * Les heures regroupées : des jours qui se suivent aux mêmes heures ne font
     * qu'une ligne. « Lundi – jeudi · 8h30 – 16h30 » plutôt que quatre fois la
     * même chose.
     *
     * Rend `[['jours' => 'Lundi – jeudi', 'heures' => '8h30 – 16h30' | null], …]`.
     */
    public static function plages(): array
    {
        $plages = [];

        foreach (self::horaires() as $jour => $h) {
            $heures = $h['ouvert'] ? self::heure($h['de']).' – '.self::heure($h['a']) : null;
            $derniere = array_key_last($plages);

            if ($derniere !== null
                && $plages[$derniere]['heures'] === $heures
                && $plages[$derniere]['jusqua'] === $jour - 1) {
                $plages[$derniere]['jusqua'] = $jour;
            } else {
                $plages[] = ['depuis' => $jour, 'jusqua' => $jour, 'heures' => $heures];
            }
        }

        return array_map(fn ($p) => [
            'jours'  => $p['depuis'] === $p['jusqua']
                ? self::JOURS[$p['depuis']]
                : self::JOURS[$p['depuis']].' – '.mb_strtolower(self::JOURS[$p['jusqua']]),
            'heures' => $p['heures'],
        ], $plages);
    }

    /**
     * Le jour même, à l'heure de Lomé : ouvert ou non, et à quelles heures.
     *
     * Ce sont les heures du jour, pas un « ouvert en ce moment » : on n'annonce
     * rien qu'on ne sache vraiment.
     */
    public static function aujourdhui(): array
    {
        $h = self::horaires()[(int) now('Africa/Lome')->isoWeekday()];

        return [
            'ouvert' => $h['ouvert'],
            'heures' => $h['ouvert'] ? self::heure($h['de']).' – '.self::heure($h['a']) : null,
        ];
    }

    /** « 08:30 » → « 8h30 », « 16:00 » → « 16h ». */
    public static function heure(string $hhmm): string
    {
        [$h, $m] = array_pad(explode(':', $hhmm), 2, '00');

        return (int) $h.'h'.($m === '00' ? '' : $m);
    }

    /** La carte intégrée : par coordonnées si on les a — le repère est exact —, sinon par l'adresse. */
    public static function carte(): ?string
    {
        $cible = self::cible();

        return $cible === '' ? null : 'https://maps.google.com/maps?q='.rawurlencode($cible).'&z=16&output=embed';
    }

    /** Le lien « Itinéraire » : ouvre Google Maps, ou son application sur téléphone. */
    public static function itineraire(): ?string
    {
        $cible = self::cible();

        return $cible === '' ? null : 'https://www.google.com/maps/dir/?api=1&destination='.rawurlencode($cible);
    }

    protected static function cible(): string
    {
        $coordonnees = preg_replace('/\s+/', '', self::coordonnees());

        return $coordonnees !== '' ? $coordonnees : trim(preg_replace('/\s+/', ' ', self::adresse()));
    }

    /**
     * Les règles du formulaire d'administration.
     *
     * Un jour fermé n'est pas contrôlé : ses heures sont gardées telles quelles
     * pour le jour où il rouvre, même incomplètes. L'adresse n'est exigée qu'au
     * moment de publier.
     */
    public static function regles(): array
    {
        $regles = [
            'actif'       => ['nullable', 'boolean'],
            'adresse'     => ['nullable', 'required_if_accepted:actif', 'string', 'max:500'],
            'coordonnees' => ['nullable', 'string', 'max:60', 'regex:'.self::MOTIF_COORDONNEES],
        ];

        foreach (array_keys(self::JOURS) as $jour) {
            $ouvert = "horaires.$jour.ouvert";

            $regles[$ouvert]              = ['nullable', 'boolean'];
            $regles["horaires.$jour.de"]  = ["exclude_unless:$ouvert,1", 'required', 'date_format:H:i'];
            $regles["horaires.$jour.a"]   = ["exclude_unless:$ouvert,1", 'required', 'date_format:H:i', "after:horaires.$jour.de"];
        }

        return $regles;
    }

    public static function messages(): array
    {
        return [
            'adresse.required_if_accepted' => 'Indiquez l’adresse avant d’afficher les locaux sur le site.',
            'adresse.max'                  => 'L’adresse ne doit pas dépasser 500 caractères.',
            'coordonnees.regex'            => 'Format attendu : latitude, longitude — par exemple 6.1319, 1.2228.',
            'horaires.*.de.required'       => 'Indiquez l’heure d’ouverture.',
            'horaires.*.a.required'        => 'Indiquez l’heure de fermeture.',
            'horaires.*.de.date_format'    => 'Heure invalide.',
            'horaires.*.a.date_format'     => 'Heure invalide.',
            'horaires.*.a.after'           => 'La fermeture doit venir après l’ouverture.',
        ];
    }

    /** Enregistre des données déjà validées par `regles()`. */
    public static function enregistrer(array $donnees): void
    {
        $actuels = self::horaires();

        $horaires = [];
        foreach (array_keys(self::JOURS) as $jour) {
            $h = (array) ($donnees['horaires'][$jour] ?? []);
            $ouvert = ! empty($h['ouvert']);

            $horaires[$jour] = [
                'ouvert' => $ouvert,
                // Un jour fermé garde ses heures : on le rouvre sans les retaper.
                'de' => $ouvert ? (string) $h['de'] : $actuels[$jour]['de'],
                'a'  => $ouvert ? (string) $h['a'] : $actuels[$jour]['a'],
            ];
        }

        Setting::put(self::CLE_ADRESSE, trim((string) ($donnees['adresse'] ?? '')));
        Setting::put(self::CLE_COORDONNEES, trim((string) ($donnees['coordonnees'] ?? '')));
        Setting::put(self::CLE_HORAIRES, json_encode($horaires));
        Setting::put(self::CLE_ACTIF, ! empty($donnees['actif']) ? '1' : '');
    }
}
