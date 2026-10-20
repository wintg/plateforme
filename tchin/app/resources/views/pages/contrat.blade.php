@php
    $champs     = \App\Models\BankContract::CHAMPS;
    $valeurs    = $c->fields ?? [];
    $sigTchin   = \App\Models\Setting::get('contract_signature');
    $signataire = \App\Models\Setting::get('contract_signatory', '');
    $fonction   = \App\Models\Setting::get('contract_signatory_role', '');
    $mois = ['janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre'];
    // Les sept pays desservis : l'indicatif ne peut pas être figé sur un seul.
    $pays = collect(config('operators.countries'))->map(fn ($c) => [
        'code' => $c['code'], 'name' => $c['name'], 'dial' => $c['dial'],
        'flag' => asset('images/country/'.$c['flag']),
    ])->values()->all();
    // Le pays du titulaire s'il est connu, sinon le Togo.
    $paysDefaut = $c->user?->country ?: 'TG';
@endphp

<x-layouts.base title="Contrat du coffre · Banque Tchin">
<div class="min-h-[100dvh] bg-brand-50" x-data="contrat({
        champs: @js($champs),
        valeurs: @js($valeurs),
        signe: @js($c->estSigne()),
        presentation: false,
        verrouilles: @js(\App\Models\BankContract::verrouilles($c)),
        mois: @js($mois),
        pays: @js($pays),
        paysDefaut: @js($paysDefaut),
        urls: {
            champ:  @js(route('banque.contrat.champ')),
            signer: @js(route('banque.contrat.signer')),
            pdf:    @js(route('banque.contrat.pdf')),
            banque: @js(route('banque')),
        },
        csrf: @js(csrf_token()),
     })">

    {{-- Le contrat est le seul objet de la page : bordure et coins arrondis
         partout, sans ombre portée. --}}
    <div class="px-4 pb-48 pt-6 sm:px-6 lg:pb-40">

        <div class="mx-auto max-w-5xl rounded-[1.75rem] border border-ink/10 bg-white p-6 sm:p-10 lg:p-14">

            <p class="text-[0.68rem] uppercase tracking-[0.16em] text-ink/40">Banque Tchin · version 2.0</p>
            <h1 class="mt-1.5 text-[1.7rem] leading-tight tracking-tight sm:text-[2rem]">Contrat d'ouverture<br class="hidden sm:block"> du coffre</h1>
            <p class="mt-3 text-sm leading-relaxed text-ink/60">
                Entre <b class="font-normal text-ink">Tchin</b>, filiale de WINTG, ci-après « Tchin »,
                et la personne désignée à l'article 1, ci-après « le Titulaire ».
            </p>
            <p class="mt-2 text-xs leading-relaxed text-ink/45">
                Le nom, la date de naissance, la pièce d’identité, le téléphone et l’adresse email sont repris de votre vérification d’identité : ils ne se modifient pas ici.
            </p>

            <div class="contrat mt-8 lg:columns-2 lg:gap-14">

                <h2><span>Article 1</span> Le Titulaire</h2>
                <p>
                    Le coffre est ouvert au nom de <x-contrat-champ cle="nom" />, né(e) le
                    <x-contrat-champ cle="naissance" /> à <x-contrat-champ cle="lieu_naissance" />,
                    titulaire de <x-contrat-champ cle="piece" />, demeurant à <x-contrat-champ cle="adresse" />,
                    qui déclare exercer l'activité de <x-contrat-champ cle="profession" />.
                </p>
                <p>
                    Le coffre est <b>strictement personnel</b>. Le Titulaire ne peut ni le céder, ni en confier les accès à un tiers.
                    Toute opération faite depuis ses accès est réputée faite par lui.
                </p>

                <h2><span>Article 2</span> Objet</h2>
                <p>
                    Le coffre permet au Titulaire de mettre de l'argent de côté par des <b>dépôts réguliers en Mobile Money</b>
                    et de le garder <b>bloqué</b> jusqu'à une date qu'il choisit. Il s'utilise depuis l'application Tchin.
                    Le coffre ne produit aucun intérêt.
                </p>

                <h2><span>Article 3</span> Les dépôts</h2>
                <p>
                    Pour chaque coffre, le Titulaire choisit : la fréquence des dépôts (tous les 1, 2, 3 ou 5 jours, toutes les 1, 2 ou
                    4 semaines, ou tous les 1 à 12 mois), le montant de chaque dépôt, le pays, le réseau et le numéro Mobile Money
                    qui paient.
                </p>
                <ul>
                    <li>À chaque échéance, Tchin envoie une <b>demande de paiement</b> sur ce numéro. Le dépôt n'a lieu que si le Titulaire la valide.</li>
                    <li>Une demande non validée dans les trente minutes est un <b>dépôt manqué</b>, sans pénalité. Après trois dépôts manqués de suite, les demandes s'arrêtent jusqu'à ce que le Titulaire les reprenne.</li>
                    <li>Le Titulaire peut arrêter les dépôts à tout moment. L'argent déjà déposé reste bloqué jusqu'à la date prévue.</li>
                </ul>

                <h2><span>Article 4</span> Le blocage et l'ouverture</h2>
                <p>
                    L'argent déposé est <b>indisponible</b> jusqu'à la date d'ouverture choisie, comptée à partir du premier dépôt.
                    Aucun retrait n'est possible avant cette date, ni à la demande du Titulaire, ni à celle de Tchin.
                </p>
                <ul>
                    <li>À la date d'ouverture, tout l'argent du coffre est versé sur le numéro Mobile Money que le Titulaire a choisi.</li>
                    <li>Si le coffre contient plus de <b>1 000 000 FCFA</b>, ou si le versement ne peut pas se faire, l'argent est crédité sur le solde Tchin du Titulaire, dans le pays du coffre, sans frais de versement.</li>
                    <li>Chaque mouvement du coffre est enregistré et ne peut être modifié après coup.</li>
                </ul>

                <h2><span>Article 5</span> Les frais</h2>
                <p>
                    L'ouverture et la tenue du coffre sont <b>gratuites</b>. Chaque dépôt supporte les frais d'encaissement du réseau
                    Mobile Money utilisé, les mêmes que pour un paiement (4 % à la date du contrat), pris sur le montant déposé.
                    Le versement final supporte les frais de versement du réseau qui reçoit (3,4 % à la date du contrat).
                    Ces frais sont affichés avant l'ouverture de chaque coffre.
                </p>
                <p>
                    Les demandes de paiement et les confirmations sont envoyées au <x-contrat-champ cle="telephone" />,
                    numéro que le Titulaire déclare maîtriser.
                </p>

                <h2><span>Article 6</span> Ce que Tchin s'engage à faire</h2>
                <ul>
                    <li>Conserver l'argent du coffre et le restituer à la date d'ouverture, de la manière prévue à l'article 4.</li>
                    <li>N'envoyer de demande de paiement qu'aux échéances choisies par le Titulaire.</li>
                    <li>Informer le Titulaire de chaque dépôt reçu ou manqué, et de l'ouverture du coffre.</li>
                    <li>Protéger les données du Titulaire, ne les vendre à personne, et ne les transmettre qu'à une autorité qui les exige légalement.</li>
                    <li>Prévenir le Titulaire <b>trente jours</b> avant toute modification de tarif ou de condition ; un coffre déjà ouvert garde ses conditions.</li>
                </ul>

                <h2><span>Article 7</span> Ce que le Titulaire s'engage à faire</h2>
                <ul>
                    <li>Fournir des informations exactes et les tenir à jour.</li>
                    <li>N'indiquer que des numéros Mobile Money dont il est le titulaire ou qu'il est autorisé à utiliser.</li>
                    <li>Garder ses accès et son Tchin PIN secrets. Tchin ne demande jamais de code par téléphone ni par message.</li>
                    <li>N'utiliser le coffre que pour de l'argent d'origine licite.</li>
                    <li>Signaler sans délai toute opération qu'il ne reconnaît pas.</li>
                </ul>

                <h2><span>Article 8</span> Responsabilité</h2>
                <p>
                    Tchin répond des fonds qui lui sont confiés et des erreurs qui lui sont imputables. Tchin ne répond pas des
                    conséquences d'une information erronée fournie par le Titulaire, d'un numéro qu'il a mal indiqué, de la divulgation
                    de ses accès par lui-même, ni d'une interruption due à un opérateur Mobile Money ou à une panne indépendante de sa volonté.
                </p>

                <h2><span>Article 9</span> Données personnelles</h2>
                <p>
                    Les informations recueillies servent à tenir le coffre, à respecter les obligations légales de lutte contre la fraude
                    et le blanchiment, et à joindre le Titulaire. Les justificatifs et notifications écrites sont adressés à
                    <x-contrat-champ cle="email" />. Le Titulaire peut demander à consulter ses données ou à les corriger.
                </p>

                <h2><span>Article 10</span> Durée et fin du contrat</h2>
                <p>
                    Le contrat est conclu pour une durée indéterminée. Le Titulaire peut y mettre fin à tout moment, sans frais ;
                    les coffres en cours restent bloqués jusqu'à leur date d'ouverture puis sont restitués comme prévu à l'article 4.
                    Tchin peut y mettre fin avec un préavis de trente jours, ou immédiatement en cas de fraude, d'usage illicite ou
                    d'informations fausses ; l'argent des coffres est alors restitué au Titulaire, sous réserve des obligations légales.
                </p>

                <h2><span>Article 11</span> Réclamations et droit applicable</h2>
                <p>
                    Toute réclamation est adressée à Tchin, qui répond dans un délai de quinze jours ouvrés. À défaut d'accord, le litige
                    relève des juridictions compétentes du Togo, le droit togolais étant applicable.
                </p>

                <div class="mt-8 rounded-2xl bg-ink/[0.04] px-5 py-4">
                    <p class="!mt-0 text-sm leading-relaxed">
                        Fait à <x-contrat-champ cle="fait_a" />, le {{ now()->format('d/m/Y') }}.
                        Le Titulaire déclare avoir lu les onze articles ci-dessus, en accepter les termes,
                        et certifie exactes les informations qu'il a renseignées.
                    </p>
                </div>
            </div>

            {{-- ===== Signatures ===== --}}
            <div class="mt-10 grid gap-6 border-t border-ink/10 pt-8 sm:grid-cols-2 lg:mx-auto lg:max-w-3xl">
                <div>
                    <p class="text-[0.7rem] uppercase tracking-[0.14em] text-ink/40">Pour Tchin</p>
                    <div class="mt-2 flex h-24 items-end border-b border-ink/15">
                        @if ($sigTchin)
                            <img src="{{ $sigTchin }}" alt="Signature Tchin" class="max-h-20 w-auto">
                        @else
                            <span class="pb-2 text-xs text-ink/30">Signature à enregistrer dans l'administration</span>
                        @endif
                    </div>
                    <p class="mt-2 text-sm">{{ $signataire ?: 'Tchin' }}</p>
                    @if ($fonction)<p class="text-xs text-ink/45">{{ $fonction }}</p>@endif
                </div>

                <div>
                    <p class="text-[0.7rem] uppercase tracking-[0.14em] text-ink/40">Le Titulaire</p>
                    <div class="mt-2 flex h-24 items-end border-b" x-bind:class="signature ? 'border-ink/15' : 'border-dashed border-brand-400'">
                        <template x-if="signature">
                            <img :src="signature" alt="Votre signature" class="max-h-20 w-auto">
                        </template>
                        <template x-if="!signature">
                            <span class="pb-2 text-xs text-ink/30">Non signé</span>
                        </template>
                    </div>
                    <p class="mt-2 text-sm" x-text="valeurs.nom || '—'">—</p>
                    <p class="text-xs text-ink/45" x-text="signe ? 'Signé le ' + dateSignature : ''"></p>
                </div>
            </div>
        </div>

        <p class="mt-4 px-1 text-xs leading-relaxed text-ink/40">
            Document type. Faites-le relire par un juriste avant mise en service auprès du public.
        </p>
    </div>

    {{-- ===== DEUX BOUTONS FLOTTANTS ===== --}}
    <div class="pointer-events-none fixed inset-x-0 bottom-0 z-40">
        <div class="h-16 bg-gradient-to-t from-brand-50 via-brand-50/85 to-transparent"></div>
        <div class="pointer-events-auto bg-brand-50 px-4 pb-5">
            <div class="mx-auto max-w-md">

                {{-- Rappel du reste à faire, chiffré, sans phrase d'explication --}}
                <div x-show="!signe" x-cloak class="flex items-center justify-center gap-2 pb-3">
                    <template x-for="cle in Object.keys(champs)" :key="'p'+cle">
                        <button type="button" x-on:click="ouvrirChamp(cle)"
                                x-bind:class="rempli(cle) ? 'w-6 bg-brand-500' : 'w-2.5 bg-ink/20'"
                                class="h-2.5 rounded-full transition-all duration-300"
                                x-bind:aria-label="champs[cle].label"></button>
                    </template>
                </div>

                <p x-show="erreurPdf" x-cloak class="pb-2 text-center text-xs text-red-500" x-text="erreurPdf"></p>
                <p x-show="telecharge" x-cloak class="pb-2 text-center text-xs text-green-700">Contrat téléchargé. Vous pouvez entrer.</p>

                <div class="flex gap-2.5">
                    <button type="button" x-on:click="ouvrirSignature()" x-bind:disabled="restants > 0 || signe"
                            x-bind:class="(restants > 0 || signe) ? 'cursor-not-allowed bg-ink/15 text-ink/35' : 'bg-ink text-brand-50 shadow-warm hover:bg-coal'"
                            class="flex flex-1 items-center justify-center gap-2 rounded-full px-5 py-4 text-sm transition-colors">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" class="h-4 w-4"><path d="M4 20h16M6 16l9.5-9.5a2.1 2.1 0 0 0-3-3L3 13v3h3z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        <span x-text="signe ? 'Signé' : 'Signer'">Signer</span>
                    </button>

                    <button type="button" x-on:click="telecharge ? (window.location = @js(route('banque'))) : telecharger()"
                            x-bind:disabled="!signe || occupe"
                            x-bind:class="(!signe || occupe) ? 'cursor-not-allowed border border-ink/10 bg-white/60 text-ink/30' : 'bg-brand-500 text-white shadow-warm hover:bg-brand-300'"
                            class="flex flex-1 items-center justify-center gap-2 rounded-full px-5 py-4 text-sm transition-colors">
                        <svg x-show="!telecharge" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" class="h-4 w-4"><path d="M12 4v11m0 0 4-4m-4 4-4-4M5 19h14" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        <svg x-show="telecharge" x-cloak viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" class="h-4 w-4"><path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        <span x-text="occupe ? 'Préparation…' : (telecharge ? 'Entrer' : 'Télécharger')">Télécharger</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- ===== FEUILLE DE SAISIE ===== --}}
    <div x-show="champOuvert" x-cloak class="fixed inset-0 z-[100]">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="fermerChamp()"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="fermerChamp()">
            <div class="mx-auto w-full max-w-sm rounded-4xl border border-ink/10 bg-brand-50 p-7 shadow-warm sm:p-8" x-on:click.stop>

                <h2 class="text-lg" x-text="champActif ? champs[champActif].label : ''"></h2>
                <p class="mt-1.5 text-sm leading-relaxed text-ink/55" x-text="champActif ? champs[champActif].aide : ''"></p>

                {{-- texte, email --}}
                <template x-if="champActif && ['texte','email'].includes(champs[champActif].type)">
                    <input x-bind:type="champs[champActif].type === 'email' ? 'email' : 'text'"
                           x-model="saisie" x-ref="saisie" maxlength="200"
                           x-bind:inputmode="champs[champActif].type === 'email' ? 'email' : 'text'"
                           x-on:keydown.enter.prevent="validerChamp()"
                           x-bind:placeholder="champs[champActif].exemple"
                           class="mt-6 w-full rounded-2xl border border-ink/15 bg-white px-4 py-4 text-sm outline-none focus:border-brand-500">
                </template>

                {{-- téléphone : on choisit le pays, puis on saisit le numéro --}}
                <template x-if="champActif && champs[champActif].type === 'tel'">
                    <div class="mt-6 space-y-3">
                        <div class="no-scrollbar -mx-1 flex gap-2 overflow-x-auto px-1 pb-1">
                            <template x-for="p in pays" :key="'t'+p.code">
                                <button type="button" x-on:click="telPays = p.code"
                                        x-bind:class="telPays === p.code ? 'border-brand-500 bg-brand-500/10 ring-1 ring-brand-500' : 'border-ink/10 bg-white hover:border-brand-300'"
                                        class="flex shrink-0 items-center gap-2 rounded-full border px-3 py-2 text-xs transition-colors">
                                    <img x-bind:src="p.flag" alt="" class="h-4 w-5 shrink-0 rounded object-cover">
                                    <span x-text="p.dial"></span>
                                </button>
                            </template>
                        </div>

                        <div class="flex items-center gap-2.5 rounded-2xl border border-ink/15 bg-white px-4 focus-within:border-brand-500">
                            <span class="shrink-0 text-sm text-ink/45" x-text="dialActif()"></span>
                            <input type="tel" inputmode="tel" x-model="saisie" x-ref="saisie" maxlength="20"
                                   x-on:keydown.enter.prevent="validerChamp()"
                                   x-bind:placeholder="champs[champActif].exemple"
                                   class="w-full bg-transparent py-4 text-sm outline-none">
                        </div>
                    </div>
                </template>

                {{-- date : trois molettes, comme un cadenas à combinaison --}}
                <template x-if="champActif && champs[champActif].type === 'date'">
                    <div class="mt-6">
                        <div class="relative overflow-hidden rounded-2xl border border-ink/15 bg-white" x-ref="molettes">
                            {{-- bande de sélection, alignée sur la ligne centrale --}}
                            <div class="pointer-events-none absolute inset-x-2 top-1/2 h-12 -translate-y-1/2 rounded-xl bg-brand-500/10 ring-1 ring-brand-500/25"></div>
                            {{-- voiles haut et bas : on voit que ça défile --}}
                            <div class="pointer-events-none absolute inset-x-0 top-0 z-10 h-16 bg-gradient-to-b from-white to-transparent"></div>
                            <div class="pointer-events-none absolute inset-x-0 bottom-0 z-10 h-16 bg-gradient-to-t from-white to-transparent"></div>

                            <div class="grid grid-cols-3">
                                <template x-for="col in ['jour','mois','annee']" :key="col">
                                    <div class="molette no-scrollbar" x-bind:data-col="col" x-on:scroll.debounce.90ms="capter(col, $event.target)">
                                        <div class="cale"></div>
                                        <template x-for="(v, i) in liste(col)" :key="col + v">
                                            <button type="button" x-on:click="choisir(col, i)"
                                                    x-bind:class="date[col] === v ? 'text-ink' : 'text-ink/30'"
                                                    class="ligne flex w-full items-center justify-center text-[0.95rem] transition-colors"
                                                    x-text="col === 'mois' ? mois[v - 1] : v"></button>
                                        </template>
                                        <div class="cale"></div>
                                    </div>
                                </template>
                            </div>
                        </div>
                        <p class="mt-3 text-center text-sm"><span x-text="dateLisible()"></span></p>
                    </div>
                </template>

                {{-- pièce d'identité : type puis numéro --}}
                <template x-if="champActif && champs[champActif].type === 'piece'">
                    <div class="mt-6 space-y-3">
                        <div class="grid grid-cols-2 gap-2.5">
                            <template x-for="o in champs[champActif].options" :key="o">
                                <button type="button" x-on:click="pieceType = o"
                                        x-bind:class="pieceType === o ? 'border-brand-500 bg-brand-500/10 ring-1 ring-brand-500' : 'border-ink/10 bg-white hover:border-brand-300'"
                                        class="rounded-2xl border px-3.5 py-3 text-left text-xs leading-relaxed transition-colors" x-text="o"></button>
                            </template>
                        </div>
                        <input type="text" x-model="pieceNum" maxlength="60" placeholder="Numéro du document"
                               x-on:keydown.enter.prevent="validerChamp()"
                               class="w-full rounded-2xl border border-ink/15 bg-white px-4 py-4 text-sm outline-none focus:border-brand-500">
                    </div>
                </template>

                {{-- activité : liste de choix --}}
                <template x-if="champActif && champs[champActif].type === 'choix'">
                    <div class="mt-6 grid grid-cols-2 gap-2.5">
                        <template x-for="o in champs[champActif].options" :key="o">
                            <button type="button" x-on:click="saisie = o; if (o === 'Autre') { $nextTick(() => $refs.autreActivite && $refs.autreActivite.focus()) }"
                                    x-bind:class="saisie === o ? 'border-brand-500 bg-brand-500/10 ring-1 ring-brand-500' : 'border-ink/10 bg-white hover:border-brand-300'"
                                    class="rounded-2xl border px-4 py-3 text-sm transition-colors" x-text="o"></button>
                        </template>
                    </div>
                </template>
                {{-- « Autre » (20 oct. 2026) : le titulaire écrit lui-même son activité. --}}
                <div x-show="champActif && champs[champActif].type === 'choix' && saisie === 'Autre'" x-cloak class="mt-3">
                    <input type="text" x-ref="autreActivite" x-model="autreActivite" maxlength="60" placeholder="Écrivez votre activité"
                           class="w-full rounded-full border border-ink/15 bg-white px-4 py-3 text-sm outline-none focus:border-brand-500">
                </div>

                <p x-show="erreur" x-cloak class="mt-3 text-xs text-red-500" x-text="erreur"></p>

                <div class="mt-7 flex gap-2.5">
                    <button type="button" x-on:click="fermerChamp()" class="flex-1 rounded-full border border-ink/15 px-4 py-3 text-sm transition-colors hover:bg-white">Annuler</button>
                    <button type="button" x-on:click="validerChamp()" x-bind:disabled="!valeurSaisie().trim() || occupe"
                            x-bind:class="(!valeurSaisie().trim() || occupe) ? 'cursor-not-allowed bg-ink/25 text-white/80' : 'bg-ink text-brand-50 hover:bg-coal'"
                            class="flex-1 rounded-full px-4 py-3 text-sm transition-colors">Enregistrer</button>
                </div>
            </div>
        </div>
    </div>

    {{-- ===== FEUILLE DE SIGNATURE ===== --}}
    <div x-show="signatureOuverte" x-cloak class="fixed inset-0 z-[100]">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="signatureOuverte = false"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="signatureOuverte = false">
            <div class="mx-auto w-full max-w-sm rounded-4xl border border-ink/10 bg-brand-50 p-6 shadow-warm" x-on:click.stop>

                <h2 class="text-lg">Votre signature</h2>
                <p class="mt-1 text-sm text-ink/55">Elle vaut acceptation du contrat.</p>

                <form x-ref="formSignature" class="mt-4">
                    <x-signature-pad name="signature" label="Signez dans le cadre" :height="200" />
                </form>

                <p x-show="erreurSignature" x-cloak class="mt-2 text-xs text-red-500" x-text="erreurSignature"></p>

                <div class="mt-5 flex gap-2">
                    <button type="button" x-on:click="signatureOuverte = false" class="flex-1 rounded-full border border-ink/15 px-4 py-3 text-sm transition-colors hover:bg-white">Annuler</button>
                    <button type="button" x-on:click="envoyerSignature()" x-bind:disabled="occupe"
                            x-bind:class="occupe ? 'cursor-not-allowed bg-ink/25 text-white/80' : 'bg-ink text-brand-50 hover:bg-coal'"
                            class="flex-1 rounded-full px-4 py-3 text-sm transition-colors">
                        <span x-show="!occupe">Je signe</span><span x-show="occupe" x-cloak>Envoi…</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <style>
        .contrat h2{display:flex;align-items:baseline;gap:.55rem;font-size:1.02rem;margin-top:2rem;letter-spacing:-.01em}
        .contrat h2 span{flex:none;font-size:.66rem;letter-spacing:.12em;text-transform:uppercase;color:#E17A21}
        .contrat p{margin-top:.75rem;font-size:.92rem;line-height:2.15;color:rgba(22,22,22,.72)}
        .contrat ul{margin-top:.75rem;padding-left:1.15rem;list-style:disc;font-size:.92rem;line-height:2.05;color:rgba(22,22,22,.72)}
        .contrat li{margin-top:.35rem}
        .contrat b{color:#161616;font-weight:400}
        /* Deux colonnes sur grand écran : un titre ne doit pas rester seul en bas. */
        .contrat h2{break-after:avoid}
        .contrat li,.contrat h2{break-inside:avoid}

        /* Molettes de date : 5 lignes de 48 px, cales de 96 px pour que la ligne
           choisie tombe exactement sous la bande de sélection. */
        .molette{height:240px;overflow-y:auto;scroll-snap-type:y mandatory;overscroll-behavior:contain}
        .molette .ligne{height:48px;scroll-snap-align:center}
        .molette .cale{height:96px}
        .no-scrollbar::-webkit-scrollbar{display:none}.no-scrollbar{-ms-overflow-style:none;scrollbar-width:none}

        /* Une pilule vide respire : c'est ce qui dit « touche-moi », sans phrase. */
        @keyframes pilule {
            0%,100% { box-shadow: 0 0 0 0 rgba(225,122,33,.30); }
            50%     { box-shadow: 0 0 0 5px rgba(225,122,33,0); }
        }
        .pilule-vide { animation: pilule 2.1s ease-out infinite; }
        @media (prefers-reduced-motion: reduce) { .pilule-vide { animation: none; } }
    </style>
</div>

@push('scripts')
<script>
    function contrat(opts) {
        const auj = new Date();
        return {
            champs: opts.champs,
            valeurs: opts.valeurs || {},
            mois: opts.mois,
            signe: opts.signe,
            presentation: opts.presentation,
            signature: null,
            dateSignature: '',
            champOuvert: false, champActif: null, saisie: '', erreur: '',
            pieceType: '', pieceNum: '', autreActivite: '',
            pays: opts.pays, telPays: opts.paysDefaut,
            date: { jour: 1, mois: 1, annee: auj.getFullYear() - 25 },
            signatureOuverte: false, erreurSignature: '',
            telecharge: false, erreurPdf: '',
            occupe: false,

            get total()    { return Object.keys(this.champs).length; },
            get remplis()  { return Object.keys(this.champs).filter(k => this.rempli(k)).length; },
            get restants() { return this.total - this.remplis; },
            get progression() { return Math.round((this.remplis / this.total) * 100); },

            rempli(cle) { return !!(this.valeurs[cle] || '').trim(); },

            apercu(cle) {
                const v = (this.valeurs[cle] || '').trim();
                if (!v) return '. . . .';
                const mots = v.split(/\s+/);
                return mots.length > 4 ? mots.slice(0, 4).join(' ') + '…' : v;
            },

            /* ---------- molettes de date ---------- */
            liste(col) {
                if (col === 'jour')  return Array.from({ length: 31 }, (_, i) => i + 1);
                if (col === 'mois')  return Array.from({ length: 12 }, (_, i) => i + 1);
                return Array.from({ length: 100 }, (_, i) => auj.getFullYear() - i);
            },
            choisir(col, i) {
                this.date[col] = this.liste(col)[i];
                this.caler(col, i);
            },
            colonne(col) {
                return this.$refs.molettes ? this.$refs.molettes.querySelector(`[data-col="${col}"]`) : null;
            },
            caler(col, i) {
                const el = this.colonne(col);
                if (el) el.scrollTo({ top: i * 48, behavior: 'smooth' });
            },
            capter(col, el) {
                const i = Math.round(el.scrollTop / 48);
                const l = this.liste(col);
                this.date[col] = l[Math.max(0, Math.min(l.length - 1, i))];
            },
            dateLisible() {
                return `${this.date.jour} ${this.mois[this.date.mois - 1]} ${this.date.annee}`;
            },

            dialActif() {
                const p = this.pays.find(x => x.code === this.telPays);
                return p ? p.dial : '';
            },

            /* ---------- valeur selon le type ---------- */
            valeurSaisie() {
                const t = this.champActif ? this.champs[this.champActif].type : 'texte';
                if (t === 'date')  return this.dateLisible();
                if (t === 'piece') return (this.pieceType && this.pieceNum.trim()) ? `${this.pieceType} n° ${this.pieceNum.trim()}` : '';
                if (t === 'tel')   return this.saisie.trim() ? this.dialActif() + ' ' + this.saisie.trim() : '';
                if (t === 'choix' && this.saisie === 'Autre') return this.autreActivite.trim();
                return this.saisie;
            },

            ouvrirChamp(cle) {
                if (this.signe) return;
                // Repris de la vérification d'identité (20 oct. 2026) : ne se modifie pas ici.
                if ((opts.verrouilles || []).includes(cle)) return;
                this.champActif = cle;
                this.erreur = '';
                const t = this.champs[cle].type;
                const v = this.valeurs[cle] || '';

                this.saisie = ''; this.pieceType = ''; this.pieceNum = ''; this.autreActivite = '';

                if (t === 'piece') {
                    const m = v.match(/^(.*?) n° (.*)$/);
                    if (m) { this.pieceType = m[1]; this.pieceNum = m[2]; }
                } else if (t === 'tel') {
                    // On retrouve le pays à partir de l'indicatif déjà enregistré.
                    const p = this.pays.find(x => v.startsWith(x.dial));
                    this.telPays = p ? p.code : opts.paysDefaut;
                    this.saisie = p ? v.slice(p.dial.length).trim() : v.trim();
                } else if (t === 'date') {
                    const m = v.match(/^(\d{1,2}) (\S+) (\d{4})$/);
                    if (m) {
                        const im = this.mois.indexOf(m[2]);
                        this.date = { jour: +m[1], mois: im >= 0 ? im + 1 : 1, annee: +m[3] };
                    }
                } else if (t === 'choix' && v && !(this.champs[cle].options || []).includes(v)) {
                    // Une activité écrite à la main : « Autre », avec son texte.
                    this.saisie = 'Autre'; this.autreActivite = v;
                } else {
                    this.saisie = v;
                }

                this.champOuvert = true;
                this.$nextTick(() => {
                    if (t === 'date') {
                        ['jour', 'mois', 'annee'].forEach(col => {
                            const i = this.liste(col).indexOf(this.date[col]);
                            const el = this.colonne(col);
                            if (el && i >= 0) el.scrollTop = i * 48;
                        });
                    } else if (this.$refs.saisie) {
                        this.$refs.saisie.focus();
                    }
                });
            },

            fermerChamp() { this.champOuvert = false; this.champActif = null; },

            async validerChamp() {
                const v = this.valeurSaisie().trim();
                if (!v || this.occupe) return;
                this.occupe = true; this.erreur = '';
                try {
                    const r = await fetch(opts.urls.champ, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': opts.csrf },
                        body: JSON.stringify({ cle: this.champActif, valeur: v }),
                    });
                    const d = await r.json();
                    if (!d.ok) { this.erreur = d.message || 'Enregistrement impossible.'; }
                    else { this.valeurs[this.champActif] = v; this.fermerChamp(); }
                } catch (e) { this.erreur = 'Connexion impossible. Réessayez.'; }
                this.occupe = false;
            },

            /* ---------- signature ---------- */
            ouvrirSignature() {
                if (this.restants > 0 || this.signe) return;
                this.erreurSignature = '';
                this.signatureOuverte = true;
                // La toile n'avait pas de dimension tant que la feuille était masquée.
                this.$nextTick(() => window.dispatchEvent(new CustomEvent('signature-pad:afficher')));
            },

            async envoyerSignature() {
                const champ = this.$refs.formSignature.querySelector('input[name=signature]');
                const png = champ ? champ.value : '';
                if (!png) { this.erreurSignature = 'Tracez votre signature dans le cadre.'; return; }

                this.occupe = true; this.erreurSignature = '';
                try {
                    const r = await fetch(opts.urls.signer, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': opts.csrf },
                        body: JSON.stringify({ signature: png }),
                    });
                    const d = await r.json();
                    if (!d.ok) { this.erreurSignature = d.message || 'Signature refusée.'; }
                    else {
                        this.signature = png;
                        this.signe = true;
                        this.dateSignature = new Date().toLocaleDateString('fr-FR');
                        this.signatureOuverte = false;
                    }
                } catch (e) { this.erreurSignature = 'Connexion impossible. Réessayez.'; }
                this.occupe = false;
            },

            /* On récupère le PDF avant de quitter la page : partir trop tôt
               annulait la requête, et rien ne se téléchargeait. */
            async telecharger() {
                if (!this.signe || this.occupe) return;
                this.occupe = true; this.erreurPdf = '';
                try {
                    const r = await fetch(opts.urls.pdf, { headers: { 'Accept': 'application/pdf' } });
                    if (!r.ok) throw new Error('HTTP ' + r.status);

                    const blob = await r.blob();
                    if (blob.type.indexOf('pdf') === -1 && blob.size < 1000) throw new Error('réponse inattendue');

                    const url = URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = 'contrat-banque-tchin.pdf';
                    document.body.appendChild(a);
                    a.click();
                    a.remove();
                    // Laisser le navigateur consommer le lien avant de le libérer.
                    setTimeout(() => URL.revokeObjectURL(url), 4000);

                    this.telecharge = true;
                } catch (e) {
                    this.erreurPdf = 'Téléchargement impossible. Réessayez.';
                }
                this.occupe = false;
            },
        }
    }
</script>
@endpush
</x-layouts.base>
