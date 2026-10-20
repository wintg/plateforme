{{-- Le formulaire de vérification d'identité, par étapes (logique : js/kyc.js, kycFormulaire).
     Le même pour le KYC des comptes Tchin (onglet KYC du profil) et pour la fenêtre de
     l'API de vérification (pages/kyc-widget, `api` : une personne, sans type de compte
     ni entreprise, envoyé sans recharger la page). Extrait du profil le 17 oct. 2026. --}}
@props(['action', 'config', 'prec' => null, 'api' => false])
@php
    $kycConfig = $config;
    $trait = 'fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"';
    $champ = 'w-full rounded-2xl border border-ink/15 bg-white px-4 py-3 text-sm outline-none focus:border-brand-500';
@endphp
            <script src="{{ asset('js/kyc.js') }}?v={{ @filemtime(base_path('../public_html/js/kyc.js')) }}"></script>
            <div x-data="kycFormulaire(@js($kycConfig))">
                <form x-ref="form" method="POST" action="{{ $action }}" enctype="multipart/form-data" x-on:submit="envoyer($event)"
                      class="rounded-[1.5rem] border border-ink/10 bg-white p-5">
                    @csrf
                    <input type="hidden" name="type_compte" x-bind:value="type">
                    <input type="hidden" name="doc_type" x-bind:value="piece">
                    <input type="hidden" name="selfie" x-bind:value="selfie">
                    <input type="hidden" name="vivacite" x-bind:value="vivacite">

                    {{-- L'avancement --}}
                    <div class="flex items-center justify-between text-xs text-ink/45">
                        <span>Étape <span x-text="etape + 1"></span> sur <span x-text="etapes.length"></span></span>
                        <span x-text="titres[nomEtape]"></span>
                    </div>
                    <div class="mt-2 h-1 overflow-hidden rounded-full bg-ink/[0.07]">
                        <div class="h-full rounded-full bg-ink transition-all duration-300" x-bind:style="'width:' + ((etape + 1) / etapes.length * 100) + '%'"></div>
                    </div>

                    {{-- 1. Vous --}}
                    <div x-show="nomEtape === 'vous'" class="mt-5 space-y-4">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="text-xs text-ink/60">Nom de famille</label>
                                <input name="nom" value="{{ old('nom', $prec?->nom) }}" maxlength="80" autocomplete="family-name" placeholder="ex. Diop" class="{{ $champ }} mt-1">
                            </div>
                            <div>
                                <label class="text-xs text-ink/60">Prénom</label>
                                <input name="prenom" value="{{ old('prenom', $prec?->prenom) }}" maxlength="80" autocomplete="given-name" placeholder="ex. Awa" class="{{ $champ }} mt-1">
                            </div>
                        </div>
                        <x-roue-date name="date_naissance" label="Date de naissance" :valeur="old('date_naissance', $prec?->date_naissance?->toDateString())"
                                     :min="now()->subYears(100)->toDateString()" :max="$kycConfig['naissanceMax']"
                                     :defaut="now()->subYears(25)->startOfYear()->toDateString()" />
                        @unless ($api)
                        <div>
                            <label class="text-xs text-ink/60">Nom de l’entreprise</label>
                            <input name="entreprise" value="{{ old('entreprise', $prec?->entreprise) }}" maxlength="120" placeholder="ex. Boutique Awa" class="{{ $champ }} mt-1">
                        </div>
                        @endunless
                    </div>

                    {{-- 2. Le type de compte --}}
                    @unless ($api)
                    <div x-show="nomEtape === 'compte'" x-cloak class="mt-5 space-y-2.5">
                        @foreach (\App\Support\Kyc::COMPTES as $cle => [$titre, $detail])
                            <button type="button" x-on:click="choisirType('{{ $cle }}')"
                                    x-bind:class="type === '{{ $cle }}' ? 'border-ink bg-ink text-brand-50' : 'border-ink/15 bg-white hover:border-ink/40'"
                                    class="flex w-full items-center gap-3 rounded-2xl border px-4 py-3.5 text-left transition-colors">
                                <span class="min-w-0 flex-1">
                                    <span class="block text-sm">{{ $titre }}</span>
                                    <span class="block text-xs opacity-60">{{ $detail }}</span>
                                </span>
                                <span x-show="type === '{{ $cle }}'" class="grid h-5 w-5 shrink-0 place-items-center rounded-full bg-brand-50 text-ink">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" class="h-3 w-3"><path d="M5 12l4.5 4.5L19 7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                </span>
                            </button>
                        @endforeach
                    </div>
                    @endunless

                    {{-- 3. La pièce d'identité --}}
                    <div x-show="nomEtape === 'piece'" x-cloak class="mt-5 space-y-4">
                        <div>
                            <label class="text-xs text-ink/60">Votre pièce</label>
                            {{-- Les trois pièces sur une seule ligne, chaque nom sur une ligne
                               aussi : noms courts (« Permis ») et texte qui se resserre
                               sous 360 px. Le nom complet revient au cadrage et au récapitulatif. --}}
                            <div class="mt-1 grid grid-cols-3 gap-1.5">
                                <template x-for="p in pieces" :key="p.cle">
                                    <button type="button" x-on:click="choisirPiece(p.cle)" x-bind:title="p.nom"
                                            x-bind:class="piece === p.cle ? 'border-ink bg-ink text-brand-50' : 'border-ink/15 bg-white text-ink/70 hover:border-ink/40'"
                                            class="min-w-0 whitespace-nowrap rounded-full border px-0 py-2.5 text-center text-[0.7576rem] transition-colors" x-text="p.court"></button>
                                </template>
                            </div>
                        </div>
                        <div>
                            <label class="text-xs text-ink/60">Numéro de la pièce</label>
                            <input name="doc_numero" value="{{ old('doc_numero', $prec?->doc_numero) }}" maxlength="40" autocapitalize="characters" spellcheck="false" placeholder="ex. AB1234567" class="{{ $champ }} mt-1 uppercase placeholder:normal-case">
                        </div>
                        <x-roue-date name="doc_expiration" label="Date d’expiration de la pièce" :valeur="old('doc_expiration', $prec?->doc_expiration?->toDateString())"
                                     :min="now()->toDateString()" :max="now()->addYears(20)->toDateString()"
                                     :defaut="now()->addYears(3)->startOfYear()->toDateString()" />

                        {{-- Le recto puis, pour la carte d'identité, le verso : l'un sous l'autre.
                             On ne dépose pas de fichier : on photographie, dans le cadre.
                             Les cadres n'apparaissent qu'une fois la pièce choisie. --}}
                        <div x-show="piece" x-cloak class="space-y-4">
                        @foreach (['recto' => 'Recto', 'verso' => 'Verso'] as $face => $nomFace)
                            <div @if ($face === 'verso') x-show="verso()" @endif>
                                <span class="text-xs text-ink/60">{{ $nomFace }}</span>
                                <button type="button" x-on:click="ouvrirCapture('{{ $face }}')"
                                        class="relative mt-1 grid w-full place-items-center overflow-hidden rounded-2xl border border-dashed border-ink/25 bg-brand-50 text-ink/50 transition-colors hover:border-ink/50"
                                        x-bind:style="'aspect-ratio:' + ratio()">
                                    <img x-show="apercu.{{ $face }}" x-bind:src="apercu.{{ $face }}" alt="" class="absolute inset-0 h-full w-full object-cover">
                                    <span x-show="!apercu.{{ $face }}" class="flex flex-col items-center gap-1.5 text-[0.7879rem]">
                                        <svg viewBox="0 0 24 24" {!! $trait !!} class="h-7 w-7"><path d="M4 8.5A1.5 1.5 0 0 1 5.5 7h2l1.4-2h6.2l1.4 2h2A1.5 1.5 0 0 1 20 8.5v9a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 17.5v-9Z"/><circle cx="12" cy="12.5" r="3.2"/></svg>
                                        Photographier le {{ strtolower($nomFace) }}
                                    </span>
                                    <span x-show="apercu.{{ $face }}" class="absolute bottom-2 right-2 rounded-full bg-ink/80 px-3 py-1 text-[0.6667rem] text-brand-50">Reprendre</span>
                                </button>
                                {{-- Le fichier envoyé (rempli par la prise de vue), et l'appareil photo
                                     du téléphone en secours si la caméra ne s'ouvre pas dans la page. --}}
                                <input type="file" name="doc_{{ $face }}" x-ref="fichier_{{ $face }}" accept="image/*" class="hidden">
                                <input type="file" x-ref="secours_{{ $face }}" accept="image/*" capture="environment" class="hidden" x-on:change="photo($event, '{{ $face }}')">
                            </div>
                        @endforeach
                        </div>
                    </div>

                    {{-- 4. Le document de l'entreprise (business) --}}
                    @unless ($api)
                    <div x-show="nomEtape === 'entreprise'" x-cloak class="mt-5 space-y-3">
                        <p class="text-sm leading-relaxed text-ink/60">Un document qui atteste votre entreprise : carte d’opérateur économique, registre du commerce (RCCM), patente…</p>
                        <label class="block cursor-pointer">
                            <span class="relative grid aspect-[16/10] place-items-center overflow-hidden rounded-2xl border border-dashed border-ink/25 bg-brand-50 text-ink/45">
                                <img x-show="apercu.entreprise && apercu.entreprise !== 'pdf'" x-bind:src="apercu.entreprise" alt="" class="absolute inset-0 h-full w-full object-cover">
                                <span x-show="apercu.entreprise === 'pdf'" class="flex flex-col items-center gap-1 px-4 text-center text-[0.7273rem] text-ink/70">
                                    <svg viewBox="0 0 24 24" {!! $trait !!} class="h-6 w-6"><path d="M7 3.5h7l4 4V19a1.5 1.5 0 0 1-1.5 1.5h-9A1.5 1.5 0 0 1 6 19V5a1.5 1.5 0 0 1 1-1.5Z"/><path d="M13.5 3.5V8H18"/></svg>
                                    <span class="max-w-full truncate" x-text="pdf"></span>
                                </span>
                                <span x-show="!apercu.entreprise" class="flex flex-col items-center gap-1 text-[0.7273rem]">
                                    <svg viewBox="0 0 24 24" {!! $trait !!} class="h-6 w-6"><path d="M12 16V5m0 0L8 9m4-4 4 4M5 15v3.5A1.5 1.5 0 0 0 6.5 20h11a1.5 1.5 0 0 0 1.5-1.5V15"/></svg>
                                    Photo ou PDF
                                </span>
                            </span>
                            <input type="file" name="doc_entreprise" x-ref="fichier_entreprise" accept="image/*,application/pdf" class="sr-only" x-on:change="photo($event, 'entreprise')">
                        </label>
                    </div>
                    @endunless

                    {{-- 5. Le selfie guidé --}}
                    <div x-show="nomEtape === 'selfie'" x-cloak class="mt-5 text-center">
                        <p class="text-sm leading-relaxed text-ink/60">Votre visage dans l’ovale, bien éclairé. La caméra vous guide : tourner la tête à gauche, puis à droite. Rien d’autre à faire.</p>
                        <div class="relative mx-auto mt-4 aspect-square w-full max-w-[13.3333rem] overflow-hidden rounded-full bg-ink/[0.06] ring-1 ring-ink/10">
                            <img x-show="selfie" x-bind:src="selfie" alt="" class="absolute inset-0 h-full w-full object-cover">
                            <span x-show="!selfie" class="absolute inset-0 grid place-items-center text-ink/35">
                                <svg viewBox="0 0 24 24" {!! $trait !!} class="h-10 w-10"><circle cx="12" cy="9" r="4"/><path d="M5 20a7 7 0 0 1 14 0"/></svg>
                            </span>
                        </div>
                        <button type="button" x-on:click="ouvrirSelfie()" class="mt-4 rounded-full bg-ink px-6 py-3 text-sm text-brand-50 transition-colors hover:bg-brand-500"
                                x-text="selfie ? 'Reprendre le selfie' : 'Commencer le selfie'">Commencer le selfie</button>
                        <input type="file" x-ref="secours_selfie" accept="image/*" capture="user" class="hidden" x-on:change="selfieFichier($event)">
                    </div>

                    {{-- 6. Tout vérifier, puis envoyer. Le récapitulatif est relevé en
                         arrivant à l'étape (faireRecap) : lu à l'affichage, il restait vide. --}}
                    <div x-show="nomEtape === 'envoi'" x-cloak class="mt-5">
                        <dl class="divide-y divide-ink/[0.07] rounded-2xl bg-brand-50 px-4 text-[0.7879rem]">
                            <template x-for="l in recap" :key="l[0]">
                                <div class="flex items-start justify-between gap-4 py-2.5">
                                    <dt class="shrink-0 text-ink/50" x-text="l[0]"></dt>
                                    <dd class="min-w-0 break-words text-right" x-text="l[1] || '—'"></dd>
                                </div>
                            </template>
                        </dl>

                        {{-- Les photos qui partent avec le dossier --}}
                        <div class="mt-3 grid grid-cols-3 items-start gap-2">
                            <template x-for="p in photosRecap()" :key="p.nom">
                                <figure class="min-w-0">
                                    <img x-bind:src="p.src" alt="" x-bind:style="'aspect-ratio:' + (p.rond ? 1 : ratio())"
                                         x-bind:class="p.rond ? 'rounded-full' : 'rounded-xl'"
                                         class="w-full bg-ink/[0.06] object-cover ring-1 ring-ink/10">
                                    <figcaption class="mt-1 truncate text-center text-[0.6667rem] text-ink/50" x-text="p.nom"></figcaption>
                                </figure>
                            </template>
                        </div>

                        <p class="mt-3 text-xs leading-relaxed text-ink/45">Ces informations ne pourront plus être modifiées une fois le dossier envoyé. La vérification prend quelques secondes.</p>
                    </div>

                    <p x-show="err" x-cloak x-text="err" class="mt-4 text-center text-xs text-red-600"></p>

                    {{-- Retour / Continuer / Envoyer. Le bouton d'action a deux fois la
                         place du Retour : « Envoyer mon dossier » débordait de son bouton. --}}
                    <div class="mt-5 flex gap-2">
                        <button type="button" x-show="etape > 0" x-on:click="precedent()" class="min-w-0 flex-1 whitespace-nowrap rounded-full border border-ink/15 bg-white px-3 py-3.5 text-sm transition-colors hover:border-ink/40">Retour</button>
                        <button type="button" x-show="nomEtape !== 'envoi'" x-on:click="suivant()" class="min-w-0 flex-[2] whitespace-nowrap rounded-full bg-ink px-4 py-3.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">Continuer</button>
                        <button type="submit" x-show="nomEtape === 'envoi'" x-cloak x-bind:disabled="envoi" class="min-w-0 flex-[2] whitespace-nowrap rounded-full bg-ink px-4 py-3.5 text-sm text-brand-50 transition-colors hover:bg-brand-500 disabled:opacity-60">
                            <span x-text="envoi ? 'Envoi…' : 'Envoyer mon dossier'">Envoyer mon dossier</span>
                        </button>
                    </div>
                </form>

                {{-- ===== La prise de vue de la pièce =====
                     Plein écran, cadre en forme de carte : tout s'assombrit autour.
                     La photo part seule quand elle est nette, éclairée, stable et
                     bien cadrée ; le déclencheur manuel paraît après quelques secondes. --}}
                <div x-show="capture" x-cloak class="fixed inset-0 z-[120] flex flex-col bg-ink">
                    <div class="relative flex-1 overflow-hidden">
                        <video x-ref="videoPiece" playsinline muted autoplay class="absolute inset-0 h-full w-full object-cover"></video>
                        <div class="absolute inset-0 flex items-center justify-center p-6">
                            <div x-ref="cadrePiece" class="relative w-full max-w-md rounded-2xl border-[0.1818rem] transition-colors duration-200"
                                 x-bind:class="pret ? 'border-green-400' : 'border-white/90'"
                                 x-bind:style="'aspect-ratio:' + ratio() + '; box-shadow: 0 0 0 100vmax rgba(14,14,14,.62)'"></div>
                        </div>
                        <p class="absolute inset-x-6 top-[max(1.5rem,env(safe-area-inset-top))] text-center text-[0.9091rem] text-white"
                           x-text="(capture === 'recto' ? 'Recto' : 'Verso') + ' — ' + nomPiece()"></p>
                        <p class="absolute inset-x-6 bottom-6 text-center text-sm text-white/85" x-text="aideCapture"></p>
                    </div>
                    <div class="flex items-center justify-center gap-4 p-5 pb-[max(2rem,env(safe-area-inset-bottom))]">
                        <button type="button" x-show="manuel" x-cloak x-on:click="prendrePiece()" aria-label="Prendre la photo"
                                class="h-16 w-16 rounded-full bg-white ring-4 ring-white/30"></button>
                        <button type="button" x-on:click="fermerCapture()" class="rounded-full px-5 py-3 text-sm text-white/70 hover:text-white">Annuler</button>
                    </div>
                </div>

                {{-- ===== Le selfie guidé ===== --}}
                <div x-show="feuilleSelfie" x-cloak class="fixed inset-0 z-[120] flex flex-col bg-ink">
                    <div class="relative flex-1 overflow-hidden">
                        <video x-ref="videoSelfie" playsinline muted autoplay class="absolute inset-0 h-full w-full -scale-x-100 object-cover"></video>
                        <div class="absolute inset-0 flex items-center justify-center p-8">
                            <div x-ref="ovale" class="aspect-[3/4] w-[68%] max-w-xs rounded-[50%] border-[0.1818rem] transition-colors duration-200"
                                 x-bind:class="phase === 'face' || tenue > 6 ? 'border-green-400' : 'border-white/90'"
                                 style="box-shadow: 0 0 0 100vmax rgba(14,14,14,.62)"></div>
                        </div>
                        <p class="absolute inset-x-6 top-[max(1.5rem,env(safe-area-inset-top))] text-center text-[0.9091rem] text-white">Selfie</p>
                        {{-- Les défis : un point par geste demandé. --}}
                        <div x-show="!sansVivacite && defis.length" class="absolute inset-x-0 top-[max(3.5rem,calc(env(safe-area-inset-top)+2rem))] flex justify-center gap-2">
                            <template x-for="(d, i) in defis" :key="d">
                                <span class="h-2 w-2 rounded-full" x-bind:class="i < defi || phase === 'face' ? 'bg-green-400' : 'bg-white/35'"></span>
                            </template>
                        </div>
                        <p class="absolute inset-x-6 bottom-6 text-center text-[0.9091rem] text-white" x-text="aideSelfie"></p>
                    </div>
                    <div class="flex items-center justify-center gap-4 p-5 pb-[max(2rem,env(safe-area-inset-bottom))]">
                        <button type="button" x-show="sansVivacite" x-cloak x-on:click="prendreSelfie(false)" aria-label="Prendre la photo"
                                class="h-16 w-16 rounded-full bg-white ring-4 ring-white/30"></button>
                        <button type="button" x-on:click="fermerSelfie()" class="rounded-full px-5 py-3 text-sm text-white/70 hover:text-white">Annuler</button>
                    </div>
                </div>
            </div>

