<?php

namespace App\Http\Controllers;

use App\Services\Alerte;
use App\Support\Dns;
use App\Support\Httpd;
use App\Support\Pdns;
use App\Support\ServeursNoms;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Administration DNS : les domaines du compte Hostinger et leurs enregistrements (ajouter, modifier, supprimer),
 * vérifiés par Hostinger avant d'être enregistrés ; les sauvegardes automatiques de la zone peuvent être remises.
 */
class DnsController extends Controller
{
    public function index()
    {
        $domaines = Dns::domaines();
        foreach ($domaines ?? [] as $i => $d) {
            $domaines[$i]['serveurs'] = Dns::serveurs($d['domaine']);
            $domaines[$i]['adresses'] = Dns::adresses($d['domaine']);
        }

        // Les domaines qui ont déjà un site dans Caddy ici (sinon « Mettre ici » enverrait les visiteurs vers une erreur)
        $sitesIci = collect(Httpd::sites())->flatMap(fn ($s) => $s['adresses'] ?? [])->map(fn ($a) => strtolower($a))->all();

        return view('dns.index', ['domaines' => $domaines, 'ip' => config('serveurs.nouveau.ip'), 'sitesIci' => $sitesIci]);
    }

    public function afficher(string $domaine)
    {
        abort_unless(Dns::connu($domaine), 404);
        $serveurs = Dns::serveurs($domaine);
        // Zone, sauvegardes et fiche lues en même temps et affichées sans attendre (Dns::page)
        $page = Dns::page($domaine);
        $lignes = $page['lignes'] ?? Dns::zone($domaine);

        return view('dns.domaine', [
            'domaine' => $domaine,
            'fiche' => collect(Dns::domaines())->firstWhere('domaine', $domaine),
            'lignes' => $lignes,
            'erreurZone' => Dns::$erreur,
            'sauvegardes' => $page['sauvegardes'] ?? [],
            'serveurs' => $serveurs,
            'chezHostinger' => Dns::zoneActive($serveurs),
            'nosServeurs' => $serveurs !== [] && collect($serveurs)->every(fn ($s) => ServeursNoms::estNotre($s)),
            // Fenêtre « Serveurs de noms » : ceux déclarés chez Hostinger, la paire Hostinger du domaine, les nôtres
            'nsDeclares' => ServeursNoms::declares($domaine, $page['fiche'] ?? null),
            'nsHostinger' => ServeursNoms::paireHostinger($domaine),
            'nsNotres' => ServeursNoms::notres(),
            'ip' => ['A' => config('serveurs.nouveau.ip'), 'AAAA' => config('serveurs.nouveau.ipv6')],
            'plan' => $lignes === null ? [] : Dns::plan($domaine, $lignes, (string) config('serveurs.nouveau.ip'), config('serveurs.nouveau.ipv6')),
            'ailleurs' => collect($lignes ?? [])->where('nom', '@')->where('type', 'A')->pluck('valeur')->all(),
            'siteCaddy' => collect(Httpd::sites())->contains(fn ($s) => in_array($domaine, $s['adresses'] ?? [], true)),
        ]);
    }

    /** Ajouter un enregistrement, ou le modifier (« ancien » = celui qu'on remplace). */
    public function enregistrer(Request $request, string $domaine)
    {
        abort_unless(Dns::connu($domaine), 404);
        $d = $request->validateWithBag('dns', [
            'type' => ['required', 'in:'.implode(',', Dns::TYPES)],
            'nom' => ['nullable', 'string', 'max:253'],
            'valeur' => ['required', 'string', 'max:2100'],
            'ttl' => ['required', 'in:'.implode(',', array_keys(Dns::TTL))],
            'ancien' => ['nullable', 'string', 'max:3000'],
        ], ['valeur.required' => 'La valeur est vide.', 'type.in' => 'Type inconnu.', 'ttl.in' => 'Durée inconnue.', 'type.required' => 'Choisissez un type.']);

        $nom = Dns::nom((string) ($d['nom'] ?? '@'), $domaine);
        if ($nom === null) {
            return $this->refus('Nom : lettres, chiffres, tirets et points, comme www ou mail (@ = le domaine lui-même).');
        }
        [$valeur, $erreur] = Dns::preparer($d['type'], $d['valeur'], $nom);
        if ($erreur) {
            return $this->refus($erreur);
        }
        $ttl = (int) $d['ttl'];
        $lignes = Dns::zone($domaine);
        if ($lignes === null) {
            return $this->refus(Dns::$erreur ?? 'Zone illisible.');
        }
        $groupe = fn ($n, $t) => collect($lignes)->where('nom', $n)->where('type', $t)->pluck('valeur')->all();

        $ancien = $this->cle($d['ancien'] ?? null);
        if ($ancien && ! collect($lignes)->contains(fn ($l) => [$l['nom'], $l['type'], $l['valeur']] === $ancien)) {
            return $this->refus('Cet enregistrement a changé entre-temps : rechargez la page.');
        }

        // Un CNAME est seul sur son nom, et jamais à la racine (Hostinger ne le vérifie pas)
        $autres = collect($lignes)->where('nom', $nom)->reject(fn ($l) => $ancien && [$l['nom'], $l['type'], $l['valeur']] === $ancien);
        if ($d['type'] === 'CNAME' && $nom === '@') {
            return $this->refus('À la racine (@), utilisez ALIAS au lieu de CNAME.');
        }
        if ($d['type'] === 'CNAME' && $autres->where('type', '!=', 'CNAME')->isNotEmpty()) {
            return $this->refus('Un CNAME doit être seul sur son nom : « '.$nom.' » a déjà d’autres enregistrements.');
        }
        if ($d['type'] !== 'CNAME' && $autres->where('type', 'CNAME')->isNotEmpty()) {
            return $this->refus('« '.$nom.' » est un CNAME : modifiez-le ou supprimez-le d’abord.');
        }
        if ($d['type'] === 'CNAME' && $autres->where('type', 'CNAME')->isNotEmpty()) {
            return $this->refus('« '.$nom.' » a déjà un CNAME : modifiez-le plutôt.');
        }

        $nouveau = $groupe($nom, $d['type']);
        if ($ancien && [$ancien[0], $ancien[1]] === [$nom, $d['type']]) {
            $nouveau = array_values(array_diff($nouveau, [$ancien[2]]));
        } elseif (in_array($valeur, $nouveau, true)) {
            return $this->refus('Cet enregistrement existe déjà.');
        }
        $nouveau[] = $valeur;

        if ($ancien && [$ancien[0], $ancien[1]] !== [$nom, $d['type']]) {
            // Changement de nom ou de type : le nouveau est vérifié avant de retirer l'ancien
            if ($e = Dns::validerGroupe($domaine, $nom, $d['type'], $ttl, $nouveau)) {
                return $this->refus($e);
            }
            $reste = array_values(array_diff($groupe($ancien[0], $ancien[1]), [$ancien[2]]));
            $ttlAncien = collect($lignes)->where('nom', $ancien[0])->where('type', $ancien[1])->first()['ttl'] ?? 14400;
            if ($e = Dns::ecrireGroupe($domaine, $ancien[0], $ancien[1], $ttlAncien, $reste)) {
                return $this->refus($e);
            }
        }
        if ($e = Dns::ecrireGroupe($domaine, $nom, $d['type'], $ttl, $nouveau)) {
            return $this->refus($e);
        }

        $quoi = $d['type'].' '.$nom.' → '.Dns::afficher($d['type'], $valeur);
        $this->alerter($request, $domaine, ($ancien ? 'a modifié' : 'a ajouté').' : '.$quoi);

        return redirect()->route('dns.domaine', $domaine)
            ->with('toast', ($ancien ? 'Enregistrement modifié' : 'Enregistrement ajouté').' : visible partout d’ici '.Dns::TTL[$ttl].' au plus.');
    }

    public function supprimer(Request $request, string $domaine)
    {
        abort_unless(Dns::connu($domaine), 404);
        $cle = $this->cle((string) $request->query('e'));
        $lignes = Dns::zone($domaine);
        abort_unless($cle && $lignes !== null, 404);
        $ligne = collect($lignes)->first(fn ($l) => [$l['nom'], $l['type'], $l['valeur']] === $cle);
        if (! $ligne) {
            return back()->with('toast_erreur', 'Cet enregistrement n’existe plus : rechargez la page.');
        }
        $reste = collect($lignes)->where('nom', $ligne['nom'])->where('type', $ligne['type'])->pluck('valeur')
            ->reject(fn ($v) => $v === $ligne['valeur'])->values()->all();
        if ($e = Dns::ecrireGroupe($domaine, $ligne['nom'], $ligne['type'], $ligne['ttl'], $reste)) {
            return back()->with('toast_erreur', $e);
        }
        $this->alerter($request, $domaine, 'a supprimé : '.$ligne['type'].' '.$ligne['nom'].' → '.Dns::afficher($ligne['type'], $ligne['valeur']));

        return redirect()->route('dns.domaine', $domaine)->with('toast', 'Enregistrement supprimé.');
    }

    /** « Mettre sur ce serveur » : @, www et * pointent ici (TTL 5 min) ; les e-mails ne changent pas. */
    public function ceServeur(Request $request, string $domaine)
    {
        abort_unless(Dns::connu($domaine), 404);
        if (! Dns::zoneActive(Dns::serveurs($domaine))) {
            return back()->with('toast_erreur', 'Les serveurs DNS de ce domaine ne sont ni ceux de Hostinger ni les nôtres : rien n’est changé.');
        }
        $lignes = Dns::zone($domaine);
        if ($lignes === null) {
            return back()->with('toast_erreur', Dns::$erreur ?? 'Zone illisible.');
        }
        $plan = Dns::plan($domaine, $lignes, (string) config('serveurs.nouveau.ip'), config('serveurs.nouveau.ipv6'));
        if ($plan === []) {
            return redirect()->route('dns.domaine', $domaine)->with('toast', 'Ce domaine est déjà sur ce serveur.');
        }
        // Tout est vérifié par Hostinger avant d'écrire quoi que ce soit
        foreach ($plan as [$n, $t, , $apres]) {
            if ($apres && ($e = Dns::validerGroupe($domaine, $n, $t, Dns::TTL_SERVEUR, $apres))) {
                return back()->with('toast_erreur', $t.' '.$n.' : '.$e);
            }
        }
        $faits = [];
        foreach ($plan as $etape) {
            [$n, $t, , $apres] = $etape;
            if ($e = Dns::ecrireGroupe($domaine, $n, $t, Dns::TTL_SERVEUR, $apres)) {
                $this->alerter($request, $domaine, 'a commencé à mettre le domaine sur ce serveur : '.implode(' ; ', $faits ?: ['rien']).' (arrêt : '.$t.' '.$n.')');

                return redirect()->route('dns.domaine', $domaine)
                    ->with('toast_erreur', 'Arrêt sur '.$t.' '.$n.' : '.$e.($faits ? ' (déjà fait : '.count($faits).' changement(s))' : ''));
            }
            $faits[] = Dns::decrirePlan($etape);
        }
        Cache::forget('dns-a-'.$domaine);
        $this->alerter($request, $domaine, 'a mis le domaine sur ce serveur : '.implode(' ; ', $faits));

        return redirect()->route('dns.domaine', $domaine)
            ->with('toast', Dns::lisible($domaine).' pointe vers ce serveur : la plupart des visiteurs suivent en quelques minutes.');
    }

    public function restaurer(Request $request, string $domaine, int $id)
    {
        abort_unless(Dns::connu($domaine), 404);
        $s = collect(Dns::sauvegardes($domaine))->firstWhere('id', $id);
        abort_unless($s, 404);
        if ($e = Dns::restaurer($domaine, $id)) {
            return back()->with('toast_erreur', $e);
        }
        $quand = $s['date'] ? Carbon::parse($s['date'])->locale('fr')->isoFormat('D MMM [à] HH:mm') : '?';
        $this->alerter($request, $domaine, 'a remis la sauvegarde du '.$quand);

        return redirect()->route('dns.domaine', $domaine)->with('toast', 'Zone remise comme le '.$quand.'.');
    }

    /** La clé d'un enregistrement dans un lien ou un champ caché : [nom, type, valeur] encodés. */
    public static function encoder(array $l): string
    {
        return rtrim(strtr(base64_encode(json_encode([$l['nom'], $l['type'], $l['valeur']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)), '+/', '-_'), '=');
    }

    private function cle(?string $code): ?array
    {
        if (! $code) {
            return null;
        }
        $v = json_decode((string) base64_decode(strtr($code, '-_', '+/'), true), true);

        return is_array($v) && count($v) === 3 && array_is_list($v) && collect($v)->every(fn ($x) => is_string($x)) ? $v : null;
    }

    private function refus(string $message)
    {
        return back()->withInput()->withErrors(['dns' => $message], 'dns');
    }

    /** Après chaque modification : alerte Telegram, et la copie de la zone sur nos serveurs de noms suit tout de suite. */
    private function alerter(Request $request, string $domaine, string $texte): void
    {
        Dns::oublierPage($domaine);
        Pdns::suivre($domaine);
        Alerte::envoyer('🌍 <b>'.Alerte::e($request->user()->affiche()).'</b> '.Alerte::e(explode(' : ', $texte, 2)[0])
            .' sur le DNS de <b>'.Alerte::e($domaine).'</b>'.(str_contains($texte, ' : ') ? ' : '.Alerte::e(explode(' : ', $texte, 2)[1]) : '').'.');
    }
}
