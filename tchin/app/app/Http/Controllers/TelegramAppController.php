<?php

namespace App\Http\Controllers;

use App\Services\TelegramAssistant;
use App\Services\TelegramMiniApp;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * La mini app Telegram de Letou (4 nov. 2026, refaite à sa demande : « uniquement l'IA ») : une page qui ne montre que
 * l'assistant (pages/telegram-app), et ses appels. Chaque appel porte les initData signées par Telegram : c'est
 * l'identité, jamais une session ni un cookie (aucune autre page du site n'est ouverte). Le travail : TelegramMiniApp.
 */
class TelegramAppController extends Controller
{
    public function page()
    {
        // Telegram Web affiche la mini app dans un cadre : seule cette page l'accepte, et seulement de Telegram.
        return response()->view('pages.telegram-app')
            ->header('Content-Security-Policy', "frame-ancestors 'self' https://web.telegram.org https://*.telegram.org");
    }

    public function etat(Request $request)
    {
        [$tg, $c] = $this->qui($request);

        return response()->json(TelegramMiniApp::etat($c, $tg));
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

    /** Le code reçu : le compte est relié à ce Telegram (e-mail de sécurité), puis l'état. */
    public function verifier(Request $request)
    {
        [$tg, $c] = $this->qui($request);
        try {
            $u = TelegramAssistant::verifierConnexion($c, (string) $request->input('code'));
        } catch (\DomainException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
        TelegramAssistant::relier($c, $u);

        return response()->json(TelegramMiniApp::etat($c->fresh(), $tg));
    }

    /** Un message (et ses pièces jointes) : la réponse de Letou. */
    public function envoyer(Request $request)
    {
        @set_time_limit(180);
        [, $c] = $this->qui($request);
        $texte = mb_substr(trim(str_replace("\r\n", "\n", (string) $request->input('texte'))), 0, 6000);
        $fichiers = array_slice(array_values(array_filter((array) $request->file('fichiers', []))), 0, 10);

        return $this->seul($c, fn () => TelegramMiniApp::envoyer($c, $texte, $fichiers));
    }

    /** Oui ou Non sur une action (avec le Tchin PIN quand de l'argent sort), ou « Passer » une question. */
    public function action(Request $request)
    {
        @set_time_limit(180);
        [, $c] = $this->qui($request);

        return $this->seul($c, fn () => TelegramMiniApp::action($c, (int) $request->input('action'), $request->boolean('oui'), (string) $request->input('pin', '')));
    }

    /** La réponse à une question ou à une demande de code. */
    public function repondre(Request $request)
    {
        @set_time_limit(180);
        [, $c] = $this->qui($request);

        return $this->seul($c, fn () => TelegramMiniApp::repondre($c, (int) $request->input('action'), (string) $request->input('reponse')));
    }

    public function nouveau(Request $request)
    {
        [$tg, $c] = $this->qui($request);
        TelegramMiniApp::nouveau($c);

        return response()->json(TelegramMiniApp::etat($c->fresh(), $tg));
    }

    public function deconnexion(Request $request)
    {
        [$tg, $c] = $this->qui($request);
        TelegramMiniApp::deconnecter($c);

        return response()->json(TelegramMiniApp::etat($c->fresh(), $tg));
    }

    /** L'identité Telegram signée (initData), et sa ligne d'assistance. 401 sinon. */
    private function qui(Request $request): array
    {
        $tg = TelegramAssistant::initData((string) $request->input('init'));
        abort_unless($tg !== null, 401, 'Ouvrez Letou depuis Telegram.');

        return [$tg, TelegramAssistant::compteTelegram($tg)];
    }

    /** Une chose à la fois par personne (comme la discussion Telegram) ; une erreur lisible devient un message. */
    private function seul($c, callable $travail)
    {
        $verrou = Cache::lock('tg-chat:'.$c->chat_id, 240);
        try {
            $verrou->block(170);
        } catch (LockTimeoutException $e) {
            return response()->json(['ok' => false, 'message' => 'Je termine votre message précédent. Réessayez dans un instant.'], 429);
        }
        try {
            return response()->json(['ok' => true] + $travail());
        } catch (\DomainException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            Log::warning('telegram.app', ['compte' => $c->id, 'erreur' => Str::limit($e->getMessage(), 300), 'ligne' => basename($e->getFile()).':'.$e->getLine()]);

            return response()->json(['ok' => false, 'message' => 'Letou n’a pas pu répondre. Réessayez.'], 500);
        } finally {
            $verrou->release();
        }
    }
}
