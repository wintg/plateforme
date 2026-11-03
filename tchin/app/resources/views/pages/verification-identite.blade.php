@php
    /*
     * La page « Vérification d'identité » (30 oct. 2026). Gabarit vitrine, même famille que Liens, Formulaire et Abonnements.
     * 1. La tête : le texte à gauche ; à droite, sur sa demande, des cartes blanches reliées comme un circuit d'approbation
     *    (inspiré de « Maker-checker » de Cashfree) : la pièce (vérifiée) → le selfie (vérifié) → le verdict (en cours) ;
     *    la dernière carte est coupée par le bord du panneau.
     * 2. Sur le fond clair, comme les mandats d'Abonnements : le titre à gauche, des cartes blanches qui s'empilent ; dans
     *    chaque carte, un morceau de la vraie fenêtre (code QR, selfie, verdict, refus avec son motif).
     * 3. Pour les développeurs : le panneau orange, le vrai code (kit Node « tchin », tchin-kyc.js, réponse de l'API) en
     *    onglets, et le bouton vers la documentation (doc.wintg.group/tchin/kyc).
     * Le prix vient de la base (VerificationsApi::prix(), réglage kyc_api_prix).
     * Le <style> est en BAS : la tête doit rester le premier enfant de <main> (coins collés à l'en-tête).
     */
    $prix = number_format(\App\Services\VerificationsApi::prix(), 0, ',', "\u{202F}")."\u{00A0}F";
    // Le circuit de la tête : [titre, pastille, terminé ?, longueur de la barre grise en %]
    $circuit = [
        ['Pièce d’identité', 'Vérifiée', true, 46],
        ['Selfie qui bouge', 'Vérifié', true, 36],
        ['Verdict', 'En cours', false, 52],
    ];
    // Les ronds entre deux cartes : lire la pièce, puis comparer les visages
    $noeuds = [
        'M4 8V5.5A1.5 1.5 0 0 1 5.5 4H8M16 4h2.5A1.5 1.5 0 0 1 20 5.5V8M20 16v2.5a1.5 1.5 0 0 1-1.5 1.5H16M8 20H5.5A1.5 1.5 0 0 1 4 18.5V16M9.5 10v.5M14.5 10v.5M9.5 14.5c1.4 1 3.6 1 5 0',
        'M20 11a8 8 0 0 0-14.2-4.6L4 8M4 4v4h4M4 13a8 8 0 0 0 14.2 4.6L20 16M20 20v-4h-4',
    ];
    // Les cartes : [titre, texte, image, largeur, hauteur]
    $cartes = [
        ['Un code QR sur ordinateur', 'Sur votre site, la fenêtre Tchin affiche un code. Votre client le scanne : la photo de la pièce et le selfie se font sur son téléphone.', 'qr', 700, 831],
        ['La pièce, puis un selfie qui bouge', 'Carte d’identité, passeport ou permis, valable au moins trois mois. Puis un selfie où l’on tourne la tête à gauche, puis à droite : une simple photo ne suffit pas.', 'selfie', 700, 754],
        ['Le verdict en quelques secondes', 'Notre moteur lit la pièce et compare les visages. Votre site reçoit le résultat, signé, dès qu’il tombe. Les photos sont effacées au bout de 30 jours.', 'approuve', 700, 287],
        ['Un refus dit pourquoi', 'Numéro introuvable, pièce expirée, autre visage : votre client sait quoi corriger, et vous lui ouvrez une nouvelle vérification.', 'refuse', 700, 404],
    ];
    // Pour les développeurs : trois fichiers, le vrai code (kit Node « tchin », script tchin-kyc.js, réponse de GET /kyc/verifications/{id})
    $fichiers = [
        ['serveur.js', <<<'JS'
// serveur.js · vérifier l’identité d’un client avec Tchin
const express = require('express');
const { Tchin } = require('tchin');

const tchin = new Tchin(
  process.env.TCHIN_PUBLIC_KEY,
  process.env.TCHIN_PRIVATE_KEY,
);
const app = express();
app.use(express.urlencoded({ extended: true }));

// 1. Créer la vérification (gratuite en mode test)
app.post('/verifier', async (req, res) => {
  const v = await tchin.creerVerification(
    'client-42',                            // votre référence
    'https://votre-site.com/webhook/tchin', // votre webhook
  );
  res.json({ id: v.data.id });
});

// 3. Recevoir le verdict, signé par Tchin
app.post('/webhook/tchin', (req, res) => {
  const d = tchin.verifierWebhook(req.body.data);
  if (d && d.status === 'approved') valider(d.reference);
  res.sendStatus(200);
});
JS],
        ['page.html', <<<'HTML'
<!-- page.html · le bouton de votre site -->
<script src="https://tchin.tech/js/tchin-kyc.js"></script>
<button id="verifier">Vérifier mon identité</button>

<script>
  // 2. Ouvrir la fenêtre Tchin : une feuille sur téléphone,
  //    un code QR sur ordinateur
  document.getElementById('verifier').onclick = async () => {
    const r = await fetch('/verifier', { method: 'POST' });
    const { id } = await r.json();
    TchinKYC.open({
      id,
      onComplete: (resultat) => afficher(resultat.status),
    });
  };
</script>
HTML],
        ['verdict.json', <<<'JSON'
{
  "success": true,
  "data": {
    "id": "kyc_WSXKr1oNN8YFkhMuUPysBk56GTRp",
    "reference": "client-42",
    "status": "approved",
    "score": 92,
    "person": {
      "last_name": "AGBEKO",
      "first_name": "Koffi",
      "birth_date": "1994-03-12"
    },
    "document": { "type": "cni", "number": "TG0123456" },
    "liveness": true,
    "completed_at": "2026-10-30T10:42:18+00:00"
  }
}
JSON],
    ];
    // Coloration simple : commentaires, clés JSON, chaînes, balises, mots-clés, nombres, fonctions appelées.
    $colorer = function (string $ligne) {
        $motif = '~(<!--.*?-->|//.*$)|("[^"]*")(?=\s*:)|("[^"]*"|\'[^\']*\'|`[^`]*`)|(</?[a-z]+)|\b(const|async|await|if|return|new|require|true|false)\b|\b(\d+)\b|([A-Za-z_$][\w$]*)(?=\()~u';
        $classes = [1 => 'com', 'prop', 'txt', 'tag', 'cle', 'num', 'fn'];
        $out = ''; $pos = 0;
        preg_match_all($motif, $ligne, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        foreach ($m as $t) {
            $out .= e(substr($ligne, $pos, $t[0][1] - $pos));
            $classe = 'fn';
            foreach ($classes as $g => $c) {
                if (isset($t[$g]) && $t[$g][1] >= 0 && $t[$g][0] !== '') { $classe = $c; break; }
            }
            $out .= '<span class="c-'.$classe.'">'.e($t[0][0]).'</span>';
            $pos = $t[0][1] + strlen($t[0][0]);
        }
        return $out.e(substr($ligne, $pos));
    };
    $documentation = rtrim(config('tchin.docs_url'), '/').'/tchin/kyc/';
@endphp

<x-layouts.vitrine title="Vérification d’identité"
    description="Vérifiez l’identité de vos clients avec Tchin : une pièce d’identité et un selfie sur téléphone, un verdict automatique en quelques secondes.">

    {{-- ===== La tête : le texte à gauche ; à droite le circuit pièce → selfie → verdict ===== --}}
    <section class="panneau panneau--nuit panneau--motif en-tete" aria-labelledby="titre-identite">
        <div class="en-tete__texte">
            <p class="etiquette etiquette--sombre entree" style="--i: 0">Vérification d’identité</p>
            <h1 id="titre-identite" class="entree" style="--i: 1">Vos clients vérifiés,<br><em>en quelques secondes.</em></h1>
            <p class="en-tete__chapeau entree" style="--i: 2">Une pièce d’identité, un selfie qui bouge, et notre moteur décide&nbsp;: approuvé, ou refusé avec la raison. {{ $prix }} la vérification, gratuite en mode test.</p>
            <p class="actions en-tete__actions entree" style="--i: 3">
                @auth
                    <a class="bouton bouton--principal" href="{{ route('dashboard') }}">Tableau de bord <span class="fleche" aria-hidden="true">→</span></a>
                @else
                    <a class="bouton bouton--principal" href="#" onclick="event.preventDefault();window.dispatchEvent(new Event('open-auth'))">Créer mon compte <span class="fleche" aria-hidden="true">→</span></a>
                @endauth
                <a class="bouton bouton--contour-clair" href="{{ route('tarifs') }}">Voir les tarifs</a>
            </p>
        </div>

        <div class="id-circuit entree" style="--i: 4" role="img" aria-label="Trois cartes reliées : la pièce d’identité, vérifiée ; le selfie qui bouge, vérifié ; le verdict, en cours.">
            <div class="id-circuit__plan">
            @foreach ($circuit as $k => [$titre, $pastille, $fait, $barre])
                <div class="id-bloc" style="--k: {{ $k }}" aria-hidden="true">
                    <span class="id-bloc__ligne">
                        <b class="id-bloc__titre">{{ $titre }}</b>
                        <span @class(['id-bloc__pastille', 'id-bloc__pastille--fait' => $fait])>@if ($fait)<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="m8.5 12.2 2.3 2.3 4.7-4.8"/></svg>@endif{{ $pastille }}</span>
                    </span>
                    <i class="id-bloc__barre" style="--l: {{ $barre }}%"></i>
                </div>
            @endforeach
            {{-- Entre deux cartes : le trait (du bas de la carte au rond, puis du rond à la carte suivante) et le rond --}}
            @foreach ($noeuds as $k => $trace)
                <i class="id-trait" style="--k: {{ $k }}" aria-hidden="true"></i>
                <span class="id-noeud" style="--k: {{ $k }}" aria-hidden="true"><i><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $trace }}"/></svg></i></span>
            @endforeach
            </div>
        </div>
    </section>

    {{-- ===== Comment ça marche : le titre à gauche, les cartes s'empilent à droite au défilement ===== --}}
    <section class="section" aria-labelledby="titre-etapes">
        <div class="pile">
            <div class="pile__gauche">
                <p class="etiquette">Comment ça marche</p>
                <h2 id="titre-etapes" class="titre-section">Votre client se vérifie, vous recevez le verdict.</h2>
                <p class="pile__texte">Une ligne de code ouvre la fenêtre Tchin sur votre site. Le prix n’est pris sur votre solde qu’à l’envoi du dossier.</p>
            </div>
            <div class="pile__cartes">
                @foreach ($cartes as $n => [$titre, $texte, $image, $l, $h])
                    <article class="id-carte" style="--n: {{ $n }}">
                        <div class="id-carte__texte"><h3>{{ $titre }}</h3><p>{{ $texte }}</p></div>
                        <div class="id-ecran" aria-hidden="true"><img src="/images/identite/{{ $image }}.webp" alt="" width="{{ $l }}" height="{{ $h }}" loading="lazy"></div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ===== Pour les développeurs : le texte et le bouton de la documentation à gauche, le code en onglets à droite ===== --}}
    <section class="panneau panneau--orange id-dev" aria-labelledby="titre-dev">
        <div class="id-dev__texte">
            <p class="etiquette etiquette--sur-orange">Pour les développeurs</p>
            <h2 id="titre-dev" class="titre-section">Intégré en quelques lignes de code.</h2>
            <p>Votre serveur crée la vérification, votre page ouvre la fenêtre Tchin, et le verdict arrive signé sur votre webhook. Les mêmes clés que vos paiements, et un mode test gratuit.</p>
            <p class="actions"><a class="bouton bouton--cacao" href="{{ $documentation }}" target="_blank" rel="noopener">Lire la documentation <span class="fleche" aria-hidden="true">→</span></a></p>
        </div>
        <div class="id-code">
            <div class="id-code__barre">
                <span class="id-code__points" aria-hidden="true"><i></i><i></i><i></i></span>
                <div class="id-code__onglets" role="tablist" aria-label="Exemple d’intégration">
                    @foreach ($fichiers as $k => [$nom, $source])
                        <button type="button" role="tab" id="id-onglet-{{ $k }}" aria-controls="id-fichier-{{ $k }}" aria-selected="{{ $k === 0 ? 'true' : 'false' }}">{{ $nom }}</button>
                    @endforeach
                </div>
            </div>
            @foreach ($fichiers as $k => [$nom, $source])
                <pre role="tabpanel" id="id-fichier-{{ $k }}" aria-labelledby="id-onglet-{{ $k }}" tabindex="0" @if ($k) hidden @endif>@foreach (explode("\n", $source) as $l)<span>{!! $colorer($l) !!}{{ "\n" }}</span>@endforeach</pre>
            @endforeach
        </div>
    </section>

    <script>
        // Les onglets du code : un fichier visible à la fois
        document.querySelectorAll('.id-code').forEach(function (fenetre) {
            var onglets = fenetre.querySelectorAll('[role="tab"]'), fichiers = fenetre.querySelectorAll('[role="tabpanel"]');
            onglets.forEach(function (onglet, i) {
                onglet.addEventListener('click', function () {
                    onglets.forEach(function (o, j) { o.setAttribute('aria-selected', i === j ? 'true' : 'false'); });
                    fichiers.forEach(function (f, j) { f.hidden = i !== j; });
                });
            });
        });
    </script>

    <style>
        /* La tête */
        .vt .en-tete { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: clamp(2rem, 5vw, 5rem); align-items: center; }
        .vt .en-tete__texte { padding: clamp(2.5rem, 6vw, 6rem) 0 clamp(2rem, 4vw, 4rem); }
        .vt .en-tete h1 { font-size: clamp(2.6rem, 4.6vw, 5.75rem); line-height: 1.04; letter-spacing: -.01em; }
        .vt .en-tete h1 em { font-style: normal; color: var(--orange); }
        .vt .en-tete__chapeau { max-width: 46ch; margin-top: 1.75rem; color: var(--argile); font-size: clamp(1.0625rem, 1.4vw, 1.375rem); line-height: 1.5; }
        .vt .en-tete__actions { margin-top: 2rem; }

        /* Le circuit : tout est en cqw (largeur du circuit) ; il va jusqu'au bord droit du panneau, qui coupe la dernière carte.
           --w, --h : la carte ; --px, --py : le pas de l'escalier ; --nx : le rond, depuis le bord gauche de la carte. */
        .vt .id-circuit { --w: 60; --h: 17.5; --px: 22; --py: 23; --nx: 9.5; container-type: inline-size; margin: clamp(1.5rem, 3vw, 3rem) calc(-1 * var(--dedans)) clamp(1.5rem, 3vw, 3rem) 0; }
        .vt .id-circuit__plan { position: relative; height: calc((4.5 + 2 * var(--py) + var(--h)) * 1cqw); }
        .vt .id-bloc { position: absolute; left: calc(var(--k) * var(--px) * 1cqw); top: calc((2 + var(--k) * var(--py)) * 1cqw); z-index: 1; display: grid; align-content: center; gap: 2.4cqw; width: calc(var(--w) * 1cqw); height: calc(var(--h) * 1cqw); padding: 0 3.8cqw; border-radius: 2.6cqw; background: var(--blanc-pur); box-shadow: 0 1.5cqw 4cqw -1cqw rgba(0, 0, 0, .45); }
        .vt .id-trait { position: absolute; left: calc((var(--k) * var(--px) + var(--nx) - .15) * 1cqw); top: calc((2 + var(--k) * var(--py) + var(--h)) * 1cqw); z-index: 2; width: calc((var(--px) - var(--nx) + .15) * 1cqw); height: calc((var(--py) - var(--h) / 2 + .15) * 1cqw); border-left: .3cqw solid var(--orange); border-bottom: .3cqw solid var(--orange); }
        .vt .id-trait::before, .vt .id-trait::after { content: ""; position: absolute; width: 1.5cqw; aspect-ratio: 1; border-radius: 50%; background: var(--orange); }
        .vt .id-trait::before { left: -.9cqw; top: -.75cqw; }
        .vt .id-trait::after { right: -.75cqw; bottom: -.9cqw; }
        .vt .id-bloc__ligne { display: flex; align-items: center; justify-content: space-between; gap: 2cqw; }
        .vt .id-bloc__titre { font: 400 3.9cqw/1.1 var(--titre); color: var(--cacao); white-space: nowrap; }
        .vt .id-bloc__pastille { display: inline-flex; flex: none; align-items: center; gap: .8cqw; padding: 1.1cqw 1.8cqw; border-radius: 1.2cqw; background: var(--orange-pale); color: var(--orange-profond); font: 400 2.3cqw/1 var(--petit); }
        .vt .id-bloc__pastille--fait { background: #126B37; color: #FFFFFF; }
        .vt .id-bloc__pastille svg { width: 2.6cqw; height: 2.6cqw; }
        .vt .id-bloc__barre { display: block; width: var(--l); height: 2.1cqw; border-radius: 999rem; background: #EFE8DF; }
        .vt .id-noeud { position: absolute; left: calc((var(--k) * var(--px) + var(--nx)) * 1cqw); top: calc((2 + (var(--k) + 1) * var(--py) + var(--h) / 2) * 1cqw); z-index: 3; display: grid; place-items: center; width: 10cqw; aspect-ratio: 1; border-radius: 50%; translate: -50% -50%; background: var(--orange-profond); box-shadow: 0 1.6cqw 3cqw rgba(0, 0, 0, .5); }
        .vt .id-noeud i { display: grid; place-items: center; width: 64%; aspect-ratio: 1; border-radius: 50%; background: radial-gradient(circle at 35% 30%, #FFC27A, #E67A1E 72%); color: var(--cacao); }
        .vt .id-noeud svg { width: 56%; height: 56%; }

        /* Comment ça marche : le cadre de l'accueil (titre à gauche, cartes empilées à droite), des cartes blanches */
        .vt .id-carte { position: sticky; top: calc(7.5rem + var(--n) * 1.25rem); display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); align-items: center; min-height: clamp(15rem, 19vw, 18rem); overflow: hidden; padding: clamp(1.75rem, 3.4vw, 3.25rem); border: var(--trait) solid var(--filet); border-radius: var(--rayon); background: var(--blanc-pur); box-shadow: 0 -1rem 2.5rem -2rem rgba(58, 28, 10, .25); }
        .vt .id-carte__texte { position: relative; z-index: 1; max-width: 30ch; }
        .vt .id-carte h3 { margin: 0; font-size: clamp(1.5rem, 2vw, 2rem); line-height: 1.15; color: var(--cacao); }
        .vt .id-carte__texte p { margin: .9rem 0 0; color: var(--taupe); font-size: clamp(1rem, 1.15vw, 1.1875rem); line-height: 1.5; }
        .vt .id-ecran { position: absolute; top: clamp(1.5rem, 14%, 2.75rem); right: -6%; bottom: -1.5rem; width: 50%; overflow: hidden; border: var(--trait) solid var(--filet); border-radius: 1.25rem 0 0 0; background: #FDF5EF; box-shadow: 0 0 2rem -1rem rgba(58, 28, 10, .25); }
        .vt .id-ecran img { display: block; width: 100%; height: auto; }

        /* Pour les développeurs : le panneau orange, le code sur Nuit */
        .vt .id-dev { display: grid; grid-template-columns: minmax(0, .85fr) minmax(0, 1.15fr); gap: clamp(2rem, 5vw, 6rem); align-items: center; }
        .vt .id-dev__texte { display: grid; gap: 1.375rem; }
        .vt .id-dev__texte .etiquette, .vt .id-dev__texte .titre-section { margin-bottom: 0; }
        .vt .id-dev__texte > p:not([class]) { max-width: 44ch; font-size: clamp(1.0625rem, 1.3vw, 1.3125rem); line-height: 1.5; }
        .vt .id-code { overflow: hidden; border-radius: calc(var(--rayon) - .25rem); background: var(--nuit); color: #E9DCCB; box-shadow: 0 2rem 4rem -2rem rgba(58, 28, 10, .55); }
        .vt .id-code__barre { display: flex; align-items: center; gap: 1.25rem; padding: 0 1.125rem; border-bottom: var(--trait) solid var(--bordure-sombre); }
        .vt .id-code__points { display: flex; flex: none; gap: .4375rem; }
        .vt .id-code__points i { width: .6875rem; height: .6875rem; border-radius: 50%; background: var(--bordure-sombre); }
        .vt .id-code__onglets { display: flex; min-width: 0; overflow-x: auto; scrollbar-width: none; }
        .vt .id-code__onglets button { flex: none; padding: .9375rem 1rem .8125rem; border: 0; border-bottom: .125rem solid transparent; background: none; color: var(--argile); font: 400 .8125rem/1 var(--petit); cursor: pointer; }
        .vt .id-code__onglets button:hover { color: var(--blanc); }
        .vt .id-code__onglets button[aria-selected="true"] { border-bottom-color: var(--orange); color: var(--blanc); }
        .vt .id-code pre { margin: 0; padding: clamp(1.125rem, 2vw, 1.75rem) clamp(1rem, 2vw, 1.75rem) clamp(1.125rem, 2vw, 1.75rem) .5rem; min-height: 46em; overflow-x: auto; counter-reset: ligne; white-space: pre; font: 400 clamp(.6875rem, .86vw, .875rem)/1.75 ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; }
        .vt .id-code pre[hidden] { display: none; }
        .vt .id-code pre > span { display: block; counter-increment: ligne; }
        .vt .id-code pre > span::before { content: counter(ligne); display: inline-block; width: 2.25em; margin-right: 1.25em; text-align: right; color: #4A3C31; user-select: none; }
        .vt .id-code .c-com { color: #7D6A59; font-style: italic; } .vt .id-code .c-txt { color: #9BD38A; } .vt .id-code .c-cle { color: #F28C4B; }
        .vt .id-code .c-num { color: #8AB4F8; } .vt .id-code .c-fn { color: #F2C66D; } .vt .id-code .c-tag { color: #F28C4B; } .vt .id-code .c-prop { color: #E9B98A; }

        @media (max-width: 900px) {
            .vt .en-tete { grid-template-columns: minmax(0, 1fr); }
            .vt .en-tete__texte { padding-bottom: 0; }
            .vt .id-circuit { margin-top: .5rem; }
            .vt .id-carte { top: calc(5rem + var(--n) * .75rem); grid-template-columns: minmax(0, 1fr); align-items: start; min-height: 0; }
            /* Sur téléphone, l'écran passe sous le texte, coupé par le bord droit et le bas de la carte */
            .vt .id-ecran { position: relative; top: auto; right: auto; bottom: auto; width: auto; height: 15rem; margin: 1.5rem -1.75rem -1.75rem 12%; }
            .vt .id-dev { grid-template-columns: minmax(0, 1fr); }
            .vt .id-code pre { min-height: 0; }
        }
        @media (max-width: 700px) {
            /* Sur téléphone : des cartes plus larges, un escalier plus serré, un texte plus grand */
            .vt .id-circuit { --w: 72; --h: 20; --px: 15; --py: 25; --nx: 7; }
            .vt .id-bloc { gap: 2.8cqw; padding: 0 4.2cqw; }
            .vt .id-bloc__titre { font-size: 4.6cqw; }
            .vt .id-bloc__pastille { padding: 1.3cqw 2.1cqw; font-size: 2.8cqw; }
            .vt .id-bloc__pastille svg { width: 3.1cqw; height: 3.1cqw; }
            .vt .id-bloc__barre { height: 2.5cqw; }
            /* Les trois onglets tiennent sur la largeur : sans les points */
            .vt .id-code__points { display: none; }
            .vt .id-code__barre { padding: 0 .375rem; }
            .vt .id-code__onglets button { padding-inline: .75rem; }
        }
    </style>
</x-layouts.vitrine>
