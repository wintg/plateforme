@props(['title' => 'Documentation', 'lede' => null])
@php
    $logo = \App\Models\Setting::get('logo', config('tchin.logo'));
    $api  = rtrim(config('tchin.url', 'https://tchin.tech'), '/').'/api/v1';

    // Navigation groupée : on lit une doc dans un ordre, pas en vrac.
    $sections = [
        'Démarrer' => [
            ['doc', 'Introduction'],
            ['doc.fonctionnement', 'Comment ça marche'],
            ['doc.methods', 'Moyens de paiement'],
        ],
        'Encaisser' => [
            ['doc.encaissement', 'Page de paiement'],
            ['doc.direct', 'Paiement direct'],
            ['doc.crypto', 'Payer en crypto'],
            ['doc.abonnements', 'Abonnements'],
        ],
        'Décaisser' => [
            ['doc.retrait', 'Décaissement'],
            ['doc.retrait.crypto', 'Retraits en crypto'],
            ['doc.solde', 'Solde'],
        ],
        'Vérifier' => [
            ['doc.kyc', 'Vérification d’identité'],
        ],
        'Aller plus loin' => [
            ['doc.webhooks', 'Webhooks & signature'],
            ['doc.errors', 'Statuts & erreurs'],
        ],
    ];
@endphp
<x-layouts.base :title="$title.' · Tchin Docs'">

    <div class="min-h-[100dvh] bg-brand-50" x-data="docShell()">

        {{-- ================= EN-TÊTE ================= --}}
        <header class="sticky top-0 z-40 border-b border-ink/10 bg-brand-50/95 backdrop-blur">
            <div class="mx-auto flex max-w-[88rem] items-center gap-3 px-4 py-3 lg:px-6">
                <a href="{{ route('doc') }}" class="flex shrink-0 items-center gap-2">
                    @if ($logo)<img src="{{ $logo }}" alt="Tchin" class="h-7 w-auto object-contain">@else<span class="text-lg tracking-tight">Tchin</span>@endif
                    <span class="rounded-full bg-ink px-2 py-0.5 text-[11px] text-brand-50">Docs</span>
                </a>

                <button type="button" x-on:click="menu = !menu" class="ml-auto grid h-9 w-9 place-items-center rounded-full bg-white lg:hidden" aria-label="Sommaire">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4"><path d="M4 7h16M4 12h16M4 17h16" stroke-linecap="round"/></svg>
                </button>

                <div class="ml-auto hidden items-center gap-2 lg:flex">
                    <span class="rounded-full bg-white px-3 py-1.5 text-xs text-ink/50">{{ $api }}</span>
                    <a href="{{ config('tchin.demo_url', 'https://demo.tchin.tech') }}" target="_blank" rel="noopener"
                       class="inline-flex items-center gap-1.5 rounded-full border border-ink/15 bg-white px-4 py-1.5 text-xs transition-colors hover:border-brand-500 hover:text-brand-500">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-3.5 w-3.5"><path d="M9 8.5v7l6-3.5-6-3.5z" stroke-linejoin="round"/><circle cx="12" cy="12" r="9"/></svg>
                        Démo
                    </a>
                    <a href="{{ config('tchin.url', 'https://tchin.tech') }}" class="rounded-full bg-ink px-4 py-1.5 text-xs text-brand-50 transition-colors hover:bg-coal">Le site</a>
                </div>
            </div>
        </header>

        <div class="mx-auto flex max-w-[88rem] gap-8 px-4 py-8 lg:px-6">

            {{-- ================= SOMMAIRE ================= --}}
            <aside class="hidden w-56 shrink-0 lg:block">
                <nav class="sticky top-24 space-y-5 text-sm">
                    @foreach ($sections as $titre => $liens)
                        <div>
                            <p class="px-3 pb-1.5 text-[0.68rem] uppercase tracking-[0.14em] text-ink/35">{{ $titre }}</p>
                            <div class="space-y-0.5">
                                @foreach ($liens as [$r, $l])
                                    <a href="{{ route($r) }}"
                                       class="block rounded-xl px-3 py-1.5 transition-colors {{ request()->routeIs($r) ? 'bg-ink text-brand-50' : 'text-ink/65 hover:bg-white' }}">{{ $l }}</a>
                                @endforeach
                            </div>
                        </div>
                    @endforeach

                    <div class="rounded-2xl border border-ink/10 bg-white p-3.5 text-xs leading-relaxed text-ink/55">
                        <p class="text-ink/75">Une question ?</p>
                        <p class="mt-1">Écrivez-nous sur WhatsApp depuis la page contact du site.</p>
                    </div>
                </nav>
            </aside>

            {{-- Sommaire mobile --}}
            <div x-show="menu" x-cloak class="fixed inset-0 z-50 lg:hidden">
                <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="menu = false"></div>
                <div class="absolute inset-x-0 bottom-0 p-3" x-on:click="menu = false">
                    <div class="mx-auto max-h-[85vh] w-full max-w-md overflow-y-auto rounded-4xl border border-ink/10 bg-brand-50 p-6 shadow-warm" x-on:click.stop>
                        <div class="mx-auto mb-4 h-1.5 w-12 rounded-full bg-ink/15"></div>
                        @foreach ($sections as $titre => $liens)
                        <p class="px-1 pb-1.5 pt-3 text-[0.68rem] uppercase tracking-[0.14em] text-ink/35">{{ $titre }}</p>
                        <div class="space-y-1">
                            @foreach ($liens as [$r, $l])
                                <a href="{{ route($r) }}" class="block rounded-2xl px-4 py-2.5 text-sm {{ request()->routeIs($r) ? 'bg-ink text-brand-50' : 'bg-white text-ink/70' }}">{{ $l }}</a>
                            @endforeach
                        </div>
                    @endforeach

                        <div class="mt-5 flex gap-2 border-t border-ink/10 pt-4">
                            <a href="{{ config('tchin.demo_url', 'https://demo.tchin.tech') }}" target="_blank" rel="noopener"
                               class="flex flex-1 items-center justify-center gap-1.5 rounded-full border border-ink/15 bg-white py-2.5 text-sm">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4"><path d="M9 8.5v7l6-3.5-6-3.5z" stroke-linejoin="round"/><circle cx="12" cy="12" r="9"/></svg>
                                Démo
                            </a>
                            <a href="{{ config('tchin.url', 'https://tchin.tech') }}"
                               class="flex flex-1 items-center justify-center rounded-full bg-ink py-2.5 text-sm text-brand-50">Le site</a>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ================= CONTENU ================= --}}
            <main class="doc min-w-0 flex-1">
                @if ($lede)
                    <p class="text-[0.68rem] uppercase tracking-[0.16em] text-ink/35">{{ $lede }}</p>
                @endif
                {{ $slot }}

                <div class="mt-14 flex flex-wrap items-center gap-3 border-t border-ink/10 pt-6 text-xs text-ink/40">
                    <span>Base API <code>{{ $api }}</code></span>
                    <a href="{{ route('doc') }}" class="ml-auto text-brand-500 hover:underline">Retour au sommaire</a>
                </div>
            </main>

        </div>
    </div>

    <style>
        .doc h1{font-size:1.9rem;letter-spacing:-.025em;line-height:1.15;margin:.35rem 0 0}
        .doc h2{font-size:1.25rem;margin-top:2.6rem;letter-spacing:-.015em;scroll-margin-top:5.5rem}
        .doc h3{font-size:1.02rem;margin-top:1.6rem;scroll-margin-top:5.5rem}
        .doc p{margin-top:.7rem;font-size:.94rem;line-height:1.75;color:rgba(22,22,22,.72);max-width:68ch}
        .doc ul,.doc ol{margin-top:.7rem;font-size:.94rem;line-height:1.75;color:rgba(22,22,22,.72);max-width:68ch;padding-left:1.1rem}
        .doc ul{list-style:disc} .doc ol{list-style:decimal}
        .doc li{margin-top:.3rem}
        .doc code{background:rgba(22,22,22,.06);padding:.08rem .38rem;border-radius:.4rem;font-size:.82em;font-family:ui-monospace,SFMono-Regular,Menlo,monospace}
        .doc a:not([class]){color:#E17A21;text-decoration:underline;text-underline-offset:2px}
        .doc table{width:100%;margin-top:1rem;font-size:.86rem;border-collapse:collapse;display:block;overflow-x:auto}
        .doc th{text-align:left;color:rgba(22,22,22,.45);font-weight:400;padding:.5rem .6rem;border-bottom:1px solid rgba(22,22,22,.12);white-space:nowrap}
        .doc td{padding:.55rem .6rem;border-bottom:1px solid rgba(22,22,22,.06);vertical-align:top;color:rgba(22,22,22,.75)}
        .doc td:first-child{white-space:nowrap}
        .no-scrollbar::-webkit-scrollbar{display:none}.no-scrollbar{-ms-overflow-style:none;scrollbar-width:none}
    </style>

    <script>
        function docShell() { return { menu: false } }

        // Les clés saisies dans les consoles d'essai vivent dans le navigateur du
        // marchand, jamais chez nous. Elles sont partagées entre les consoles de
        // la page pour ne pas les retaper à chaque fois.
        document.addEventListener('alpine:init', () => {
            Alpine.store('cles', {
                pub: localStorage.getItem('tchin_doc_pub') || '',
                sec: localStorage.getItem('tchin_doc_sec') || '',
                memoriser: localStorage.getItem('tchin_doc_keep') === '1',
                set(p, s) {
                    this.pub = p; this.sec = s;
                    if (this.memoriser) {
                        localStorage.setItem('tchin_doc_pub', p);
                        localStorage.setItem('tchin_doc_sec', s);
                        localStorage.setItem('tchin_doc_keep', '1');
                    } else { this.oublier(); }
                },
                oublier() {
                    localStorage.removeItem('tchin_doc_pub');
                    localStorage.removeItem('tchin_doc_sec');
                    localStorage.removeItem('tchin_doc_keep');
                },
            });
        });
    </script>
</x-layouts.base>
