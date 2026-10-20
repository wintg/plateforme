{{-- Créer / modifier un lien d'encaissement (18 oct. 2026) : 1. les moyens acceptés, 2. image,
     titre, description, 3. le prix (fixe ou libre, en F), 4. test ou réel + récapitulatif. --}}
<div class="flex items-center gap-2">
    <button type="button" x-show="step > 1 || sheet === 'create'" x-on:click="step > 1 ? prevStep() : (sheet = 'type')" aria-label="Retour" class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-ink/5">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4"><path d="M14 6l-6 6 6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
    </button>
    <p class="min-w-0 flex-1 truncate text-base" x-text="[ '', 'Comment vos clients paient ?', 'Ce qu’ils achètent', 'Le prix', 'Test ou réel ?' ][step]"></p>
    <span class="shrink-0 text-[0.6667rem] text-ink/45" x-text="step + ' / 4'"></span>
</div>
<div class="mb-4 mt-3 flex gap-1">
    <template x-for="i in 4" :key="'st' + i">
        <span class="h-1 flex-1 rounded-full" x-bind:class="{ 'bg-ink': i <= step, 'bg-ink/15': i > step }"></span>
    </template>
</div>
<input type="hidden" name="payment_methods" x-bind:value="f.payment_methods">
<input type="hidden" name="is_fixed" x-bind:value="f.is_fixed ? 1 : 0">
<input type="hidden" name="env" x-bind:value="f.env">

{{-- 1. Les moyens (v2 du 18 oct. 2026, comme « Envoyer de l'argent ») : les logos des réseaux et des
     cryptos acceptés, en pile à droite ; on coche l'un, l'autre ou les deux. --}}
@php
    $logosMomo = collect(\App\Support\Pays::codes())->flatMap(fn ($c) => collect(config('operators.methods.'.$c, []))->where('active', true)->pluck('img'))
        ->unique()->take(4)->map(fn ($i) => asset('images/operators/'.$i))->values();
    $logosCrypto = collect(\App\Services\PaiementsCrypto::ouvertes())->map(fn ($d) => \App\Services\DepotsCrypto::logo($d))->values();
@endphp
<div x-show="step === 1" class="space-y-2">
    @foreach ([
        ['momo', 'Mobile Money', '3 pays', $logosMomo],
        ['crypto', 'Crypto', 'Sur votre solde crypto', $logosCrypto],
    ] as [$code, $nom, $detail, $logos])
        <button type="button" x-on:click="basculerMoyen('{{ $code }}')" class="flex w-full items-center gap-3 rounded-3xl bg-white p-3 text-left ring-1 transition"
                x-bind:class="{ 'ring-2 ring-ink': moyenA('{{ $code }}'), 'ring-ink/10 hover:ring-ink/30': !moyenA('{{ $code }}') }">
            <span class="grid h-6 w-6 shrink-0 place-items-center rounded-full ring-1 transition" x-bind:class="{ 'bg-ink text-brand-50 ring-ink': moyenA('{{ $code }}'), 'ring-ink/20': !moyenA('{{ $code }}') }">
                <svg x-show="moyenA('{{ $code }}')" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" class="h-3.5 w-3.5"><path d="M5 12l4.5 4.5L19 7" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </span>
            <span class="min-w-0 flex-1"><span class="block truncate text-sm">{{ $nom }}</span><span class="block truncate text-[0.6667rem] text-ink/50">{{ $detail }}</span></span>
            <span class="flex shrink-0 -space-x-2">
                @foreach ($logos as $logo)
                    <img src="{{ $logo }}" alt="" class="h-7 w-7 rounded-full bg-white object-cover ring-2 ring-white">
                @endforeach
            </span>
        </button>
    @endforeach
    <p class="px-1 text-[0.6667rem] text-ink/50">Un seul ou les deux : le client choisit sur la page de paiement.</p>
</div>

{{-- 2. Image, titre, description --}}
<div x-show="step === 2" x-cloak class="space-y-2">
    <div class="flex items-center gap-3">
        <label class="relative grid h-14 w-14 shrink-0 cursor-pointer place-items-center overflow-hidden rounded-full bg-white ring-1 ring-ink/15 transition hover:ring-ink/40">
            <input type="file" name="logo" accept="image/*" class="hidden" x-on:change="pickLogo($event)">
            <img x-show="logoPreview" x-cloak x-bind:src="logoPreview" alt="" class="absolute inset-0 h-full w-full object-cover">
            <svg x-show="!logoPreview" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5 text-ink/35"><path d="M4 16l4.5-4.5a2 2 0 0 1 2.8 0L16 16m-1.5-1.5 1-1a2 2 0 0 1 2.8 0L20 14M5 19h14a1 1 0 0 0 1-1V6a1 1 0 0 0-1-1H5a1 1 0 0 0-1 1v12a1 1 0 0 0 1 1z" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </label>
        <input name="title" x-model="f.title" maxlength="80" placeholder="Titre (ex. Commande #12)"
               class="min-w-0 flex-1 rounded-full bg-white px-4 py-2.5 text-sm outline-none ring-1 ring-ink/15 focus:ring-ink/40">
    </div>
    <textarea name="description" x-model="f.description" maxlength="255" rows="3" placeholder="Description (facultatif) : ce que paie votre client"
              class="w-full rounded-3xl bg-white px-4 py-3 text-sm outline-none ring-1 ring-ink/15 focus:ring-ink/40"></textarea>
    <p class="px-1 text-[0.6667rem] text-ink/50">L'image s'affiche en haut de la page de paiement.</p>
</div>

{{-- 3. Le prix --}}
<div x-show="step === 3" x-cloak class="space-y-2">
    <div class="grid grid-cols-2 gap-1 rounded-full bg-ink/5 p-1">
        <button type="button" x-on:click="f.is_fixed = true" class="rounded-full py-1.5 text-[0.7273rem] transition-colors" x-bind:class="{ 'bg-ink text-brand-50': f.is_fixed, 'text-ink/60': !f.is_fixed }">Prix fixe</button>
        <button type="button" x-on:click="f.is_fixed = false" class="rounded-full py-1.5 text-[0.7273rem] transition-colors" x-bind:class="{ 'bg-ink text-brand-50': !f.is_fixed, 'text-ink/60': f.is_fixed }">Montant libre</button>
    </div>
    <div x-show="f.is_fixed" class="rounded-3xl bg-white px-4 py-3 ring-1 ring-ink/10">
        <span class="text-[0.6667rem] text-ink/55">Prix</span>
        <div class="mt-1 flex items-baseline gap-2">
            <input type="number" inputmode="numeric" name="amount" x-model="f.amount" min="100" step="1" x-bind:disabled="!f.is_fixed" placeholder="0" class="w-full bg-transparent text-2xl tracking-tight outline-none">
            <span class="shrink-0 text-sm text-ink/45">FCFA</span>
        </div>
    </div>
    <p class="px-1 text-[0.6667rem] text-ink/50" x-text="f.is_fixed ? 'À partir de 100 F. En crypto, le client voit ce prix converti.' : 'Le client saisit lui-même le montant à payer.'"></p>
</div>

{{-- 4. Test ou réel, puis le récapitulatif --}}
<div x-show="step === 4" x-cloak class="space-y-2">
    <div class="grid grid-cols-2 gap-1 rounded-full bg-ink/5 p-1">
        <button type="button" x-on:click="f.env = 'sandbox'" class="rounded-full py-1.5 text-[0.7273rem] transition-colors" x-bind:class="{ 'bg-amber-100 text-amber-800': f.env === 'sandbox', 'text-ink/60': f.env !== 'sandbox' }">Test</button>
        <button type="button" x-on:click="f.env = 'live'" class="rounded-full py-1.5 text-[0.7273rem] transition-colors" x-bind:class="{ 'bg-ink text-brand-50': f.env === 'live', 'text-ink/60': f.env !== 'live' }">Réel</button>
    </div>
    <p class="px-1 text-[0.6667rem] text-ink/50" x-text="f.env === 'sandbox' ? 'Payez avec les comptes test : rien n’est débité ni crédité.' : 'Les paiements arrivent sur vos soldes.'"></p>
    <div class="space-y-1.5 rounded-3xl bg-white px-4 py-3 text-[0.7879rem]">
        <div class="flex justify-between gap-3"><span class="text-ink/55">Titre</span><span class="truncate" x-text="f.title || '-'"></span></div>
        <div class="flex justify-between gap-3"><span class="text-ink/55">Moyens</span><span class="truncate" x-text="{ momo: 'Mobile Money', crypto: 'Crypto', both: 'Mobile Money + Crypto' }[f.payment_methods]"></span></div>
        <div class="flex justify-between gap-3"><span class="text-ink/55">Prix</span><span x-text="f.is_fixed ? (Number(f.amount || 0).toLocaleString('fr-FR') + ' F') : 'Libre'"></span></div>
    </div>
</div>

<div class="mt-4">
    <button type="button" x-show="step < 4" x-on:click="nextStep()" x-bind:disabled="!stepValid()"
            x-bind:class="{ 'bg-ink text-brand-50 hover:bg-coal': stepValid(), 'cursor-not-allowed bg-ink/20 text-ink/40': !stepValid() }"
            class="w-full rounded-full py-2.5 text-[0.7879rem] transition-colors">Continuer</button>
    <button type="submit" x-show="step === 4" class="w-full rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-coal" x-text="sheet === 'edit' ? 'Enregistrer' : 'Créer le lien'"></button>
</div>
