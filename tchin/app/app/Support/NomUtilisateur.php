<?php

namespace App\Support;

use Illuminate\Validation\Rule;

/**
 * Le nom d'utilisateur, qui fait le Tchin ID (« awa.diop@tchin ») : 3 à 30
 * caractères, lettres minuscules, chiffres, point ou tiret bas, ni au début
 * ni à la fin, jamais deux de suite. Unique. Le marchand le choisit dans son
 * profil ; l'administration peut le changer depuis sa fiche.
 */
class NomUtilisateur
{
    public const DOMAINE = '@tchin';

    /** Des noms qui pourraient faire croire à un message officiel. */
    public const RESERVES = [
        'admin', 'administrateur', 'administration', 'tchin', 'tchintech', 'support', 'aide', 'contact',
        'service', 'equipe', 'wintg', 'root', 'system', 'systeme', 'api', 'paiement', 'paiements',
        'banque', 'securite', 'officiel', 'moderateur', 'letou', 'kiakou', 'null', 'test',
    ];

    /** « @Awa.Diop@tchin » → « awa.diop ». */
    public static function normaliser(?string $saisie): string
    {
        $v = strtolower(trim((string) $saisie));
        $v = preg_replace('/'.preg_quote(self::DOMAINE, '/').'$/', '', $v);

        return ltrim($v, '@');
    }

    public static function regles(?int $ignorer = null): array
    {
        return [
            'required', 'string', 'min:3', 'max:30',
            'regex:/^[a-z0-9](?:[a-z0-9._]*[a-z0-9])?$/',
            'not_regex:/[._]{2}/',
            Rule::notIn(self::RESERVES),
            Rule::unique('users', 'username')->ignore($ignorer),
        ];
    }

    public static function messages(): array
    {
        return [
            'username.required'  => 'Choisissez un nom d’utilisateur.',
            'username.min'       => 'Le nom d’utilisateur fait au moins 3 caractères.',
            'username.max'       => 'Le nom d’utilisateur fait au plus 30 caractères.',
            'username.regex'     => 'Lettres, chiffres, point ou tiret bas seulement, sans commencer ni finir par un point.',
            'username.not_regex' => 'Pas deux points ou deux tirets bas de suite.',
            'username.not_in'    => 'Ce nom est réservé. Choisissez-en un autre.',
            'username.unique'    => 'Ce nom d’utilisateur est déjà pris.',
        ];
    }
}
