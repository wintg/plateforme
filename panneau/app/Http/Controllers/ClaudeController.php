<?php

namespace App\Http\Controllers;

use App\Models\Reglage;
use App\Services\Alerte;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\HeaderUtils;

/**
 * Le volet Claude : le panneau relaie vers le service local wintg-claude (127.0.0.1:7801, Agent SDK sous l'utilisateur wintg).
 * Une seule discussion, partagée par tous les administrateurs. La clé API Claude (chiffrée dans la base, jamais affichée)
 * part avec les messages et chaque minute (battement), pour les tâches planifiées.
 */
class ClaudeController extends Controller
{
    public const CLE = 'claude_cle';

    public const EFFORTS = ['low', 'medium', 'high', 'xhigh', 'max'];

    public const MODES = ['default', 'acceptEdits', 'plan', 'auto'];

    public const FREQUENCES = ['semaine', '2semaines', 'mois', '3mois'];

    /** Les connecteurs qui ont besoin d'un jeton, et la forme attendue de ce jeton. */
    public const CONNECTEURS = ['github', 'hostinger'];

    private const FORMES = [
        'github' => '/^(github_pat_[A-Za-z0-9_]{20,250}|gh[pousr]_[A-Za-z0-9]{30,250})$/',
        'hostinger' => '/^[A-Za-z0-9._\-]{20,300}$/',
    ];

    private function service(int $delai = 15): PendingRequest
    {
        return Http::baseUrl((string) config('services.claude.url'))
            ->withHeaders(['x-wintg-secret' => (string) config('services.claude.secret')])
            ->acceptJson()
            ->connectTimeout(3)
            ->timeout($delai);
    }

    private function horsService(string $quoi, \Throwable $raison)
    {
        Log::warning("Service Claude ($quoi) : ".$raison->getMessage());

        return response()->json(['erreur' => 'Le service Claude ne répond pas. Réessayez dans un instant.'], 503);
    }

    /** Relais simple vers le service (réponse JSON telle quelle, codes d'erreur traduits). */
    private function relais(string $methode, string $chemin, array $donnees = [], int $delai = 15)
    {
        try {
            $r = $methode === 'GET' ? $this->service($delai)->get($chemin, $donnees) : $this->service($delai)->post($chemin, $donnees);
        } catch (ConnectionException $e) {
            return $this->horsService($chemin, $e);
        }
        $statut = $r->successful() ? 200 : match ($r->status()) { 400 => 422, 404 => 404, 409 => 409, default => 502 };

        return response()->json($r->json() ?? ['erreur' => 'Réponse illisible du service.'], $statut);
    }

    private function cle(): ?string
    {
        return Reglage::secret(self::CLE);
    }

    /** Les jetons des connecteurs (GitHub, Hostinger), en clair pour le service seulement ; '' quand il n'y en a pas. */
    public static function jetons(): array
    {
        return array_map(fn ($service) => (string) Reglage::secret('jeton_'.$service), array_combine(self::CONNECTEURS, self::CONNECTEURS));
    }

    private function sansCle()
    {
        return response()->json(['erreur' => 'La clé API Claude manque (php artisan panneau:claude-cle sur le serveur).'], 409);
    }

    /** Le fil : nouveaux événements, ce que Claude écrit, s'il travaille, les réglages communs, la tâche en cours. */
    public function fil(Request $request)
    {
        $base = ['cle' => Reglage::existe(self::CLE), 'service' => false, 'evenements' => [], 'brouillon' => '', 'occupe' => false, 'attente' => 0, 'reglages' => null, 'tache' => null];
        try {
            $r = $this->service(8)->get('/evenements', ['depuis' => max(0, (int) $request->query('depuis', 0))]);
        } catch (ConnectionException) {
            return response()->json($base);
        }
        if (! $r->ok()) {
            return response()->json($base);
        }

        return response()->json([...$base, ...array_intersect_key($r->json() ?? [], $base), 'service' => true, 'cle' => $base['cle']]);
    }

    /** Un message pour Claude : texte et jusqu'à 10 fichiers de tout type, signé du nom de l'administrateur. */
    public function envoyer(Request $request)
    {
        $request->validate([
            'texte' => ['nullable', 'string', 'max:20000'],
            'fichiers' => ['nullable', 'array', 'max:10'],
            'fichiers.*' => ['file', 'max:20480'],
        ], [
            'fichiers.max' => '10 fichiers au plus.',
            'fichiers.*.max' => 'Un fichier fait 20 Mo au plus.',
            'fichiers.*.file' => 'Un fichier n\'a pas pu être envoyé.',
        ]);

        $texte = trim((string) $request->input('texte', ''));
        $fichiers = $request->file('fichiers', []);
        if ($texte === '' && ! $fichiers) {
            return response()->json(['erreur' => 'Écrivez un message.'], 422);
        }
        $cle = $this->cle();
        if (! $cle) {
            return $this->sansCle();
        }

        $joints = array_map(fn ($f) => [
            'nom' => $f->getClientOriginalName(),
            'type' => $f->getMimeType(),
            'data' => base64_encode($f->get()),
        ], $fichiers);

        return $this->relais('POST', '/message', [
            'texte' => $texte, 'auteur' => $request->user()->affiche(), 'cle' => $cle, 'jetons' => self::jetons(), 'fichiers' => $joints,
        ], 120);
    }

    /** Réponse d'un administrateur à une demande de Claude : autoriser / refuser, ou répondre à ses questions. */
    public function decision(Request $request)
    {
        $d = $request->validate([
            'demande' => ['required', 'uuid'],
            'decision' => ['nullable', 'in:autoriser,refuser'],
            'message' => ['nullable', 'string', 'max:2000'],
            'reponses' => ['nullable', 'array', 'max:10'],
            'reponses.*' => ['string', 'max:2000'],
        ]);

        return $this->relais('POST', '/decision', [...$d, 'par' => $request->user()->affiche()]);
    }

    public function arreter(Request $request)
    {
        return $this->relais('POST', '/arreter', ['par' => $request->user()->affiche()]);
    }

    /** Modèle, effort, mode d'autorisation, mémoire : communs à tous les administrateurs. */
    public function reglages(Request $request)
    {
        $d = $request->validate([
            'modele' => ['nullable', 'string', 'max:80', 'regex:/^claude-[a-z0-9.\-]+$/'],
            'libelle' => ['nullable', 'string', 'max:80'],
            'effort' => ['nullable', 'in:'.implode(',', self::EFFORTS)],
            'mode' => ['nullable', 'in:'.implode(',', self::MODES)],
            'memoire' => ['nullable', 'boolean'],
            'sensibles' => ['nullable', 'boolean'],
        ]);
        foreach (['memoire', 'sensibles'] as $b) {
            if (array_key_exists($b, $d) && $d[$b] !== null) {
                $d[$b] = (bool) $d[$b];
            }
        }

        return $this->relais('POST', '/reglages', [...array_filter($d, fn ($v) => $v !== null), 'par' => $request->user()->affiche()]);
    }

    /** Les modèles disponibles, lus par l'API d'Anthropic (gardés une heure). */
    public function modeles()
    {
        $cle = $this->cle();
        if (! $cle) {
            return $this->sansCle();
        }
        $liste = Cache::get('claude-modeles');
        if (! $liste) {
            try {
                $r = $this->service(20)->post('/modeles', ['cle' => $cle]);
            } catch (ConnectionException $e) {
                return $this->horsService('modèles', $e);
            }
            $liste = $r->ok() ? ($r->json('modeles') ?? []) : [];
            if (! $liste) {
                return response()->json(['erreur' => $r->json('erreur') ?: 'Liste des modèles indisponible.'], 502);
            }
            Cache::put('claude-modeles', $liste, 3600);
        }

        return response()->json(['modeles' => $liste]);
    }

    public function utilisation()
    {
        return $this->relais('GET', '/utilisation');
    }

    public function taches()
    {
        return $this->relais('GET', '/taches');
    }

    public function modifierTache(Request $request, string $id)
    {
        $d = $request->validate([
            'actif' => ['nullable', 'boolean'],
            'frequence' => ['nullable', 'in:'.implode(',', self::FREQUENCES)],
        ]);
        $d = array_filter($d, fn ($v) => $v !== null);
        if (isset($d['actif'])) {
            $d['actif'] = (bool) $d['actif'];
        }

        return $this->relais('POST', '/taches/modifier', [...$d, 'id' => $id, 'par' => $request->user()->affiche()]);
    }

    public function lancerTache(Request $request, string $id)
    {
        $cle = $this->cle();

        return $cle ? $this->relais('POST', '/taches/lancer', ['id' => $id, 'cle' => $cle, 'par' => $request->user()->affiche()]) : $this->sansCle();
    }

    public function arreterTache(Request $request)
    {
        return $this->relais('POST', '/taches/arreter', ['par' => $request->user()->affiche()]);
    }

    public function memoire()
    {
        return $this->relais('GET', '/memoire');
    }

    public function genererMemoire(Request $request)
    {
        $cle = $this->cle();

        return $cle ? $this->relais('POST', '/memoire/generer', ['cle' => $cle, 'par' => $request->user()->affiche()]) : $this->sansCle();
    }

    /** Les connecteurs : ceux qui sont prévus, leur état au dernier démarrage, les jetons présents (jamais leur valeur). */
    public function connecteurs()
    {
        $presents = array_map(fn ($service) => Reglage::existe('jeton_'.$service), array_combine(self::CONNECTEURS, self::CONNECTEURS));
        try {
            $r = $this->service(8)->get('/connecteurs');
            $d = $r->ok() ? ($r->json() ?? []) : [];
        } catch (ConnectionException) {
            $d = [];
        }

        return response()->json(['prevus' => $d['prevus'] ?? [], 'derniers' => $d['derniers'] ?? [], 'jetons' => $presents, 'service' => (bool) $d]);
    }

    /** Poser (ou retirer, jeton vide) le jeton d'un connecteur : chiffré, jamais réaffiché, donné tout de suite au service. */
    public function poserJeton(Request $request)
    {
        $d = $request->validate([
            'service' => ['required', 'in:'.implode(',', self::CONNECTEURS)],
            'jeton' => ['nullable', 'string', 'max:300'],
        ]);
        $jeton = trim((string) ($d['jeton'] ?? ''));
        $nom = ['github' => 'GitHub', 'hostinger' => 'Hostinger'][$d['service']];
        if ($jeton === '') {
            Reglage::where('cle', 'jeton_'.$d['service'])->delete();
            Alerte::envoyer("🔌 Jeton $nom retiré du volet Claude par <b>".Alerte::e($request->user()->affiche()).'</b>');
        } else {
            if (! preg_match(self::FORMES[$d['service']], $jeton)) {
                return response()->json(['erreur' => $d['service'] === 'github'
                    ? 'Un jeton GitHub commence par « github_pat_ » ou « ghp_ ».'
                    : 'Ce jeton Hostinger ne semble pas valide.'], 422);
            }
            Reglage::poserSecret('jeton_'.$d['service'], $jeton, $request->user());
            Alerte::envoyer("🔌 Jeton $nom enregistré dans le volet Claude par <b>".Alerte::e($request->user()->affiche()).'</b>');
        }
        try {
            $this->service(8)->post('/cle', ['cle' => (string) $this->cle(), 'jetons' => self::jetons()]);
        } catch (ConnectionException) {
            // Le battement le redonnera dans la minute
        }

        return response()->json(['ok' => true]);
    }

    /** Un fichier joint (envois/) ou créé par Claude (sorties/). Les en-têtes de Caddy l'isolent (bac à sable). */
    public function fichier(Request $request, string $id)
    {
        abort_unless(preg_match('#^(envois|sorties)/[^\x00-\x1f\x5c]+$#u', $id) && ! str_contains($id, '..'), 404);
        try {
            $r = $this->service(60)->get('/fichier', ['id' => $id]);
        } catch (ConnectionException) {
            abort(503);
        }
        abort_unless($r->ok(), 404);
        $type = $r->header('Content-Type') ?: 'application/octet-stream';
        $affichable = preg_match('#^(image/(png|jpeg|gif|webp|svg\+xml)|text/(html|plain|csv|markdown)|application/(json|pdf))#', $type);
        $nom = preg_replace('/^[a-f0-9]{8}-/', '', basename($id));
        $disposition = ($affichable && ! $request->boolean('telecharger')) ? 'inline' : 'attachment';

        return response($r->body(), 200, [
            'Content-Type' => $type,
            'Content-Disposition' => HeaderUtils::makeDisposition($disposition, $nom, preg_replace('/[^A-Za-z0-9._\-]+/', '_', Str::ascii($nom)) ?: 'fichier'),
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** Une image envoyée avec la première version du volet. */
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
}
