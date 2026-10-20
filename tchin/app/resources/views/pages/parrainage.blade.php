@php
    /*
     * Parrainage (refait le 17 oct. 2026) : sans l'ancienne illustration, avec le kit Tchin (motif,
     * pile de pièces). Les gains en noir, le code et le lien à partager, le palier (Bronze, Argent,
     * Or), comment ça marche, les filleuls reliés par la chaîne, le parrain. Les règles : marge
     * seulement (App\Services\Referral).
     */
    $fmt = fn ($n) => number_format((int) $n, 0, ',', "\u{202F}");
    // Les montants dans la devise choisie (20 oct. 2026).
    $argent = fn ($n) => \App\Support\Devises::argent($n);
    $dev = \App\Support\Devises::pour(auth()->user());
    $grand = fn ($n) => $dev['cfa'] ? [$fmt($n), 'FCFA'] : [number_format($n * $dev['taux'], 2, ',', "\u{202F}"), $dev['symbole']];
    $locked = (bool) ($u->referral_code_locked ?? false);
    $code = $u->referral_code;
    $momo = (int) ($u->referral_balance_momo ?? 0);
    $pct = fn ($p) => (int) round($p * 100).' %';
    $paliers = \App\Services\Referral::PALIERS;
    $message = 'Rejoins-moi sur Tchin pour encaisser et envoyer de l’argent facilement. Inscris-toi avec mon lien : '.$lien;
    $chaine = rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="6" height="11" viewBox="0 0 6 11"><rect x=".75" y=".75" width="4.5" height="6" rx="2.25" fill="none" stroke="#161616" stroke-opacity=".3" stroke-width="1.1"/><path d="M3 6.2V11" stroke="#161616" stroke-opacity=".3" stroke-width="1.1"/></svg>');
    $icCadeau = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-full w-full"><path d="M4 11h16v9H4zM3 7h18v4H3zM12 7v13M12 7c-1.5-3-5-3-5-1s3 1 5 1c2 0 5 1 5-1s-3.5-2-5 1"/></svg>';
@endphp

<x-layouts.app title="Parrainage">
{{-- Sur ordinateur large (17 oct. 2026, demandé) : les feuilles (règles, code, code du parrain,
     gains) s'ouvrent dans l'écran de droite, sur la couche transparente :
     tchinEcran.dessus('/parrainage?feuille=…') ; cette page n'y montre alors que la feuille. --}}
<script>try { if (document.documentElement.classList.contains('ecran') && new URLSearchParams(window.location.search).get('feuille')) { document.documentElement.classList.add('feuille-seule') } } catch (_) {}</script>
<style>
    html.feuille-seule, html.feuille-seule body, html.feuille-seule body > .motif { background: transparent !important; }
    html.feuille-seule [data-parr] > :not([data-feuille]) { display: none !important; }
    html.feuille-seule main[data-principal] { padding: 0 !important; }
</style>
<div data-parr class="mx-auto w-full max-w-md pb-4 lg:max-w-3xl"
     x-data="gains({ mod: {{ $errors->has('referral_code') ? 'true' : 'false' }}, par: {{ $errors->has('parrain_code') ? 'true' : 'false' }}, open: {{ $errors->has('gains') ? 'true' : 'false' }}, balance: {{ $momo }}, countries: @js($gainCountries), ok: @js(session('ok')) })"
     x-on:open-parrain.window="ouvrir('par')" x-on:keydown.escape.window="fermer()">

    {{-- Titre --}}
    <div class="flex items-center gap-3">
        <h1 class="min-w-0 flex-1 truncate text-[1.0909rem] lg:text-xl">Parrainage</h1>
        <button type="button" x-on:click="ouvrir('regles')" aria-label="Les règles" class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-white text-ink/70 ring-1 ring-ink/10 transition-colors hover:bg-ink hover:text-brand-50">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" class="h-4 w-4"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>
        </button>
    </div>

    {{-- Le parrain --}}
    <div class="mt-3 flex items-center gap-3 rounded-full bg-white py-1.5 pl-1.5 pr-2 ring-1 ring-ink/10">
        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-brand-500 p-2 text-ink">{!! $icCadeau !!}</span>
        @if ($parrain)
            <span class="min-w-0 flex-1">
                <span class="block truncate text-[0.7879rem]">Parrainé par {{ $parrain->business_name ?: $parrain->referral_code }}</span>
                <span class="block truncate text-[0.6667rem] text-ink/50">{{ $bienvenue ? 'Vos cartes Cashback de bienvenue sont actives' : 'Code '.$parrain->referral_code }}</span>
            </span>
        @else
            <span class="min-w-0 flex-1 truncate text-[0.7879rem]">Quelqu’un vous a invité ?</span>
            <button type="button" x-on:click="ouvrir('par')" class="shrink-0 rounded-full bg-ink px-3.5 py-1.5 text-[0.7273rem] text-brand-50 transition-colors hover:bg-coal">Saisir son code</button>
        @endif
    </div>


    <div class="mt-3 lg:grid lg:grid-cols-2 lg:items-start lg:gap-4">
    <div class="min-w-0">

    {{-- Les gains : carte Nuit au motif du kit --}}
    <div class="relative overflow-hidden rounded-4xl bg-ink p-[1.2121rem] text-brand-50 shadow-card">
        <span class="pointer-events-none absolute inset-0" style="background: url('{{ asset('images/marque/tchin_motif_trait_blanc.svg') }}') 0 0 / 38% auto repeat; opacity: .06"></span>
        <img src="{{ asset('images/marque/tchin_pile_orange.svg') }}" alt="" class="pointer-events-none absolute" style="right: -6%; bottom: -14%; width: 38%; opacity: .9">
        <div class="relative">
            <div class="flex items-center gap-2">
                <p class="text-[0.7273rem] text-brand-50/60">Vos gains</p>
                <span class="rounded-full bg-brand-500 px-2 py-0.5 text-[0.6061rem] text-ink">{{ $palier['nom'] }} · {{ $pct($palier['part']) }}</span>
            </div>
            <p class="mt-2 leading-none"><span class="text-[2.25rem] tracking-tight">{{ $grand($momo)[0] }}</span> <span class="text-[0.8485rem] text-brand-300">{{ $grand($momo)[1] }}</span></p>
            <p class="mt-2 text-[0.6667rem] text-brand-50/55">+{{ $argent($ceMois) }} ce mois-ci · {{ $argent($gagne) }} depuis le début</p>
            <button type="button" x-on:click="ouvrir('gains')" @disabled($momo <= 0)
                    @class(['mt-4 inline-flex items-center gap-1.5 rounded-full px-4 py-2 text-[0.7273rem] transition-colors',
                            'bg-brand-50 text-ink hover:bg-brand-300' => $momo > 0, 'cursor-not-allowed bg-brand-50/15 text-brand-50/40' => $momo <= 0])>
                Mettre sur mon solde
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5"><path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
        </div>
    </div>

    {{-- Le code et le lien à partager --}}
    <div class="mt-3 rounded-4xl bg-white p-[1.2121rem] ring-1 ring-ink/10" x-data="{ copie: null }">
        <div class="flex items-center gap-3">
            <div class="min-w-0 flex-1">
                <p class="text-[0.6667rem] text-ink/50">Votre code</p>
                <p class="mt-0.5 truncate text-[1.4545rem] leading-tight tracking-[0.18em]">{{ $code }}</p>
            </div>
            @unless ($locked)
                <button type="button" x-on:click="ouvrir('mod')" aria-label="Modifier le code" class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-ink/5 text-ink/70 transition-colors hover:bg-ink hover:text-brand-50">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4"><path d="M4 20h4L19 9l-4-4L4 16zM13.5 6.5l4 4"/></svg>
                </button>
            @endunless
        </div>
        <div class="mt-3 flex items-center gap-2 rounded-full bg-ink/5 py-1.5 pl-3.5 pr-1.5">
            <span class="min-w-0 flex-1 truncate text-[0.7273rem] text-ink/60">{{ \Illuminate\Support\Str::after($lien, '://') }}</span>
            <button type="button" x-on:click="navigator.clipboard && navigator.clipboard.writeText(@js($lien)); copie = 'lien'; setTimeout(() => copie = null, 1500)"
                    class="shrink-0 rounded-full bg-white px-3 py-1 text-[0.6667rem] ring-1 ring-ink/10 transition-colors hover:bg-ink hover:text-brand-50"
                    x-text="copie === 'lien' ? 'Copié' : 'Copier'"></button>
        </div>
        <div class="mt-3 grid grid-cols-3 gap-2">
            <a href="https://wa.me/?text={{ rawurlencode($message) }}" target="_blank" rel="noopener" class="flex items-center justify-center gap-1.5 rounded-full bg-ink py-2 text-[0.7273rem] text-brand-50 transition-colors hover:bg-coal">
                <svg viewBox="0 0 24 24" fill="currentColor" class="h-3.5 w-3.5"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm5.3 14.1c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .2-3.3-.7-2.8-1.1-4.6-4-4.7-4.2-.1-.2-1.1-1.5-1.1-2.9 0-1.4.7-2 1-2.3.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.8 2c.1.2.1.4 0 .5l-.3.5-.4.4c-.1.2-.3.3-.1.6.2.3.8 1.3 1.7 2.1 1.2 1 2.1 1.3 2.4 1.5.3.1.5.1.6-.1l.9-1c.2-.3.4-.2.6-.1l1.9.9c.3.1.5.2.5.3.1.2.1.7-.1 1.3Z"/></svg>
                WhatsApp
            </a>
            <button type="button" x-on:click="navigator.share ? navigator.share({ title: 'Tchin', text: @js($message), url: @js($lien) }).catch(() => {}) : (navigator.clipboard && navigator.clipboard.writeText(@js($message)), copie = 'msg', setTimeout(() => copie = null, 1500))"
                    class="flex items-center justify-center gap-1.5 rounded-full bg-ink/5 py-2 text-[0.7273rem] transition-colors hover:bg-ink hover:text-brand-50">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5"><circle cx="18" cy="5" r="2.5"/><circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="19" r="2.5"/><path d="M8.2 10.8l7.6-4.4M8.2 13.2l7.6 4.4"/></svg>
                <span x-text="copie === 'msg' ? 'Copié' : 'Partager'"></span>
            </button>
            <button type="button" x-on:click="navigator.clipboard && navigator.clipboard.writeText(@js($code)); copie = 'code'; setTimeout(() => copie = null, 1500)"
                    class="flex items-center justify-center gap-1.5 rounded-full bg-ink/5 py-2 text-[0.7273rem] transition-colors hover:bg-ink hover:text-brand-50">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-3.5 w-3.5"><rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V5a2 2 0 0 1 2-2h10" stroke-linecap="round"/></svg>
                <span x-text="copie === 'code' ? 'Copié' : 'Le code'"></span>
            </button>
        </div>
    </div>

    {{-- Le palier --}}
    <div class="mt-3 rounded-4xl bg-white p-[1.2121rem] ring-1 ring-ink/10">
        <div class="flex items-center justify-between gap-3">
            <p class="text-[0.7273rem] text-ink/55">Votre palier</p>
            <p class="truncate text-[0.6667rem] text-ink/45">{{ $palier['actifs'] }} filleul{{ $palier['actifs'] > 1 ? 's' : '' }} actif{{ $palier['actifs'] > 1 ? 's' : '' }}</p>
        </div>
        <div class="mt-3 grid grid-cols-3 gap-1.5">
            @foreach ($paliers as $k => [$seuil, $nom, $part])
                @php
                    $fin = $paliers[$k + 1][0] ?? null;
                    $rempli = $k < $palier['rang'] ? 100 : ($k > $palier['rang'] ? 0 : ($fin ? min(100, max(6, ($palier['actifs'] - $seuil) / ($fin - $seuil) * 100)) : 100));
                @endphp
                <div class="min-w-0">
                    <div class="h-1.5 overflow-hidden rounded-full bg-ink/10"><div class="h-full rounded-full bg-brand-500" style="width: {{ $rempli }}%"></div></div>
                    <p @class(['mt-1.5 truncate text-[0.7273rem]', 'text-ink' => $k <= $palier['rang'], 'text-ink/40' => $k > $palier['rang']])>{{ $nom }} <span class="text-ink/45">{{ $pct($part) }}</span></p>
                    <p class="truncate text-[0.6061rem] text-ink/40">{{ $seuil === 0 ? 'Dès le 1er' : 'Dès '.$seuil.' actifs' }}</p>
                </div>
            @endforeach
        </div>
        <p class="mt-3 text-[0.7273rem] text-ink/60">
            @if ($palier['suivant'])
                Encore {{ $palier['suivant']['manque'] }} filleul{{ $palier['suivant']['manque'] > 1 ? 's' : '' }} actif{{ $palier['suivant']['manque'] > 1 ? 's' : '' }} pour passer {{ $palier['suivant']['nom'] }} ({{ $pct($palier['suivant']['part']) }}).
            @else
                Palier le plus haut : vous touchez {{ $pct($palier['part']) }}.
            @endif
        </p>
    </div>

    </div>
    <div class="min-w-0">

    {{-- Comment ça marche --}}
    <div class="mt-3 rounded-4xl bg-white p-[1.2121rem] ring-1 ring-ink/10 lg:mt-0">
        <p class="text-[0.7273rem] text-ink/55">Comment ça marche</p>
        <div class="mt-3 space-y-2.5">
            @foreach ([
                ['Partagez votre lien', 'Ou donnez votre code à l’inscription.'],
                ['Votre filleul utilise Tchin', 'Il reçoit des cartes Cashback pendant 90 jours.'],
                ['Vous gagnez à vie', 'Sur chacune de ses opérations.'],
            ] as $i => [$t, $d])
                <div class="flex items-center gap-3">
                    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full {{ $i === 2 ? 'bg-brand-500 text-ink' : 'bg-ink text-brand-50' }} text-[0.7273rem]">{{ $i + 1 }}</span>
                    <div class="min-w-0">
                        <p class="truncate text-sm">{{ $t }}</p>
                        <p class="truncate text-[0.6667rem] text-ink/50">{{ $d }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Les filleuls --}}
    <div class="mt-5 flex items-center justify-between gap-3 px-1">
        <h2 class="text-[1.0909rem] leading-none">Vos filleuls</h2>
        <span class="rounded-full bg-ink/5 px-2.5 py-1 text-[0.6667rem] text-ink/60">{{ $nbFilleuls }}</span>
    </div>
    <div class="mt-2">
        @forelse ($filleuls as $f)
            @unless ($loop->first)
                <div class="relative h-px">
                    <span class="pointer-events-none absolute -top-[0.6061rem] -bottom-[0.6061rem] left-[1.375rem] w-[0.3636rem] -translate-x-1/2"
                          style="background-image: url('data:image/svg+xml,{{ $chaine }}'); background-repeat: repeat-y; background-size: 100% auto; background-position: center"></span>
                    <span class="pointer-events-none absolute inset-y-0 left-[3.5rem] right-0 bg-ink/10"></span>
                </div>
            @endunless
            <div class="flex items-center gap-3 py-[0.6061rem]">
                <span class="relative h-11 w-11 shrink-0">
                    @if ($f['photo'])
                        <img src="{{ $f['photo'] }}" alt="" class="h-11 w-11 rounded-full bg-white object-cover ring-1 ring-ink/10">
                    @else
                        <span class="grid h-11 w-11 place-items-center rounded-full bg-ink text-sm text-brand-50">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($f['nom'], 0, 1)) }}</span>
                    @endif
                    <span @class(['absolute bottom-0 right-0 h-3 w-3 rounded-full ring-2 ring-brand-50', 'bg-green-500' => $f['actif'], 'bg-ink/25' => ! $f['actif']])></span>
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-sm">{{ $f['nom'] }}</span>
                    <span class="mt-0.5 block truncate text-[0.7273rem] text-ink/50">Depuis le {{ $f['depuis'] }} · {{ $f['actif'] ? 'actif' : 'inactif' }}</span>
                </span>
                <span class="shrink-0 text-right">
                    <span class="block whitespace-nowrap text-sm {{ $f['gains'] > 0 ? 'text-green-700' : 'text-ink/40' }}">+{{ $argent($f['gains']) }}</span>
                    <span class="mt-0.5 block text-[0.6667rem] text-ink/45">rapportés</span>
                </span>
            </div>
        @empty
            <div class="flex items-center gap-3 py-3">
                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full border border-dashed border-ink/25 text-ink/40">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" class="h-4 w-4"><path d="M12 5v14M5 12h14"/></svg>
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-sm">Pas encore de filleul</span>
                    <span class="mt-0.5 block truncate text-[0.7273rem] text-ink/50">Partagez votre lien pour commencer à gagner.</span>
                </span>
            </div>
        @endforelse
    </div>

    </div>
    </div>

    {{-- ===== Les règles ===== --}}
    <div x-show="regles" x-cloak data-feuille class="fixed inset-0 z-[100]">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="fermer()"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="fermer()">
            <div x-on:click.stop class="mx-auto max-h-[88vh] w-full max-w-sm overflow-y-auto rounded-4xl border border-ink/10 bg-brand-50 p-5 shadow-warm">
                <div class="flex items-center gap-3">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-ink p-2.5 text-brand-50">{!! $icCadeau !!}</span>
                    <div class="min-w-0">
                        <p class="truncate text-base leading-tight">Les règles</p>
                        <p class="mt-0.5 truncate text-[0.7273rem] text-ink/50">Simples, et payées sur nos frais</p>
                    </div>
                </div>
                <div class="mt-4 space-y-2 rounded-3xl bg-white px-4 py-3.5 text-[0.7879rem] leading-relaxed text-ink/75">
                    <p><span class="text-ink">Vous :</span> une part de la marge de Tchin sur chaque opération de vos filleuls, à vie. {{ $pct($paliers[0][2]) }} au départ, {{ $pct($paliers[1][2]) }} dès {{ $paliers[1][0] }} filleuls actifs, {{ $pct($paliers[2][2]) }} dès {{ $paliers[2][0] }}.</p>
                    <p><span class="text-ink">Votre filleul :</span> {{ $pct(\App\Services\Referral::PART_FILLEUL) }} de cette marge pendant {{ \App\Services\Referral::JOURS_FILLEUL }} jours, en cartes Cashback à gratter.</p>
                    <p><span class="text-ink">Actif :</span> au moins une opération réussie ces 30 derniers jours.</p>
                    <p><span class="text-ink">Vos gains :</span> sur votre solde Tchin du pays de votre choix, sans frais, dès 500 F.</p>
                </div>
                <p class="mt-2 px-1 text-[0.6667rem] leading-relaxed text-ink/50">Comptes multiples, auto-parrainage et opérations sans objet réel sont exclus ; leurs gains sont annulés.</p>
                <button type="button" x-on:click="fermer()" class="mt-4 w-full rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-coal">Fermer</button>
            </div>
        </div>
    </div>

    {{-- ===== Modifier son code ===== --}}
    <div x-show="mod" x-cloak data-feuille class="fixed inset-0 z-[100]">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="fermer()"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="fermer()">
            <div x-on:click.stop class="mx-auto max-h-[88vh] w-full max-w-sm overflow-y-auto rounded-4xl border border-ink/10 bg-brand-50 p-5 shadow-warm">
                <p class="text-base">Modifier votre code</p>
                <p class="mt-0.5 text-[0.7273rem] text-ink/50">Une seule fois, ensuite il est définitif.</p>
                <form method="POST" action="{{ route('parrainage.code') }}" class="mt-4">
                    @csrf
                    <input name="referral_code" value="{{ old('referral_code', $code) }}" maxlength="16" required
                           class="w-full rounded-full border border-ink/15 bg-white px-4 py-2.5 text-center text-lg uppercase tracking-[0.2em] outline-none focus:border-brand-500">
                    @error('referral_code')<p class="mt-2 px-1 text-[0.7273rem] text-red-600">{{ $message }}</p>@enderror
                    <div class="mt-4 grid grid-cols-2 gap-2">
                        <button type="button" x-on:click="fermer()" class="rounded-full bg-ink/5 py-2.5 text-[0.7879rem] transition-colors hover:bg-ink/10">Annuler</button>
                        <button class="rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-coal">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- ===== Le code du parrain ===== --}}
    <div x-show="par" x-cloak data-feuille class="fixed inset-0 z-[100]">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="fermer()"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="fermer()">
            <div x-on:click.stop class="mx-auto max-h-[88vh] w-full max-w-sm overflow-y-auto rounded-4xl border border-ink/10 bg-brand-50 p-5 shadow-warm">
                <p class="text-base">Le code de votre parrain</p>
                <p class="mt-0.5 text-[0.7273rem] text-ink/50">Une seule fois. Vous recevrez des cartes Cashback pendant 90 jours.</p>
                <form method="POST" action="{{ route('parrainage.parrain') }}" class="mt-4">
                    @csrf
                    <input name="parrain_code" value="{{ old('parrain_code') }}" maxlength="16" required placeholder="CODE"
                           class="w-full rounded-full border border-ink/15 bg-white px-4 py-2.5 text-center text-lg uppercase tracking-[0.2em] outline-none focus:border-brand-500">
                    @error('parrain_code')<p class="mt-2 px-1 text-[0.7273rem] text-red-600">{{ $message }}</p>@enderror
                    <div class="mt-4 grid grid-cols-2 gap-2">
                        <button type="button" x-on:click="fermer()" class="rounded-full bg-ink/5 py-2.5 text-[0.7879rem] transition-colors hover:bg-ink/10">Annuler</button>
                        <button class="rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-coal">Valider</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- ===== Les gains vont sur un solde Tchin, sans frais, dès 500 F (17 oct. 2026, comme le cashback) ===== --}}
    <div x-show="gOpen" x-cloak data-feuille class="fixed inset-0 z-[100]">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="fermer()"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="fermer()">
            <div x-on:click.stop class="mx-auto max-h-[90vh] w-full max-w-sm overflow-y-auto rounded-4xl border border-ink/10 bg-brand-50 p-5 shadow-warm">
                <div class="flex items-center gap-3">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-ink text-brand-50">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5"><path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-base leading-tight">Mettre sur mon solde</p>
                        <p class="mt-0.5 truncate text-[0.7273rem] text-ink/50"><span x-text="window.tchinArgent(gBalance)"></span> de gains · sans frais</p>
                    </div>
                </div>

                @error('gains')<p class="mt-3 rounded-2xl bg-red-50 px-4 py-2.5 text-[0.7273rem] text-red-600">{{ $message }}</p>@enderror

                <form method="POST" action="{{ route('parrainage.transfer') }}" class="mt-4 space-y-2">
                    @csrf
                    <input type="hidden" name="country" x-bind:value="gCountry">
                    <input type="hidden" name="amount" x-bind:value="gAmount">
                    <p class="px-1 text-[0.6667rem] text-ink/50">Sur quel solde ?</p>
                    <div class="grid grid-cols-3 gap-2">
                        <template x-for="c in gCountries" :key="'g' + c.code">
                            <button type="button" x-on:click="gCountry = c.code" class="flex items-center justify-center gap-1.5 rounded-full px-2 py-2.5 ring-1 transition"
                                    x-bind:class="{ 'bg-ink text-brand-50 ring-ink': gCountry === c.code, 'bg-white ring-ink/10 hover:ring-ink/30': gCountry !== c.code }">
                                <img x-bind:src="c.flag" class="h-4 w-4 shrink-0 object-contain" alt="">
                                <span class="truncate text-[0.7879rem]" x-text="c.name"></span>
                            </button>
                        </template>
                    </div>
                    <div class="rounded-3xl bg-white px-4 py-3 ring-1 ring-ink/10">
                        <div class="flex items-center justify-between">
                            <span class="text-[0.6667rem] text-ink/55">Montant</span>
                            <button type="button" x-on:click="gAmount = gBalance" class="text-[0.6667rem] text-brand-500">Tout</button>
                        </div>
                        <div class="mt-1 flex items-baseline gap-2">
                            <input type="number" inputmode="numeric" x-model.number="gAmount" min="500" placeholder="0" class="w-full bg-transparent text-2xl tracking-tight outline-none">
                            <span class="shrink-0 text-sm text-ink/45">F</span>
                        </div>
                    </div>
                    <p class="px-1 text-[0.6667rem]" x-bind:class="{ 'text-red-600': gErreur(), 'text-ink/45': !gErreur() }" x-text="gErreur() || 'À partir de 500 F.'"></p>
                    <button type="submit" x-bind:disabled="!gValid()" x-bind:class="{ 'bg-ink text-brand-50 hover:bg-coal': gValid(), 'cursor-not-allowed bg-ink/20 text-ink/40': !gValid() }"
                            class="w-full rounded-full py-2.5 text-[0.7879rem] transition-colors">Mettre sur mon solde</button>
                    <button type="button" x-on:click="fermer()" class="w-full rounded-full bg-ink/5 py-2.5 text-[0.7879rem] transition-colors hover:bg-ink/10">Fermer</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    function gains(opts) {
        const seul = document.documentElement.classList.contains('feuille-seule');
        return {
            mod: opts.mod, par: opts.par, regles: false, gOpen: opts.open, seul: seul,
            gCountry: (opts.countries[0] || {}).code || '', gAmount: '',
            gBalance: opts.balance || 0,
            gCountries: opts.countries || [],
            init() {
                // Une réussite (code changé, parrain saisi, gains placés) : dans l'écran de droite,
                // la grande page se recharge et montre le message ; sinon le message est déjà là.
                if (seul && opts.ok) {
                    try { window.top.sessionStorage.setItem('tchin_toast_parr', opts.ok); window.top.location.reload() } catch (_) {}
                    return;
                }
                if (seul) {
                    const f = new URLSearchParams(window.location.search).get('feuille');
                    if (['regles', 'mod', 'par'].includes(f)) { this[f] = true }
                    if (f === 'gains') { this.gOpen = true }
                    return;
                }
                try {
                    const t = sessionStorage.getItem('tchin_toast_parr');
                    if (t) { sessionStorage.removeItem('tchin_toast_parr'); this.$nextTick(() => window.toast && window.toast(t, 'ok')) }
                } catch (_) {}
            },
            /* Ouvrir une feuille : dans l'écran de droite s'il est là, sinon au-dessus de la page. */
            ouvrir(nom) {
                try {
                    if (!seul && window.tchinEcran && window.tchinEcran.actif() && window.tchinEcran.dessus && window.tchinEcran.dessus('/parrainage?feuille=' + nom)) { return }
                } catch (_) {}
                if (nom === 'gains') { this.gOpen = true } else { this[nom] = true }
            },
            fermer() {
                if (seul) { try { window.top.tchinEcran.fermerDessus() } catch (_) {} return }
                this.mod = false; this.par = false; this.regles = false; this.gOpen = false;
            },
            money(n) { return new Intl.NumberFormat('fr-FR').format(n || 0) + ' F' },
            gErreur() {
                const a = Number(this.gAmount) || 0;
                if (this.gBalance < 500) { return 'Il faut au moins 500 F de gains.' }
                if (a > this.gBalance) { return 'Plus que vos gains.' }
                if (a > 0 && a < 500) { return 'Minimum 500 F.' }
                return '';
            },
            gValid() { const a = Number(this.gAmount) || 0; return !!this.gCountry && a >= 500 && a <= this.gBalance },
        };
    }
</script>
</x-layouts.app>
