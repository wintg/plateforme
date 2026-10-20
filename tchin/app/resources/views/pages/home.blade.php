@php
    use App\Support\Couverture;

    $neobanque  = \App\Support\Neobanque::active();
    $chiffres   = \App\Services\Chiffres::accueil();
    $valeur     = fn (?array $m) => $m ? ($m['plus'] ? '+' : '').number_format($m['affiche'], 0, ',', "\u{202F}") : null;
    $listePays  = \App\Support\Pays::actifs();
    // Les partenaires de Wintg (espace interne), sans le logo de Tchin.
    $partenaires = \App\Support\PartenairesWintg::liste();
    $cartes     = \App\Support\AccueilCartes::cartes();
@endphp

<x-layouts.vitrine :description="$neobanque
    ? 'Tchin : encaissez par Mobile Money '.\App\Support\Pays::phrase('a').', lancez des abonnements et mettez votre argent de côté dans un coffre.'
    : 'Tchin : encaissez par Mobile Money '.\App\Support\Pays::phrase('a').', payez qui vous voulez, lancez des abonnements et suivez votre argent au même endroit.'">

    {{-- ===== Le panneau de tête : le globe, qu'on fait tourner du doigt ou de la souris ===== --}}
    <section class="panneau panneau--nuit panneau--motif heros" aria-labelledby="titre-principal">
        <div class="heros__texte">
            <p class="etiquette etiquette--sombre entree" style="--i: 0">Paiement Mobile Money et crypto · Lomé</p>
            <h1 id="titre-principal">
                <span class="ligne"><span class="entree" style="--i: 1">Encaissez <span class="surligne">partout</span>,</span></span>
                <span class="ligne"><span class="entree" style="--i: 2">payez <span class="cadre">qui vous voulez.<i></i><i></i><i></i><i></i><span class="curseur" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><path d="M2.5 1.8 21 9.2l-7.6 2.6-3.3 7.8z"/></svg><span>Afi</span></span></span></span></span>
            </h1>
            <p class="heros__chapeau entree" style="--i: 3">
                Un seul compte pour le Mobile Money {{ \App\Support\Pays::phrase('de') }}, et pour la crypto.
                {{ $neobanque ? 'Recevez, envoyez, et mettez de côté ce que vous voulez garder.' : 'Recevez, envoyez, et suivez tout au même endroit.' }}
            </p>
            <p class="actions entree" style="--i: 4">
                @auth
                    <a class="bouton bouton--principal" href="{{ route('dashboard') }}">Tableau de bord <span class="fleche" aria-hidden="true">→</span></a>
                @else
                    <a class="bouton bouton--principal" href="#" onclick="event.preventDefault();window.dispatchEvent(new Event('open-auth'))">Créer mon compte <span class="fleche" aria-hidden="true">→</span></a>
                @endauth
                <a class="bouton bouton--contour-clair" href="{{ route('tarifs') }}">Voir les tarifs</a>
            </p>
        </div>

        <div class="heros__globe">
            <canvas class="globe" data-globe role="img" aria-label="Le globe terrestre, le Togo, le Bénin et le Burkina Faso en orange. Faites-le tourner."></canvas>
        </div>

        <ul class="heros__faits" aria-label="Tchin en bref">
            <li><strong>{{ $listePays->count() }}</strong><span>pays : {{ $listePays->pluck('name')->join(', ', ' et ') }}</span></li>
            <li><strong>{{ Couverture::nombre() }}</strong><span>moyens de paiement</span></li>
            @if ($chiffres['marchands'])
                <li><strong>{{ $valeur($chiffres['marchands']) }}</strong><span>marchands nous font confiance</span></li>
            @endif
            @if ($chiffres['operations'])
                <li><strong>{{ $valeur($chiffres['operations']) }}</strong><span>transactions ces {{ $chiffres['jours'] }} derniers jours</span></li>
            @endif
        </ul>
    </section>

    {{-- ===== Nos partenaires (espace Wintg, sans Tchin) : défilement infini sur deux lignes, en sens contraires,
         d'un bord de l'écran à l'autre. Chaque ligne = deux moitiés identiques : la boucle ne se voit pas. ===== --}}
    @if ($partenaires)
        @php
            $passes = (int) max(2, ceil(10 / count($partenaires)));
            $lignesPartenaires = [$partenaires, array_reverse($partenaires)];
        @endphp
        <section class="defile2" aria-label="Nos partenaires">
            <div class="defile2__entete apparait">
                <p class="etiquette">Nos partenaires</p>
                <h2 class="titre-section">Ils avancent avec nous.</h2>
            </div>
            @foreach ($lignesPartenaires as $l => $ligne)
                <div @class(['defile2__ligne', 'defile2__ligne--inverse' => $l === 1])>
                    <ul class="defile2__piste">
                        @foreach ([1, 2] as $moitie)
                            @for ($k = 0; $k < $passes; $k++)
                                @foreach ($ligne as $p)
                                    @php $cache = $l === 1 || $moitie === 2 || $k > 0; @endphp
                                    <li @if ($cache) aria-hidden="true" @endif>
                                        @if ($p['lien'])
                                            <a class="defile2__tuile" href="{{ $p['lien'] }}" target="_blank" rel="noopener" @if ($cache) tabindex="-1" @endif><img src="{{ $p['src'] }}" alt="{{ $cache ? '' : $p['nom'] }}" loading="lazy" decoding="async"></a>
                                        @else
                                            <span class="defile2__tuile"><img src="{{ $p['src'] }}" alt="{{ $cache ? '' : $p['nom'] }}" loading="lazy" decoding="async"></span>
                                        @endif
                                    </li>
                                @endforeach
                            @endfor
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </section>
    @endif

    {{-- ===== Ce que vous pouvez faire : le titre reste à gauche, les cartes s'empilent à droite au défilement ===== --}}
    <section class="section" aria-labelledby="titre-cartes">
        <div class="pile">
            <div class="pile__gauche">
                <p class="etiquette">Ce que vous pouvez faire avec Tchin</p>
                <h2 id="titre-cartes" class="titre-section">Tout ce qu’il faut pour être payé.</h2>
                <p class="pile__texte">Encaisser, décaisser, facturer chaque mois, vendre sans site : tout part du même compte.</p>
                <a class="lien-fleche" href="{{ route('tarifs') }}">Nos tarifs <span aria-hidden="true">→</span></a>
            </div>
            <div class="pile__cartes">
                @foreach ($cartes as $n => $c)
                    <article @class(['carte-pile', 'carte-pile--nuit' => $n % 3 === 1]) style="--n: {{ $n }}">
                        <span class="carte-pile__numero">{{ str_pad($n + 1, 2, '0', STR_PAD_LEFT) }}</span>
                        <h3>{{ $c['titre'] }}</h3>
                        <p>{{ $c['texte'] }}</p>
                        @if ($c['image'])
                            <img class="carte-pile__image" src="{{ $c['image'] }}" alt="" loading="lazy" decoding="async">
                        @endif
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ===== Pour les développeurs : un écran d'éditeur, un seul fichier, l'intégration complète déjà écrite ===== --}}
    @php
        $source = <<<'JS'
// paiement.js · encaisser avec Tchin, de la commande au webhook
import express from 'express';
import crypto from 'node:crypto';

const app = express();
const TCHIN = 'https://tchin.tech/api/v1';
const cles = {
  'TCHIN-PUBLIC-KEY': process.env.TCHIN_PUBLIC_KEY,
  'TCHIN-PRIVATE-KEY': process.env.TCHIN_SECRET_KEY,
  'Content-Type': 'application/json',
};

// 1. Le client clique sur « Payer » : on crée le paiement chez Tchin
app.post('/payer', async (req, res) => {
  const r = await fetch(`${TCHIN}/payments`, {
    method: 'POST',
    headers: cles,
    body: JSON.stringify({ amount: 5000, description: 'Commande #1042', env: 'live' }),
  });
  const { payment_url } = await r.json();
  res.redirect(payment_url); // Mobile Money ou crypto, au choix du client
});

// 2. Tchin nous prévient : on vérifie la signature, puis on livre
app.post('/webhook/tchin', express.urlencoded({ extended: true }), (req, res) => {
  const d = req.body.data;
  const chaine = [d.timestamp, d.reference, d.token, d.status, d.amount, d.net, d.mode].join('.');
  const signe = crypto.createHmac('sha256', process.env.TCHIN_SECRET_KEY).update(chaine).digest('hex');
  if (signe === d.signature && d.status === 'completed') livrer(d.reference);
  res.sendStatus(200);
});

app.listen(3000);
JS;
        // Coloration simple : commentaires, chaînes, mots-clés, nombres, fonctions appelées.
        $colorer = function (string $ligne) {
            $motif = '~(//.*$)|(\'[^\']*\'|`[^`]*`)|\b(import|from|const|async|await|if|return|new)\b|\b(\d+)\b|([A-Za-z_]\w*)(?=\()~u';
            $out = ''; $pos = 0;
            preg_match_all($motif, $ligne, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
            foreach ($m as $t) {
                $out .= e(substr($ligne, $pos, $t[0][1] - $pos));
                $classe = ! empty($t[1][0]) ? 'com' : (! empty($t[2][0]) ? 'txt' : (! empty($t[3][0]) ? 'cle' : (isset($t[4]) && $t[4][0] !== '' ? 'num' : 'fn')));
                $out .= '<span class="c-'.$classe.'">'.e($t[0][0]).'</span>';
                $pos = $t[0][1] + strlen($t[0][0]);
            }
            return $out.e(substr($ligne, $pos));
        };
        $lignesCode = explode("\n", $source);
        $ligneActive = 29;
    @endphp
    <section class="panneau panneau--nuit panneau--motif devs" aria-labelledby="titre-dev">
        <div class="devs__entete apparait">
            <div>
                <p class="etiquette etiquette--sombre">Pour les développeurs, par les développeurs</p>
                <h2 id="titre-dev" class="titre-section devs__titre">Tout est intégré dans <span class="surligne">une seule API</span>.</h2>
            </div>
            <div class="devs__droite">
                <p>Un fichier suffit : créer le paiement, laisser le client payer en Mobile Money ou en crypto, recevoir le webhook signé et livrer. Retraits, abonnements et mode test passent par la même API.</p>
                <p class="actions">
                    <a class="bouton bouton--principal" href="{{ config('tchin.docs_url') }}" target="_blank" rel="noopener">Lire la documentation <span class="fleche" aria-hidden="true">→</span></a>
                    @if (config('tchin.demo_url'))
                        <a class="bouton bouton--contour-clair" href="{{ config('tchin.demo_url') }}" target="_blank" rel="noopener">Tester l’intégration</a>
                    @endif
                </p>
            </div>
        </div>

        <div class="ide apparait" aria-label="Un fichier JavaScript qui intègre Tchin : création du paiement et vérification du webhook">
            <div class="ide__titre">
                <span class="ide__points"><i></i><i></i><i></i></span>
                <span class="ide__nom">paiement.js · boutique-afi</span>
            </div>
            <div class="ide__corps">
                <div class="ide__activite" aria-hidden="true">
                    <svg viewBox="0 0 24 24" class="actif"><path d="M14 3H6a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8z M14 3v5h5"/></svg>
                    <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="6"/><path d="m20 20-4.5-4.5"/></svg>
                    <svg viewBox="0 0 24 24"><circle cx="6" cy="6" r="2"/><circle cx="6" cy="18" r="2"/><circle cx="18" cy="8" r="2"/><path d="M6 8v8M18 10c0 4-6 3-10 7"/></svg>
                    <svg viewBox="0 0 24 24"><path d="M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 16.5h7M16.5 13v7"/></svg>
                </div>
                <div class="ide__explorateur" aria-hidden="true">
                    <p>Explorateur</p>
                    <span class="ide__dossier">⌄ boutique-afi</span>
                    <span class="ide__fichier actif"><b>JS</b> paiement.js</span>
                </div>
                <div class="ide__editeur">
                    <div class="ide__onglets" aria-hidden="true"><span class="actif"><b>JS</b> paiement.js</span></div>
                    <div class="ide__chemin" aria-hidden="true">boutique-afi › paiement.js › app.post('/webhook/tchin')</div>
                    <div class="ide__code">
                        <ol class="ide__numeros" aria-hidden="true">
                            @foreach ($lignesCode as $n => $l)<li @class(['actif' => $n + 1 === $ligneActive])>{{ $n + 1 }}</li>@endforeach
                        </ol>
                        <pre>@foreach ($lignesCode as $n => $l)<span @class(['ide__ligne', 'actif' => $n + 1 === $ligneActive])>{!! $colorer($l) !!}@if ($n + 1 === $ligneActive)<i class="ide__curseur"></i>@endif{{ "\n" }}</span>@endforeach</pre>
                        <div class="ide__carte" aria-hidden="true">
                            @foreach ($lignesCode as $l)<i style="--l: {{ min(mb_strlen(ltrim($l)), 90) }}; --d: {{ mb_strlen($l) - mb_strlen(ltrim($l)) }}" @class(['com' => str_starts_with(ltrim($l), '//')])></i>@endforeach
                        </div>
                    </div>
                </div>
            </div>
            <div class="ide__etat" aria-hidden="true">
                <span>⎇ main</span><span>✓ 0 erreur</span>
                <span class="ide__etat-droite">Ln {{ $ligneActive }}, Col 74</span><span>UTF-8</span><span>JavaScript</span><span>Tchin API v1</span>
            </div>
        </div>
    </section>

</x-layouts.vitrine>
