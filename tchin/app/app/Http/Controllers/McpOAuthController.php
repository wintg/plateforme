<?php

namespace App\Http\Controllers;

use App\Services\McpOAuth;
use App\Support\Relecture;
use App\Support\TchinPin;
use App\Support\TchinPinRefuse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Les adresses OAuth du serveur MCP marchand (20 oct. 2026) : métadonnées (RFC 9728 / RFC 8414),
 * enregistrement des clients (RFC 7591), page d'autorisation (connexion + Tchin PIN), jetons.
 */
class McpOAuthController extends Controller
{
    private static function base(): string
    {
        return rtrim(config('tchin.url', 'https://tchin.tech'), '/');
    }

    private static function json(array $d, int $code = 200): JsonResponse
    {
        return response()->json($d, $code, ['Access-Control-Allow-Origin' => '*', 'Cache-Control' => 'no-store'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /** RFC 9728 : la ressource protégée (le serveur MCP marchand) et qui l'autorise. */
    public function ressource(Request $request): JsonResponse
    {
        // Une seule adresse MCP (/mcp) ; /mcp/marchand reste un alias.
        return self::json([
            'resource' => self::base().(str_ends_with($request->path(), 'mcp/marchand') ? '/mcp/marchand' : (str_ends_with($request->path(), 'mcp/app') ? '/mcp/app' : '/mcp')),
            'authorization_servers' => [self::base()],
            'scopes_supported' => [McpOAuth::PORTEE, McpOAuth::LECTURE],
            'bearer_methods_supported' => ['header'],
            'resource_name' => 'Tchin',
            'resource_documentation' => 'https://doc.wintg.group/tchin/ia/',
        ]);
    }

    /** RFC 8414 : le serveur d'autorisation. */
    public function serveur(): JsonResponse
    {
        $b = self::base();

        return self::json([
            'issuer' => $b,
            'authorization_endpoint' => $b.'/oauth/autoriser',
            'token_endpoint' => $b.'/oauth/jeton',
            'registration_endpoint' => $b.'/oauth/enregistrer',
            'revocation_endpoint' => $b.'/oauth/revoquer',
            'scopes_supported' => [McpOAuth::PORTEE, McpOAuth::LECTURE],
            'response_types_supported' => ['code'],
            'grant_types_supported' => ['authorization_code', 'refresh_token'],
            'code_challenge_methods_supported' => ['S256'],
            'token_endpoint_auth_methods_supported' => ['none'],
            'service_documentation' => 'https://doc.wintg.group/tchin/ia/',
        ]);
    }

    public function options(): JsonResponse
    {
        return response()->json(null, 204, [
            'Access-Control-Allow-Origin' => '*', 'Access-Control-Allow-Methods' => 'GET, POST, OPTIONS',
            'Access-Control-Allow-Headers' => 'Content-Type, Authorization, Mcp-Protocol-Version',
        ]);
    }

    /** RFC 7591 : Claude, ChatGPT… s'enregistrent eux-mêmes. */
    public function enregistrer(Request $request): JsonResponse
    {
        try {
            return self::json(McpOAuth::enregistrer($request->json()->all() ?: $request->all()), 201);
        } catch (\InvalidArgumentException $e) {
            return self::json(['error' => 'invalid_client_metadata', 'error_description' => $e->getMessage()], 400);
        }
    }

    /** La page d'autorisation : connexion à Tchin si besoin, puis le marchand autorise avec son Tchin PIN. */
    public function autoriser(Request $request)
    {
        try {
            $client = McpOAuth::demande($request->query());
        } catch (\InvalidArgumentException $e) {
            return response()->view('mcp.autoriser', ['erreur' => $e->getMessage()], 400);
        }
        // Connecté à Tchin, ou le compte de relecture des annuaires (pages des IA seulement).
        $u = $request->user() ?? Relecture::session();
        if ($u && ! \App\Support\CompteActif::est($u)) {
            return response()->view('mcp.autoriser', ['erreur' => \App\Support\CompteActif::MESSAGE], 403);
        }
        $relecture = Relecture::est($u);
        // Une IA non vérifiée ne montre pas un nom de marque qui n'est pas le sien.
        $verifie = McpOAuth::verifie($client);
        $client = clone $client;
        $client->nom = McpOAuth::nomAffiche($client);

        return response()->view('mcp.autoriser', [
            'erreur' => null, 'client' => $client, 'user' => $u, 'relecture' => $relecture, 'verifie' => $verifie,
            'hote' => parse_url($request->query('redirect_uri'), PHP_URL_HOST),
            'pin' => $u ? ($relecture || TchinPin::defini($u)) : false,
            'kyc' => $u ? ($u->kyc_status ?? 'none') === 'approved' : false,
            'q' => $request->only(['client_id', 'redirect_uri', 'response_type', 'code_challenge', 'code_challenge_method', 'state', 'scope', 'resource']),
        ])->header('X-Frame-Options', 'DENY')->header('Content-Security-Policy', "frame-ancestors 'none'");
    }

    public function decider(Request $request)
    {
        $q = $request->only(['client_id', 'redirect_uri', 'response_type', 'code_challenge', 'code_challenge_method', 'state', 'scope', 'resource']);
        try {
            $client = McpOAuth::demande($q);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 400);
        }
        $retour = fn (array $p) => $q['redirect_uri'].(str_contains($q['redirect_uri'], '?') ? '&' : '?').http_build_query($p + array_filter(['state' => $q['state'] ?? null]));
        if ($request->input('decision') !== 'autoriser') {
            return response()->json(['ok' => true, 'redirect' => $retour(['error' => 'access_denied'])]);
        }
        $u = $request->user() ?? Relecture::session();
        if (! $u) {
            return response()->json(['ok' => false, 'message' => 'Connectez-vous d’abord.'], 401);
        }
        if (! \App\Support\CompteActif::pourIA($u)) {
            return response()->json(['ok' => false, 'message' => \App\Support\CompteActif::est($u) ? \App\Support\CompteActif::NON_VERIFIE : \App\Support\CompteActif::MESSAGE], 403);
        }
        // Le compte de relecture n'a pas de Tchin PIN : son mot de passe vient d'être vérifié.
        if (! Relecture::est($u)) {
            try {
                TchinPin::verifier($u, (string) $request->input('pin', ''));
            } catch (TchinPinRefuse $e) {
                return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
            }
        }

        return response()->json(['ok' => true, 'redirect' => $retour(['code' => McpOAuth::code($u, $client, $q, $request->boolean('lecture'))])]);
    }

    /** Le compte de relecture des annuaires : e-mail + mot de passe, ouvre seulement les pages des IA (pas le site connecté). */
    public function relecture(Request $request): JsonResponse
    {
        // 20 échecs en une heure, toutes adresses confondues : la connexion de relecture se ferme une heure (essais à la chaîne).
        if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts('relecture-echecs', 20)) {
            return response()->json(['ok' => false, 'message' => 'Connexion de relecture fermée pour une heure.'], 429);
        }
        $u = Relecture::verifier((string) $request->input('email', ''), (string) $request->input('mdp', ''));
        if (! $u) {
            \Illuminate\Support\Facades\RateLimiter::hit('relecture-echecs', 3600);
            \Illuminate\Support\Facades\Log::warning('mcp.relecture.refusee', ['ip' => $request->ip()]);
            if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts('relecture-echecs', 20) && \Illuminate\Support\Facades\Cache::add('relecture-alerte', 1, now()->addHour())) {
                try {
                    app(\App\Services\NotificationEquipe::class)->alerte('🔐 Compte de relecture : 20 mots de passe faux en une heure, connexion fermée une heure. Voir /wintg/annuaires.');
                } catch (\Throwable $e) {
                }
            }

            return response()->json(['ok' => false, 'message' => 'E-mail ou mot de passe incorrect.'], 422);
        }
        $request->session()->regenerate();
        $request->session()->put('ia_relecture', $u->id);
        \Illuminate\Support\Facades\Log::info('mcp.relecture.connectee', ['ip' => $request->ip()]);

        return response()->json(['ok' => true]);
    }

    /** Les jetons : code (PKCE) ou rafraîchissement. */
    public function jeton(Request $request): JsonResponse
    {
        $d = $request->all();
        try {
            $r = match ($d['grant_type'] ?? '') {
                'authorization_code' => McpOAuth::echanger($d),
                'refresh_token'      => McpOAuth::rafraichir($d),
                default              => throw new \InvalidArgumentException('unsupported_grant_type'),
            };
        } catch (\InvalidArgumentException $e) {
            return self::json(['error' => $e->getMessage() === 'unsupported_grant_type' ? 'unsupported_grant_type' : 'invalid_grant'], 400);
        }

        return self::json($r);
    }

    /** RFC 7009 : toujours 200, même pour un jeton inconnu. */
    public function revoquer(Request $request): JsonResponse
    {
        $t = (string) $request->input('token', '');
        $h = hash('sha256', $t);
        \Illuminate\Support\Facades\DB::table('mcp_jetons')->where('acces_hash', $h)->orWhere('rafraichir_hash', $h)
            ->update(['revoque_at' => now(), 'rafraichir_hash' => null, 'updated_at' => now()]);

        return self::json([]);
    }

    /** Depuis Tchin (page API) : couper l'accès d'une IA. */
    public function couper(Request $request)
    {
        McpOAuth::revoquer($request->user(), (string) $request->input('client_id'));

        return back()->with('ok', 'Accès retiré.');
    }
}
