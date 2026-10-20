@php
    $ct = config('tchin.contact');
    $waLink = 'https://wa.me/'.($ct['whatsapp'] ?? '');
    $u = auth()->user();
    $countries = config('operators.countries');
    $logo = \App\Models\Setting::get('favicon', config('tchin.favicon'));
    // Valeurs pré-remplies (calculées ici : Blade n'aime pas les @json trop imbriqués)
    $curCountry = old('country', $u->country) ?: '';
    $curDial    = collect($countries)->firstWhere('code', $curCountry)['dial'] ?? '';
    $curBiz     = old('business_name', $u->business_name) ?: '';
    $curOwner   = old('owner_name', $u->owner_name) ?: '';
    // Le numéro est stocké avec l'indicatif : on l'enlève pour le champ local
    $rawPhone   = old('phone', $u->phone) ?: '';
    $curPhone   = $curDial ? trim(preg_replace('/^'.preg_quote($curDial, '/').'\s*/', '', $rawPhone)) : $rawPhone;
    // Toutes les infos sont déjà là → on affiche un récapitulatif au lieu du formulaire
    $prefilled  = $curBiz && $curOwner && $curCountry && $curPhone;
    $editPathIcon = 'M8.22,26.78a3,3,0,0,1-2.94-3.59L6,19.65a2.94,2.94,0,0,1,.82-1.53L18.67,6.26a5.36,5.36,0,0,1,3.89-1.55,4.86,4.86,0,0,1,3.51,1.56,5.06,5.06,0,0,1,1.3,3.36,5,5,0,0,1-1.47,3.54l-12,12a2.94,2.94,0,0,1-1.54.82l-3.53.71A3,3,0,0,1,8.22,26.78ZM22.44,6.71a3.39,3.39,0,0,0-2.36,1L8.22,19.54a1,1,0,0,0-.27.51l-.71,3.53a1,1,0,0,0,.27.91,1,1,0,0,0,.91.27L12,24.05a1,1,0,0,0,.51-.27l12-12h0a3,3,0,0,0,.09-4.14,2.82,2.82,0,0,0-2.06-.91Z';
    // liste simplifiée pour Alpine (code, nom, drapeau en URL)
    $countryList = collect($countries)->map(fn ($c) => [
        'code' => $c['code'],
        'name' => $c['name'],
        'dial' => $c['dial'],
        'flag' => asset('images/country/'.$c['flag']),
    ])->values();
@endphp
<x-layouts.app title="Vérification d'identité" :hide-mobile-header="true">

@if ($kyc === 'approved')
    {{-- ===== Déjà vérifié ===== --}}
    <div class="mx-auto max-w-lg pt-6 text-center">
        <div class="rounded-4xl border border-ink/10 bg-white p-8 shadow-soft">
            <div class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-green-100 text-green-600">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-7 w-7"><path d="M5 13l4 4L19 7" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </div>
            <h1 class="mt-4 text-xl">Identité vérifiée ✓</h1>
            <p class="mt-2 text-sm text-ink/65">Votre compte est vérifié. Vous pouvez encaisser et voir votre solde.</p>
            <a href="{{ route('dashboard') }}" class="mt-6 inline-flex rounded-full bg-ink px-6 py-3 text-sm text-brand-50 hover:bg-coal">Aller au tableau de bord</a>
        </div>
    </div>

@elseif ($kyc === 'pending' || session('submitted'))
    {{-- ===== En attente ===== --}}
    <div class="mx-auto max-w-lg pt-6 text-center">
        <div class="rounded-4xl border border-ink/10 bg-white p-8 shadow-soft">
            <div class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-amber-100 text-amber-600">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-7 w-7"><circle cx="12" cy="12" r="9"/><path d="M12 7.5V12l3 2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </div>
            <h1 class="mt-4 text-xl">Demande envoyée</h1>
            <p class="mt-2 text-sm text-ink/65">Votre vérification est <span class="text-amber-600">en attente</span>. La validation prend <span class="text-ink">5 heures maximum</span>. Vous serez notifié dès qu'elle est approuvée.</p>
            <div class="mt-6 flex flex-col items-center gap-3">
                <a href="{{ $waLink }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2.5 rounded-full bg-[#25D366] px-6 py-3 text-sm text-white hover:brightness-95">
                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="currentColor"><path d="M.057 24l1.687-6.163a11.867 11.867 0 0 1-1.587-5.945C.16 5.335 5.495 0 12.05 0a11.82 11.82 0 0 1 8.413 3.488 11.82 11.82 0 0 1 3.48 8.414c-.003 6.557-5.338 11.892-11.893 11.892a11.9 11.9 0 0 1-5.688-1.448L.057 24zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884a9.86 9.86 0 0 0 1.51 5.26l-.999 3.648 3.978-1.207zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01a1.1 1.1 0 0 0-.792.372c-.272.297-1.04 1.016-1.04 2.479s1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.247-.694.247-1.289.173-1.413z"/></svg>
                    Nous contacter sur WhatsApp
                </a>
                <a href="{{ route('dashboard') }}" class="text-sm text-ink/55 hover:text-ink">Retour au tableau de bord</a>
            </div>
        </div>
    </div>

@else

    {{-- ===================== DESKTOP : QR de reprise sur téléphone ===================== --}}
    <div class="hidden lg:block">
        <div class="mx-auto max-w-3xl">
            <div class="overflow-hidden rounded-[2rem] border border-ink/10 bg-white">
                <div class="grid gap-8 p-10 md:grid-cols-2 md:items-center">
                    <div>
                        <span class="inline-flex items-center gap-2 rounded-full bg-brand-50 px-4 py-1.5 text-xs text-ink/60">
                            <span class="h-1.5 w-1.5 rounded-full bg-brand-500"></span>Vérification d'identité
                        </span>
                        <h1 class="mt-4 text-3xl tracking-tight">Continuez sur votre téléphone</h1>
                        <p class="mt-3 text-sm leading-relaxed text-ink/60">
                            La vérification demande de photographier votre pièce d'identité et de prendre un selfie&nbsp;: elle se fait donc depuis un téléphone.
                        </p>
                        <ol class="mt-6 space-y-3 text-sm">
                            @foreach ([
                                'Ouvrez l\'appareil photo de votre téléphone.',
                                'Scannez le QR code affiché à droite.',
                                'Vous arrivez directement sur votre compte, prêt à démarrer.',
                            ] as $i => $stepTxt)
                                <li class="flex gap-3">
                                    <span class="grid h-6 w-6 shrink-0 place-items-center rounded-full bg-ink text-xs text-brand-50">{{ $i + 1 }}</span>
                                    <span class="text-ink/70">{{ $stepTxt }}</span>
                                </li>
                            @endforeach
                        </ol>
                        <p class="mt-6 text-xs text-ink/40">Ce code est personnel et expire dans 10 minutes. Ne le partagez avec personne.</p>
                    </div>

                    {{-- QR --}}
                    <div class="flex justify-center">
                        <div class="rounded-[1.75rem] border border-ink/10 bg-brand-50 p-5">
                            <div class="relative grid place-items-center rounded-2xl bg-white p-4">
                                <div id="kyc-qr" class="grid place-items-center"></div>
                                {{-- logo au centre --}}
                                <span class="pointer-events-none absolute grid h-12 w-12 place-items-center rounded-xl bg-white ring-4 ring-white">
                                    @if ($logo)
                                        <img src="{{ $logo }}" alt="Tchin" class="h-10 w-10 rounded-lg object-contain">
                                    @else
                                        <svg viewBox="0 0 32 32" class="h-10 w-10"><circle cx="16" cy="16" r="15" fill="#161616"/><path d="M16 7a9 9 0 0 1 0 18z" fill="#F2A949"/></svg>
                                    @endif
                                </span>
                            </div>
                            <p class="mt-4 text-center text-xs text-ink/45">Scannez avec votre téléphone</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <script src="{{ asset('js/qrcode.min.js') }}"></script>
        <script>
            (function () {
                var el = document.getElementById('kyc-qr');
                if (!el || typeof QRCode === 'undefined') return;

                // On génère le QR dans un conteneur caché, puis on le redessine
                // nous-mêmes en SVG : modules ronds + coins arrondis (style Tchin).
                var tmp = document.createElement('div');
                tmp.style.display = 'none';
                document.body.appendChild(tmp);
                var qr = new QRCode(tmp, {
                    text: @json($handoff),
                    correctLevel: QRCode.CorrectLevel.H, // tolérance élevée : le logo central ne gêne pas
                });

                var model = qr._oQRCode;
                if (!model) { tmp.remove(); return; }
                var n = model.getModuleCount();
                var SIZE = 236, PAD = 2, cell = SIZE / (n + PAD * 2), INK = '#161616';
                var svg = ['<svg xmlns="http://www.w3.org/2000/svg" width="' + SIZE + '" height="' + SIZE + '" viewBox="0 0 ' + SIZE + ' ' + SIZE + '">'];

                // zone centrale laissée libre pour le logo
                var holeFrom = Math.floor(n * 0.38), holeTo = Math.ceil(n * 0.62);
                // repères des 3 coins (7x7)
                function inFinder(r, c) {
                    return (r < 7 && c < 7) || (r < 7 && c >= n - 7) || (r >= n - 7 && c < 7);
                }
                // 3 grands repères : anneau arrondi + pastille centrale
                [[0, 0], [0, n - 7], [n - 7, 0]].forEach(function (p) {
                    var x = (p[1] + PAD) * cell, y = (p[0] + PAD) * cell, s = cell * 7;
                    svg.push('<rect x="' + x + '" y="' + y + '" width="' + s + '" height="' + s + '" rx="' + (cell * 2.2) + '" fill="none" stroke="' + INK + '" stroke-width="' + cell + '"/>');
                    svg.push('<rect x="' + (x + cell * 2) + '" y="' + (y + cell * 2) + '" width="' + (cell * 3) + '" height="' + (cell * 3) + '" rx="' + (cell * 1.1) + '" fill="' + INK + '"/>');
                });

                // tous les autres modules en points ronds
                var r0 = cell * 0.42;
                for (var row = 0; row < n; row++) {
                    for (var col = 0; col < n; col++) {
                        if (!model.isDark(row, col) || inFinder(row, col)) continue;
                        if (row >= holeFrom && row <= holeTo && col >= holeFrom && col <= holeTo) continue; // trou du logo
                        var cx = (col + PAD) * cell + cell / 2, cy = (row + PAD) * cell + cell / 2;
                        svg.push('<circle cx="' + cx + '" cy="' + cy + '" r="' + r0 + '" fill="' + INK + '"/>');
                    }
                }
                svg.push('</svg>');
                el.innerHTML = svg.join('');
                tmp.remove();
            })();
        </script>
    </div>

    {{-- ===================== MOBILE : WIZARD ===================== --}}
    <div class="lg:hidden">
    <div x-data="kycWizard()" class="mx-auto max-w-lg pt-2">
        <div class="mb-5">
            <h1 class="text-xl tracking-tight">Vérification d'identité</h1>
            <div class="mt-3 flex items-center justify-between text-xs text-ink/50">
                <span>Étape <span x-text="step"></span> / 5</span>
                <span x-text="['', 'Entreprise', 'Rôle & document', 'Document', 'Selfie', 'Selfie + doc'][step]"></span>
            </div>
            <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-ink/10">
                <div class="h-full rounded-full bg-brand-500 transition-all duration-300" x-bind:style="`width:${step/5*100}%`"></div>
            </div>
        </div>

        @if ($kyc === 'rejected')
            <p class="mb-4 rounded-xl bg-red-50 px-4 py-2.5 text-sm text-red-600">Votre précédente demande a été refusée. Merci de recommencer la vérification.</p>
        @endif
        @if ($errors->any())
            <p class="mb-4 rounded-xl bg-red-50 px-4 py-2.5 text-sm text-red-600">{{ $errors->first() }}</p>
        @endif
        <p x-show="err" x-cloak x-text="err" class="mb-4 rounded-xl bg-red-50 px-4 py-2.5 text-sm text-red-600"></p>

        <form method="POST" action="{{ route('verification.submit') }}" enctype="multipart/form-data"
              x-on:submit="if(!selfie){ $event.preventDefault(); step=4; err='Reprenez votre selfie.'; } else if(!$refs.selfieDoc.files.length){ $event.preventDefault(); err='Ajoutez la photo avec votre document.'; }">
            @csrf
            <input type="hidden" name="role" x-bind:value="role">
            <input type="hidden" name="doc_type" x-bind:value="docType">
            <input type="hidden" name="selfie" x-bind:value="selfie">
            <input type="hidden" name="country" x-bind:value="country">
            <input type="hidden" name="phone" x-bind:value="fullPhone()">

            {{-- ÉTAPE 1 : entreprise --}}
            <div x-show="step===1" class="rounded-4xl border border-ink/10 bg-white p-6 shadow-soft">
                <h2 class="text-base">Informations de l'entreprise</h2>
                <p class="mt-1 text-sm text-ink/55" x-text="edit ? &quot;D'abord, dites-nous qui vous êtes.&quot; : 'Vérifiez vos informations, puis continuez.'"></p>

                {{-- RÉCAPITULATIF (infos déjà fournies) --}}
                <div x-show="!edit" x-cloak class="mt-4">
                    <div class="divide-y divide-ink/10 rounded-2xl border border-ink/10">
                        <div class="flex items-center justify-between gap-3 px-4 py-3">
                            <span class="text-xs text-ink/50">Entreprise</span>
                            <span class="min-w-0 truncate text-sm text-ink" x-text="bizName"></span>
                        </div>
                        <div class="flex items-center justify-between gap-3 px-4 py-3">
                            <span class="text-xs text-ink/50">Demandeur</span>
                            <span class="min-w-0 truncate text-sm text-ink" x-text="ownerName"></span>
                        </div>
                        <div class="flex items-center justify-between gap-3 px-4 py-3">
                            <span class="text-xs text-ink/50">Pays</span>
                            <span class="flex min-w-0 items-center gap-2 text-sm text-ink">
                                <img x-bind:src="flagOf(country)" alt="" width="20" height="20" class="h-5 w-5 shrink-0 rounded-full object-cover">
                                <span class="truncate" x-text="nameOf(country)"></span>
                            </span>
                        </div>
                        <div class="flex items-center justify-between gap-3 px-4 py-3">
                            <span class="text-xs text-ink/50">Numéro</span>
                            <span class="min-w-0 truncate text-sm text-ink" x-text="fullPhone()"></span>
                        </div>
                    </div>
                    <button type="button" x-on:click="edit = true" class="mt-3 inline-flex items-center gap-2 text-sm text-brand-500 hover:underline">
                        <svg viewBox="0 0 32 32" fill="currentColor" class="h-3.5 w-3.5"><path d="{{ $editPathIcon }}"/></svg>
                        Modifier ces informations
                    </button>
                </div>

                {{-- FORMULAIRE --}}
                <div x-show="edit" class="mt-4 space-y-3">
                    <div>
                        <label class="text-xs text-ink/60">Nom de l'entreprise</label>
                        <input x-model="bizName" name="business_name" maxlength="60" placeholder="Ex. Boutique Awa"
                               class="mt-1 w-full rounded-2xl border border-ink/15 bg-white px-4 py-3 text-sm outline-none focus:border-brand-500">
                    </div>
                    <div>
                        <label class="text-xs text-ink/60">Nom complet du demandeur</label>
                        <input x-model="ownerName" name="owner_name" maxlength="80" placeholder="Ex. Awa Diop"
                               class="mt-1 w-full rounded-2xl border border-ink/15 bg-white px-4 py-3 text-sm outline-none focus:border-brand-500">
                    </div>

                    {{-- Pays (liste déroulante compacte) --}}
                    <div x-data="{ open: false }" x-on:keydown.escape="open = false" class="relative">
                        <label class="text-xs text-ink/60">Pays de l'entreprise</label>
                        <button type="button" x-on:click="open = !open"
                                class="mt-1 flex w-full items-center gap-2.5 rounded-2xl border border-ink/15 bg-white px-4 py-3 text-left text-sm">
                            <template x-if="country">
                                <img x-bind:src="flagOf(country)" alt="" width="24" height="24" class="h-6 w-6 shrink-0 rounded-full object-cover">
                            </template>
                            <span class="min-w-0 flex-1 truncate" x-text="country ? nameOf(country) : 'Choisir le pays'"
                                  x-bind:class="country ? 'text-ink' : 'text-ink/40'"></span>
                            <span class="shrink-0 text-xs text-ink/45" x-text="dial"></span>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4 shrink-0 text-ink/40 transition-transform" x-bind:class="open && 'rotate-180'"><path d="m6 9 6 6 6-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </button>

                        <div x-show="open" x-cloak x-on:click.outside="open = false"
                             class="absolute inset-x-0 top-full z-20 mt-1.5 max-h-64 overflow-y-auto rounded-2xl border border-ink/10 bg-white p-1.5 shadow-warm">
                            @foreach ($countries as $c)
                                <button type="button" x-on:click="setCountry(@js($c['code']), @js($c['dial'])); open = false"
                                        x-bind:class="country === @js($c['code']) ? 'bg-ink text-brand-50' : 'hover:bg-brand-50'"
                                        class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2.5 text-left text-sm">
                                    <img src="{{ asset('images/country/'.$c['flag']) }}" alt="" width="24" height="24" class="h-6 w-6 shrink-0 rounded-full object-cover">
                                    <span class="min-w-0 flex-1 truncate">{{ $c['name'] }}</span>
                                    <span class="shrink-0 text-xs opacity-60">{{ $c['dial'] }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    {{-- Numéro avec indicatif --}}
                    <div>
                        <label class="text-xs text-ink/60">Numéro de l'entreprise (WhatsApp de préférence)</label>
                        <div class="mt-1 flex items-center gap-2">
                            <span class="shrink-0 rounded-2xl border border-ink/15 bg-brand-50 px-3 py-3 text-sm" x-text="dial || '+—'"></span>
                            <input x-ref="phone" x-model="localPhone" type="tel" inputmode="tel" maxlength="20" placeholder="71 23 07 58"
                                   class="w-full rounded-2xl border border-ink/15 bg-white px-4 py-3 text-sm outline-none focus:border-brand-500">
                        </div>
                        <p x-show="!country" class="mt-1.5 text-xs text-ink/45">Choisissez d'abord votre pays.</p>
                    </div>
                </div>
                <button type="button" x-on:click="next()" class="mt-5 w-full rounded-full bg-ink px-6 py-3 text-sm text-brand-50 hover:bg-coal">Suivant</button>
            </div>

            {{-- ÉTAPE 2 : rôle + type de document --}}
            <div x-show="step===2" x-cloak class="rounded-4xl border border-ink/10 bg-white p-6 shadow-soft">
                <h2 class="text-base">Votre rôle</h2>
                <p class="mt-1 text-sm text-ink/55">Choisissez ce qui vous correspond.</p>
                <div class="mt-4 grid grid-cols-3 gap-2">
                    <template x-for="r in roles" :key="r.key">
                        <button type="button" x-on:click="setRole(r.key)"
                                x-bind:class="role===r.key ? 'border-ink bg-ink text-brand-50' : 'border-ink/15 bg-white hover:bg-brand-50'"
                                class="rounded-2xl border px-3 py-3 text-sm" x-text="r.label"></button>
                    </template>
                </div>

                <div x-show="role" x-cloak class="mt-5">
                    <p class="text-sm">Document à fournir</p>
                    <div class="mt-2 space-y-2">
                        <template x-for="d in docsFor()" :key="d">
                            <button type="button" x-on:click="docType=d"
                                    x-bind:class="docType===d ? 'border-ink bg-ink text-brand-50' : 'border-ink/15 bg-white hover:bg-brand-50'"
                                    class="flex w-full items-center justify-between rounded-2xl border px-4 py-3 text-sm">
                                <span x-text="docLabels[d]"></span>
                                <span x-show="docType===d">✓</span>
                            </button>
                        </template>
                    </div>
                </div>

                <div class="mt-5 flex gap-2">
                    <button type="button" x-on:click="prev()" class="rounded-full border border-ink/15 px-5 py-3 text-sm hover:bg-brand-50">Retour</button>
                    <button type="button" x-on:click="next()" class="flex-1 rounded-full bg-ink px-6 py-3 text-sm text-brand-50 hover:bg-coal">Suivant</button>
                </div>
            </div>

            @include('pages._kyc-steps')
        </form>
    </div>
    </div>

    <script>
        function kycWizard() {
            return {
                step: 1, role: '', docType: '', selfie: '', stream: null, err: '', previews: { recto: '', verso: '', selfieDoc: '' },
                edit: {{ $prefilled ? 'false' : 'true' }},
                bizName: @json($curBiz),
                ownerName: @json($curOwner),
                country: @json($curCountry),
                dial: @json($curDial),
                localPhone: @json($curPhone),
                countries: @json($countryList),
                nameOf(code) { const c = this.countries.find(x => x.code === code); return c ? c.name : ''; },
                flagOf(code) { const c = this.countries.find(x => x.code === code); return c ? c.flag : ''; },
                roles: [
                    { key: 'personnel', label: 'Personnel', docs: ['cni', 'passeport', 'carte_electeur'] },
                    { key: 'etudiant',  label: 'Étudiant',  docs: ['passeport', 'cni', 'carte_etudiant'] },
                    { key: 'business',  label: 'Business',  docs: ['cni', 'passeport'] },
                ],
                docLabels: { cni: "Carte d'identité nationale", passeport: 'Passeport', carte_etudiant: "Carte d'étudiant", carte_electeur: "Carte d'électeur" },
                setCountry(code, dial) {
                    this.country = code;
                    // retire un ancien indicatif éventuellement déjà saisi
                    this.localPhone = String(this.localPhone || '').replace(/^\+?\d{1,4}[\s-]*/, '');
                    this.dial = dial;
                },
                fullPhone() { return (this.dial ? this.dial + ' ' : '') + String(this.localPhone || '').trim(); },
                docsFor() { const r = this.roles.find(x => x.key === this.role); return r ? r.docs : []; },
                needsVerso() { return this.docType === 'cni'; },
                setRole(k) { this.role = k; this.docType = ''; },
                onFile(e, key) { const f = e.target.files[0]; this.previews[key] = f ? URL.createObjectURL(f) : ''; },
                onDrop(e, ref, key) { const f = e.dataTransfer.files[0]; if (!f) return; const dt = new DataTransfer(); dt.items.add(f); this.$refs[ref].files = dt.files; this.previews[key] = URL.createObjectURL(f); },
                next() {
                    this.err = '';
                    if (this.step === 1) {
                        if (!String(this.bizName || '').trim()) { this.edit = true; this.err = "Indiquez le nom de l'entreprise."; return; }
                        if (!String(this.ownerName || '').trim()) { this.edit = true; this.err = 'Indiquez le nom complet du demandeur.'; return; }
                        if (!this.country) { this.edit = true; this.err = "Sélectionnez le pays de l'entreprise."; return; }
                        if (!String(this.localPhone || '').trim()) { this.edit = true; this.err = 'Indiquez le numéro de téléphone.'; return; }
                    }
                    if (this.step === 2 && (!this.role || !this.docType)) { this.err = 'Choisissez votre rôle et un document.'; return; }
                    if (this.step === 3) {
                        if (!this.$refs.recto.files.length) { this.err = 'Ajoutez le recto du document.'; return; }
                        if (this.needsVerso() && !this.$refs.verso.files.length) { this.err = 'Ajoutez le verso du document.'; return; }
                    }
                    if (this.step === 4 && !this.selfie) { this.err = 'Capturez votre selfie.'; return; }
                    this.step++;
                    if (this.step === 4) this.startCam(); else this.stopCam();
                },
                prev() { this.err = ''; this.stopCam(); if (this.step > 1) this.step--; },
                async startCam() {
                    try {
                        this.stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' } });
                        this.$refs.video.srcObject = this.stream;
                    } catch (e) { this.err = "Caméra inaccessible. Autorisez l'accès à la caméra."; }
                },
                capture() {
                    const v = this.$refs.video, c = this.$refs.canvas;
                    if (!v.videoWidth) { this.err = 'Caméra non prête, patientez.'; return; }
                    c.width = v.videoWidth; c.height = v.videoHeight;
                    c.getContext('2d').drawImage(v, 0, 0);
                    this.selfie = c.toDataURL('image/png');
                    this.stopCam();
                },
                retake() { this.selfie = ''; this.startCam(); },
                stopCam() { if (this.stream) { this.stream.getTracks().forEach(t => t.stop()); this.stream = null; } },
            }
        }
    </script>
@endif

</x-layouts.app>
