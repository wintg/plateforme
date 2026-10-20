<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * OAuth 2.1 du serveur MCP marchand (20 oct. 2026) : enregistrement des clients (RFC 7591), code
 * d'autorisation avec PKCE S256 obligatoire, jetons d'accès d'une heure et jetons de rafraîchissement de
 * 30 jours, à usage unique (rotation). Rien n'est gardé en clair : seulement l'empreinte SHA-256.
 *
 * Le marchand autorise sur tchin.tech (connecté, avec son Tchin PIN) : voir McpOAuthController.
 */
class McpOAuth
{
    public const ACCES_SECONDES = 3600;

    public const RAFRAICHIR_JOURS = 30;

    public const PORTEE = 'marchand';

    /** Lecture seule : l'IA lit le compte, ne crée ni ne modifie rien. */
    public const LECTURE = 'marchand.lecture';

    /** La portée du jeton vérifié par marchand() (dans cette requête). */
    public static string $portee = self::PORTEE;

    /** Enregistrer un client (Claude, ChatGPT…). Lève \InvalidArgumentException. */
    public static function enregistrer(array $d): array
    {
        $uris = array_values(array_filter((array) ($d['redirect_uris'] ?? []), 'is_string'));
        if (! $uris || count($uris) > 10) {
            throw new \InvalidArgumentException('redirect_uris manquant.');
        }
        foreach ($uris as $u) {
            if (! self::uriAcceptee($u)) {
                throw new \InvalidArgumentException('redirect_uri refusée : '.$u);
            }
        }
        $nom = trim(Str::limit(strip_tags((string) ($d['client_name'] ?? 'Assistant IA')), 100, '')) ?: 'Assistant IA';
        $id = 'mcp_'.Str::lower(Str::random(32));
        DB::table('mcp_clients')->insert(['client_id' => $id, 'nom' => $nom, 'redirect_uris' => json_encode($uris), 'created_at' => now(), 'updated_at' => now()]);
        Log::info('mcp.oauth.client', ['client' => $id, 'nom' => $nom, 'uris' => $uris]);

        return [
            'client_id' => $id, 'client_id_issued_at' => time(), 'client_name' => $nom, 'redirect_uris' => $uris,
            'grant_types' => ['authorization_code', 'refresh_token'], 'response_types' => ['code'],
            'token_endpoint_auth_method' => 'none', 'scope' => self::PORTEE,
        ];
    }

    /** HTTPS, ou une adresse locale de développement ; jamais javascript:, data:… */
    private static function uriAcceptee(string $u): bool
    {
        $p = parse_url($u);
        if (! $p || empty($p['scheme']) || empty($p['host']) || isset($p['fragment'])) {
            return false;
        }
        if ($p['scheme'] === 'https') {
            return true;
        }

        return $p['scheme'] === 'http' && in_array($p['host'], ['localhost', '127.0.0.1'], true);
    }

    public static function client(string $clientId): ?object
    {
        $c = DB::table('mcp_clients')->where('client_id', $clientId)->first();
        if ($c) {
            $c->redirect_uris = json_decode($c->redirect_uris, true) ?: [];
        }

        return $c;
    }

    /** Vérifie une demande d'autorisation ; rend le client. Lève \InvalidArgumentException. */
    public static function demande(array $q): object
    {
        $c = self::client((string) ($q['client_id'] ?? ''));
        if (! $c) {
            throw new \InvalidArgumentException('Application inconnue.');
        }
        if (! in_array((string) ($q['redirect_uri'] ?? ''), $c->redirect_uris, true)) {
            throw new \InvalidArgumentException('Adresse de retour inconnue.');
        }
        if (($q['response_type'] ?? '') !== 'code') {
            throw new \InvalidArgumentException('response_type doit valoir code.');
        }
        if (($q['code_challenge_method'] ?? '') !== 'S256' || ! preg_match('/^[A-Za-z0-9_-]{43,128}$/', (string) ($q['code_challenge'] ?? ''))) {
            throw new \InvalidArgumentException('PKCE S256 obligatoire.');
        }

        return $c;
    }

    /** Le marchand a autorisé : un code à usage unique, valable 10 minutes. */
    public static function code(User $u, object $client, array $q, bool $lecture = false): string
    {
        $code = Str::random(48);
        Cache::put('mcp-code:'.hash('sha256', $code), [
            'client_id' => $client->client_id, 'user_id' => $u->id, 'redirect_uri' => (string) $q['redirect_uri'],
            'challenge' => (string) $q['code_challenge'], 'portee' => $lecture ? self::LECTURE : self::PORTEE,
        ], now()->addMinutes(10));
        Log::info('mcp.oauth.autorise', ['user' => $u->id, 'client' => $client->client_id, 'nom' => $client->nom]);

        return $code;
    }

    /** Échange du code (PKCE) contre les jetons. Lève \InvalidArgumentException. */
    public static function echanger(array $d): array
    {
        $rec = Cache::pull('mcp-code:'.hash('sha256', (string) ($d['code'] ?? '')));
        if (! $rec) {
            throw new \InvalidArgumentException('invalid_grant');
        }
        $verif = (string) ($d['code_verifier'] ?? '');
        $attendu = rtrim(strtr(base64_encode(hash('sha256', $verif, true)), '+/', '-_'), '=');
        if (! hash_equals($rec['challenge'], $attendu)
            || ($d['client_id'] ?? '') !== $rec['client_id']
            || ($d['redirect_uri'] ?? $rec['redirect_uri']) !== $rec['redirect_uri']) {
            throw new \InvalidArgumentException('invalid_grant');
        }

        return self::emettre((int) $rec['user_id'], $rec['client_id'], $rec['portee'] ?? self::PORTEE);
    }

    /** Rafraîchir : le jeton est à usage unique ; un jeton déjà utilisé révoque tout l'accès (vol possible). */
    public static function rafraichir(array $d): array
    {
        $h = hash('sha256', (string) ($d['refresh_token'] ?? ''));
        $j = DB::table('mcp_jetons')->where('rafraichir_hash', $h)->first();
        if (! $j || $j->revoque_at || now()->greaterThan($j->rafraichir_expire_at) || ($d['client_id'] ?? $j->client_id) !== $j->client_id) {
            throw new \InvalidArgumentException('invalid_grant');
        }
        DB::table('mcp_jetons')->where('id', $j->id)->update(['rafraichir_hash' => null, 'revoque_at' => now(), 'updated_at' => now()]);

        return self::emettre((int) $j->user_id, $j->client_id, $j->portee === self::LECTURE ? self::LECTURE : self::PORTEE);
    }

    private static function emettre(int $userId, string $clientId, string $portee = self::PORTEE): array
    {
        $acces = 'tch_mcp_'.Str::random(48);
        $rafraichir = 'tch_mcr_'.Str::random(48);
        DB::table('mcp_jetons')->insert([
            'user_id' => $userId, 'client_id' => $clientId,
            'acces_hash' => hash('sha256', $acces), 'acces_expire_at' => now()->addSeconds(self::ACCES_SECONDES),
            'rafraichir_hash' => hash('sha256', $rafraichir), 'rafraichir_expire_at' => now()->addDays(self::RAFRAICHIR_JOURS),
            'portee' => $portee, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return ['access_token' => $acces, 'token_type' => 'Bearer', 'expires_in' => self::ACCES_SECONDES, 'refresh_token' => $rafraichir, 'scope' => $portee];
    }

    /** Le marchand derrière un jeton d'accès valable, ou null. */
    public static function marchand(?string $bearer): ?User
    {
        if (! $bearer || ! str_starts_with($bearer, 'tch_mcp_')) {
            return null;
        }
        $j = DB::table('mcp_jetons')->where('acces_hash', hash('sha256', $bearer))->first();
        if (! $j || $j->revoque_at || now()->greaterThan($j->acces_expire_at)) {
            return null;
        }
        $u = User::find($j->user_id);
        if (! $u || $u->blocked || $u->closed_at) {
            return null;
        }
        self::$portee = $j->portee === self::LECTURE ? self::LECTURE : self::PORTEE;
        if (! $j->dernier_usage_at || now()->diffInMinutes($j->dernier_usage_at, true) >= 5) {
            DB::table('mcp_jetons')->where('id', $j->id)->update(['dernier_usage_at' => now()]);
        }

        return $u;
    }

    /** Les IA branchées à ce compte (une ligne par application). */
    public static function connexions(User $u): array
    {
        return DB::table('mcp_jetons as j')->join('mcp_clients as c', 'c.client_id', '=', 'j.client_id')
            ->where('j.user_id', $u->id)->whereNull('j.revoque_at')->where('j.rafraichir_expire_at', '>', now())
            ->groupBy('j.client_id', 'c.nom')
            ->selectRaw('j.client_id, c.nom, max(coalesce(j.dernier_usage_at, j.created_at)) as dernier')
            ->orderByDesc('dernier')->get()->map(fn ($r) => ['client_id' => $r->client_id, 'nom' => $r->nom, 'dernier' => $r->dernier])->all();
    }

    /** Couper l'accès d'une IA à ce compte (tous ses jetons). */
    public static function revoquer(User $u, string $clientId): int
    {
        Log::info('mcp.oauth.revoque', ['user' => $u->id, 'client' => $clientId]);

        return DB::table('mcp_jetons')->where('user_id', $u->id)->where('client_id', $clientId)->whereNull('revoque_at')
            ->update(['revoque_at' => now(), 'rafraichir_hash' => null, 'updated_at' => now()]);
    }
}
