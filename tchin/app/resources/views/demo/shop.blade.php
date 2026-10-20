@php
    $tchinLogo = \App\Models\Setting::get('logo', config('tchin.logo'));
    $money = fn ($n) => number_format((int) $n, 0, ',', ' ');
    $isPaid = $paid || $payStatus === 'completed';
    $pending = ! $isPaid && $returned === 'success';
@endphp
<x-layouts.base title="Awaki — Document digital">
    <div class="min-h-screen bg-brand-50">
        {{-- Header --}}
        <header class="border-b border-ink/10 bg-white/80 backdrop-blur">
            <div class="mx-auto flex max-w-5xl items-center justify-between px-4 py-3">
                <span class="text-lg tracking-tight">📘 Awaki</span>
                <a href="{{ config('tchin.url', 'https://tchin.tech') }}/doc" class="text-sm text-ink/55 hover:text-ink">Propulsé par Tchin</a>
            </div>
        </header>

        <main class="mx-auto max-w-5xl px-4 py-10">

            @if (session('ok'))
                <div class="mb-5 rounded-2xl bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('ok') }}</div>
            @endif
            @if ($errors->any())
                <div class="mb-5 rounded-2xl bg-red-50 px-4 py-3 text-sm text-red-600">{{ $errors->first() }}</div>
            @endif

            {{-- ===== PRODUIT ===== --}}
            <div class="grid items-stretch gap-6 lg:grid-cols-2">
                {{-- Visuel --}}
                <div class="overflow-hidden rounded-4xl border border-ink/10 bg-white shadow-soft">
                    <div class="relative grid aspect-[4/3] place-items-center bg-gradient-to-br from-brand-300 via-brand-500 to-coal">
                        <div class="text-center text-brand-50">
                            <div class="text-7xl">📘</div>
                            <p class="mt-3 text-sm uppercase tracking-[0.3em] text-brand-50/80">Document digital</p>
                        </div>
                        <span class="absolute right-4 top-4 rounded-full bg-white/90 px-3 py-1 text-xs text-ink">PDF · 24 pages</span>
                    </div>
                </div>

                {{-- Détails / achat --}}
                <div class="flex flex-col justify-center rounded-4xl border border-ink/10 bg-white p-7 shadow-soft">
                    <p class="text-xs uppercase tracking-[0.2em] text-brand-500">Awaki Édition</p>
                    <h1 class="mt-2 text-3xl tracking-tight">Lancer son business en ligne en Afrique</h1>
                    <p class="mt-3 text-sm leading-relaxed text-ink/60">Le guide pratique pour vendre, encaisser par Mobile Money et développer son activité — stratégies, outils et exemples concrets. Téléchargement immédiat après paiement.</p>

                    <p class="mt-6 text-4xl tracking-tight">{{ $money($price) }} <span class="text-lg text-brand-500">FCFA</span></p>

                    @if ($isPaid)
                        <div class="mt-6 rounded-3xl border border-green-200 bg-green-50 p-5 text-center">
                            <div class="mx-auto grid h-12 w-12 place-items-center rounded-full bg-green-600 text-white"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" class="h-6 w-6"><path d="M5 13l4 4L19 7" stroke-linecap="round" stroke-linejoin="round"/></svg></div>
                            <p class="mt-3 text-sm text-green-700">Paiement confirmé — merci !</p>
                            <a href="{{ route('demo.download') }}" class="mt-4 inline-flex items-center justify-center gap-2 rounded-full bg-ink px-6 py-3.5 text-sm text-brand-50 transition-colors hover:bg-coal">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5"><path d="M12 4v11m0 0 4-4m-4 4-4-4M5 19h14" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                Télécharger le document
                            </a>
                        </div>
                    @elseif ($pending)
                        <div class="mt-6 rounded-3xl border border-amber-200 bg-amber-50 p-5 text-center text-sm text-amber-700">
                            Paiement en cours de confirmation…
                            <a href="{{ route('demo') }}" class="mt-3 block rounded-full bg-ink px-5 py-2.5 text-brand-50">Rafraîchir</a>
                        </div>
                    @else
                        <form method="POST" action="{{ route('demo.checkout') }}" class="mt-6">
                            @csrf
                            <button class="flex w-full items-center justify-center gap-2 rounded-full bg-ink px-6 py-4 text-brand-50 transition-colors hover:bg-coal">
                                Acheter & télécharger
                                @if ($tchinLogo)<img src="{{ $tchinLogo }}" alt="" class="h-5 w-auto object-contain">@endif
                            </button>
                        </form>
                        <p class="mt-3 text-center text-xs text-ink/40">Paiement Mobile Money sécurisé · vous serez redirigé vers la page Tchin.</p>
                    @endif
                </div>
            </div>

            {{-- ===== ESPACE VENDEUR : RETRAIT ===== --}}
            <div class="mt-8 rounded-4xl bg-ink p-7 text-brand-50 shadow-card">
                <p class="text-xs uppercase tracking-[0.2em] text-brand-300">Espace vendeur</p>
                <h2 class="mt-2 text-2xl tracking-tight">Retirer mes gains</h2>
                <p class="mt-2 max-w-xl text-sm text-brand-50/60">Après une vente, l'argent encaissé arrive sur votre solde Tchin. Vous pouvez le reverser sur un numéro Mobile Money. Démo : retrait de <b class="text-brand-300">{{ $money($withdraw) }} FCFA</b>.</p>

                <form method="POST" action="{{ route('demo.withdraw') }}" class="mt-5 grid gap-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                    @csrf
                    <div>
                        <label class="text-xs text-brand-50/55">Moyen de retrait</label>
                        <select name="method" required class="mt-1 w-full rounded-2xl border border-white/15 bg-white/5 px-4 py-3 text-sm text-brand-50 outline-none focus:border-brand-300">
                            @foreach ($methods as $m)
                                <option value="{{ $m['code'] }}" class="text-ink">{{ $m['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-xs text-brand-50/55">Numéro à créditer</label>
                        <input type="tel" name="phone" required placeholder="Ex. 90 11 22 33" class="mt-1 w-full rounded-2xl border border-white/15 bg-white/5 px-4 py-3 text-sm text-brand-50 placeholder:text-brand-50/30 outline-none focus:border-brand-300">
                    </div>
                    <button class="rounded-full bg-brand-300 px-6 py-3 text-sm text-ink transition-colors hover:bg-brand-50">Retirer {{ $money($withdraw) }} FCFA</button>
                </form>
                <p class="mt-3 text-xs text-brand-50/40">Le retrait débite le solde du pays correspondant au moyen choisi. Il faut donc avoir encaissé au moins {{ $money($withdraw) }} FCFA sur ce pays.</p>
            </div>

            {{-- Footer --}}
            <div class="mt-8 text-center text-xs text-ink/45">
                Paiement sécurisé et crypté par
                <a href="{{ config('tchin.url', 'https://tchin.tech') }}" class="text-ink/70 underline">Tchin</a>.
            </div>
        </main>
    </div>
</x-layouts.base>
