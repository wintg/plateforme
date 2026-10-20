{{-- Créer / modifier une application API (refait le 19 oct. 2026, comme les liens) : 1. image, nom,
     description ; 2. les moyens acceptés ; 3. qui paie les frais (deux onglets) + récapitulatif.
     Plus de webhook : chaque requête envoie son callback_url (une application qui en avait un le garde). --}}
@php
    $logosMomoApp = collect(\App\Support\Pays::codes())->flatMap(fn ($c) => collect(config('operators.methods.'.$c, []))->where('active', true)->pluck('img'))
        ->unique()->take(4)->map(fn ($i) => asset('images/operators/'.$i))->values();
    $logosCryptoApp = collect(\App\Services\PaiementsCrypto::ouvertes())->map(fn ($d) => \App\Services\DepotsCrypto::logo($d))->values();
@endphp
<div class="flex items-center gap-2">
    <button type="button" x-show="step > 1" x-on:click="prevStep()" aria-label="Retour" class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-ink/5">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4"><path d="M14 6l-6 6 6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
    </button>
    <p class="min-w-0 flex-1 truncate text-base" x-text="[ '', sheet === 'edit' ? 'Votre application' : 'Nouvelle application', 'Comment vos clients paient ?', 'Qui paie les frais ?' ][step]"></p>
    <span class="shrink-0 text-[0.6667rem] text-ink/45" x-text="step + ' / 3'"></span>
</div>
<div class="mb-4 mt-3 flex gap-1">
    <template x-for="i in 3" :key="'as' + i">
        <span class="h-1 flex-1 rounded-full" x-bind:class="{ 'bg-ink': i <= step, 'bg-ink/15': i > step }"></span>
    </template>
</div>
<input type="hidden" name="moyen_momo" x-bind:value="f.moyen_momo ? 1 : 0">
<input type="hidden" name="moyen_crypto" x-bind:value="f.moyen_crypto ? 1 : 0">
<input type="hidden" name="moyen_tchin" x-bind:value="f.moyen_tchin ? 1 : 0">
<input type="hidden" name="frais_paiement" x-bind:value="f.frais_paiement">
<input type="hidden" name="frais_retrait" x-bind:value="f.frais_retrait">
@if (! empty($edition))
    {{-- Le webhook d'une ancienne application est gardé tel quel. --}}
    <input type="hidden" name="webhook_url" x-bind:value="f.webhook_url || ''">
@endif

{{-- 1. Image, nom, description --}}
<div x-show="step === 1" class="space-y-2">
    <div class="flex items-center gap-3">
        <label class="relative grid h-14 w-14 shrink-0 cursor-pointer place-items-center overflow-hidden rounded-full bg-white ring-1 ring-ink/15 transition hover:ring-ink/40">
            <input type="file" name="logo" accept="image/*" class="hidden" x-on:change="pickLogo($event)">
            <img x-show="logoPreview" x-cloak x-bind:src="logoPreview" alt="" class="absolute inset-0 h-full w-full object-cover">
            <svg x-show="!logoPreview" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5 text-ink/35"><path d="M4 16l4.5-4.5a2 2 0 0 1 2.8 0L16 16m-1.5-1.5 1-1a2 2 0 0 1 2.8 0L20 14M5 19h14a1 1 0 0 0 1-1V6a1 1 0 0 0-1-1H5a1 1 0 0 0-1 1v12a1 1 0 0 0 1 1z" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </label>
        <input name="name" x-model="f.name" maxlength="80" placeholder="Nom de l’application"
               class="min-w-0 flex-1 rounded-full bg-white px-4 py-2.5 text-sm outline-none ring-1 ring-ink/15 focus:ring-ink/40">
    </div>
    <textarea name="description" x-model="f.description" maxlength="255" rows="3" placeholder="Description (facultatif) : à quoi sert cette application"
              class="w-full rounded-3xl bg-white px-4 py-3 text-sm outline-none ring-1 ring-ink/15 focus:ring-ink/40"></textarea>
    <p class="px-1 text-[0.6667rem] text-ink/50">L’image et le nom s’affichent sur la page de paiement de vos clients.</p>
</div>

{{-- 2. Les moyens : on coche ce qu'on veut --}}
<div x-show="step === 2" x-cloak class="space-y-2">
    @foreach ([
        ['moyen_momo', 'Mobile Money', '3 pays', $logosMomoApp, 'true'],
        ['moyen_crypto', 'Crypto', 'USDT · TRON · BNB · Solana', $logosCryptoApp, 'cryptoPret'],
        ['moyen_tchin', 'Tchin', 'Le client paie avec son Tchin ID', collect(), 'true'],
    ] as [$cle, $nom, $detail, $logos, $possible])
        <button type="button" x-on:click="if ({{ $possible }}) { f.{{ $cle }} = !f.{{ $cle }} }" class="flex w-full items-center gap-3 rounded-3xl bg-white p-3 text-left ring-1 transition"
                x-bind:class="{ 'ring-2 ring-ink': f.{{ $cle }}, 'ring-ink/10 hover:ring-ink/30': !f.{{ $cle }}, 'cursor-not-allowed opacity-50': !({{ $possible }}) }">
            <span class="grid h-6 w-6 shrink-0 place-items-center rounded-full ring-1 transition" x-bind:class="{ 'bg-ink text-brand-50 ring-ink': f.{{ $cle }}, 'ring-ink/20': !f.{{ $cle }} }">
                <svg x-show="f.{{ $cle }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" class="h-3.5 w-3.5"><path d="M5 12l4.5 4.5L19 7" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </span>
            <span class="min-w-0 flex-1"><span class="block truncate text-sm">{{ $nom }}</span><span class="block truncate text-[0.6667rem] text-ink/50">{{ $detail }}</span></span>
            <span class="flex shrink-0 -space-x-2">
                @foreach ($logos as $logo)
                    <img src="{{ $logo }}" alt="" class="h-7 w-7 rounded-full bg-white object-cover ring-2 ring-white">
                @endforeach
                @if ($cle === 'moyen_tchin')
                    {{-- Tchin : le symbole blanc sur une tuile orange pleine (comme les logos des réseaux). --}}
                    <span class="grid h-7 w-7 place-items-center rounded-full bg-brand-500 ring-2 ring-white" style="padding: 0.3rem"><img src="{{ asset('images/marque/tchin_symbole_blanc.svg') }}" alt="" class="h-full w-full object-contain"></span>
                @endif
            </span>
        </button>
    @endforeach
    <p class="px-1 text-[0.6667rem]" x-bind:class="{ 'text-red-600': !stepValid(), 'text-ink/50': stepValid() }" x-text="stepValid() ? 'Le client choisit parmi ces moyens sur la page de paiement.' : 'Choisissez au moins Mobile Money ou Crypto.'"></p>
</div>

{{-- 3. Qui paie les frais : deux onglets, puis le récapitulatif --}}
<div x-show="step === 3" x-cloak class="space-y-2">
    <p class="px-1 text-[0.7273rem] text-ink/60">Frais d’encaissement (quand un client paie)</p>
    <div class="grid grid-cols-2 gap-1 rounded-full bg-ink/5 p-1">
        <button type="button" x-on:click="f.frais_paiement = 'client'" class="truncate whitespace-nowrap rounded-full py-1.5 text-[0.7273rem] transition-colors" x-bind:class="{ 'bg-ink text-brand-50': f.frais_paiement === 'client', 'text-ink/60': f.frais_paiement !== 'client' }">Le client</button>
        <button type="button" x-on:click="f.frais_paiement = 'marchand'" class="truncate whitespace-nowrap rounded-full py-1.5 text-[0.7273rem] transition-colors" x-bind:class="{ 'bg-ink text-brand-50': f.frais_paiement === 'marchand', 'text-ink/60': f.frais_paiement !== 'marchand' }">Moi</button>
    </div>
    <p class="px-1 text-[0.6667rem] text-ink/50" x-text="f.frais_paiement === 'client' ? 'Prix 500 F : le client paie ' + exPaiement(500, true) + ' F, vous recevez 500 F.' : 'Prix 500 F : le client paie 500 F, vous recevez ' + exPaiement(500, false) + ' F.'"></p>

    <p class="px-1 pt-1 text-[0.7273rem] text-ink/60">Frais de décaissement (quand vous envoyez)</p>
    <div class="grid grid-cols-2 gap-1 rounded-full bg-ink/5 p-1">
        <button type="button" x-on:click="f.frais_retrait = 'destinataire'" class="truncate whitespace-nowrap rounded-full py-1.5 text-[0.7273rem] transition-colors" x-bind:class="{ 'bg-ink text-brand-50': f.frais_retrait === 'destinataire', 'text-ink/60': f.frais_retrait !== 'destinataire' }">Le destinataire</button>
        <button type="button" x-on:click="f.frais_retrait = 'marchand'" class="truncate whitespace-nowrap rounded-full py-1.5 text-[0.7273rem] transition-colors" x-bind:class="{ 'bg-ink text-brand-50': f.frais_retrait === 'marchand', 'text-ink/60': f.frais_retrait !== 'marchand' }">Moi</button>
    </div>
    <p class="px-1 text-[0.6667rem] text-ink/50" x-text="f.frais_retrait === 'destinataire' ? 'Vous envoyez 10 000 F : le destinataire reçoit ' + exRetrait(10000, true) + ' F.' : 'Vous envoyez 10 000 F : il reçoit 10 000 F, ' + exRetrait(10000, false) + ' F quittent votre solde.'"></p>

    <div class="space-y-1.5 rounded-3xl bg-white px-4 py-3 text-[0.7879rem]">
        <div class="flex justify-between gap-3"><span class="text-ink/55">Nom</span><span class="truncate" x-text="f.name || '-'"></span></div>
        <div class="flex justify-between gap-3"><span class="shrink-0 text-ink/55">Moyens</span><span class="truncate" x-text="moyensTexte()"></span></div>
    </div>
</div>

<div class="mt-4">
    <button type="button" x-show="step < 3" x-on:click="nextStep()" x-bind:disabled="!stepValid()"
            x-bind:class="{ 'bg-ink text-brand-50 hover:bg-coal': stepValid(), 'cursor-not-allowed bg-ink/20 text-ink/40': !stepValid() }"
            class="w-full truncate whitespace-nowrap rounded-full py-2.5 text-[0.7879rem] transition-colors">Continuer</button>
    <button type="submit" x-show="step === 3" class="w-full truncate whitespace-nowrap rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-coal">{{ $submit }}</button>
</div>
