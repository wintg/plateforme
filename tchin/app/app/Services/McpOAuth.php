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

    /** Les adresses de retour des IA connues : Claude, ChatGPT, et les outils qui rappellent sur la machine (Claude Code, Codex, Cursor, VS Code). */
    public const HOTES_CONNUS = ['claude.ai', 'claude.com', 'chatgpt.com', 'chat.openai.com', 'platform.openai.com', 'localhost', '127.0.0.1', 'vscode.dev', 'insiders.vscode.dev'];

    /** Les noms qu'une IA non vérifiée ne peut pas afficher (on ne se fait pas passer pour ChatGPT ou Tchin). */
    private const MARQUES = '/chat\s*gpt|openai|claude|anthropic|tchin|letou|wintg|gemini|google|copilot|microsoft|cursor|mistral|meta|whatsapp/i';

    /** Toutes ses adresses de retour sont celles d'une IA connue. */
    public static function verifie(object $client): bool
    {
        $uris = (array) ($client->redirect_uris ?? []);
        foreach ($uris as $u) {
            if (! in_array(strtolower((string) parse_url($u, PHP_URL_HOST)), self::HOTES_CONNUS, true)) {
                return false;
            }
        }

        return $uris !== [];
    }

    /** Le nom montré à l'utilisateur : celui de l'IA si elle est vérifiée ; sinon jamais une marque connue. */
    public static function nomAffiche(object $client): string
    {
        $nom = (string) ($client->nom ?? 'Assistant IA');

        return self::verifie($client) || ! preg_match(self::MARQUES, $nom) ? $nom : 'Application non vérifiée';
    }

    /** La portée du jeton vérifié par marchand() (dans cette requête). */
    public static string $portee = self::PORTEE;

    /** Le client (l'IA) du jeton vérifié par marchand(), dans cette requête. */
    public static ?string $client = null;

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
        \App\Support\CompteActif::exigerPourIA($u);
        // Une IA non vérifiée (adresse de retour inconnue) n'a jamais que la lecture seule.
        $lecture = $lecture || ! self::verifie($client);
        $nouvelle = ! DB::table('mcp_jetons')->where('user_id', $u->id)->where('client_id', $client->client_id)->exists();
        $code = Str::random(48);
        Cache::put('mcp-code:'.hash('sha256', $code), [
            'client_id' => $client->client_id, 'user_id' => $u->id, 'redirect_uri' => (string) $q['redirect_uri'],
            'challenge' => (string) $q['code_challenge'], 'portee' => $lecture ? self::LECTURE : self::PORTEE,
            'ressource' => self::ressource($q['resource'] ?? null),
        ], now()->addMinutes(10));
        Log::info('mcp.oauth.autorise', ['user' => $u->id, 'client' => $client->client_id, 'nom' => $client->nom, 'verifie' => self::verifie($client)]);
        // Le titulaire est prévenu par e-mail de chaque nouvelle IA : si ce n'est pas lui, il coupe l'accès.
        if ($nouvelle && ! \App\Support\Relecture::est($u) && $u->email) {
            try {
                $hote = (string) parse_url((string) $q['redirect_uri'], PHP_URL_HOST);
                \Illuminate\Support\Facades\Mail::to($u->email)->queue(new \App\Mail\MessageAdmin($u, 'Une IA a été connectée à votre compte Tchin',
                    'L’application « '.self::nomAffiche($client).' » (retour vers '.$hote.') vient d’être autorisée à accéder à votre compte Tchin'
                    .($lecture ? ', en lecture seule' : '').', le '.now()->fuseau()->locale('fr')->translatedFormat('j F Y à H:i').".\n\n"
                    .'Si c’est vous, il n’y a rien à faire. Si ce n’est pas vous, coupez cet accès tout de suite dans Tchin, page API, rubrique Serveur MCP, '
                    .'puis changez votre Tchin PIN dans Paramètres. Tchin ne vous demandera jamais votre Tchin PIN ni un code par message.',
                    route('api'), 'Voir les IA connectées'));
            } catch (\Throwable $e) {
                Log::warning('mcp.oauth.mail', ['erreur' => $e->getMessage()]);
            }
        }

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

        return self::emettre((int) $rec['user_id'], $rec['client_id'], $rec['portee'] ?? self::PORTEE, $rec['ressource'] ?? null);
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
        if (! \App\Support\CompteActif::pourIA(User::find($j->user_id))) {
            throw new \InvalidArgumentException('invalid_grant'); // compte suspendu, fermé ou non vérifié : plus de nouveau jeton
        }

        return self::emettre((int) $j->user_id, $j->client_id, $j->portee === self::LECTURE ? self::LECTURE : self::PORTEE, $j->ressource ?? null);
    }

    /** L'adresse MCP pour laquelle le jeton est demandé (RFC 8707), parmi les nôtres ; /mcp/marchand vaut /mcp. */
    public static function ressource(?string $r): ?string
    {
        $base = rtrim(config('tchin.url', 'https://tchin.tech'), '/');
        $r = rtrim((string) $r, '/');

        return match ($r) {
            $base.'/mcp/app' => $base.'/mcp/app',
            $base.'/mcp', $base.'/mcp/marchand' => $base.'/mcp',
            default => null,
        };
    }

    private static function emettre(int $userId, string $clientId, string $portee = self::PORTEE, ?string $ressource = null): array
    {
        $acces = 'tch_mcp_'.Str::random(48);
        $rafraichir = 'tch_mcr_'.Str::random(48);
        DB::table('mcp_jetons')->insert([
            'user_id' => $userId, 'client_id' => $clientId,
            'acces_hash' => hash('sha256', $acces), 'acces_expire_at' => now()->addSeconds(self::ACCES_SECONDES),
            'rafraichir_hash' => hash('sha256', $rafraichir), 'rafraichir_expire_at' => now()->addDays(self::RAFRAICHIR_JOURS),
            'portee' => $portee, 'ressource' => $ressource, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return ['access_token' => $acces, 'token_type' => 'Bearer', 'expires_in' => self::ACCES_SECONDES, 'refresh_token' => $rafraichir, 'scope' => $portee];
    }

    /** Le marchand derrière un jeton d'accès valable, ou null. */
    public static function marchand(?string $bearer, ?string $ressource = null): ?User
    {
        if (! $bearer || ! str_starts_with($bearer, 'tch_mcp_')) {
            return null;
        }
        $j = DB::table('mcp_jetons')->where('acces_hash', hash('sha256', $bearer))->first();
        if (! $j || $j->revoque_at || now()->greaterThan($j->acces_expire_at)) {
            return null;
        }
        // Un jeton donné pour une adresse ne sert pas sur l'autre (l'édition annuaire n'ouvre pas le serveur complet).
        if ($ressource !== null && ! empty($j->ressource) && rtrim($j->ressource, '/') !== rtrim($ressource, '/')) {
            return null;
        }
        $u = User::find($j->user_id);
        if (! $u || $u->blocked || $u->closed_at) {
            return null;
        }
        self::$portee = $j->portee === self::LECTURE ? self::LECTURE : self::PORTEE;
        self::$client = $j->client_id;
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
