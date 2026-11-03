<?php

namespace App\Support;

/**
 * Le masquage des données personnelles sur tout ce qui sort vers une IA (1er nov. 2026) : serveur MCP (ChatGPT,
 * Claude…) et Letou (son prestataire de modèle). Les numéros de téléphone gardent 3 chiffres au début et 2 à la fin,
 * les e-mails 2 lettres et leur domaine, les noms de clients leur prénom et une initiale. Les montants (nombres, ou
 * « 15 000 F » en groupes de trois), les adresses tchin.tech, les références et les dates ne sont pas touchés.
 */
class MasqueDonnees
{
    /** Clés techniques : jamais masquées (adresses, codes, références, dates). */
    private const LIBRES = ['numero_test', 'email_test', 'url', 'adresse', 'code', 'token', 'reference', 'reference_fournisseur', 'demande', 'date', 'quand', 'cree_le',
        'mis_a_jour_le', 'paye_le', 'page', 'fichier', 'lien_code', 'du', 'au', 'mois', 'membre_depuis', 'image', 'logo', 'cle_publique',
        'base_api', 'source', 'prochaine', 'prochaine_echeance', 'limite', 'fin', 'tchin_id', 'id', 'drapeau', 'jeton', 'suivi'];

    /** Clés qui portent le nom d'une personne (client d'un marchand). */
    private const NOMS = ['client', 'customer_name', 'nom_client'];

    public static function appliquer(mixed $d, ?string $cle = null): mixed
    {
        if (is_array($d)) {
            foreach ($d as $k => $v) {
                $d[$k] = self::appliquer($v, is_string($k) ? $k : $cle);
            }

            return $d;
        }
        if (! is_string($d) || in_array($cle, self::LIBRES, true) || str_starts_with($d, 'https://') || str_starts_with($d, 'data:')) {
            return $d;
        }
        if (in_array($cle, self::NOMS, true)) {
            return self::nom($d);
        }

        return self::texte($d);
    }

    /** E-mails et numéros de téléphone dans un texte. */
    public static function texte(string $t): string
    {
        $t = (string) preg_replace_callback('/\b([A-Za-z0-9._%+-]{1,64})@([A-Za-z0-9-]+(\.[A-Za-z0-9-]+)+)\b/', fn ($m) => mb_substr($m[1], 0, 2).'•••@'.$m[2], $t);
        // Numéros : 8 à 15 chiffres d'affilée (avec ou sans +), ou par paires (« 90 11 22 33 », « +228 90 11 22 33 »).
        $t = (string) preg_replace_callback('/(?<![\w\/.#-])(\+?\d{8,15}|(\+\d{3}[\s.]?)?\d{2}([\s.]\d{2}){3,5})(?![\w\/])/', function ($m) {
            $c = preg_replace('/\D/', '', $m[0]);

            return (str_starts_with($m[0], '+') ? '+' : '').substr($c, 0, 3).'•••'.substr($c, -2);
        }, $t);

        return $t;
    }

    /** « Awa Kossi Mensah » → « Awa K. ». */
    public static function nom(string $n): string
    {
        $p = preg_split('/\s+/u', trim($n)) ?: [];
        if (count($p) <= 1) {
            return $p[0] ?? '';
        }

        return $p[0].' '.mb_strtoupper(mb_substr($p[1], 0, 1)).'.';
    }
}
