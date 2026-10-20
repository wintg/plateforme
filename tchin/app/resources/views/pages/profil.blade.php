@php
    /*
     * Le profil. En haut : la photo à gauche (l'appareil photo en bas à droite,
     * la corbeille en bas à gauche), et à côté le nom d'utilisateur, ses badges
     * et le Tchin ID à copier. Dessous, deux onglets : Profil (tout se modifie)
     * et KYC (la vérification d'identité, qui se programmera ici).
     */
    use App\Support\AvatarsDefaut;
    use App\Support\NomUtilisateur;

    $u = auth()->user();
    $badges = \App\Support\Badges::pour($u);
    $avatar = $u->avatarUrl();
    $favicon = \App\Models\Setting::get('favicon', config('tchin.favicon'));
    $initial = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($u->username ?: ($u->business_name ?: $u->email), 0, 1));
    $kyc = $u->kyc_status ?? 'none';
    $defauts = AvatarsDefaut::disponibles();
    $choisi = AvatarsDefaut::numero($u->avatar);
    $tchinId = $u->username ? $u->username.NomUtilisateur::DOMAINE : null;

    // Les pays où Tchin travaille, et le sien s'il n'en fait plus partie (App\Support\Pays).
    $codesPays = \App\Support\Pays::codesPour($u);
    $countries = collect(config('operators.countries'))->filter(fn ($c) => in_array($c['code'], $codesPays, true))
        ->sortBy(fn ($c) => array_search($c['code'], $codesPays))->values()->all();
    $pays = collect($countries)->firstWhere('code', old('country', $u->country));
    $cList = collect($countries)->map(fn ($c) => ['code' => $c['code'], 'name' => $c['name'], 'dial' => $c['dial'], 'flag' => asset('images/country/'.$c['flag'])])->values();
    $dial = $pays['dial'] ?? '';
    // Les numéros sont gardés avec l'indicatif : on l'enlève pour les champs.
    $local = fn ($n) => $dial ? trim(preg_replace('/^'.preg_quote($dial, '/').'\s*/', '', (string) $n)) : (string) $n;

    // La vérification : le dernier dossier, et ce que le formulaire propose selon le
    // type de compte.
    $dossier = \App\Models\KycSubmission::where('user_id', $u->id)->latest('id')->first();
    // Après un refus, le formulaire reprend ce qui avait été déclaré : on corrige
    // ce qui a été signalé et on reprend les photos, sans tout ressaisir.
    $prec = $kyc === 'rejected' ? $dossier : null;
    $ancienType = old('type_compte', $prec?->role);
    $ancienType = array_key_exists((string) $ancienType, \App\Support\Kyc::COMPTES) ? $ancienType : null;
    $anciennePiece = old('doc_type', $prec?->doc_type);
    $anciennePiece = $ancienType && in_array($anciennePiece, \App\Support\Kyc::PIECES_PAR_COMPTE[$ancienType], true) ? $anciennePiece : null;
    // En mode automatique, la page attend le verdict (quelques secondes).
    $modeAuto = \App\Services\VerificationAuto::mode() === 'automatique' && \App\Services\VerificationAuto::pret();
    $kycConfig = [
        'comptes'      => collect(\App\Support\Kyc::COMPTES)->map(fn ($c) => $c[0]),
        'pieces'       => collect(\App\Support\Kyc::PIECES_PAR_COMPTE)->map(fn ($liste) => collect($liste)->map(fn ($p) => ['cle' => $p, 'nom' => \App\Support\Kyc::PIECES[$p], 'court' => \App\Support\Kyc::PIECES_COURTES[$p] ?? \App\Support\Kyc::PIECES[$p]])->values()),
        'ancien'       => ['type_compte' => $ancienType, 'doc_type' => $anciennePiece],
        'naissanceMax' => now()->subYears(\App\Support\Kyc::AGE_MINIMUM)->toDateString(),
        'ageMin'       => \App\Support\Kyc::AGE_MINIMUM,
        'expirationMin' => now()->addMonthsNoOverflow(3)->toDateString(),
    ];
    // La vérification se fait au TÉLÉPHONE seulement (28 sept. 2026) : sur ordinateur,
    // l'onglet ne montre qu'un code à scanner (KycController::qr). Un téléphone réglé en
    // « version pour ordinateur » est reconnu par la page et revient avec ?telephone=1.
    $surTelephone = (bool) preg_match('/Mobi|Android|iPhone|iPod|iPad/i', (string) request()->userAgent()) || request()->boolean('telephone');
    $codeCfg = ['qr' => route('kyc.qr'), 'etat' => route('kyc.etat'), 'statut' => $kyc];
    $erreursKyc = collect(['nom', 'prenom', 'date_naissance', 'entreprise', 'type_compte', 'doc_type', 'doc_numero', 'doc_recto', 'doc_verso', 'doc_entreprise', 'selfie'])
        ->contains(fn ($c) => $errors->has($c));

    // Une erreur rouvre l'onglet concerné ; ?onglet=kyc ouvre le KYC.
    $onglet = ($erreursKyc || (! $errors->any() && request('onglet') === 'kyc')) ? 'kyc' : 'profil';
    $trait = 'fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"';
    $champ = 'w-full rounded-2xl border border-ink/15 bg-white px-4 py-3 text-sm outline-none focus:border-brand-500';
@endphp

<x-layouts.app title="Profil">
<div class="mx-auto w-full max-w-lg pb-4"
     x-data="{
         onglet: @js($onglet),
         feuille: false,
         copie: false,
         envoi: false,
         copier(texte) {
             navigator.clipboard.writeText(texte).then(() => { this.copie = true; setTimeout(() => this.copie = false, 1600) }).catch(() => {});
         },
         /* Le navigateur réduit la photo avant l'envoi (800 px, JPEG) : une
            photo de téléphone part en une seconde au lieu de dix. S'il n'y
            arrive pas, l'original part tel quel. */
         async galerie(e) {
             const f = e.target.files[0];
             if (!f) { return }
             this.feuille = false;
             this.envoi = true;
             try {
                 const petite = await this.reduire(f);
                 if (petite) { const dt = new DataTransfer(); dt.items.add(petite); e.target.files = dt.files; }
             } catch (_) {}
             e.target.form.submit();
         },
         reduire(f) {
             return new Promise((ok) => {
                 const img = new Image();
                 img.onload = () => {
                     const r = Math.min(1, 800 / Math.max(img.width, img.height));
                     const c = document.createElement('canvas');
                     c.width = Math.round(img.width * r);
                     c.height = Math.round(img.height * r);
                     const ctx = c.getContext('2d');
                     ctx.fillStyle = '#fff';
                     ctx.fillRect(0, 0, c.width, c.height);
                     ctx.drawImage(img, 0, 0, c.width, c.height);
                     URL.revokeObjectURL(img.src);
                     c.toBlob((b) => ok(b ? new File([b], 'photo.jpg', { type: 'image/jpeg' }) : null), 'image/jpeg', 0.9);
                 };
                 img.onerror = () => ok(null);
                 img.src = URL.createObjectURL(f);
             });
         },
     }">

    {{-- ===== LA PHOTO, LE NOM, LE TCHIN ID ===== --}}
    <section class="flex items-center gap-4 pt-1">
        <div class="relative shrink-0">
            @if ($avatar)
                <img src="{{ $avatar }}" alt="" class="h-20 w-20 rounded-full object-cover ring-1 ring-ink/10">
            @elseif ($favicon)
                <img src="{{ $favicon }}" alt="" class="h-20 w-20 rounded-full bg-white object-contain p-2.5 ring-1 ring-ink/10">
            @else
                <span class="grid h-20 w-20 place-items-center rounded-full bg-gradient-to-br from-brand-300 to-brand-500 text-2xl text-ink">{{ $initial }}</span>
            @endif

            {{-- Pendant l'envoi d'une photo --}}
            <span x-show="envoi" x-cloak class="absolute inset-0 grid place-items-center rounded-full bg-ink/45">
                <svg viewBox="0 0 24 24" fill="none" class="h-6 w-6 animate-spin text-white"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2.5" opacity=".3"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>
            </span>

            {{-- L'appareil photo, en bas à droite : les photos proposées, et la galerie. --}}
            <button type="button" x-on:click="feuille = true" aria-label="Changer la photo de profil"
                    class="absolute -bottom-1 -right-1 grid h-8 w-8 place-items-center rounded-full bg-ink text-brand-50 ring-4 ring-brand-50">
                <svg viewBox="0 0 24 24" {!! $trait !!} class="h-4 w-4"><path d="M4 8.5A1.5 1.5 0 0 1 5.5 7h2l1.4-2h6.2l1.4 2h2A1.5 1.5 0 0 1 20 8.5v9a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 17.5v-9Z"/><circle cx="12" cy="12.5" r="3.2"/></svg>
            </button>

            {{-- La corbeille, en bas à gauche, s'il y a une photo. --}}
            @if ($u->avatar)
                <form method="POST" action="{{ route('profil.photo.retirer') }}" class="absolute -bottom-1 -left-1">
                    @csrf
                    <button type="submit" aria-label="Supprimer la photo de profil"
                            class="grid h-8 w-8 place-items-center rounded-full bg-white text-red-600 shadow-soft ring-4 ring-brand-50">
                        <svg viewBox="0 0 24 24" {!! $trait !!} class="h-4 w-4"><path d="M4 7h16M10 11v6M14 11v6M5.5 7l1 12a2 2 0 0 0 2 2h7a2 2 0 0 0 2-2l1-12M9 7V4.5A1.5 1.5 0 0 1 10.5 3h3A1.5 1.5 0 0 1 15 4.5V7"/></svg>
                    </button>
                </form>
            @endif
        </div>

        <div class="min-w-0 flex-1">
            <div class="flex min-w-0 items-center gap-1">
                <h1 @class(['truncate text-lg leading-tight', 'text-ink/40' => ! $u->username])>{{ $u->username ?: 'Nom d’utilisateur' }}</h1>
                <x-badges :badges="$badges" taille="h-[1.0909rem] w-[1.0909rem]" />
            </div>

            @if ($tchinId)
                {{-- Le Tchin ID : à copier pour le donner à qui veut vous envoyer de
                     l'argent. Avant la vérification, il est masqué et ne se copie pas. --}}
                <button type="button" aria-label="{{ $kyc === 'approved' ? 'Copier le Tchin ID' : 'Tchin ID : disponible après la vérification' }}"
                        @if ($kyc === 'approved') x-on:click="copier(@js($tchinId))" @else x-on:click="window.toast('Vérifiez votre identité pour partager votre Tchin ID.', 'info')" @endif
                        class="mt-2 inline-flex max-w-full items-center gap-2 rounded-full bg-white py-1.5 pl-3 pr-2.5 text-[0.7879rem] ring-1 ring-ink/10 transition-colors hover:ring-ink/25">
                    <span class="shrink-0 text-[0.6667rem] text-ink/45">Tchin ID</span>
                    @if ($kyc === 'approved')
                        <span class="truncate">{{ $tchinId }}</span>
                    @else
                        <span class="truncate text-ink/40"><span class="tracking-[0.12em]">••••••••</span>{{ NomUtilisateur::DOMAINE }}</span>
                    @endif
                    @if ($kyc === 'approved')
                        <svg x-show="!copie" viewBox="0 0 24 24" {!! $trait !!} class="h-4 w-4 shrink-0 text-ink/45"><rect x="8.5" y="8.5" width="11" height="11" rx="2"/><path d="M15.5 8.5V6A1.5 1.5 0 0 0 14 4.5H6A1.5 1.5 0 0 0 4.5 6v8A1.5 1.5 0 0 0 6 15.5h2.5"/></svg>
                    @else
                        <svg viewBox="0 0 24 24" {!! $trait !!} class="h-4 w-4 shrink-0 text-ink/35"><rect x="5" y="10.5" width="14" height="9.5" rx="2"/><path d="M8 10.5V8a4 4 0 0 1 8 0v2.5"/></svg>
                    @endif
                    <svg x-show="copie" x-cloak viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" class="h-4 w-4 shrink-0 text-green-600"><path d="M5 12l4.5 4.5L19 7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </button>
            @else
                <p class="mt-2 text-[0.7879rem] leading-snug text-ink/45">Choisissez un nom d’utilisateur : il devient votre Tchin ID.</p>
            @endif
        </div>
    </section>


    {{-- ===== LES ONGLETS =====
         La forme des deux ronds reliés de la barre du bas, étirée en deux
         capsules : un col à l'encre les relie, creusé en haut et en bas par
         deux disques couleur de page (tangents aux capsules). L'onglet actif
         s'allume en crème, comme le bouton actif de la barre.
         Cotes : capsules de 52 px, écart 10 px, col de 26 px au plus étroit. --}}
    <div class="relative mt-6 grid h-[3.1515rem] grid-cols-2 gap-[0.6061rem] overflow-hidden" role="tablist">
        <span class="pointer-events-none absolute left-1/2 top-1/2 h-[2.1818rem] w-[3.7576rem] -translate-x-1/2 -translate-y-1/2 bg-ink" aria-hidden="true"></span>
        <span class="pointer-events-none absolute left-1/2 top-[calc(50%-1.8485rem)] z-[1] h-[2.1212rem] w-[2.1212rem] -translate-x-1/2 -translate-y-1/2 rounded-full motif" aria-hidden="true"></span>
        <span class="pointer-events-none absolute left-1/2 top-[calc(50%+1.8485rem)] z-[1] h-[2.1212rem] w-[2.1212rem] -translate-x-1/2 -translate-y-1/2 rounded-full motif" aria-hidden="true"></span>

        @foreach (['profil' => 'Profil', 'kyc' => 'KYC'] as $cle => $nom)
            <button type="button" role="tab" x-on:click="onglet = '{{ $cle }}'"
                    x-bind:aria-selected="(onglet === '{{ $cle }}').toString()"
                    class="relative z-[2] rounded-full bg-ink p-[0.303rem]">
                <span x-bind:class="{ 'bg-brand-50 text-ink': onglet === '{{ $cle }}', 'text-brand-50/70 hover:text-brand-50': onglet !== '{{ $cle }}' }"
                      @class(['grid h-full place-items-center rounded-full text-sm transition-colors', 'bg-brand-50 text-ink' => $onglet === $cle, 'text-brand-50/70 hover:text-brand-50' => $onglet !== $cle])><span class="inline-flex items-center gap-1.5">{{ $nom }}@if ($cle === 'kyc' && $kyc !== 'approved')<span @class(['rounded-full px-1.5 py-0.5 text-[0.6061rem] leading-none text-white', 'bg-amber-500' => $kyc === 'pending', 'bg-red-600' => $kyc !== 'pending'])>{{ ['pending' => 'En cours', 'rejected' => 'Refusé'][$kyc] ?? 'À vérifier' }}</span>@endif</span></span>
            </button>
        @endforeach
    </div>

    {{-- ===== ONGLET PROFIL : tout se modifie, sauf l'e-mail ===== --}}
    <form x-show="onglet === 'profil'" @if ($onglet !== 'profil') x-cloak @endif
          method="POST" action="{{ route('profil.update') }}"
          class="mt-4 space-y-4 rounded-[1.5rem] border border-ink/10 bg-white p-5"
          x-data="{
              open: false,
              list: @js($cList),
              country: @js(old('country', $u->country ?? '')),
              dial: @js($dial),
              phone: @js($local(old('phone', $u->whatsapp ?: $u->phone))),
              nameOf(c) { const f = this.list.find(x => x.code === c); return f ? f.name : ''; },
              flagOf(c) { const f = this.list.find(x => x.code === c); return f ? f.flag : ''; },
              pick(c) { this.country = c.code; this.dial = c.dial; this.open = false; },
              plein(n) { n = String(n || '').trim(); return n ? (this.dial ? this.dial + ' ' : '') + n : ''; },
          }">
        @csrf

        {{-- Nom d'utilisateur : il fait le Tchin ID. --}}
        <div>
            <label class="text-xs text-ink/60">Nom d’utilisateur</label>
            <div class="mt-1 flex items-center rounded-2xl border border-ink/15 bg-white focus-within:border-brand-500">
                <input name="username" value="{{ old('username', $u->username) }}" maxlength="30" required
                       autocapitalize="none" autocomplete="username" spellcheck="false" placeholder="ex. awa.diop"
                       x-on:input="$event.target.value = $event.target.value.toLowerCase().replace(/[^a-z0-9._]/g, '')"
                       class="min-w-0 flex-1 rounded-2xl bg-transparent px-4 py-3 text-sm outline-none">
                <span class="shrink-0 pr-4 text-sm text-ink/40">{{ NomUtilisateur::DOMAINE }}</span>
            </div>
            @if ($errors->has('username'))
                <p class="mt-1.5 text-xs text-red-600">{{ $errors->first('username') }}</p>
            @endif
        </div>

        {{-- Pays --}}
        <div x-on:keydown.escape="open = false" class="relative">
            <label class="text-xs text-ink/60">Pays</label>
            <input type="hidden" name="country" x-bind:value="country">
            <button type="button" x-on:click="open = !open"
                    class="mt-1 flex w-full items-center gap-2.5 rounded-2xl border border-ink/15 bg-white px-4 py-3 text-left text-sm">
                <template x-if="country">
                    <img x-bind:src="flagOf(country)" alt="" width="24" height="24" class="h-6 w-6 shrink-0 rounded-full object-cover">
                </template>
                <span class="min-w-0 flex-1 truncate" x-text="country ? nameOf(country) : 'Choisir le pays'" x-bind:class="country ? 'text-ink' : 'text-ink/40'"></span>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4 shrink-0 text-ink/40 transition-transform" x-bind:class="open && 'rotate-180'"><path d="m6 9 6 6 6-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
            <div x-show="open" x-cloak x-on:click.outside="open = false"
                 class="absolute inset-x-0 top-full z-20 mt-1.5 max-h-56 overflow-y-auto rounded-2xl border border-ink/10 bg-white p-1.5 shadow-warm">
                <template x-for="c in list" :key="c.code">
                    <button type="button" x-on:click="pick(c)"
                            x-bind:class="country === c.code ? 'bg-ink text-brand-50' : 'hover:bg-brand-50'"
                            class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2.5 text-left text-sm">
                        <img x-bind:src="c.flag" alt="" width="24" height="24" class="h-6 w-6 shrink-0 rounded-full object-cover">
                        <span class="min-w-0 flex-1 truncate" x-text="c.name"></span>
                        <span class="shrink-0 text-xs opacity-60" x-text="c.dial"></span>
                    </button>
                </template>
            </div>
            @error('country')<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>

        {{-- Un seul numéro : le WhatsApp, avec l'indicatif du pays choisi. --}}
        <div>
            <label class="text-xs text-ink/60">Numéro WhatsApp</label>
            <input type="hidden" name="phone" x-bind:value="plein(phone)">
            <div class="mt-1 flex items-center gap-2">
                <span class="shrink-0 rounded-2xl border border-ink/15 bg-brand-50 px-3 py-3 text-sm" x-text="dial || '+—'"></span>
                <input x-model="phone" type="tel" inputmode="tel" maxlength="20" placeholder="90 00 00 00" required
                       class="{{ $champ }} min-w-0">
            </div>
            @error('phone')<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>

        {{-- L'e-mail se voit, mais ne se change pas. --}}
        <div>
            <label class="text-xs text-ink/60">E-mail</label>
            <div class="mt-1 flex items-center gap-2 rounded-2xl border border-ink/10 bg-brand-50 px-4 py-3 text-sm text-ink/60">
                <span class="min-w-0 flex-1 truncate">{{ $u->email }}</span>
                <svg viewBox="0 0 24 24" {!! $trait !!} class="h-4 w-4 shrink-0 text-ink/35"><rect x="5" y="10.5" width="14" height="9.5" rx="2"/><path d="M8 10.5V8a4 4 0 0 1 8 0v2.5"/></svg>
            </div>
        </div>

        {{-- Sexe --}}
        <div>
            <label class="text-xs text-ink/60">Sexe</label>
            <div class="mt-1 grid grid-cols-2 gap-2">
                @foreach (['homme' => 'Homme', 'femme' => 'Femme'] as $valeur => $nom)
                    <label class="cursor-pointer">
                        <input type="radio" name="sexe" value="{{ $valeur }}" class="peer sr-only" @checked(old('sexe', $u->sexe) === $valeur)>
                        <span class="block rounded-full border border-ink/15 bg-white py-3 text-center text-sm text-ink/70 transition-colors peer-checked:border-ink peer-checked:bg-ink peer-checked:text-brand-50">{{ $nom }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        <button class="!mt-6 w-full rounded-full bg-ink py-3.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">Enregistrer</button>
    </form>

    {{-- ===== ONGLET KYC : la vérification d'identité =====
         Ses informations lui sont propres (nom, prénom, date de naissance,
         entreprise, pièce) : le profil ne les modifie pas. Vérifié : la grande
         image. En cours : l'attente. Sinon : le formulaire, étape par étape.
         La logique vit dans js/kyc.js (kycFormulaire, roueDate). --}}
    <div x-show="onglet === 'kyc'" @if ($onglet !== 'kyc') x-cloak @endif class="mt-4">
        @if ($kyc === 'approved')
            <section class="rounded-[1.5rem] border border-ink/10 bg-white px-6 pb-7 pt-4 text-center">
                <img src="{{ asset('images/kyc-verifie.svg') }}" alt="Identité vérifiée : document approuvé" width="400" height="360" class="mx-auto h-auto w-full max-w-[16.9697rem]">
                <h2 class="mt-1 text-lg">Identité vérifiée</h2>
                <p class="mt-1 text-sm text-ink/55">Vous pouvez encaisser et voir votre solde.</p>

                @if ($dossier?->nom)
                    <dl class="mt-5 divide-y divide-ink/[0.07] rounded-2xl bg-brand-50 px-4 text-left text-[0.7879rem]">
                        <div class="flex justify-between gap-4 py-2.5"><dt class="text-ink/50">Titulaire</dt><dd class="truncate">{{ $dossier->prenom }} {{ $dossier->nom }}</dd></div>
                        <div class="flex justify-between gap-4 py-2.5"><dt class="text-ink/50">Compte</dt><dd>{{ \App\Support\Kyc::COMPTES[$dossier->role][0] ?? $dossier->role }}</dd></div>
                        <div class="flex justify-between gap-4 py-2.5"><dt class="text-ink/50">Entreprise</dt><dd class="truncate">{{ $dossier->entreprise }}</dd></div>
                    </dl>
                @endif
            </section>

        @elseif ($kyc === 'pending')
            {{-- En mode automatique, le verdict tombe en quelques secondes : la page
                 le guette (route kyc.etat) et se recharge dès qu'il est là, avec
                 un toast. Au-delà de trois minutes, l'équipe a pris le relais. --}}
            <section class="rounded-[1.5rem] border border-ink/10 bg-white p-6 text-center"
                     @if ($modeAuto)
                     x-data="{
                         fini: false, essais: 0,
                         init() { this.guetter() },
                         guetter() {
                             if (++this.essais > 72) { this.fini = true; return }
                             setTimeout(() => {
                                 fetch(@js(route('kyc.etat')), { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
                                     .then((r) => r.ok ? r.json() : null)
                                     .then((e) => {
                                         if (!e || !e.statut || e.statut === 'pending') { this.guetter(); return }
                                         const m = e.statut === 'approved'
                                             ? { texte: 'Identité vérifiée : votre compte est prêt.', genre: 'ok' }
                                             : { texte: 'Dossier refusé' + (e.motif ? ' : ' + e.motif : '') + '.', genre: 'erreur' };
                                         try { sessionStorage.setItem('tchin_toast', JSON.stringify(m)) } catch (_) {}
                                         window.location.href = @js(route('profil', ['onglet' => 'kyc']));
                                     })
                                     .catch(() => this.guetter());
                             }, 2500);
                         },
                     }"
                     @else
                     x-data="{ fini: true }"
                     @endif>
                <span class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-amber-50 text-amber-600">
                    <svg x-show="!fini" @unless ($modeAuto) x-cloak @endunless viewBox="0 0 24 24" fill="none" class="h-7 w-7 animate-spin"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2.2" opacity=".25"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>
                    <svg x-show="fini" @if ($modeAuto) x-cloak @endif viewBox="0 0 24 24" {!! $trait !!} class="h-7 w-7"><path d="M7 3h10M7 21h10M8 3v4l4 5-4 5v4M16 3v4l-4 5 4 5v4"/></svg>
                </span>
                <h2 class="mt-4 text-lg">Vérification en cours</h2>
                <p x-show="!fini" @unless ($modeAuto) x-cloak @endunless class="mx-auto mt-1 max-w-xs text-sm leading-relaxed text-ink/55">Nous vérifions votre dossier : cela prend quelques secondes. Restez sur cette page.</p>
                <p x-show="fini" @if ($modeAuto) x-cloak @endif class="mx-auto mt-1 max-w-xs text-sm leading-relaxed text-ink/55">Nous examinons votre dossier. Vous recevrez une notification dès qu’il est traité.</p>
            </section>

        @else
            @if ($kyc === 'rejected')
                <div class="mb-4 flex items-start gap-3 rounded-[1.5rem] border border-red-200 bg-red-50 p-4">
                    <x-badge type="non_verifie" class="h-7 w-7 shrink-0" />
                    <div class="min-w-0 text-[0.7879rem] leading-relaxed">
                        <p class="text-red-700">Votre dossier n’a pas été validé.</p>
                        @if ($dossier?->review_note)<p class="mt-0.5 text-red-600/80">Motif : {{ $dossier->review_note }}.</p>@endif
                        <p class="mt-0.5 text-red-600/80">{{ $surTelephone ? 'Vous pouvez l’envoyer à nouveau ci-dessous.' : 'Recommencez depuis votre téléphone : scannez le code ci-dessous.' }}</p>
                    </div>
                </div>
            @endif

            {{-- Le formulaire : sur téléphone seulement. --}}
            @if ($surTelephone)
            <x-kyc-formulaire :action="route('kyc.envoyer')" :config="$kycConfig" :prec="$prec" />
            @else
                {{-- ===== SUR ORDINATEUR : un code à scanner (28 sept. 2026, demandé : « je veux
                     que ça soit uniquement sur téléphone ») =====
                     La vérification se fait au téléphone seulement : sa caméra photographie la
                     pièce et prend le selfie. Le code ouvre l'onglet KYC sur le téléphone, déjà
                     connecté — un lien à usage unique, 10 minutes, renouvelé tout seul (route
                     kyc.qr). La page suit le téléphone (route kyc.etat) : connecté, puis dossier
                     envoyé ; elle se recharge alors pour montrer la vérification.
                     Rien d'autre sur la page : le code et une phrase (demandé le même jour, « tu
                     as trop écrit »). --}}
                {{-- Le code, dessiné à la main à partir de sa grille (redessiné le 28 sept. 2026 :
                     « trop basique ») : points ronds et yeux arrondis à l'encre, sur une tuile
                     blanche ; au centre, le logo (les pièces de cuivre) dans un disque noir ; les
                     quatre coins orange du scanner ; une ligne orange qui balaie ; le tout sur une
                     carte noire. Tout en rem et en % (le code suit sa taille). Le logo couvre 19 %
                     du code (les points dessous ne sont pas dessinés) : le niveau de correction H
                     en rattrape 30 %. Relu par jsQR à la mise en place. --}}
                <style>
                    .kq-cadre { position: relative; width: 15rem; aspect-ratio: 1; margin: 1.6rem auto 0; }
                    .kq-coin { position: absolute; width: 2.5rem; height: 2.5rem; border: 0 solid #E17A21; }
                    .kq-coin.kq-hg { left: 0; top: 0; border-left-width: .3rem; border-top-width: .3rem; border-top-left-radius: 1.45rem; }
                    .kq-coin.kq-hd { right: 0; top: 0; border-right-width: .3rem; border-top-width: .3rem; border-top-right-radius: 1.45rem; }
                    .kq-coin.kq-bg { left: 0; bottom: 0; border-left-width: .3rem; border-bottom-width: .3rem; border-bottom-left-radius: 1.45rem; }
                    .kq-coin.kq-bd { right: 0; bottom: 0; border-right-width: .3rem; border-bottom-width: .3rem; border-bottom-right-radius: 1.45rem; }
                    .kq-tuile { position: absolute; inset: .85rem; overflow: hidden; border-radius: 1.15rem; background: #fff; }
                    .kq-code { position: absolute; inset: .8rem; }
                    .kq-code svg { display: block; width: 100%; height: 100%; }
                    /* Le logo du milieu : un vrai rond orange (kit Tchin v1.0), la pile blanche au centre, cerclé de blanc (17 oct. 2026). */
                    .kq-logo { position: absolute; z-index: 2; left: 50%; top: 50%; display: grid; width: 21%; aspect-ratio: 1; place-items: center; border-radius: 50%; background: #E67A1E; box-shadow: 0 0 0 .3rem #fff; transform: translate(-50%, -50%); }
                    .kq-logo img { width: 58%; height: 58%; object-fit: contain; }
                    .kq-ligne { position: absolute; z-index: 1; left: .6rem; right: .6rem; top: 8%; height: .16rem; border-radius: 9999px; background: #E17A21; animation: kqBalaye 2.8s ease-in-out infinite; }
                    @keyframes kqBalaye { 0%, 100% { top: 7% } 50% { top: 91% } }
                    @media (prefers-reduced-motion: reduce) { .kq-ligne { display: none } }
                </style>
                <section class="rounded-[1.5rem] bg-ink px-6 pb-7 pt-7 text-center text-brand-50" x-data="kycCode(@js($codeCfg))">
                    <h2 class="text-lg leading-snug">Continuez sur votre téléphone : scannez ce code.</h2>

                    <div class="kq-cadre">
                        <span class="kq-coin kq-hg"></span><span class="kq-coin kq-hd"></span><span class="kq-coin kq-bg"></span><span class="kq-coin kq-bd"></span>
                        <div class="kq-tuile">
                            <div class="kq-code">
                                <div x-ref="qr" class="h-full w-full transition-opacity duration-300"
                                     x-bind:class="{ 'opacity-10': !lien || utilise || perime || erreur }"></div>
                                <span x-show="lien && !utilise && !perime && !erreur" x-cloak class="kq-logo">
                                    <img src="{{ asset('images/marque/tchin_symbole_blanc.svg') }}" alt="">
                                </span>
                            </div>
                            <span x-show="lien && !utilise && !perime && !erreur" x-cloak class="kq-ligne" aria-hidden="true"></span>
                            <span x-show="!lien && !erreur" class="absolute inset-0 grid place-items-center">
                                <span class="h-6 w-6 animate-spin rounded-full border-2 border-ink/15 border-t-brand-500"></span>
                            </span>
                            <button type="button" x-show="utilise || perime || erreur" x-cloak x-on:click="renouveler()" class="absolute inset-0 grid place-items-center">
                                <span class="rounded-full bg-ink px-4 py-2.5 text-xs text-brand-50 transition-colors hover:bg-brand-500" x-text="erreur ? 'Réessayer' : 'Afficher un nouveau code'"></span>
                            </button>
                        </div>
                    </div>
                </section>

                <script src="{{ asset('js/qrcode.min.js') }}"></script>
                <script>
                    /* Le code de l'ordinateur : voir le commentaire au-dessus du panneau.
                       Rien de ce script ne doit contenir de balise de composant Blade. */
                    window.kycCode = function (cfg) {
                        return {
                            lien: '', depuis: 0, utilise: false, perime: false, erreur: false,
                            tRenouveler: null, tGuet: null, statut: cfg.statut,
                            init() {
                                // L'onglet KYC peut être caché au départ : le code se prépare quand on l'ouvre.
                                const suivre = () => { if (this.onglet === 'kyc') { this.demarrer() } else { this.arreter() } };
                                this.$watch('onglet', suivre);
                                suivre();
                                document.addEventListener('visibilitychange', () => { if (!document.hidden && this.onglet === 'kyc') { this.demarrer() } });
                            },
                            demarrer() {
                                // Un téléphone réglé en « version pour ordinateur » (écran tactile et
                                // petit) : il a droit au formulaire.
                                if (window.matchMedia('(pointer: coarse)').matches && Math.min(screen.width, screen.height) < 700) {
                                    const u = new URL(window.location.href);
                                    u.searchParams.set('telephone', '1'); u.searchParams.set('onglet', 'kyc');
                                    window.location.replace(u.href);
                                    return;
                                }
                                // Pas encore de code, ou un code de plus de 9 minutes (onglet resté caché) : un neuf.
                                if (!this.lien || (!this.utilise && Date.now() - this.depuis > 540000)) { this.renouveler() }
                                this.guetter();
                            },
                            arreter() { clearTimeout(this.tGuet); this.tGuet = null },
                            renouveler() {
                                this.erreur = false;
                                fetch(cfg.qr, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
                                    .then((r) => r.ok ? r.json() : Promise.reject(r.status))
                                    .then((j) => {
                                        if (!j || !j.lien) { throw new Error('lien') }
                                        this.lien = j.lien; this.depuis = Date.now(); this.utilise = false; this.perime = false;
                                        this.dessiner();
                                        clearTimeout(this.tRenouveler);
                                        // Une minute avant la fin : un code neuf si la page est regardée,
                                        // sinon « expiré » (et un neuf au retour).
                                        this.tRenouveler = setTimeout(() => {
                                            if (this.utilise) { return }
                                            if (document.hidden || this.onglet !== 'kyc') { this.perime = true } else { this.renouveler() }
                                        }, (j.duree - 60) * 1000);
                                        this.guetter();
                                    })
                                    .catch((e) => { if (e === 409) { window.location.reload(); return } this.erreur = true });
                            },
                            /* Le code, dessiné en SVG à partir de sa grille (QRCode.js ne sert qu'à la
                               calculer) : un point rond par module, les trois yeux arrondis, et la place
                               du logo laissée vide au centre (un nombre de modules de même parité que le
                               code, pour qu'elle soit bien au milieu). */
                            dessiner() {
                                const el = this.$refs.qr;
                                if (typeof QRCode === 'undefined') { this.erreur = true; return }
                                const q = new QRCode(document.createElement('div'), { text: this.lien, width: 64, height: 64, correctLevel: QRCode.CorrectLevel.H });
                                const m = q._oQRCode, n = m.getModuleCount();
                                let L = Math.round(n * 0.22); if ((n - L) % 2) { L += 1 }
                                const a = (n - L) / 2;
                                const oeil = (r, c) => (r < 7 && c < 7) || (r < 7 && c >= n - 7) || (r >= n - 7 && c < 7);
                                let points = '';
                                for (let r = 0; r < n; r++) {
                                    for (let c = 0; c < n; c++) {
                                        if (!m.isDark(r, c) || oeil(r, c) || Math.hypot(r + 0.5 - n / 2, c + 0.5 - n / 2) < L / 2 + 0.6) { continue }   // la place du logo : un rond
                                        points += 'M' + (c + 0.07) + ' ' + (r + 0.5) + 'a.43 .43 0 1 0 .86 0a.43 .43 0 1 0 -.86 0';
                                    }
                                }
                                let yeux = '';
                                [[0, 0], [0, n - 7], [n - 7, 0]].forEach(([r, c]) => {
                                    yeux += '<rect x="' + (c + 0.5) + '" y="' + (r + 0.5) + '" width="6" height="6" rx="2" fill="none" stroke="#161616" stroke-width="1"/>'
                                        + '<rect x="' + (c + 2) + '" y="' + (r + 2) + '" width="3" height="3" rx="1" fill="#161616"/>';
                                });
                                el.innerHTML = '<svg viewBox="0 0 ' + n + ' ' + n + '" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Code à scanner avec le téléphone">'
                                    + '<path fill="#161616" d="' + points + '"/>' + yeux + '</svg>';
                            },
                            /* Le téléphone a-t-il ouvert le code ? A-t-il envoyé le dossier ? */
                            guetter() {
                                clearTimeout(this.tGuet);
                                this.tGuet = setTimeout(() => {
                                    if (document.hidden || this.onglet !== 'kyc') { this.tGuet = null; return }
                                    fetch(cfg.etat, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
                                        .then((r) => r.ok ? r.json() : null)
                                        .then((e) => {
                                            if (e && e.statut && e.statut !== this.statut) { window.location.reload(); return }
                                            if (e && e.telephone && !this.utilise) { this.utilise = true; clearTimeout(this.tRenouveler) }
                                        })
                                        .catch(() => {})
                                        .finally(() => { if (this.tGuet !== null) { this.guetter() } });
                                }, 2500);
                            },
                        };
                    };
                </script>
            @endif
        @endif
    </div>

    {{-- ===== LA FEUILLE DES PHOTOS : celles de l'administration, quatre par
         ligne, puis la galerie à la dernière place. ===== --}}
    <div x-show="feuille" x-cloak class="fixed inset-0 z-[100]">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="feuille = false"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="feuille = false">
            <div class="mx-auto w-full max-w-sm rounded-4xl border border-ink/10 bg-brand-50 p-6 shadow-warm" x-on:click.stop>
                <div class="flex items-center gap-3.5">
                    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-white text-ink ring-1 ring-ink/10">
                        <svg viewBox="0 0 24 24" {!! $trait !!} class="h-6 w-6"><path d="M4 8.5A1.5 1.5 0 0 1 5.5 7h2l1.4-2h6.2l1.4 2h2A1.5 1.5 0 0 1 20 8.5v9a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 17.5v-9Z"/><circle cx="12" cy="12.5" r="3.2"/></svg>
                    </span>
                    <h2 class="min-w-0 text-lg leading-snug">Photo de profil</h2>
                </div>

                <div class="mt-5 grid grid-cols-4 gap-3">
                    @foreach ($defauts as $n => $url)
                        <form method="POST" action="{{ route('profil.avatar') }}">
                            @csrf
                            <input type="hidden" name="n" value="{{ $n }}">
                            <button type="submit" aria-label="Photo {{ $n }}"
                                    @class([
                                        'block aspect-square w-full overflow-hidden rounded-full ring-2 ring-offset-2 ring-offset-brand-50 transition',
                                        'ring-ink' => $choisi === $n,
                                        'ring-transparent hover:ring-ink/25' => $choisi !== $n,
                                    ])>
                                <img src="{{ $url }}" alt="" class="h-full w-full object-cover">
                            </button>
                        </form>
                    @endforeach

                    {{-- La galerie : à la place qui suit les photos proposées. --}}
                    <label class="grid aspect-square w-full cursor-pointer place-items-center rounded-full border border-dashed border-ink/25 bg-white text-ink/60 transition-colors hover:border-ink/50 hover:text-ink">
                        <span class="flex flex-col items-center gap-0.5">
                            <svg viewBox="0 0 24 24" {!! $trait !!} class="h-5 w-5"><rect x="3.5" y="4.5" width="17" height="15" rx="2.5"/><circle cx="9" cy="10" r="1.6"/><path d="m20.5 16-5-5-8 8.5"/></svg>
                            <span class="text-[0.6061rem] leading-none">Galerie</span>
                        </span>
                        <input type="file" name="photo" form="profil-galerie" accept="image/*" class="sr-only" x-on:change="galerie($event)">
                    </label>
                </div>

                <button type="button" x-on:click="feuille = false" class="mt-6 w-full rounded-full bg-ink py-3.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">Fermer</button>
            </div>
        </div>
    </div>

    {{-- Le formulaire de la galerie : son champ vit dans la feuille (attribut form). --}}
    <form id="profil-galerie" method="POST" action="{{ route('profil.photo') }}" enctype="multipart/form-data" class="hidden">
        @csrf
    </form>

</div>
</x-layouts.app>
