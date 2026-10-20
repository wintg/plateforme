@php
    // 20 oct. 2026 : l'épargne et le prêt sont retirés, le coffre reste seul (pages/banque/coffre).
    $volets = [
        ['cle' => 'coffre', 'label' => 'Coffre', 'icon' => 'safety-box-11435480'],
    ];

    // Ici, c'est le nom porté au contrat qui identifie le titulaire — pas le nom
    // commercial. On n'en montre que le début : le bandeau reste court.
    $nomContrat = trim((string) (($contrat->fields ?? [])['nom'] ?? '')) ?: (auth()->user()->business_name ?: 'Titulaire');
    $nomCourt   = \Illuminate\Support\Str::length($nomContrat) > 5
        ? \Illuminate\Support\Str::substr($nomContrat, 0, 5).'…'
        : $nomContrat;
    $bonjour  = now()->fuseau()->hour < 18 ? 'Bonjour' : 'Bonsoir';

    // L'image de profil est la même que sur les autres pages : le favicon réglé
    // dans l'administration, sinon la pastille dégradée portant l'initiale.
    $profilImage = \App\Models\Setting::get('favicon', config('tchin.favicon'));
    $initiale = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(
        auth()->user()->business_name ?: auth()->user()->email, 0, 1));
@endphp

{{-- 20 oct. 2026 : même navigation que l'accueil, seul l'en-tête reste propre à la banque. --}}
<x-layouts.app title="Banque" :hideMobileHeader="true" :deskName="$nomCourt">


    {{-- À droite du header : le contrat, à la place du solde. --}}
    <x-slot:headerAction>
        <button type="button" x-on:click="$store.banque.contrat = true"
                class="inline-flex items-center gap-2 rounded-full border border-ink/10 bg-white px-6 py-3.5 text-sm shadow-soft transition-colors hover:bg-ink hover:text-brand-50">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-4 w-4 text-brand-500"><path d="M7 3h7l5 5v13a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1z"/><path d="M14 3v5h5" stroke-linejoin="round"/></svg>
            Contrat
        </button>
    </x-slot:headerAction>


    <div x-data="{ contratSheet: false }">

        {{-- ===== EN-TÊTE MOBILE PROPRE À LA BANQUE ===== --}}
        <header class="sticky top-0 z-30 -mx-4 -mt-3 bg-brand-50 px-4 pt-3 lg:hidden">
            <div class="flex items-center justify-between gap-3 pb-3">
                <div class="flex min-w-0 items-center gap-3">
                    @if ($profilImage)
                        <img src="{{ $profilImage }}" alt="" class="h-10 w-10 shrink-0 rounded-full bg-white object-contain p-1 ring-1 ring-ink/10">
                    @else
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-gradient-to-br from-brand-300 to-brand-500 text-ink">{{ $initiale }}</span>
                    @endif
                    <div class="min-w-0">
                        <p class="text-xs text-ink/50">{{ $bonjour }}</p>
                        <p class="truncate text-sm text-ink">{{ $nomCourt }}</p>
                    </div>
                </div>

                {{-- Même pilule que le solde, mais elle ouvre le contrat. --}}
                <button type="button" x-on:click="$store.banque.contrat = true"
                        class="inline-flex shrink-0 items-center gap-2 rounded-full bg-white px-4 py-2 text-sm shadow-soft transition-colors hover:bg-ink hover:text-brand-50">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-4 w-4 text-brand-500"><path d="M7 3h7l5 5v13a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1z"/><path d="M14 3v5h5" stroke-linejoin="round"/></svg>
                    Contrat
                </button>
            </div>
        </header>

        <div class="mx-auto max-w-2xl lg:max-w-5xl">

            {{-- Le coffre (20 oct. 2026) : la banque est ouverte, le coffre est son seul volet. --}}
            <div class="mt-4 lg:mt-5">
                @include('pages.banque.coffre')
            </div>
        </div>

        {{-- ===== FEUILLE : le contrat signé ===== --}}
        <div x-show="$store.banque.contrat" x-cloak class="fixed inset-0 z-[100]">
            <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="$store.banque.contrat = false"></div>
            <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="$store.banque.contrat = false">
                <div class="mx-auto w-full max-w-sm rounded-4xl border border-ink/10 bg-brand-50 p-7 shadow-warm sm:p-8" x-on:click.stop>
                    <div class="flex items-center gap-3">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-white text-brand-500 ring-1 ring-ink/5">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5"><path d="M7 3h7l5 5v13a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1z"/><path d="M14 3v5h5" stroke-linejoin="round"/></svg>
                        </span>
                        <div class="min-w-0">
                            <p class="text-lg leading-tight">Votre contrat</p>
                            <p class="truncate text-xs text-ink/45">{{ $contrat->reference }}</p>
                        </div>
                    </div>

                    <div class="mt-5 space-y-2 rounded-2xl bg-white px-4 py-3.5 text-sm">
                        <div class="flex justify-between gap-3"><span class="text-ink/50">Titulaire</span><span class="min-w-0 truncate">{{ $nomContrat }}</span></div>
                        <div class="flex justify-between gap-3"><span class="text-ink/50">Signé le</span><span>{{ $contrat->signed_at?->fuseau()->format('d/m/Y') }}</span></div>
                        <div class="flex justify-between gap-3"><span class="text-ink/50">Version</span><span>{{ $contrat->version }}</span></div>
                    </div>

                    <p class="mt-4 rounded-2xl bg-ink/[0.04] px-4 py-3 text-xs leading-relaxed text-ink/60">
                        Gardez-en une copie. Elle porte votre signature et celle de Tchin.
                    </p>

                    <a href="{{ route('banque.contrat.pdf') }}"
                       class="mt-5 inline-flex w-full items-center justify-center gap-2.5 rounded-full bg-ink py-4 text-sm text-brand-50 transition-colors hover:bg-coal">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" class="h-4 w-4"><path d="M12 4v11m0 0 4-4m-4 4-4-4M5 19h14" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        Télécharger le contrat
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.store('banque', { volet: 'coffre', contrat: false });
        });
    </script>
</x-layouts.app>
