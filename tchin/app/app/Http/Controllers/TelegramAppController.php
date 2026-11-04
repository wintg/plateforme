<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\TelegramAssistant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * La mini app Telegram de Letou (4 nov. 2026) : le bouton « Letou » du bot ouvre tchin.tech/telegram/app dans Telegram.
 * Telegram signe l'identité de la personne (initData) : déjà reliée à un compte Tchin, elle entre directement dans
 * Letou (la page /letou, mêmes règles que le site) ; sinon elle se connecte ici (e-mail + code), une fois.
 * Les appels de la page ne passent pas par la session : l'identité vient des initData vérifiées à chaque appel.
 */
class TelegramAppController extends Controller
{
    public function page()
    {
        // Telegram Web affiche la mini app dans un cadre : seule cette page l'accepte, et seulement de Telegram.
        return response()->view('pages.telegram-app')
            ->header('Content-Security-Policy', "frame-ancestors 'self' https://web.telegram.org https://*.telegram.org");
    }

    /** La personne ouvre la mini app : déjà reliée, elle entre ; sinon, la connexion. */
    public function entrer(Request $request)
    {
        [$tg, $c] = $this->qui($request);
        $u = $c->user_id ? User::find($c->user_id) : null;
        if ($u && ! $u->closed_at) {
            return response()->json(['ok' => true, 'suite' => route('telegram.app.ouvrir', TelegramAssistant::jetonOuverture($u))]);
        }

        return response()->json(['ok' => true, 'connexion' => true, 'prenom' => (string) ($tg['first_name'] ?? '')]);
    }

    /** L'adresse e-mail : un code part si un compte existe (la réponse est la même sinon). */
    public function code(Request $request)
    {
        [, $c] = $this->qui($request);
        $email = strtolower(trim((string) $request->input('email')));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return response()->json(['ok' => false, 'message' => 'Cette adresse e-mail n’est pas valide.'], 422);
        }
        try {
            TelegramAssistant::codeConnexion($c, $email);
        } catch (\DomainException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 429);
        }

        return response()->json(['ok' => true, 'email' => TelegramAssistant::masquer($email)]);
    }

    /** Le code reçu : le compte est relié à ce Telegram, puis Letou s'ouvre. */
    public function verifier(Request $request)
    {
        [, $c] = $this->qui($request);
        try {
            $u = TelegramAssistant::verifierConnexion($c, (string) $request->input('code'));
        } catch (\DomainException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
        TelegramAssistant::relier($c, $u);

        return response()->json(['ok' => true, 'suite' => route('telegram.app.ouvrir', TelegramAssistant::jetonOuverture($u))]);
    }

    /** Le jeton d'ouverture (une fois, 2 minutes) : la session s'ouvre dans la mini app, puis Letou. */
    public function ouvrir(Request $request, string $jeton)
    {
        $id = Cache::pull('tg-app:'.$jeton);
        $u = $id ? User::find($id) : null;
        if (! $u || $u->closed_at) {
            return redirect()->route('telegram.app');
        }
        Auth::login($u);
        $request->session()->regenerate();
        session(['connecte_le' => time(), 'telegram_app' => true]);
        Log::info('telegram.app', ['user' => $u->id]);

        return redirect()->route('letou');
    }

    /** L'identité Telegram signée (initData), et sa ligne d'assistance. 401 sinon. */
    private function qui(Request $request): array
    {
        $tg = TelegramAssistant::initData((string) $request->input('init'));
        abort_unless($tg !== null, 401, 'Ouvrez Letou depuis Telegram.');

        return [$tg, TelegramAssistant::compteTelegram($tg)];
    }
}
