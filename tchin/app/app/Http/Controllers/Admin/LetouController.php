<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LetouDiscussion;
use App\Models\LetouMessage;
use App\Models\LetouRessource;
use App\Models\Setting;
use App\Services\LetouAgent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Letou dans l'administration (21 oct. 2026) : ses ressources d'étude (données par l'admin : texte, PDF,
 * Word, Excel… ; ou apprises des discussions, à garder ou retirer) et ses réglages (modèles, voix).
 * Le modèle n'est jamais dit au marchand : Letou est Letou.
 */
class LetouController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $origine = in_array($request->query('origine'), ['admin', 'appris'], true) ? $request->query('origine') : null;
        $ressources = LetouRessource::query()
            ->when($origine, fn ($x) => $x->where('origine', $origine))
            ->when($q !== '', fn ($x) => $x->where(fn ($y) => $y->where('titre', 'like', '%'.$q.'%')->orWhere('contenu', 'like', '%'.$q.'%')))
            ->latest()->paginate(30)->withQueryString();

        return view('admin.letou', [
            'ressources' => $ressources, 'q' => $q, 'origine' => $origine,
            'compte' => ['admin' => LetouRessource::where('origine', 'admin')->count(), 'appris' => LetouRessource::where('origine', 'appris')->count()],
            'stats' => ['discussions' => LetouDiscussion::count(), 'messages' => LetouMessage::count(), 'marchands' => LetouDiscussion::distinct('user_id')->count('user_id')],
            'reglages' => ['live' => LetouAgent::modeleLive(), 'transcription' => LetouAgent::modeleVoix(), 'voix' => LetouAgent::voix()],
            'eleven' => ['cle' => filled(Setting::getSecret('elevenlabs_cle')), 'voix' => Setting::get('elevenlabs_voix'), 'modele' => Setting::get('elevenlabs_modele'),
                'panne' => \Illuminate\Support\Facades\Cache::has('voix-eleven-panne')],
            'cerveaux' => \App\Services\IA\Cerveau::etat(),
            'essais' => session('essais_ia'),
            'telegram' => ['pret' => \App\Services\TelegramAssistant::pret(), 'nom' => \App\Services\TelegramAssistant::nom(),
                'discussions' => \App\Models\TelegramCompte::count(), 'relies' => \App\Models\TelegramCompte::whereNotNull('user_id')->count(),
                'aujourdhui' => \App\Models\TelegramCompte::where('vu_le', '>=', today())->count()],
            'pret' => LetouAgent::pret(),
        ]);
    }

    public function reglages(Request $request)
    {
        // Les modèles de la discussion se règlent dans « Intelligences » (cerveaux) depuis le 9 nov. 2026.
        $d = $request->validate([
            'live' => 'nullable|string|max:60', 'transcription' => 'nullable|string|max:60',
            'voix' => 'nullable|in:alloy,ash,ballad,coral,echo,sage,shimmer,verse,marin,cedar',
        ]);
        Setting::put('letou_modele_live', trim((string) ($d['live'] ?? '')) ?: null);
        Setting::put('letou_modele_transcription', trim((string) ($d['transcription'] ?? '')) ?: null);
        Setting::put('letou_voix', $d['voix'] ?? null);

        return back()->with('ok', 'Réglages de Letou enregistrés.');
    }

    /**
     * Les intelligences de Letou (9 nov. 2026) : pour OpenAI, Claude et Gemini, la clé (gardée chiffrée, jamais
     * réaffichée, vide = inchangée), allumée ou coupée, et les modèles (vide = par défaut).
     */
    public function cerveaux(Request $request)
    {
        $regles = [];
        foreach (array_keys(\App\Services\IA\Cerveau::NOMS) as $f) {
            $regles += [$f.'_cle' => 'nullable|string|max:300', $f.'_actif' => 'nullable|boolean', $f.'_retirer' => 'nullable|boolean',
                $f.'_simple' => ['nullable', 'string', 'max:80', 'regex:/^[A-Za-z0-9._:-]+$/'], $f.'_difficile' => ['nullable', 'string', 'max:80', 'regex:/^[A-Za-z0-9._:-]+$/']];
        }
        $d = $request->validate($regles, ['regex' => 'Un nom de modèle : lettres, chiffres, « . », « - » et « _ » seulement.']);
        $reglages = ['openai' => ['letou_modele_chat', 'letou_modele_difficile'], 'claude' => ['ia_claude_modele', 'ia_claude_difficile'], 'gemini' => ['ia_gemini_modele', 'ia_gemini_difficile']];
        foreach (array_keys(\App\Services\IA\Cerveau::NOMS) as $f) {
            if ($request->boolean($f.'_retirer')) {
                Setting::putSecret($f.'_cle', null);
            } elseif (filled($d[$f.'_cle'] ?? null)) {
                Setting::putSecret($f.'_cle', trim($d[$f.'_cle']));
                \Illuminate\Support\Facades\Cache::forget('ia-panne:'.$f); // une nouvelle clé : on la réessaie tout de suite
            }
            Setting::put('ia_actif_'.$f, $request->boolean($f.'_actif') ? '1' : '0');
            Setting::put($reglages[$f][0], trim((string) ($d[$f.'_simple'] ?? '')) ?: null);
            Setting::put($reglages[$f][1], trim((string) ($d[$f.'_difficile'] ?? '')) ?: null);
        }

        return back()->with('ok', 'Intelligences de Letou enregistrées.');
    }

    /** Une petite question à chaque intelligence qui a une clé : elle répond, ou on sait pourquoi pas. */
    public function tester()
    {
        @set_time_limit(120);
        $essais = [];
        foreach (array_keys(\App\Services\IA\Cerveau::NOMS) as $f) {
            $essais[$f] = \App\Services\IA\Cerveau::tester($f);
        }

        return back()->with('essais_ia', $essais)->with('ok', 'Essai fait : le résultat est sous chaque intelligence.');
    }

    /** La voix ElevenLabs de Letou (3 nov. 2026) : la clé (gardée chiffrée, vide = inchangée), la voix clonée, le modèle. */
    public function eleven(Request $request)
    {
        $d = $request->validate([
            'cle' => 'nullable|string|max:200', 'voix' => ['nullable', 'string', 'max:60', 'regex:/^[A-Za-z0-9]+$/'],
            'modele' => ['nullable', 'string', 'max:40', 'regex:/^[a-z0-9_]+$/'], 'retirer' => 'nullable|boolean',
        ], ['voix.regex' => 'L’ID de la voix : lettres et chiffres seulement.']);
        if ($request->boolean('retirer')) {
            Setting::putSecret('elevenlabs_cle', null);
        } elseif (filled($d['cle'] ?? null)) {
            Setting::putSecret('elevenlabs_cle', trim($d['cle']));
            \Illuminate\Support\Facades\Cache::forget('voix-eleven-panne'); // une nouvelle clé : on la réessaie tout de suite
        }
        Setting::put('elevenlabs_voix', trim((string) ($d['voix'] ?? '')) ?: null);
        Setting::put('elevenlabs_modele', trim((string) ($d['modele'] ?? '')) ?: null);

        return back()->with('ok', 'Voix ElevenLabs enregistrée.');
    }

    /** L'assistance Telegram (4 nov. 2026) : le jeton du bot (chiffré, jamais réaffiché), puis le webhook branché. */
    public function telegram(Request $request)
    {
        $d = $request->validate(['jeton' => ['nullable', 'string', 'max:100', 'regex:/^\d{6,12}:[A-Za-z0-9_-]{30,60}$/'], 'retirer' => 'nullable|boolean'],
            ['jeton.regex' => 'Ce n’est pas un jeton de bot Telegram (des chiffres, « : », puis des lettres).']);
        if ($request->boolean('retirer')) {
            if (\App\Services\TelegramAssistant::pret()) {
                \App\Services\TelegramAssistant::api('deleteWebhook');
            }
            Setting::putSecret('telegram_assistant_token', null);

            return back()->with('ok', 'Assistant Telegram arrêté.');
        }
        if (filled($d['jeton'] ?? null)) {
            Setting::putSecret('telegram_assistant_token', trim($d['jeton']));
        }
        if (! \App\Services\TelegramAssistant::pret()) {
            return back()->withErrors(['jeton' => 'Collez le jeton du bot donné par @BotFather.']);
        }
        $r = \App\Services\TelegramAssistant::installer();

        return $r['ok'] ? back()->with('ok', $r['message']) : back()->withErrors(['jeton' => $r['message']]);
    }

    public function ajouter(Request $request)
    {
        $d = $request->validate([
            'titre' => 'required|string|max:160', 'contenu' => 'nullable|string|max:200000',
            'fichier' => 'nullable|file|max:30720|mimes:pdf,doc,docx,xls,xlsx,csv,txt,md,ppt,pptx,odt,ods,odp,rtf,json',
        ]);
        $contenu = trim((string) ($d['contenu'] ?? ''));
        $chemin = null;
        if ($request->hasFile('fichier')) {
            $f = $request->file('fichier');
            $ext = strtolower($f->getClientOriginalExtension());
            $chemin = $f->storeAs('letou-ressources', Str::random(24).'.'.$ext, 'local');
            // Un PDF est lu par la tâche letou:apprendre (pdftotext, qui ne tourne pas dans le site) ; le reste tout de suite.
            if ($ext !== 'pdf') {
                $lu = LetouAgent::lireDocument(Storage::disk('local')->path($chemin), $ext);
                $contenu = trim($contenu."\n\n".(string) $lu);
            }
        }
        if ($contenu === '' && ! $chemin) {
            return back()->withErrors(['contenu' => 'Écrivez le contenu ou joignez un fichier.'])->withInput();
        }
        LetouRessource::create(['titre' => trim($d['titre']), 'contenu' => $contenu, 'origine' => 'admin', 'fichier' => $chemin, 'actif' => true]);

        return back()->with('ok', $chemin && $contenu === '' ? 'Ressource ajoutée : le PDF sera lu dans quelques minutes.' : 'Ressource ajoutée.');
    }

    public function modifier(Request $request, LetouRessource $r)
    {
        $d = $request->validate(['titre' => 'required|string|max:160', 'contenu' => 'nullable|string|max:200000', 'actif' => 'nullable|boolean']);
        $r->update(['titre' => trim($d['titre']), 'contenu' => trim((string) ($d['contenu'] ?? $r->contenu)), 'actif' => $request->boolean('actif')]);

        return back()->with('ok', 'Ressource enregistrée.');
    }

    public function supprimer(LetouRessource $r)
    {
        if ($r->fichier) {
            Storage::disk('local')->delete($r->fichier);
        }
        $r->delete();

        return back()->with('ok', 'Ressource supprimée.');
    }
}
