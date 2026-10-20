{{-- ===== LE SCANNER (27 sept. 2026) =====
     Le bouton Scanner de l'en-tête (téléphone et ordinateur) ouvre cette fenêtre
     (événement window `tchin-scanner`). Sa hauteur suit l'étape (mesurée, avec une
     transition) : pas de vide sous un formulaire court ; au plus 90 % de l'écran,
     boutons collés en bas si ça déborde.
      1. Scanner : la caméra lit le QR code d'un compte Tchin (son Tchin ID) et passe
         seule à la suite ; dessous, sur une ligne, « Importer » (la photo d'un QR
         code reçue d'un ami) et le champ Tchin ID (sa photo de profil à droite dès
         que le compte est trouvé, puis Continuer) ; en bas, les photos des 5 derniers
         destinataires (un toucher = lui renvoyer).
      2. Envoyer : en haut Argent | TRX ; l'argent part d'un de nos soldes pays vers un
         solde pays chez lui (PayDunya suit si les pays diffèrent), les TRX de solde TRX
         à solde TRX ; frais de l'admin (0 %).
      3. Le Tchin PIN (6 chiffres) confirme ; il se crée à la première ouverture.
      4. Le déroulé de l'envoi, étape par étape.
     Serveur : ScannerController → App\Services\EnvoisComptes, App\Support\TchinPin.
     Lecture des QR : le lecteur du navigateur (BarcodeDetector) s'il existe, sinon
     js/jsQR.js (chargé à la première ouverture).
     Ordinateur large (≥ 1280 px) : le scanner s'ouvre dans l'écran de droite
     (components/colonne-ecran), comme sur un téléphone ; celui de la grande page
     lui passe la demande. --}}
@php
    $scCfg = [
        'routes' => [
            'etat' => route('scanner.etat'), 'trouver' => route('scanner.trouver'),
            'pin' => route('scanner.pin'), 'envoyer' => route('scanner.envoyer'),
            // La biométrie (28 sept. 2026) : le défi lié à l'envoi (App\Support\Biometrie).
            'defi' => route('scanner.defi'),
        ],
        'uid' => auth()->id(),
        'jsqr' => asset('js/jsQR.js').'?v='.(@filemtime(base_path('../public_html/js/jsQR.js')) ?: '1'),
        'tron' => asset('images/moyens/tron-seul.svg'),
    ];
    $scMaillon = fn ($c, $o) => rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="6" height="11" viewBox="0 0 6 11"><rect x=".75" y=".75" width="4.5" height="6" rx="2.25" fill="none" stroke="'.$c.'" stroke-opacity="'.$o.'" stroke-width="1.1"/><path d="M3 6.2V11" stroke="'.$c.'" stroke-opacity="'.$o.'" stroke-width="1.1"/></svg>');
    $scChaine = ['gris' => $scMaillon('#161616', '.3'), 'orange' => $scMaillon('#E17A21', '1'), 'verte' => $scMaillon('#16a34a', '.9')];
@endphp
<style>
    @keyframes scLigne { 0% { top: 8% } 50% { top: 88% } 100% { top: 8% } }
    @keyframes scChaine { from { background-position-y: 0 } to { background-position-y: 0.6667rem } }
    @keyframes scOnde { 0% { transform: scale(1); opacity: .5 } 100% { transform: scale(1.8); opacity: 0 } }
    @keyframes scSecoue { 0%, 100% { transform: translateX(0) } 20%, 60% { transform: translateX(-0.4848rem) } 40%, 80% { transform: translateX(0.4848rem) } }
    .sc-ligne { animation: scLigne 2.6s ease-in-out infinite }
    .sc-chaine { background-repeat: repeat-y; background-size: 100% 0.6667rem }
    .sc-chaine.sc-anime { animation: scChaine .55s linear infinite }
    .sc-onde { animation: scOnde 1.4s ease-out infinite }
    .sc-secoue { animation: scSecoue .4s ease-in-out }
    @keyframes scPop { 0% { transform: scale(.3) } 60% { transform: scale(1.3) } 100% { transform: scale(1) } }
    @keyframes scVague { 0%, 55%, 100% { transform: translateY(0) } 25% { transform: translateY(-0.7273rem) } }
    @keyframes scPoint { 0%, 15% { opacity: 0 } 45% { opacity: 1 } 100% { opacity: 0 } }
    .sc-pop { animation: scPop .24s ease-out }
    .sc-vague { animation: scVague 1.05s ease-in-out infinite }
    .sc-points > span { opacity: 0; animation: scPoint 1.2s infinite }
    .sc-points > span:nth-child(2) { animation-delay: .2s }
    .sc-points > span:nth-child(3) { animation-delay: .4s }
    .sc-feuille { scrollbar-width: none; -ms-overflow-style: none; transition: height .32s cubic-bezier(.2,.8,.2,1) }
    .sc-feuille::-webkit-scrollbar { display: none }
    @media (prefers-reduced-motion: reduce) { .sc-ligne, .sc-chaine.sc-anime, .sc-onde, .sc-secoue, .sc-pop, .sc-vague, .sc-points > span { animation: none; opacity: 1 } .sc-feuille { transition: none } }
</style>
<div x-data="scannerTchin(@js($scCfg))" x-on:tchin-scanner.window="ouvrir()"
     x-on:keydown.window="clavierPhysique($event)">
    <div x-show="open" x-cloak class="fixed inset-0 z-[100]">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="fermer()"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="fermer()">
            <div x-ref="feuille" class="sc-feuille relative mx-auto max-h-[90dvh] w-full max-w-sm overflow-y-auto overflow-x-hidden rounded-4xl border border-ink/10 bg-brand-50 shadow-warm"
                 x-bind:style="{ height: hauteur ? hauteur + 'px' : null }" x-on:click.stop="menu = null" x-on:scroll="menu = null">
                <div x-ref="contenu" x-init="observer($el)">

                {{-- 0. Le chargement --}}
                <div x-show="vue === 'charge'" data-vue="charge" class="grid h-[10.9091rem] place-items-center">
                    <span class="h-6 w-6 animate-spin rounded-full border-2 border-ink/15 border-t-brand-500"></span>
                </div>

                {{-- 1. Le Tchin PIN : le créer (première ouverture) ou confirmer un envoi.
                     Chaque chiffre tapé fait « sauter » son point. Au 6e, sur place : le
                     clavier s'efface, les points ondulent et « Envoi… » s'écrit (au moins
                     1,3 s), puis ils passent au vert avant le déroulé — au rouge, en
                     tremblant, si le code est faux. --}}
                <div x-show="vue === 'pin-creer' || vue === 'pin'" x-cloak data-vue="pin-creer pin">
                    <div class="flex items-center gap-3 px-4 pb-2.5 pt-4">
                        <span class="grid h-[2.1818rem] w-[2.1818rem] shrink-0 place-items-center rounded-full bg-ink text-brand-50"><x-fin name="payment-security-11435468" class="h-[1.0909rem] w-[1.0909rem]" /></span>
                        <div class="min-w-0 flex-1 leading-tight">
                            <h2 class="text-base" x-text="vue === 'pin' ? 'Tchin PIN' : (pinEtape === 1 ? 'Créez votre Tchin PIN' : 'Confirmez votre Tchin PIN')"></h2>
                            <p class="truncate text-[0.6061rem] text-ink/50" x-text="vue === 'pin' ? 'Tapez votre code pour confirmer' : '6 chiffres qui confirmeront vos envois'"></p>
                        </div>
                    </div>
                    <div class="px-4">
                        {{-- Ce qu'on confirme : à qui, combien, d'où vers où --}}
                        <template x-if="vue === 'pin' && dest">
                            <div class="flex items-center gap-3 rounded-[1.5rem] bg-white p-[0.6061rem] pr-4 ring-1 ring-ink/10">
                                <span class="relative shrink-0">
                                    <img x-show="dest.photo" x-bind:src="dest.photo || ''" alt="" class="h-[2.9091rem] w-[2.9091rem] rounded-full bg-white object-cover ring-1 ring-ink/10">
                                    <span x-show="!dest.photo" class="grid h-[2.9091rem] w-[2.9091rem] place-items-center rounded-full bg-brand-300 text-base text-ink" x-text="dest.initiale"></span>
                                    <span class="absolute -bottom-0.5 -right-0.5 grid h-[0.9697rem] w-[0.9697rem] place-items-center rounded-full bg-green-500 text-white ring-2 ring-white"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.4" class="h-[0.5455rem] w-[0.5455rem]"><path d="M5 12l4.5 4.5L19 7" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                                </span>
                                <div class="min-w-0 flex-1 leading-tight">
                                    <p class="truncate text-[0.6061rem] text-ink/50" x-text="'Envoyer à ' + dest.nom"></p>
                                    <p class="mt-0.5 truncate text-[1.2727rem] tracking-tight" x-text="montantTexte(nombre())"></p>
                                    <p class="mt-0.5 flex min-w-0 items-center gap-1 text-[0.6061rem] text-ink/45">
                                        <span class="truncate" x-text="nature === 'trx' ? 'Votre solde TRX' : nomPays(de)"></span>
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="h-[0.6061rem] w-[0.6061rem] shrink-0"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                                        <span class="truncate" x-text="nature === 'trx' ? 'son solde TRX' : 'son solde ' + nomPays(vers)"></span>
                                    </p>
                                </div>
                            </div>
                        </template>
                        <p x-show="vue === 'pin-creer'" class="text-[0.7273rem] leading-relaxed text-ink/60"
                           x-text="pinEtape === 1 ? 'Choisissez 6 chiffres faciles à retenir pour vous, difficiles à deviner pour les autres : pas de suite ni de chiffre répété.' : 'Tapez-les une deuxième fois.'"></p>

                        {{-- Les 6 points, puis « Envoi… » à la même place --}}
                        <div class="flex flex-col items-center pb-4 pt-6">
                            <div class="flex h-[1.9394rem] items-end justify-center gap-[0.9697rem] pb-[0.2424rem]" x-bind:class="secoue && 'sc-secoue'">
                                <template x-for="i in 6" :key="'pt' + i">
                                    <span class="h-[1rem] w-[1rem] rounded-full transition-colors duration-200"
                                          x-bind:class="pointClasse(i)" x-bind:style="{ animationDelay: attente ? ((i - 1) * 0.09) + 's' : '0s' }"></span>
                                </template>
                            </div>
                            <p class="mt-2 h-[1.1515rem] text-[0.7879rem] transition-colors" x-bind:class="pinEtat === 'ok' ? 'text-green-700' : 'text-ink/70'">
                                <span class="transition-opacity duration-200" x-bind:class="(attente || pinEtat === 'ok') ? 'opacity-100' : 'opacity-0'">
                                    <span x-text="pinEtat === 'ok' ? (vue === 'pin' ? 'Envoyé' : 'Enregistré') : (vue === 'pin' ? 'Envoi' : 'Enregistrement')"></span><span x-show="attente" class="sc-points"><span>.</span><span>.</span><span>.</span></span>
                                </span>
                            </p>
                        </div>

                        {{-- Le clavier, effacé pendant l'envoi --}}
                        <div class="grid grid-cols-3 gap-2 transition-opacity duration-200" x-bind:class="(attente || pinEtat) && 'pointer-events-none opacity-25'">
                            <template x-for="k in ['1', '2', '3', '4', '5', '6', '7', '8', '9', '', '0', 'eff']" :key="'k' + k">
                                <div>
                                    <button type="button" x-show="k !== ''" x-on:click="clavier(k)" x-bind:aria-label="k === 'eff' ? 'Effacer' : k"
                                            class="grid h-[2.9091rem] w-full select-none place-items-center rounded-full text-[1.0909rem] transition active:scale-95"
                                            x-bind:class="k === 'eff' ? 'text-ink/60 hover:bg-white active:bg-white' : 'bg-white ring-1 ring-ink/10 hover:ring-ink/30 active:bg-ink active:text-brand-50'">
                                        <span x-show="k !== 'eff'" x-text="k"></span>
                                        <svg x-show="k === 'eff'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5"><path d="M9 5h10a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H9l-6-7 6-7Z"/><path d="m12 9.5 5 5M17 9.5l-5 5"/></svg>
                                    </button>
                                </div>
                            </template>
                        </div>
                    </div>
                    <div class="sticky bottom-0 flex gap-2 bg-brand-50 px-4 pb-4 pt-3">
                        <button type="button" x-on:click="vue === 'pin' ? retourEnvoi() : fermer()" x-bind:disabled="attente"
                                class="flex-1 rounded-full bg-white px-4 py-3 text-sm ring-1 ring-ink/15 transition hover:ring-ink/30 disabled:opacity-40" x-text="vue === 'pin' ? 'Retour' : 'Plus tard'"></button>
                        {{-- La biométrie de ce téléphone, à la place du code (elle se lance seule en arrivant ici). --}}
                        <button type="button" x-show="vue === 'pin' && bio" x-on:click="confirmerBio()" x-bind:disabled="attente || pinEtat !== ''"
                                class="inline-flex flex-1 items-center justify-center gap-2 rounded-full bg-ink px-4 py-3 text-sm text-brand-50 transition-colors hover:bg-brand-500 disabled:opacity-40">
                            <x-fin name="secure-payment-11435466" class="h-[1.0909rem] w-[1.0909rem]" />
                            Biométrie
                        </button>
                    </div>
                </div>

                {{-- 2. Scanner --}}
                <div x-show="vue === 'scan'" x-cloak data-vue="scan">
                    <div class="flex items-center gap-3 px-4 pb-2.5 pt-4">
                        <span class="grid h-[2.1818rem] w-[2.1818rem] shrink-0 place-items-center rounded-full bg-ink text-brand-50"><x-fin name="scanner" class="h-[1.0909rem] w-[1.0909rem]" /></span>
                        <div class="min-w-0 flex-1 leading-tight">
                            <h2 class="text-base">Scanner</h2>
                            <p class="truncate text-[0.6061rem] text-ink/50">Le QR code d’un compte Tchin</p>
                        </div>
                    </div>
                    <div class="px-4">
                        {{-- La caméra --}}
                        <div class="relative h-[min(16.9697rem,42dvh)] overflow-hidden rounded-[1.75rem] bg-ink">
                            <video x-ref="video" playsinline muted autoplay class="absolute inset-0 h-full w-full object-cover transition-opacity duration-200" x-bind:style="{ opacity: cam === 'actif' ? 1 : 0 }"></video>
                            {{-- Le cadre : quatre coins orange, la ligne qui balaie ; autour, l'image assombrie --}}
                            <div x-show="cam === 'actif'" class="pointer-events-none absolute left-1/2 top-1/2 aspect-square w-[62%] max-w-[13rem] -translate-x-1/2 -translate-y-1/2 rounded-[1.25rem] shadow-[0_0_0_999px_rgba(22,22,22,0.45)]">
                                <template x-for="c in ['left-0 top-0 border-l-[0.2424rem] border-t-[0.2424rem] rounded-tl-[1.25rem]', 'right-0 top-0 border-r-[0.2424rem] border-t-[0.2424rem] rounded-tr-[1.25rem]', 'left-0 bottom-0 border-l-[0.2424rem] border-b-[0.2424rem] rounded-bl-[1.25rem]', 'right-0 bottom-0 border-r-[0.2424rem] border-b-[0.2424rem] rounded-br-[1.25rem]']" :key="c">
                                    <span class="absolute h-[1.9394rem] w-[1.9394rem] transition-colors duration-200" x-bind:class="c + (flash ? ' border-green-500' : ' border-brand-500')"></span>
                                </template>
                                <span x-show="!flash" class="sc-ligne absolute inset-x-[8%] h-[0.1818rem] rounded-full bg-brand-500 shadow-[0_0_0.7273rem_0.1212rem_rgba(225,122,33,0.7)]"></span>
                                <span x-show="flash" class="absolute inset-0 grid place-items-center">
                                    <span class="grid h-11 w-11 place-items-center rounded-full bg-green-500 text-white"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" class="h-5 w-5"><path d="M5 12l4.5 4.5L19 7" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                                </span>
                            </div>
                            <p x-show="cam === 'actif' && !flash" class="pointer-events-none absolute inset-x-0 bottom-2.5 text-center">
                                <span class="rounded-full bg-ink/60 px-3 py-1 text-[0.6061rem] text-brand-50/85">Placez le QR code dans le cadre</span>
                            </p>
                            {{-- Démarrage, refus, pas de caméra --}}
                            <div x-show="cam !== 'actif'" class="absolute inset-0 flex flex-col items-center justify-center gap-3 px-6 text-center text-brand-50">
                                <span x-show="cam === 'demarrage'" class="h-6 w-6 animate-spin rounded-full border-2 border-white/15 border-t-brand-500"></span>
                                <template x-if="cam === 'refuse' || cam === 'absent' || cam === 'erreur'">
                                    <div class="flex flex-col items-center gap-3">
                                        <span class="grid h-11 w-11 place-items-center rounded-full bg-white/10"><x-fin name="scanner" class="h-5 w-5" /></span>
                                        <p class="text-[0.7273rem] leading-relaxed text-brand-50/75"
                                           x-text="cam === 'refuse' ? 'Autorisez la caméra pour scanner, ou importez la photo du QR code.' : (cam === 'erreur' ? 'La caméra ne répond pas. Réessayez, ou importez la photo du QR code.' : 'Pas de caméra ici : importez la photo du QR code ou saisissez le Tchin ID.')"></p>
                                        <button type="button" x-show="cam === 'refuse' || cam === 'erreur'" x-on:click="essais = 0; camera()" class="rounded-full bg-brand-500 px-4 py-2 text-[0.7273rem] text-white transition active:scale-95">Réessayer</button>
                                    </div>
                                </template>
                            </div>
                        </div>

                        {{-- Importer · le Tchin ID, sur une ligne, reliés par le col --}}
                        <div class="relative mt-3 flex h-11 shrink-0 items-center gap-[0.4848rem] overflow-hidden">
                            <span class="pointer-events-none absolute left-[calc(6.4848rem+0.2424rem)] top-1/2 h-[1.8182rem] w-[3.1515rem] -translate-x-1/2 -translate-y-1/2 bg-ink" aria-hidden="true"></span>
                            <span class="pointer-events-none absolute left-[calc(6.4848rem+0.2424rem)] top-[calc(50%-1.5289rem)] z-[1] h-[1.7245rem] w-[1.7245rem] -translate-x-1/2 -translate-y-1/2 rounded-full bg-brand-50" aria-hidden="true"></span>
                            <span class="pointer-events-none absolute left-[calc(6.4848rem+0.2424rem)] top-[calc(50%+1.5289rem)] z-[1] h-[1.7245rem] w-[1.7245rem] -translate-x-1/2 -translate-y-1/2 rounded-full bg-brand-50" aria-hidden="true"></span>
                            <label class="relative z-[2] flex h-11 w-[6.4848rem] shrink-0 cursor-pointer select-none items-center justify-center gap-[0.3636rem] rounded-full bg-ink text-brand-50 transition active:scale-[0.97]">
                                <input type="file" accept="image/*" class="sr-only" x-ref="photo" x-on:change="importer($event)">
                                <span x-show="!lecturePhoto" class="grid place-items-center"><x-fin name="file-attachment-11435383" class="h-[0.9697rem] w-[0.9697rem]" /></span>
                                <span x-show="lecturePhoto" class="h-3.5 w-3.5 animate-spin rounded-full border-2 border-white/20 border-t-brand-500"></span>
                                <span class="text-[0.7273rem]">Importer</span>
                            </label>
                            <div class="relative z-[2] flex h-11 min-w-0 flex-1 items-center gap-1 rounded-full bg-ink pl-3.5 pr-1 text-brand-50 ring-2 transition-colors"
                                 x-bind:class="introuvable ? 'ring-red-400' : 'ring-transparent'">
                                <input type="text" x-model="saisie" x-on:input="saisir()" x-on:keydown.enter.prevent="continuer()"
                                       autocomplete="off" autocapitalize="none" autocorrect="off" spellcheck="false" enterkeyhint="go"
                                       placeholder="Tchin ID" aria-label="Tchin ID du destinataire"
                                       class="w-full min-w-0 bg-transparent text-[0.7273rem] outline-none placeholder:text-brand-50/40">
                                <span x-show="!trouve && saisie.trim() && !cherche" class="shrink-0 pr-1.5 text-[0.6061rem] text-brand-50/40">@@tchin</span>
                                <span x-show="cherche && !lecturePhoto" class="mr-2 h-3.5 w-3.5 shrink-0 animate-spin rounded-full border-2 border-white/20 border-t-brand-500"></span>
                                {{-- Trouvé : sa photo de profil, à droite --}}
                                <template x-if="trouve">
                                    <span class="relative shrink-0">
                                        <img x-show="trouve.photo" x-bind:src="trouve.photo || ''" alt="" class="h-[2.3030rem] w-[2.3030rem] rounded-full bg-white object-cover">
                                        <span x-show="!trouve.photo" class="grid h-[2.3030rem] w-[2.3030rem] place-items-center rounded-full bg-brand-300 text-sm text-ink" x-text="trouve.initiale"></span>
                                        <span class="absolute -bottom-0.5 -right-0.5 grid h-[0.9697rem] w-[0.9697rem] place-items-center rounded-full bg-green-500 text-white ring-2 ring-ink"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.4" class="h-[0.5455rem] w-[0.5455rem]"><path d="M5 12l4.5 4.5L19 7" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                                    </span>
                                </template>
                            </div>
                        </div>

                        {{-- Les 5 derniers destinataires : leur photo, un toucher pour leur renvoyer --}}
                        <div x-show="e && e.recents && e.recents.length" class="mt-3 shrink-0">
                            <p class="px-1 text-[0.5455rem] uppercase tracking-wide text-ink/45">Récents</p>
                            <div class="mt-1.5 flex items-center gap-[0.7273rem] px-0.5">
                                <template x-for="r in (e ? e.recents : [])" :key="'rc' + r.id">
                                    <button type="button" x-on:click="versRecent(r)" x-bind:aria-label="'Envoyer à ' + r.id" x-bind:title="r.id"
                                            class="shrink-0 rounded-full transition active:scale-90">
                                        <img x-show="r.photo" x-bind:src="r.photo || ''" alt="" class="h-[2.6667rem] w-[2.6667rem] rounded-full bg-white object-cover ring-2 ring-white">
                                        <span x-show="!r.photo" class="grid h-[2.6667rem] w-[2.6667rem] place-items-center rounded-full bg-brand-300 text-sm text-ink ring-2 ring-white" x-text="r.initiale"></span>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </div>
                    <div class="sticky bottom-0 grid grid-cols-2 gap-2 bg-brand-50 px-4 pb-4 pt-3">
                        <button type="button" x-on:click="fermer()" class="rounded-full bg-white px-4 py-3 text-sm ring-1 ring-ink/15 transition hover:ring-ink/30">Fermer</button>
                        <button type="button" x-on:click="continuer()" x-bind:disabled="!idSaisi()"
                                x-bind:class="idSaisi() ? 'bg-ink text-brand-50 hover:bg-coal' : 'cursor-not-allowed bg-ink/25 text-white/80'"
                                class="rounded-full px-4 py-3 text-sm transition-colors">Continuer</button>
                    </div>
                </div>

                {{-- 3. Envoyer : Argent | TRX, d'où, vers où, combien --}}
                <div x-show="vue === 'envoi'" x-cloak data-vue="envoi">
                    <template x-if="dest">
                        <div class="flex items-center gap-3 px-4 pb-2.5 pt-4">
                            <span class="relative shrink-0">
                                <img x-show="dest.photo" x-bind:src="dest.photo || ''" alt="" class="h-[2.1818rem] w-[2.1818rem] rounded-full bg-white object-cover ring-1 ring-ink/10">
                                <span x-show="!dest.photo" class="grid h-[2.1818rem] w-[2.1818rem] place-items-center rounded-full bg-brand-300 text-sm text-ink" x-text="dest.initiale"></span>
                                <span class="absolute -bottom-0.5 -right-0.5 grid h-[0.9091rem] w-[0.9091rem] place-items-center rounded-full bg-green-500 text-white ring-2 ring-brand-50"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.4" class="h-[0.5455rem] w-[0.5455rem]"><path d="M5 12l4.5 4.5L19 7" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                            </span>
                            <div class="min-w-0 flex-1 leading-tight">
                                <h2 class="truncate text-base" x-text="dest.nom"></h2>
                                <p class="truncate text-[0.6061rem] text-ink/50" x-text="dest.id + ' · compte vérifié'"></p>
                            </div>
                            <button type="button" x-on:click="retourScan()" class="h-[2.1818rem] shrink-0 rounded-full bg-white px-3 text-[0.6667rem] ring-1 ring-ink/10 transition hover:ring-ink/30 active:scale-95">Changer</button>
                        </div>
                    </template>
                    <div class="px-4">
                        {{-- Argent | TRX : deux capsules reliées par le col, l'active porte une pastille crème --}}
                        <div x-show="e && e.trx.actif" class="relative flex h-[3.1515rem] gap-[0.6061rem] overflow-hidden">
                            <span class="pointer-events-none absolute left-1/2 top-1/2 h-[2.1818rem] w-[3.7576rem] -translate-x-1/2 -translate-y-1/2 bg-ink" aria-hidden="true"></span>
                            <span class="pointer-events-none absolute left-1/2 top-[calc(50%-1.8485rem)] z-[1] h-[2.1212rem] w-[2.1212rem] -translate-x-1/2 -translate-y-1/2 rounded-full bg-brand-50" aria-hidden="true"></span>
                            <span class="pointer-events-none absolute left-1/2 top-[calc(50%+1.8485rem)] z-[1] h-[2.1212rem] w-[2.1212rem] -translate-x-1/2 -translate-y-1/2 rounded-full bg-brand-50" aria-hidden="true"></span>
                            <template x-for="n in ['argent', 'trx']" :key="'nat' + n">
                                <button type="button" x-on:click="choisirNature(n)" x-bind:aria-pressed="nature === n"
                                        class="relative z-[2] flex h-full min-w-0 flex-1 items-center justify-center rounded-full bg-ink p-[0.2424rem] text-brand-50 transition active:scale-[0.98]">
                                    <span class="flex h-full w-full items-center justify-center gap-2 rounded-full text-[0.7879rem] transition-colors"
                                          x-bind:class="nature === n ? 'bg-brand-50 text-ink' : 'text-brand-50/80'">
                                        <img x-show="n === 'trx'" x-bind:src="cfg.tron" alt="" class="h-[0.9697rem] w-[0.9697rem]">
                                        <span x-text="n === 'trx' ? 'TRX' : 'Argent'"></span>
                                    </span>
                                </button>
                            </template>
                        </div>

                        {{-- Argent : [mon solde ▾]=(→)=[son solde ▾] --}}
                        <div x-show="nature === 'argent'" x-bind:class="e && e.trx.actif ? 'mt-3' : ''">
                            <div class="relative flex h-11 items-center gap-[0.4848rem] overflow-hidden">
                                <span class="pointer-events-none absolute left-[calc(50%-1.6174rem)] top-1/2 h-[1.8182rem] w-[3.1515rem] -translate-x-1/2 -translate-y-1/2 bg-ink" aria-hidden="true"></span>
                                <span class="pointer-events-none absolute left-[calc(50%-1.6174rem)] top-[calc(50%-1.5289rem)] z-[1] h-[1.7245rem] w-[1.7245rem] -translate-x-1/2 -translate-y-1/2 rounded-full bg-brand-50" aria-hidden="true"></span>
                                <span class="pointer-events-none absolute left-[calc(50%-1.6174rem)] top-[calc(50%+1.5289rem)] z-[1] h-[1.7245rem] w-[1.7245rem] -translate-x-1/2 -translate-y-1/2 rounded-full bg-brand-50" aria-hidden="true"></span>
                                <span class="pointer-events-none absolute left-[calc(50%+1.6174rem)] top-1/2 h-[1.8182rem] w-[3.1515rem] -translate-x-1/2 -translate-y-1/2 bg-ink" aria-hidden="true"></span>
                                <span class="pointer-events-none absolute left-[calc(50%+1.6174rem)] top-[calc(50%-1.5289rem)] z-[1] h-[1.7245rem] w-[1.7245rem] -translate-x-1/2 -translate-y-1/2 rounded-full bg-brand-50" aria-hidden="true"></span>
                                <span class="pointer-events-none absolute left-[calc(50%+1.6174rem)] top-[calc(50%+1.5289rem)] z-[1] h-[1.7245rem] w-[1.7245rem] -translate-x-1/2 -translate-y-1/2 rounded-full bg-brand-50" aria-hidden="true"></span>
                                <button type="button" x-on:click.stop="menuOuvrir('de', $event)" aria-haspopup="listbox" x-bind:aria-expanded="menu === 'de'" aria-label="Choisir votre solde"
                                        class="relative z-[2] flex h-11 min-w-0 flex-1 select-none items-center justify-center gap-[0.2424rem] rounded-full bg-ink px-[0.3636rem] text-brand-50 transition active:scale-[0.97]"
                                        x-bind:class="menu === 'de' && 'text-brand-300'">
                                    <img x-bind:src="pays(de) ? pays(de).flag : ''" alt="" class="h-[1rem] w-[1.3939rem] shrink-0 rounded object-cover">
                                    <span class="truncate text-[0.6970rem]" x-text="nomPays(de) || '—'"></span>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" class="h-[0.6061rem] w-[0.6061rem] shrink-0 opacity-60 transition-transform duration-150" x-bind:class="menu === 'de' && 'rotate-180'"><path d="m6 9 6 6 6-6"/></svg>
                                </button>
                                <span class="relative z-[2] grid h-11 w-11 shrink-0 place-items-center rounded-full bg-ink" aria-hidden="true">
                                    <span class="grid h-[2.1818rem] w-[2.1818rem] place-items-center rounded-full bg-brand-500 text-white shadow-soft">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="h-[1.0909rem] w-[1.0909rem]"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                                    </span>
                                </span>
                                <button type="button" x-on:click.stop="menuOuvrir('vers', $event)" aria-haspopup="listbox" x-bind:aria-expanded="menu === 'vers'" aria-label="Choisir son solde"
                                        class="relative z-[2] flex h-11 min-w-0 flex-1 select-none items-center justify-center gap-[0.2424rem] rounded-full bg-ink px-[0.3636rem] text-brand-50 transition active:scale-[0.97]"
                                        x-bind:class="menu === 'vers' && 'text-brand-300'">
                                    <img x-bind:src="pays(vers) ? pays(vers).flag : ''" alt="" class="h-[1rem] w-[1.3939rem] shrink-0 rounded object-cover">
                                    <span class="truncate text-[0.6970rem]" x-text="nomPays(vers) || '—'"></span>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" class="h-[0.6061rem] w-[0.6061rem] shrink-0 opacity-60 transition-transform duration-150" x-bind:class="menu === 'vers' && 'rotate-180'"><path d="m6 9 6 6 6-6"/></svg>
                                </button>
                            </div>
                            <div class="mt-1 grid grid-cols-[minmax(0,1fr)_2.75rem_minmax(0,1fr)] gap-[0.4848rem] text-center text-[0.6061rem] text-ink/50">
                                <span class="truncate" x-text="'Solde ' + money(soldePays(de))"></span>
                                <span></span>
                                <span class="truncate" x-text="dest ? 'Chez ' + dest.nom : ''"></span>
                            </div>
                        </div>

                        {{-- TRX : son solde --}}
                        <div x-show="nature === 'trx'" x-cloak class="mt-3 flex items-center gap-2.5 rounded-full bg-ink py-[0.3636rem] pl-[0.3636rem] pr-4 text-brand-50">
                            <span class="grid h-[2.1818rem] w-[2.1818rem] shrink-0 place-items-center rounded-full bg-white"><img x-bind:src="cfg.tron" alt="" class="h-[1.1515rem] w-[1.1515rem]"></span>
                            <span class="min-w-0 flex-1 truncate text-[0.7273rem]">Votre solde TRX</span>
                            <span class="shrink-0 text-[0.7879rem]" x-text="e ? trxTexte(e.trx.solde) + ' TRX' : ''"></span>
                        </div>

                        {{-- Le montant --}}
                        <div class="mt-3 rounded-2xl bg-white px-4 pb-2.5 pt-2 ring-1 transition-colors" x-bind:class="rouge() ? 'ring-red-400' : 'ring-ink/10'">
                            <div class="flex items-center justify-between gap-2 text-[0.6667rem] text-ink/50">
                                <span>Montant</span>
                                <button type="button" x-on:click="max()" class="rounded-full bg-ink px-2.5 py-0.5 text-[0.6061rem] uppercase tracking-wide text-brand-50 transition-colors hover:bg-coal active:scale-95">Max</button>
                            </div>
                            <div class="mt-1 flex items-baseline gap-2">
                                <input type="text" x-bind:inputmode="nature === 'trx' ? 'decimal' : 'numeric'" x-model="montant" x-on:input="saisieMontant()" x-on:blur="touche = true"
                                       placeholder="0" autocomplete="off" aria-label="Montant à envoyer"
                                       class="w-full min-w-0 flex-1 bg-transparent text-[1.6970rem] tracking-tight outline-none" x-bind:class="rouge() && 'text-red-500'">
                                <span class="shrink-0 text-sm text-ink/45" x-text="nature === 'trx' ? 'TRX' : 'FCFA'"></span>
                            </div>
                            <p x-show="equivalent(nombre())" class="text-[0.6667rem] text-ink/45" x-text="'≈ ' + equivalent(nombre())"></p>
                        </div>

                        <div class="mt-3 space-y-1 px-1 pb-2 text-[0.7273rem]">
                            <div class="flex justify-between gap-2">
                                <span class="truncate text-ink/55" x-text="dest ? dest.nom + ' reçoit' + (nature === 'argent' && nomPays(vers) ? ' · ' + nomPays(vers) : '') : ''"></span>
                                <span class="shrink-0 text-right" x-text="montantTexte(net())"></span>
                            </div>
                            <div class="flex justify-between gap-2">
                                <span class="text-ink/55" x-text="'Frais' + (e && e.frais ? ' (' + String(e.frais).replace('.', ',') + ' %)' : '')"></span>
                                <span class="text-ink/70" x-text="frais() ? '− ' + montantTexte(frais()) : 'Offert'"></span>
                            </div>
                        </div>
                    </div>
                    <div class="sticky bottom-0 grid grid-cols-2 gap-2 bg-brand-50 px-4 pb-4 pt-4">
                        <button type="button" x-on:click="retourScan()" class="rounded-full bg-white px-4 py-3 text-sm ring-1 ring-ink/15 transition hover:ring-ink/30">Retour</button>
                        <button type="button" x-on:click="versPin()" x-bind:disabled="!pret()"
                                x-bind:class="pret() ? 'bg-ink text-brand-50 hover:bg-coal' : 'cursor-not-allowed bg-ink/25 text-white/80'"
                                class="truncate rounded-full px-4 py-3 text-sm transition-colors" x-text="nombre() ? 'Envoyer ' + montantCourt(nombre()) : 'Envoyer'"></button>
                    </div>
                </div>

                {{-- 4. Le déroulé de l'envoi --}}
                <div x-show="vue === 'flux'" x-cloak data-vue="flux">
                    <template x-if="fait">
                        <div>
                            <div class="flex items-center gap-3 px-4 pb-2.5 pt-4">
                                <span class="relative shrink-0">
                                    <span class="grid h-[2.1818rem] w-[2.1818rem] place-items-center rounded-full transition-colors duration-300"
                                          x-bind:class="termine() ? 'bg-green-100 text-green-600' : 'bg-ink text-brand-50'">
                                        <svg x-show="termine()" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" class="h-5 w-5"><path d="M5 12l4.5 4.5L19 7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                        <span x-show="!termine()" class="grid place-items-center"><x-fin name="ui-envoyer" class="h-[1.0909rem] w-[1.0909rem]" /></span>
                                    </span>
                                    <span x-show="!termine()" class="absolute -bottom-0.5 -right-0.5 h-3 w-3 animate-pulse rounded-full bg-brand-500 ring-2 ring-brand-50"></span>
                                </span>
                                <div class="min-w-0 leading-tight">
                                    <h2 class="text-base" x-text="termine() ? 'Envoyé' : 'Envoi en cours'"></h2>
                                    <p class="truncate text-[0.6061rem] text-ink/50" x-text="montantTexte(fait.montant, fait.nature) + ' → ' + (fait.destinataire ? fait.destinataire.nom : '')"></p>
                                </div>
                            </div>
                            <div class="px-4 pt-1">
                                <template x-for="(t, i) in etapes()" :key="'se' + t.cle">
                                    <div>
                                        <div x-show="i > 0" class="sc-chaine ml-[1.0606rem] h-[1.6970rem] w-[0.3636rem] -translate-x-1/2"
                                             x-bind:class="etatEtape(i) === 'en_cours' && 'sc-anime'"
                                             x-bind:style="{ backgroundImage: 'url(\'data:image/svg+xml,' + (termine() ? '{{ $scChaine['verte'] }}' : (etatEtape(i) === 'attente' ? '{{ $scChaine['gris'] }}' : '{{ $scChaine['orange'] }}')) + '\')' }"></div>
                                        <div class="flex items-center gap-2.5 transition-opacity duration-300" x-bind:class="etatEtape(i) === 'attente' && 'opacity-50'">
                                            <span class="relative shrink-0">
                                                <span x-show="etatEtape(i) === 'en_cours'" class="sc-onde absolute inset-0 rounded-full bg-brand-500/40"></span>
                                                <span class="relative grid h-[2.1212rem] w-[2.1212rem] place-items-center rounded-full text-[0.6667rem]"
                                                      x-bind:class="{ 'bg-ink/10 text-ink/50': etatEtape(i) === 'attente', 'bg-white ring-2 ring-brand-500': etatEtape(i) === 'en_cours', 'bg-green-100 text-green-600': etatEtape(i) === 'fait' }">
                                                    <span x-show="etatEtape(i) === 'attente'" x-text="i + 1"></span>
                                                    <span x-show="etatEtape(i) === 'en_cours'" class="h-3.5 w-3.5 animate-spin rounded-full border-2 border-ink/15 border-t-brand-500"></span>
                                                    <svg x-show="etatEtape(i) === 'fait'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" class="h-3.5 w-3.5"><path d="M5 12l4.5 4.5L19 7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                                </span>
                                            </span>
                                            <div class="min-w-0 flex-1 leading-tight">
                                                <p class="truncate text-[0.7273rem]" x-text="t.titre"></p>
                                                <p class="truncate text-[0.6061rem] text-ink/45" x-text="t.texte"></p>
                                            </div>
                                            <img x-show="t.img" x-bind:src="t.img || ''" alt="" class="h-[1.8182rem] w-[1.8182rem] shrink-0 rounded-full bg-white object-cover ring-1 ring-ink/10">
                                        </div>
                                    </div>
                                </template>
                                <div x-show="termine()" class="mt-4 space-y-1 rounded-2xl bg-white px-4 py-2.5 text-[0.6667rem] ring-1 ring-ink/10">
                                    <div class="flex justify-between gap-3"><span class="text-ink/55">Envoyé</span><span x-text="montantTexte(fait.montant, fait.nature)"></span></div>
                                    <div class="flex justify-between gap-3"><span class="text-ink/55">Frais</span><span x-text="fait.frais ? '− ' + montantTexte(fait.frais, fait.nature) : 'Offert'"></span></div>
                                    <div class="flex justify-between gap-3"><span class="truncate text-ink/55" x-text="'Reçu par ' + (fait.destinataire ? fait.destinataire.nom : '')"></span><span class="shrink-0 text-green-700" x-text="montantTexte(fait.net, fait.nature)"></span></div>
                                </div>
                            </div>
                            <div class="sticky bottom-0 grid grid-cols-2 gap-2 bg-brand-50 px-4 pb-4 pt-4">
                                <button type="button" x-on:click="fermer()" class="rounded-full bg-white px-4 py-3 text-sm ring-1 ring-ink/15 transition hover:ring-ink/30">Fermer</button>
                                <button type="button" x-on:click="nouvelEnvoi()" x-bind:disabled="!termine()"
                                        x-bind:class="termine() ? 'bg-ink text-brand-50 hover:bg-coal' : 'cursor-not-allowed bg-ink/25 text-white/80'"
                                        class="rounded-full px-4 py-3 text-sm transition-colors">Nouvel envoi</button>
                            </div>
                        </div>
                    </template>
                </div>

                </div>

                {{-- Le menu des soldes, posé au-dessus de la fenêtre (rien n'est coupé), sous ou au-dessus de la pilule --}}
                <div x-show="menu" x-cloak x-on:click.stop x-bind:style="menuStyle"
                     x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 scale-[0.98]" x-transition:enter-end="opacity-100 scale-100"
                     class="absolute inset-x-4 z-30 flex flex-col rounded-[1.5rem] bg-ink p-[0.3636rem] text-brand-50 shadow-warm">
                    <p class="px-3 pb-1 pt-1.5 text-[0.6061rem] uppercase tracking-wide text-brand-50/45" x-text="menu === 'vers' ? 'Vers quel solde de ' + (dest ? dest.nom : '') + ' ?' : 'Depuis quel solde ?'"></p>
                    <div class="no-scrollbar min-h-0 overflow-y-auto" role="listbox">
                        <template x-for="c in (e ? e.pays : [])" :key="'sm' + c.code">
                            <button type="button" role="option" x-bind:aria-selected="menuChoisi(c)" x-on:click="menuChoisir(c)" x-bind:disabled="!menuPossible(c)"
                                    class="flex w-full items-center gap-2.5 rounded-full px-3 py-[0.5455rem] text-left transition-colors"
                                    x-bind:class="!menuPossible(c) ? 'cursor-not-allowed opacity-35' : (menuChoisi(c) ? 'bg-white/10' : 'hover:bg-white/5 active:bg-white/10')">
                                <img x-bind:src="c.flag" alt="" class="h-[1rem] w-[1.3939rem] shrink-0 rounded object-cover">
                                <span class="min-w-0 flex-1 truncate text-[0.7273rem]" x-text="c.name"></span>
                                <span x-show="menu === 'de'" class="shrink-0 text-[0.6667rem] text-brand-50/55" x-text="money(c.solde)"></span>
                                <span x-show="menu === 'vers' && dest && dest.pays === c.code" class="shrink-0 text-[0.6061rem] text-brand-50/55">son pays</span>
                                <span class="grid h-[1.0909rem] w-[1.0909rem] shrink-0 place-items-center rounded-full"
                                      x-bind:class="menuChoisi(c) ? 'bg-brand-500 text-white' : 'ring-1 ring-white/20'">
                                    <svg x-show="menuChoisi(c)" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" class="h-[0.6061rem] w-[0.6061rem]"><path d="M5 12l4.5 4.5L19 7"/></svg>
                                </span>
                            </button>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
    /* Le scanner : voir le commentaire en tête du composant « scanner ».
       Rien de ce script ne doit contenir de balise de composant Blade. */
    function scannerTchin(cfg) {
        return {
            cfg: cfg, open: false, vue: 'charge', e: null,
            // La caméra : demarrage · actif · refuse · absent
            cam: 'demarrage', flux: null, raf: null, occupe: false, dernier: 0, flash: false, avertiAt: 0,
            // Les relances de la caméra (17 oct. 2026) : essais d'affilée, numéro du démarrage en cours, dernière image vue.
            essais: 0, demarrage: 0, vuA: 0,
            detecteur: undefined, jsqrCharge: null, toile: null, lecturePhoto: false,
            // Le Tchin ID saisi
            saisie: '', trouve: null, introuvable: '', cherche: false, tSaisie: null,
            // L'envoi
            dest: null, via: null, nature: 'argent', de: '', vers: '', montant: '', touche: false, cle: '', menu: null, menuStyle: {},
            // Le Tchin PIN
            // attente : le code part (les points ondulent) ; pinEtat : '' · ok (vert) · erreur (rouge)
            pin: '', pinEtape: 1, pinPremier: '', attente: false, pinEtat: '', secoue: false,
            // La biométrie : ce téléphone l'a-t-il (clé retenue par la première visite) ? L'envoi en cours l'a-t-il utilisée ?
            bio: false, parBio: false,
            // La hauteur de la fenêtre : celle du contenu de l'étape (0 = naturelle)
            hauteur: 0,
            // Le déroulé
            fait: null, pas: 0, tFlux: null, aRecharger: false,

            init() {
                // L'écran de droite suit la fenêtre (et peut lui demander de se fermer).
                this.$watch('open', (v) => window.dispatchEvent(new CustomEvent('tchin-feuille', { detail: { nom: 'scanner', ouverte: v } })));
                window.addEventListener('tchin-feuille-fermer', () => { if (this.open) { this.fermer() } });
                document.addEventListener('visibilitychange', () => {
                    if (document.hidden) { this.arreter() } else if (this.open && this.vue === 'scan' && !this.flux) { this.camera() }
                });
                // Retour sur la page par le bouton « précédent » (page gardée en mémoire) : la caméra repart.
                window.addEventListener('pageshow', () => { if (this.open && this.vue === 'scan') { this.camera() } });
                window.addEventListener('resize', () => this.mesurer());
                // Et à chaque changement d'étape, sans attendre l'observateur — une fois
                // l'écran à jour (avant, l'ancienne étape est encore affichée).
                ['vue', 'nature', 'pinEtape', 'pas', 'dest', 'e'].forEach((v) => this.$watch(v, () => [0, 60, 250].forEach((ms) => setTimeout(() => this.mesurer(), ms))));
            },
            /* Chaque changement d'étape (ou de contenu) change la hauteur, en douceur (x-init du contenu). */
            observer(el) {
                if (window.ResizeObserver) { new ResizeObserver(() => this.mesurer()).observe(el) }
            },
            /* La hauteur de l'étape affichée seulement : l'ancienne reste visible un instant
               (le temps de ses petites transitions), elle ne doit pas compter. */
            mesurer() {
                if (!this.open || !this.$refs.contenu) { return }
                const el = [...this.$refs.contenu.children].find((x) => (x.dataset.vue || '').split(' ').includes(this.vue));
                const f = this.$refs.feuille, bord = f ? f.offsetHeight - f.clientHeight : 2;   // la bordure de la fenêtre
                const h = el ? el.offsetHeight : 0;
                if (h > 0) { this.hauteur = Math.min(h + Math.max(0, bord), Math.round(window.innerHeight * 0.9)) }
            },
            async ouvrir() {
                // Ordinateur large : le scanner s'ouvre dans l'écran de droite.
                if (window.tchinEcran && window.tchinEcran.relayer('tchin-scanner')) { return }
                this.open = true; this.vue = 'charge'; this.menu = null;
                this.saisie = ''; this.trouve = null; this.introuvable = ''; this.dest = null; this.fait = null;
                const j = await this.lire(this.cfg.routes.etat);
                if (!this.open) { return }
                if (!j || !j.pays) { window.toast('Le scanner n’a pas pu s’ouvrir. Réessayez.', 'erreur'); this.open = false; return }
                this.e = j;
                this.bio = !!(window.tchinBio && window.tchinBio.cle(this.cfg.uid));
                if (!j.pin) { this.vue = 'pin-creer'; this.pin = ''; this.pinEtape = 1; this.pinPremier = ''; return }
                this.allerScan();
            },
            fermer() {
                if (this.attente) { return }
                this.open = false; this.menu = null; this.arreter(); clearTimeout(this.tFlux); this.hauteur = 0;
                // Après un envoi, la page montre les nouveaux soldes — la grande page, quand
                // le scanner était dans l'écran de droite.
                if (this.aRecharger) { this.aRecharger = false; window.top.location.reload() }
            },
            async lire(url) {
                try {
                    const r = await fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
                    return r.ok ? await r.json() : null;
                } catch (_) { return null }
            },
            async poster(url, corps) {
                const jeton = (document.querySelector('meta[name=csrf-token]') || {}).content || '';
                const r = await fetch(url, {
                    method: 'POST', credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': jeton },
                    body: JSON.stringify(corps),
                });
                const j = await r.json().catch(() => ({}));
                return { http: r.status, ...j };
            },

            /* ----- La caméra et la lecture ----- */
            allerScan() {
                this.vue = 'scan'; this.flash = false; this.menu = null;
                this.$nextTick(() => this.camera());
            },
            /* La caméra (revue le 17 oct. 2026 : après un premier scan, au retour, elle ne repartait
               plus). Chaque démarrage a son numéro : un ancien qui finit en retard ne gêne pas le
               nouveau. Caméra encore occupée (Android la rend lentement) : jusqu'à 4 essais espacés,
               les derniers sans exigence de résolution. La lecture de la vidéo n'attend jamais plus de 4 s. */
            async camera() {
                this.arreter();
                const n = ++this.demarrage;
                this.cam = 'demarrage';
                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) { this.cam = 'absent'; return }
                this.lecteur();
                const souple = this.essais >= 2;
                let flux;
                try {
                    flux = await navigator.mediaDevices.getUserMedia(souple
                        ? { video: { facingMode: { ideal: 'environment' } }, audio: false }
                        : { video: { facingMode: { ideal: 'environment' }, width: { ideal: 1280 }, height: { ideal: 720 } }, audio: false });
                } catch (err) {
                    if (n !== this.demarrage) { return }
                    const nom = err && err.name;
                    if (nom === 'NotAllowedError' || nom === 'SecurityError') { this.cam = 'refuse'; return }
                    if (nom === 'NotFoundError' || nom === 'DevicesNotFoundError') { this.cam = 'absent'; return }
                    // Occupée, interrompue, contrainte impossible : on réessaie un peu plus tard.
                    if (this.essais < 3 && this.open && this.vue === 'scan') {
                        this.essais++;
                        setTimeout(() => { if (n === this.demarrage && this.open && this.vue === 'scan') { this.camera() } }, 400 * this.essais + 300);
                        return;
                    }
                    this.cam = 'erreur';
                    return;
                }
                // Fermé, parti ailleurs, ou un démarrage plus récent entre-temps.
                if (n !== this.demarrage || !this.open || this.vue !== 'scan') { flux.getTracks().forEach((t) => t.stop()); return }
                this.flux = flux;
                // La caméra s'arrête toute seule (appel, autre appli) : elle repart si on scanne encore.
                flux.getVideoTracks().forEach((t) => t.addEventListener('ended', () => {
                    if (this.flux === flux && this.open && this.vue === 'scan') { this.camera() }
                }));
                const v = this.$refs.video;
                v.srcObject = flux;
                try { await Promise.race([v.play(), new Promise((ok) => setTimeout(ok, 4000))]) } catch (_) {}
                if (n !== this.demarrage) { return }
                this.essais = 0; this.vuA = Date.now();
                this.cam = 'actif';
                this.boucle();
            },
            arreter() {
                if (this.raf) { cancelAnimationFrame(this.raf); this.raf = null }
                if (this.flux) { this.flux.getTracks().forEach((t) => t.stop()); this.flux = null }
                if (this.$refs.video) { this.$refs.video.srcObject = null }
            },
            /* Le lecteur du navigateur s'il sait lire les QR codes, sinon jsQR (chargé une fois). */
            async lecteur() {
                if (this.detecteur !== undefined) { return this.detecteur }
                this.detecteur = null;
                if ('BarcodeDetector' in window) {
                    try {
                        const formats = await window.BarcodeDetector.getSupportedFormats();
                        if (formats.includes('qr_code')) { this.detecteur = new window.BarcodeDetector({ formats: ['qr_code'] }) }
                    } catch (_) {}
                }
                if (!this.detecteur) { await this.chargerJsqr() }
                return this.detecteur;
            },
            chargerJsqr() {
                if (window.jsQR) { return Promise.resolve() }
                return this.jsqrCharge || (this.jsqrCharge = new Promise((ok) => {
                    const s = document.createElement('script');
                    s.src = this.cfg.jsqr; s.onload = ok; s.onerror = () => { this.jsqrCharge = null; ok() };
                    document.head.appendChild(s);
                }));
            },
            /* Lit une image (la vidéo, ou une photo). `fort` : une photo — plus grand, et les deux sens de couleur. */
            async decoder(source, w, h, fort) {
                const lecteur = await this.lecteur();
                if (lecteur) {
                    try { const r = await lecteur.detect(source); if (r && r.length) { return r[0].rawValue } } catch (_) {}
                    if (!fort) { return null }
                    // Une photo que le lecteur du navigateur n'a pas lue : jsQR essaie aussi.
                    await this.chargerJsqr();
                }
                if (!window.jsQR || !w || !h) { return null }
                const tailles = fort ? [1200, 800, 500] : [640];
                for (const max of tailles) {
                    // La vidéo : le carré du milieu (le cadre) ; une photo : toute l'image.
                    const cote = fort ? null : Math.min(w, h);
                    const sw = cote || w, sh = cote || h, sx = cote ? (w - cote) / 2 : 0, sy = cote ? (h - cote) / 2 : 0;
                    const k = Math.min(1, max / Math.max(sw, sh));
                    const c = this.toile || (this.toile = document.createElement('canvas'));
                    c.width = Math.max(1, Math.round(sw * k)); c.height = Math.max(1, Math.round(sh * k));
                    const ctx = c.getContext('2d', { willReadFrequently: true });
                    ctx.drawImage(source, sx, sy, sw, sh, 0, 0, c.width, c.height);
                    const d = ctx.getImageData(0, 0, c.width, c.height);
                    const r = window.jsQR(d.data, c.width, c.height, { inversionAttempts: fort ? 'attemptBoth' : 'dontInvert' });
                    if (r && r.data) { return r.data }
                }
                return null;
            },
            boucle() {
                const tour = async () => {
                    if (!this.flux || this.cam !== 'actif' || this.vue !== 'scan' || !this.open) { this.raf = null; return }
                    const v = this.$refs.video;
                    // Garde-fou : plus aucune image depuis 5 s, on redémarre la caméra.
                    if (v && v.readyState >= 2) { this.vuA = Date.now() } else if (Date.now() - this.vuA > 5000) { this.raf = null; this.camera(); return }
                    if (v && v.readyState >= 2 && !this.occupe && !this.cherche && Date.now() - this.dernier > 200) {
                        this.occupe = true; this.dernier = Date.now();
                        try {
                            const t = await this.decoder(v, v.videoWidth, v.videoHeight, false);
                            if (t) { this.lu(t, 'scan') }
                        } catch (_) {} finally { this.occupe = false }
                    }
                    if (this.flux) { this.raf = requestAnimationFrame(tour) }
                };
                this.raf = requestAnimationFrame(tour);
            },
            /* Un QR lu : un Tchin ID (« nom@tchin ») passe à la suite ; autre chose le dit, sans insister. */
            lu(texte, via) {
                const id = this.idDepuis(texte);
                if (!id) {
                    if (via === 'photo' || Date.now() - this.avertiAt > 4000) { this.avertiAt = Date.now(); window.toast('Ce QR code n’est pas un Tchin ID.', 'info') }
                    return;
                }
                if (this.cherche) { return }
                this.flash = true;
                if (navigator.vibrate) { navigator.vibrate(30) }
                this.arreter();
                this.choisir(id, via);
            },
            idDepuis(t) {
                const m = String(t || '').trim().match(/^@?([a-z0-9._]{3,30})@tchin$/i);
                return m ? m[1].toLowerCase() : null;
            },
            async importer(ev) {
                const f = ev.target.files && ev.target.files[0];
                ev.target.value = '';
                if (!f) { return }
                this.lecturePhoto = true;
                let texte = null;
                try {
                    const img = await new Promise((ok, ko) => {
                        const i = new Image(); const url = URL.createObjectURL(f);
                        i.onload = () => { URL.revokeObjectURL(url); ok(i) }; i.onerror = () => { URL.revokeObjectURL(url); ko() };
                        i.src = url;
                    });
                    texte = await this.decoder(img, img.naturalWidth, img.naturalHeight, true);
                } catch (_) {}
                this.lecturePhoto = false;
                if (!texte) { window.toast('Aucun QR code lisible sur cette image.', 'erreur'); return }
                this.lu(texte, 'photo');
            },
            async choisir(id, via) {
                this.cherche = true;
                let j = null;
                try { j = await this.poster(this.cfg.routes.trouver, { id: id }) } catch (_) {}
                this.cherche = false;
                if (!j || !j.ok) {
                    window.toast((j && j.message) || 'Connexion impossible. Réessayez.', 'erreur');
                    this.flash = false;
                    if (this.open && this.vue === 'scan' && via === 'scan') { setTimeout(() => { if (this.open && this.vue === 'scan') { this.camera() } }, 1500) }
                    return;
                }
                this.dest = j.compte; this.via = via;
                setTimeout(() => this.allerEnvoi(), via === 'scan' ? 350 : 0);
            },

            /* ----- Le Tchin ID saisi ----- */
            idSaisi() {
                const v = String(this.saisie || '').trim().toLowerCase().replace(/^@/, '').replace(/@tchin$/, '');
                return /^[a-z0-9._]{3,30}$/.test(v) ? v : null;
            },
            saisir() {
                clearTimeout(this.tSaisie); this.trouve = null; this.introuvable = '';
                if (this.idSaisi()) { this.tSaisie = setTimeout(() => this.verifierSaisie(), 450) }
            },
            async verifierSaisie() {
                const id = this.idSaisi();
                if (!id) { return }
                this.cherche = true;
                let j = null;
                try { j = await this.poster(this.cfg.routes.trouver, { id: id }) } catch (_) {}
                this.cherche = false;
                if (this.idSaisi() !== id) { return }
                if (j && j.ok) { this.trouve = j.compte } else { this.introuvable = (j && j.message) || 'Connexion impossible. Réessayez.' }
            },
            async continuer() {
                if (!this.idSaisi()) { return }
                if (!this.trouve && !this.introuvable) { clearTimeout(this.tSaisie); await this.verifierSaisie() }
                if (this.trouve) { this.dest = this.trouve; this.via = 'id'; this.arreter(); this.allerEnvoi(); return }
                if (this.introuvable) { window.toast(this.introuvable, 'erreur') }
            },
            versRecent(r) { this.dest = r; this.via = 'recent'; this.arreter(); this.allerEnvoi() },
            retourScan() { this.menu = null; this.dest = null; this.saisie = ''; this.trouve = null; this.introuvable = ''; this.flash = false; this.occupe = false; this.essais = 0; this.allerScan() },

            /* ----- L'envoi ----- */
            allerEnvoi() {
                this.vue = 'envoi'; this.menu = null; this.montant = ''; this.touche = false; this.cle = ''; this.flash = false;
                const pays = this.e.pays;
                // De : le pays de son compte s'il a de quoi, sinon son plus gros solde.
                const avec = pays.filter((c) => c.solde >= this.e.minimum).sort((a, b) => b.solde - a.solde);
                const chezSoi = avec.find((c) => c.code === this.e.paysCompte);
                this.de = ((chezSoi || avec[0] || pays.find((c) => c.code === this.e.paysCompte) || pays[0]) || {}).code || '';
                // Vers : le pays du destinataire, sinon le même que le départ.
                this.vers = this.dest.pays && pays.some((c) => c.code === this.dest.pays) ? this.dest.pays : this.de;
                // Pas d'argent mais des TRX : on commence par les TRX.
                this.nature = !avec.length && this.e.trx.actif && this.e.trx.solde >= this.e.minimumTrx ? 'trx' : 'argent';
            },
            choisirNature(n) { if (this.nature !== n) { this.nature = n; this.montant = ''; this.touche = false; this.menu = null } },
            pays(code) { return this.e ? this.e.pays.find((c) => c.code === code) || null : null },
            nomPays(code) { const c = this.pays(code); return c ? c.name : '' },
            soldePays(code) { const c = this.pays(code); return c ? c.solde : 0 },
            menuOuvrir(nom, ev) {
                if (this.menu === nom) { this.menu = null; return }
                const f = this.$refs.feuille.getBoundingClientRect(), b = ev.currentTarget.getBoundingClientRect(), d = this.$refs.feuille.scrollTop;
                const dessous = f.bottom - b.bottom - 16, dessus = b.top - f.top - 16;
                // En objet : un style lié en texte effacerait le display:none de x-show.
                this.menuStyle = dessous >= 200 || dessous >= dessus
                    ? { top: (b.bottom - f.top + d + 8) + 'px', bottom: null, maxHeight: Math.max(140, dessous) + 'px' }
                    : { top: null, bottom: (f.bottom - b.top - d + 8) + 'px', maxHeight: Math.max(140, dessus) + 'px' };
                this.menu = nom;
            },
            menuChoisi(c) { return (this.menu === 'de' ? this.de : this.vers) === c.code },
            menuPossible(c) { return this.menu === 'vers' || c.solde >= this.e.minimum },
            menuChoisir(c) {
                if (!this.menuPossible(c)) { return }
                if (this.menu === 'de') { this.de = c.code } else { this.vers = c.code }
                this.menu = null;
            },
            nombre() {
                if (this.nature === 'trx') {
                    const v = parseFloat(String(this.montant).replace(/\s/g, '').replace(',', '.'));
                    return isFinite(v) && v > 0 ? Math.floor(v * 1e6 + 1e-6) / 1e6 : 0;
                }
                const n = parseInt(String(this.montant).replace(/\D/g, ''), 10);
                return isFinite(n) ? n : 0;
            },
            saisieMontant() {
                if (this.nature === 'trx') {
                    let v = String(this.montant).replace(/[^\d,.]/g, '').replace(/\./g, ',');
                    const i = v.indexOf(',');
                    if (i >= 0) { v = v.slice(0, i + 1) + v.slice(i + 1).replace(/,/g, '').slice(0, 6) }
                    this.montant = v;
                    return;
                }
                this.montant = this.nombre() ? this.chiffre(this.nombre()) : '';
            },
            chiffre(n) { return new Intl.NumberFormat('fr-FR').format(n || 0) },
            money(n) { return this.chiffre(n) + ' FCFA' },
            trxTexte(v) { return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 6 }).format(v || 0) },
            montantTexte(n, nature) { return (nature || this.nature) === 'trx' ? this.trxTexte(n) + ' TRX' : this.money(n) },
            montantCourt(n) { return this.nature === 'trx' ? this.trxTexte(n) + ' TRX' : this.chiffre(n) + ' F' },
            // Comme le serveur : le tarif de l'admin, arrondi au-dessus, pris dans le montant.
            frais() {
                const t = (this.e ? this.e.frais : 0) / 100, n = this.nombre();
                return this.nature === 'trx' ? Math.min(n, Math.ceil(n * t * 1e6 - 1e-6) / 1e6) : Math.min(n, Math.ceil(n * t - 1e-9));
            },
            net() { const v = this.nombre() - this.frais(); return Math.max(0, this.nature === 'trx' ? Math.round(v * 1e6) / 1e6 : v) },
            solde() { return this.nature === 'trx' ? (this.e ? this.e.trx.solde : 0) : this.soldePays(this.de) },
            minimum() { return !this.e ? 0 : (this.nature === 'trx' ? this.e.minimumTrx : (this.de === this.vers ? this.e.minimum : this.e.minimumPays)) },
            /* ≈ : l'argent dans la devise choisie sur l'accueil (si ce n'est pas le CFA) ; les TRX en FCFA. */
            equivalent(n) {
                if (!n || !this.e) { return '' }
                if (this.nature === 'trx') { return this.e.trx.xof ? this.money(Math.round(n * this.e.trx.xof)) : '' }
                const d = this.e.devise, t = (this.e.taux || {})[d];
                if (d === 'XOF' || d === 'XAF' || !t) { return '' }
                return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: d, currencyDisplay: 'narrowSymbol', maximumFractionDigits: 2 }).format(n * t);
            },
            max() { this.montant = this.nature === 'trx' ? this.trxTexte(this.solde()).replace(/\s/g, '') : this.chiffre(this.solde()); this.touche = true },
            rouge() {
                if (!String(this.montant).trim()) { return false }
                const n = this.nombre();
                return n > this.solde() || (this.touche && n < this.minimum());
            },
            pret() {
                const n = this.nombre();
                if (!this.dest || !this.e || n <= 0 || n > this.solde() || n < this.minimum() || this.net() <= 0) { return false }
                return this.nature === 'trx' ? this.e.trx.actif : !!(this.pays(this.de) && this.pays(this.vers));
            },
            versPin() {
                if (!this.pret()) { this.touche = true; return }
                if (!this.cle) { this.cle = (window.crypto && crypto.randomUUID) ? crypto.randomUUID() : String(Date.now()) + Math.random().toString(16).slice(2, 12) }
                this.menu = null; this.pin = ''; this.parBio = false; this.vue = 'pin';
                // Ce téléphone a la biométrie : elle se propose d'elle-même (le clavier reste là).
                if (this.bio) { setTimeout(() => this.confirmerBio(), 400) }
            },
            /* Le corps d'un envoi : les mêmes champs pour le défi biométrique et pour l'envoi. */
            corpsEnvoi() {
                const c = { id: this.dest.id, nature: this.nature, montant: this.nombre(), cle: this.cle };
                if (this.nature === 'argent') { c.de = this.de; c.vers = this.vers }
                return c;
            },
            /* Confirmer par l'empreinte ou le visage : un défi lié à CET envoi, signé par le téléphone. */
            async confirmerBio() {
                if (this._bioEnCours) { return }
                this._bioEnCours = true;
                try { return await this.confirmerBioFaire() } finally { this._bioEnCours = false }
            },
            _bioEnCours: false,
            async confirmerBioFaire() {
                if (!this.bio || this.attente || this.pinEtat || this.vue !== 'pin' || this.pin.length) { return }
                let d = null;
                try { d = await this.poster(this.cfg.routes.defi, this.corpsEnvoi()) } catch (_) {}
                if (!d || !d.ok || !d.options) { window.toast('La biométrie n’est pas disponible. Tapez votre Tchin PIN.', 'erreur'); return }
                let signe = null;
                try { signe = await window.tchinBio.confirmer(d.options) } catch (e) {
                    // Annulée : le clavier est là. Autre chose : on le dit.
                    if (!e || ['NotAllowedError', 'AbortError', 'InvalidStateError'].indexOf(e.name) < 0) { window.toast('Biométrie impossible sur ce téléphone. Tapez votre Tchin PIN.', 'erreur') }
                    return;
                }
                if (this.vue !== 'pin' || this.attente) { return }
                this.parBio = true;
                return this.envoyer({ pin: 'biometrie', bio: signe });
            },
            retourEnvoi() { if (!this.attente) { this.pin = ''; this.pinEtat = ''; this.vue = 'envoi' } },

            /* ----- Le clavier du Tchin PIN ----- */
            clavier(k) {
                if (this.attente || this.pinEtat) { return }
                if (k === 'eff') { this.pin = this.pin.slice(0, -1); return }
                if (this.pin.length >= 6) { return }
                this.pin += k;
                if (navigator.vibrate) { navigator.vibrate(8) }
                if (this.pin.length === 6) { setTimeout(() => this.pinComplet(), 180) }
            },
            /* Un point : vide, plein (il saute), ondulant (l'envoi), vert (fait) ou rouge (refusé). */
            pointClasse(i) {
                if (this.pinEtat === 'erreur') { return 'bg-red-500' }
                if (this.pinEtat === 'ok') { return 'bg-green-500' }
                if (this.attente) { return 'bg-brand-500 sc-vague' }
                return this.pin.length >= i ? 'bg-brand-500 sc-pop' : 'bg-transparent ring-[0.1212rem] ring-inset ring-ink/25';
            },
            /* « Envoi… » reste lisible un instant, même si le serveur répond tout de suite. */
            patienter(t0, ms) { return new Promise((ok) => setTimeout(ok, Math.max(0, ms - (Date.now() - t0)))) },
            refuser(message, ensuite) {
                this.pinEtat = 'erreur'; this.secouer();
                if (message) { window.toast(message, 'erreur') }
                setTimeout(() => { this.pinEtat = ''; this.pin = ''; if (ensuite) { ensuite() } }, 700);
            },
            clavierPhysique(ev) {
                if (!this.open || (this.vue !== 'pin' && this.vue !== 'pin-creer')) { return }
                if (/^\d$/.test(ev.key)) { ev.preventDefault(); this.clavier(ev.key) } else if (ev.key === 'Backspace') { ev.preventDefault(); this.clavier('eff') }
            },
            secouer() { this.secoue = false; this.$nextTick(() => { this.secoue = true; setTimeout(() => { this.secoue = false }, 450) }); if (navigator.vibrate) { navigator.vibrate([40, 40, 40]) } },
            faible(p) {
                if (new Set(p.split('')).size === 1) { return true }
                let monte = true, descend = true;
                for (let i = 1; i < p.length; i++) {
                    monte = monte && +p[i] === (+p[i - 1] + 1) % 10;
                    descend = descend && +p[i] === (+p[i - 1] + 9) % 10;
                }
                return monte || descend;
            },
            async pinComplet() {
                if (this.vue === 'pin') { return this.envoyer() }
                if (this.pinEtape === 1) {
                    if (this.faible(this.pin)) { this.refuser('Trop facile à deviner : évitez les suites et les chiffres répétés.'); return }
                    this.pinPremier = this.pin; this.pin = ''; this.pinEtape = 2;
                    return;
                }
                if (this.pin !== this.pinPremier) {
                    this.refuser('Les deux Tchin PIN ne sont pas les mêmes. Recommencez.', () => { this.pinPremier = ''; this.pinEtape = 1 });
                    return;
                }
                this.attente = true;
                const t0 = Date.now();
                let j = null;
                try { j = await this.poster(this.cfg.routes.pin, { pin: this.pinPremier, confirmation: this.pin }) } catch (_) {}
                await this.patienter(t0, 900);
                this.attente = false;
                if (!j || !j.ok) {
                    this.refuser((j && j.message) || 'Connexion impossible. Réessayez.', () => { this.pinPremier = ''; this.pinEtape = 1 });
                    return;
                }
                this.pinEtat = 'ok'; this.e.pin = true;
                setTimeout(() => {
                    this.pinEtat = ''; this.pin = ''; this.pinPremier = '';
                    window.toast('Tchin PIN créé. Ne le donnez à personne.', 'ok');
                    this.allerScan();
                }, 600);
            },
            async envoyer(confirmation) {
                if (this.attente) { return }
                this.attente = true;
                const t0 = Date.now();
                // Le Tchin PIN tapé, ou la signature biométrique (confirmerBio).
                if (!confirmation) { this.parBio = false }
                const corps = Object.assign(this.corpsEnvoi(), { pin: this.pin, via: this.via }, confirmation || {});
                let j = null;
                try { j = await this.poster(this.cfg.routes.envoyer, corps) } catch (_) {}
                await this.patienter(t0, 1300);
                this.attente = false;
                if (!j) {
                    // Pas de réponse : l'envoi a peut-être eu lieu ; la même clé renverra le même résultat.
                    this.refuser('Connexion perdue. Retapez votre Tchin PIN pour vérifier.');
                    return;
                }
                if (!j.ok) {
                    // Autre chose que le PIN (solde, compte…) : rien n'est parti, retour au formulaire.
                    this.refuser(j.message || (j.errors && Object.values(j.errors)[0][0]) || 'L’envoi n’a pas pu être fait. Réessayez.',
                        j.pin ? null : () => { this.cle = ''; this.vue = 'envoi' });
                    return;
                }
                this.pinEtat = 'ok'; this.aRecharger = true;
                if (navigator.vibrate) { navigator.vibrate(25) }
                this.fait = j.envoi;
                // Ses soldes après l'envoi.
                this.e.pays.forEach((c) => { if (j.envoi.soldes && c.code in j.envoi.soldes) { c.solde = j.envoi.soldes[c.code] } });
                this.e.trx.solde = j.envoi.trx;
                if (j.envoi.destinataire && !this.e.recents.some((r) => r.id === j.envoi.destinataire.id)) {
                    this.e.recents = [j.envoi.destinataire].concat(this.e.recents).slice(0, 5);
                }
                setTimeout(() => { this.pinEtat = ''; this.pin = ''; this.derouler() }, 650);
            },

            /* ----- Le déroulé : les étapes s'allument une à une ----- */
            etapes() {
                const f = this.fait;
                if (!f) { return [] }
                const d = f.destinataire || this.dest || {};
                const l = [{ cle: 'pin', titre: this.parBio ? 'Biométrie vérifiée' : 'Tchin PIN vérifié', texte: 'Envoi confirmé' }];
                if (f.nature === 'trx') {
                    l.push({ cle: 'debit', titre: 'Débité de votre solde TRX', texte: '− ' + this.montantTexte(f.montant, 'trx') });
                } else {
                    l.push({ cle: 'debit', titre: 'Débité de votre solde ' + this.nomPays(f.de), texte: '− ' + this.money(f.montant) });
                    if (f.de !== f.vers) { l.push({ cle: 'conv', titre: 'Conversion ' + this.nomPays(f.de) + ' → ' + this.nomPays(f.vers), texte: 'D’un solde pays à l’autre' + (f.frais ? '' : ', sans frais') }) }
                }
                l.push({
                    cle: 'credit', titre: 'Crédité à ' + (d.nom || ''), img: d.photo || null,
                    texte: '+ ' + this.montantTexte(f.net, f.nature) + (f.nature === 'trx' ? ' sur son solde TRX' : ' sur son solde ' + this.nomPays(f.vers)),
                });
                return l;
            },
            etatEtape(i) { return i < this.pas ? 'fait' : (i === this.pas ? 'en_cours' : 'attente') },
            termine() { return !!this.fait && this.pas >= this.etapes().length },
            derouler() {
                this.vue = 'flux'; this.pas = 0; clearTimeout(this.tFlux);
                const n = this.etapes().length;
                const suivant = () => { this.pas++; if (this.pas < n) { this.tFlux = setTimeout(suivant, 700) } else if (navigator.vibrate) { navigator.vibrate(20) } };
                this.tFlux = setTimeout(suivant, 600);
            },
            nouvelEnvoi() { this.fait = null; this.retourScan() },
        };
    }
</script>
