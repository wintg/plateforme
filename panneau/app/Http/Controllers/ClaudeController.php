<?php

namespace App\Http\Controllers;

use App\Models\Reglage;
use App\Services\Alerte;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Le volet Claude : le panneau relaie vers le service local wintg-claude (127.0.0.1:7801, Agent SDK sous l'utilisateur wintg).
 * Une seule discussion, partagée par tous les administrateurs. La clé API Claude part du panneau à chaque message
 * (chiffrée dans la base, jamais affichée).
 */
class ClaudeController extends Controller
{
    public const CLE = 'claude_cle';

    private function service(int $delai = 15): PendingRequest
    {
        return Http::baseUrl((string) config('services.claude.url'))
            ->withHeaders(['x-wintg-secret' => (string) config('services.claude.secret')])
            ->acceptJson()
            ->connectTimeout(3)
            ->timeout($delai);
    }

    private function horsService(string $quoi, \Throwable|string $raison)
    {
        Log::warning("Service Claude ($quoi) : ".(is_string($raison) ? $raison : $raison->getMessage()));

        return response()->json(['erreur' => 'Le service Claude ne répond pas. Réessayez dans un instant.'], 503);
    }

    /** Le fil : les nouveaux événements depuis le numéro donné, ce que Claude est en train d'écrire, s'il travaille. */
    public function fil(Request $request)
    {
        $depuis = max(0, (int) $request->query('depuis', 0));
        $base = ['cle' => Reglage::existe(self::CLE), 'service' => false, 'evenements' => [], 'brouillon' => '', 'occupe' => false, 'attente' => 0];
        try {
            $r = $this->service(8)->get('/evenements', ['depuis' => $depuis]);
        } catch (ConnectionException) {
            return response()->json($base);
        }
        if (! $r->ok()) {
            return response()->json($base);
        }
        $d = $r->json();

        return response()->json([
            ...$base,
            'service' => true,
            'evenements' => $d['evenements'] ?? [],
            'brouillon' => (string) ($d['brouillon'] ?? ''),
            'occupe' => (bool) ($d['occupe'] ?? false),
            'attente' => (int) ($d['attente'] ?? 0),
        ]);
    }

    /** Un message pour Claude (texte et jusqu'à 5 images), signé du nom de l'administrateur. */
    public function envoyer(Request $request)
    {
        $request->validate([
            'texte' => ['nullable', 'string', 'max:20000'],
            'images' => ['nullable', 'array', 'max:5'],
            'images.*' => ['file', 'mimetypes:image/png,image/jpeg,image/gif,image/webp', 'max:5120'],
        ], [
            'images.max' => '5 images au plus.',
            'images.*.mimetypes' => 'Images PNG, JPEG, GIF ou WebP seulement.',
            'images.*.max' => 'Une image fait 5 Mo au plus.',
        ]);

        $texte = trim((string) $request->input('texte', ''));
        $fichiers = $request->file('images', []);
        if ($texte === '' && ! $fichiers) {
            return response()->json(['erreur' => 'Écrivez un message.'], 422);
        }
        $cle = Reglage::secret(self::CLE);
        if (! $cle) {
            return response()->json(['erreur' => "Ajoutez d'abord la clé API Claude dans la vue d'ensemble."], 409);
        }

        $images = array_map(fn ($f) => ['media_type' => $f->getMimeType(), 'data' => base64_encode($f->get())], $fichiers);
        try {
            $r = $this->service(40)->post('/message', [
                'texte' => $texte,
                'auteur' => $request->user()->affiche(),
                'cle' => $cle,
                'images' => $images,
            ]);
        } catch (ConnectionException $e) {
            return $this->horsService('message', $e);
        }

        return $r->ok() ? response()->json(['ok' => true])
            : response()->json(['erreur' => $r->json('erreur') ?: "Le message n'est pas parti."], $r->status() === 400 ? 422 : 502);
    }

    /** Réponse d'un administrateur à une demande de Claude : autoriser / refuser une action, ou répondre à ses questions. */
    public function decision(Request $request)
    {
        $d = $request->validate([
            'demande' => ['required', 'uuid'],
            'decision' => ['nullable', 'in:autoriser,refuser'],
            'reponses' => ['nullable', 'array', 'max:10'],
            'reponses.*' => ['string', 'max:2000'],
        ]);
        try {
            $r = $this->service()->post('/decision', [...$d, 'par' => $request->user()->affiche()]);
        } catch (ConnectionException $e) {
            return $this->horsService('décision', $e);
        }

        return $r->ok() ? response()->json(['ok' => true])
            : response()->json(['erreur' => $r->json('erreur') ?: 'Réponse non prise en compte.'], $r->status() === 404 ? 409 : 502);
    }

    /** Arrêter Claude au milieu de son travail. */
    public function arreter(Request $request)
    {
        try {
            $this->service()->post('/arreter', ['par' => $request->user()->affiche()]);
        } catch (ConnectionException $e) {
            return $this->horsService('arrêt', $e);
        }

        return response()->json(['ok' => true]);
    }

    /** Une image envoyée dans la discussion. */
    public function image(string $nom)
    {
        abort_unless(preg_match('/^[a-f0-9-]{36}\.(png|jpg|gif|webp)$/', $nom), 404);
        try {
            $r = $this->service()->get('/image/'.$nom);
        } catch (ConnectionException) {
            abort(503);
        }
        abort_unless($r->ok(), 404);

        return response($r->body(), 200, [
            'Content-Type' => $r->header('Content-Type') ?: 'application/octet-stream',
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** Section provisoire de la vue d'ensemble : coller la clé API Claude (gardée chiffrée, jamais réaffichée). */
    public function poserCle(Request $request)
    {
        $request->validate([
            'cle' => ['required', 'string', 'min:30', 'max:300', 'regex:/^sk-ant-[A-Za-z0-9_\-]+$/'],
        ], [
            'cle.required' => 'Collez la clé API.',
            'cle.min' => 'Cette clé est trop courte.',
            'cle.regex' => 'Une clé API Claude commence par « sk-ant- ».',
        ]);
        Reglage::poserSecret(self::CLE, $request->input('cle'), $request->user());
        Alerte::envoyer('🔑 Clé API Claude enregistrée par <b>'.Alerte::e($request->user()->affiche()).'</b>');

        return redirect()->route('tableau')->with('toast', 'Clé API Claude enregistrée.');
    }
}
