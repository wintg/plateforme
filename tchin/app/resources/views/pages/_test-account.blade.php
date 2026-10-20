{{-- Les comptes test (refaits le 18 oct. 2026) : Mobile Money (compte fictif PayDunya) et crypto
     (simulation sur la page de paiement + portefeuilles test pour les retraits en mode test).
     Réutilisé : feuille sur téléphone, écran de droite sur ordinateur. --}}
<div x-data="{ onglet: 'momo', c: null, copier(t, k) { navigator.clipboard && navigator.clipboard.writeText(t); this.c = k; setTimeout(() => this.c = null, 1200) } }">
    <div class="grid grid-cols-2 gap-1 rounded-full bg-ink/5 p-1">
        <button type="button" x-on:click="onglet = 'momo'" class="rounded-full py-1.5 text-[0.7273rem] transition-colors" x-bind:class="{ 'bg-ink text-brand-50': onglet === 'momo', 'text-ink/60': onglet !== 'momo' }">Mobile Money</button>
        <button type="button" x-on:click="onglet = 'crypto'" class="rounded-full py-1.5 text-[0.7273rem] transition-colors" x-bind:class="{ 'bg-ink text-brand-50': onglet === 'crypto', 'text-ink/60': onglet !== 'crypto' }">Crypto</button>
    </div>

    {{-- Mobile Money : le compte fictif --}}
    <div x-show="onglet === 'momo'" class="mt-3">
        <div class="relative overflow-hidden rounded-3xl bg-ink p-4 text-brand-50">
            <span class="pointer-events-none absolute inset-0" style="background: url('{{ asset('images/marque/tchin_motif_trait_blanc.svg') }}') 0 0 / 40% auto repeat; opacity: .06"></span>
            <div class="relative flex items-center justify-between">
                <span class="rounded-full bg-brand-50/10 px-2.5 py-0.5 text-[0.6061rem]">Compte fictif</span>
                <img src="{{ asset('images/marque/tchin_symbole_blanc.svg') }}" alt="" class="h-[1.0909rem] w-auto opacity-70">
            </div>
            <p class="relative mt-3 text-[0.6667rem] text-brand-50/50">Numéro</p>
            <div class="relative flex items-center justify-between gap-3">
                <p class="text-[1.4545rem] tracking-[0.12em]">71 00 00 58</p>
                <button type="button" x-on:click="copier('71000058', 'num')" class="shrink-0 rounded-full bg-brand-50/10 px-3 py-1 text-[0.6667rem] transition-colors hover:bg-brand-500" x-text="c === 'num' ? 'Copié' : 'Copier'"></button>
            </div>
        </div>
        <div class="mt-2 rounded-3xl bg-white px-4 ring-1 ring-ink/10">
            @foreach ([['Nom', 'tchin_test'], ['E-mail', 'test@tchin.tech'], ['Mot de passe', 'TCHIN1wintg$']] as $i => [$nom, $val])
                <div @class(['flex items-center justify-between gap-3 py-2.5', 'border-t border-ink/10' => $i > 0])>
                    <div class="min-w-0">
                        <p class="text-[0.6061rem] text-ink/45">{{ $nom }}</p>
                        <p class="truncate text-sm">{{ $val }}</p>
                    </div>
                    <button type="button" x-on:click="copier(@js($val), 'm{{ $i }}')" class="shrink-0 rounded-full bg-ink/5 px-3 py-1 text-[0.6667rem] transition-colors hover:bg-ink hover:text-brand-50" x-text="c === 'm{{ $i }}' ? 'Copié' : 'Copier'"></button>
                </div>
            @endforeach
        </div>
        <p class="mt-2 px-1 text-[0.6667rem] leading-relaxed text-ink/50">Sur un lien en mode test, choisissez Mobile Money et payez avec ce compte : aucun argent réel n'est débité.</p>
    </div>

    {{-- Crypto : la simulation, et les portefeuilles test --}}
    <div x-show="onglet === 'crypto'" x-cloak class="mt-3">
        <div class="rounded-3xl bg-white px-4 ring-1 ring-ink/10">
            @foreach (\App\Support\PortefeuillesTest::liste() as $i => $p)
                <div @class(['flex items-center gap-3 py-2.5', 'border-t border-ink/10' => $i > 0])>
                    <img src="{{ $p['logo'] }}" alt="" class="h-8 w-8 shrink-0 rounded-full">
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-[0.7879rem]">{{ $p['code'] }} <span class="text-ink/45">· {{ $p['reseau'] }}</span></p>
                        <p class="truncate text-[0.6667rem] text-ink/50">{{ $p['adresse'] }}</p>
                    </div>
                    <button type="button" x-on:click="copier(@js($p['adresse']), 'c{{ $i }}')" class="shrink-0 rounded-full bg-ink/5 px-3 py-1 text-[0.6667rem] transition-colors hover:bg-ink hover:text-brand-50" x-text="c === 'c{{ $i }}' ? 'Copié' : 'Copier'"></button>
                </div>
            @endforeach
        </div>
        <p class="mt-2 px-1 text-[0.6667rem] leading-relaxed text-ink/50">Ces adresses n'appartiennent à personne : elles sont refusées en mode réel.</p>
    </div>
</div>
