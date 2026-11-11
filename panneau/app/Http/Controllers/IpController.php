<?php

namespace App\Http\Controllers;

use App\Services\Alerte;
use App\Support\Adresses;
use App\Support\Reglages;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Adresses IP (l'équivalent du « Gestionnaire d'IP » de DirectAdmin, sans revente) : les adresses du serveur et leur
 * nom inverse, les adresses bloquées (débloquer, bloquer à la main) et les adresses de confiance (jamais bloquées).
 */
class IpController extends Controller
{
    public function index(Request $request)
    {
        $etat = Adresses::rafraichir(Adresses::etat(), $request->user());
        $hostinger = Adresses::hostinger();
        $adresses = [];
        foreach ($etat['serveur'] ?? [] as $a) {
            $h = $hostinger[strtolower((string) $a['adresse'])] ?? null;
            $ptr = $h['ptr'] ?? null;
            $adresses[$a['version']] ??= $a + [
                'id' => $h['id'] ?? null,
                'ptr' => $ptr,
                'confirme' => $ptr ? in_array(strtolower($a['adresse']), Adresses::resout($ptr, (int) $a['version']), true) : false,
                'domaines' => Adresses::domainesSur($a['adresse'], (int) $a['version']),
            ];
        }
        ksort($adresses);

        return view('ip.index', [
            'etat' => $etat,
            'adresses' => $adresses,
            'lu' => $etat ? Carbon::parse($etat['date']) : null,
            'monIp' => $request->ip(),
        ]);
    }

    /** Le nom inverse d'une adresse du serveur (chez Hostinger). */
    public function nomInverse(Request $request, int $version)
    {
        abort_unless(in_array($version, [4, 6], true), 404);
        $request->merge(['nom' => strtolower(rtrim(trim((string) $request->input('nom')), '.'))]);
        $d = $request->validateWithBag('ptr'.$version, ['nom' => ['required', 'string', 'max:253',
            'regex:/^(?=.{1,253}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/i']],
            ['nom.required' => 'Tapez un nom, comme mail.wintg.group.', 'nom.regex' => 'Un nom complet, comme mail.wintg.group.']);
        $etat = Adresses::etat();
        $adresse = collect($etat['serveur'] ?? [])->firstWhere('version', $version)['adresse'] ?? null;
        $id = $adresse ? (Adresses::hostinger()[strtolower($adresse)]['id'] ?? null) : null;
        if (! $id) {
            return back()->withInput()->withErrors(['nom' => 'Adresse introuvable chez Hostinger.'], 'ptr'.$version);
        }
        $nom = strtolower(rtrim($d['nom'], '.'));
        if ($e = Adresses::changerNomInverse($id, $nom)) {
            return back()->withInput()->withErrors(['nom' => $e], 'ptr'.$version);
        }
        Alerte::envoyer('🛰️ <b>'.Alerte::e($request->user()->affiche()).'</b> a changé le nom inverse de '.Alerte::e($adresse).' : <b>'.Alerte::e($nom).'</b>.');

        return redirect()->route('ip')->with('toast', 'Nom inverse de '.$adresse.' : '.$nom.'. Visible partout en quelques minutes.');
    }

    public function bloquer(Request $request)
    {
        $d = $request->validateWithBag('bloquer', [
            'adresse' => ['required', 'string', 'max:64'],
            'duree' => ['required', 'in:'.implode(',', array_keys(Adresses::DUREES))],
        ], ['adresse.required' => 'Tapez une adresse IP.', 'duree.in' => 'Durée inconnue.']);
        $a = Adresses::normaliser($d['adresse'], true);
        if (! $a) {
            return back()->withInput()->withErrors(['adresse' => 'Une adresse IP publique, ou une plage (/16 au plus large en IPv4, /32 en IPv6).'], 'bloquer');
        }

        return $this->envoyer($request, ['action' => 'bloquer', 'adresse' => $a, 'duree' => $d['duree']], 'bloquer',
            'a bloqué '.$a.' ('.Adresses::DUREES[$d['duree']].')');
    }

    public function debloquer(Request $request)
    {
        $a = Adresses::normaliser((string) $request->query('a'));
        abort_unless($a, 404);

        return $this->envoyer($request, ['action' => 'debloquer', 'adresse' => $a], null, 'a débloqué '.$a);
    }

    public function ajouterConfiance(Request $request)
    {
        $d = $request->validateWithBag('confiance', [
            'adresse' => ['required', 'string', 'max:64'],
            'nom' => ['nullable', 'string', 'max:40', "regex:/^[\\pL\\pN '.,()-]*$/u"],
        ], ['adresse.required' => 'Tapez une adresse IP.', 'nom.regex' => 'Le nom : lettres, chiffres et espaces.', 'nom.max' => 'Le nom : 40 caractères au plus.']);
        $a = Adresses::normaliser($d['adresse']);
        if (! $a) {
            return back()->withInput()->withErrors(['adresse' => 'Une adresse IP, ou une plage (/16 au plus large en IPv4, /32 en IPv6).'], 'confiance');
        }

        return $this->envoyer($request, ['action' => 'confiance_ajouter', 'adresse' => $a, 'nom' => trim((string) ($d['nom'] ?? ''))], 'confiance',
            'a ajouté '.$a.' aux adresses de confiance');
    }

    public function retirerConfiance(Request $request)
    {
        $a = Adresses::normaliser((string) $request->query('a'));
        abort_unless($a, 404);

        return $this->envoyer($request, ['action' => 'confiance_retirer', 'adresse' => $a], null, 'a retiré '.$a.' des adresses de confiance');
    }

    /** Dépose la demande pour wintg-reglages (root), attend la réponse, prévient le groupe. */
    private function envoyer(Request $request, array $demande, ?string $sac, string $alerte)
    {
        $moi = $request->user();
        $id = Reglages::deposer(['ip' => $demande], $moi);
        if (! $id) {
            return back()->with('toast_erreur', 'Le serveur ne reçoit pas encore les demandes (installation à faire).');
        }
        $r = Reglages::attendre($id, 20);
        if (! $r) {
            return redirect()->route('ip')->with('toast', 'Demande envoyée : le serveur la traite dans un instant.');
        }
        $message = implode(' · ', array_slice((array) ($r['messages'] ?? []), 0, 2));
        if (empty($r['ok'])) {
            return $sac ? back()->withInput()->withErrors(['adresse' => $message], $sac) : back()->with('toast_erreur', $message);
        }
        Alerte::envoyer('🛡️ <b>'.Alerte::e($moi->affiche()).'</b> '.Alerte::e($alerte).'.');

        return redirect()->route('ip')->with('toast', $message);
    }
}
