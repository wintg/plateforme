<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * L'accès d'une plateforme du groupe (letou, Kiakou) au compte Tchin d'un utilisateur (22 oct. 2026).
 *
 * À la connexion, la plateforme échange le jeton signé de /sso (ou de l'OTP) contre un jeton d'accès
 * « tpa_… » propre à cet utilisateur. Chaque appel porte les deux : la clé partagée (qui parle) et ce
 * jeton (pour qui). Une fuite de la base de la plateforme ne suffit donc pas, et l'utilisateur coupe
 * l'accès depuis Tchin (page API). Pas d'expiration : l'accès vit tant qu'il n'est pas coupé.
 *
 * L'accès ne donne que les outils de OutilsMarchand : jamais de retrait, d'envoi ni de réglage de sécurité.
 */
class AccesPartenaires
{
    public const PARTENAIRES = ['letou' => 'letou', 'kiakou' => 'Kiakou'];

    /** Ouvre un nouvel accès et rend le jeton en clair (montré une seule fois). */
    public static function ouvrir(User $u, string $partenaire): string
    {
        $jeton = 'tpa_'.Str::random(48);
        DB::table('acces_partenaires')->insert([
            'user_id' => $u->id, 'partenaire' => $partenaire, 'jeton_hash' => hash('sha256', $jeton),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        Log::info('partenaire.acces.ouvert', ['user' => $u->id, 'partenaire' => $partenaire]);

        return $jeton;
    }

    /** L'accès vivant derrière ce jeton, ou null. */
    public static function trouver(?string $jeton): ?object
    {
        if (! $jeton || ! str_starts_with($jeton, 'tpa_') || strlen($jeton) > 100) {
            return null;
        }
        $a = DB::table('acces_partenaires')->where('jeton_hash', hash('sha256', $jeton))->whereNull('revoque_at')->first();
        if ($a && (! $a->dernier_usage_at || now()->diffInMinutes($a->dernier_usage_at, true) >= 5)) {
            DB::table('acces_partenaires')->where('id', $a->id)->update(['dernier_usage_at' => now()]);
        }

        return $a;
    }

    /** Coupe un accès précis (la plateforme se déconnecte). */
    public static function fermer(int $id): void
    {
        DB::table('acces_partenaires')->where('id', $id)->whereNull('revoque_at')->update(['revoque_at' => now(), 'updated_at' => now()]);
    }

    /** Coupe tous les accès d'une plateforme à ce compte (depuis Tchin). */
    public static function revoquer(User $u, string $partenaire): int
    {
        Log::info('partenaire.acces.revoque', ['user' => $u->id, 'partenaire' => $partenaire]);

        return DB::table('acces_partenaires')->where('user_id', $u->id)->where('partenaire', $partenaire)->whereNull('revoque_at')
            ->update(['revoque_at' => now(), 'updated_at' => now()]);
    }

    /** Les plateformes branchées à ce compte, pour la page API. */
    public static function connexions(User $u): array
    {
        return DB::table('acces_partenaires')->where('user_id', $u->id)->whereNull('revoque_at')
            ->selectRaw('partenaire, max(coalesce(dernier_usage_at, created_at)) as vu')->groupBy('partenaire')->get()
            ->map(fn ($r) => ['partenaire' => $r->partenaire, 'nom' => self::PARTENAIRES[$r->partenaire] ?? $r->partenaire, 'vu' => $r->vu])
            ->all();
    }
}
