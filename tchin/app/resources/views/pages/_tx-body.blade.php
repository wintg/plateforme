{{-- Corps du détail d'une transaction. Partagé par la bottomsheet (mobile)
     et le panneau latéral (desktop). Scope Alpine attendu : t, lbl, pill --}}

<div class="text-center">
    <span class="inline-grid h-12 w-12 place-items-center rounded-full"
          x-bind:class="t.dir === 'in' ? 'bg-green-100 text-green-700' : 'bg-ink/5 text-ink/60'">
        <svg x-show="t.dir === 'in'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5"><path d="M12 5v14M6 13l6 6 6-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
        <svg x-show="t.dir !== 'in'" x-cloak viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5"><path d="M12 19V5M6 11l6-6 6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
    </span>

    <p class="mt-3 text-xs text-ink/45" x-text="t.type"></p>
    <p class="mt-1 text-[1.75rem] leading-none tracking-tight" x-text="(t.dir === 'in' ? '+ ' : '− ') + t.net"></p>
    <p class="mt-2 text-xs text-ink/45" x-text="t.date"></p>

    <span class="mt-3 inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs" x-bind:class="pill[t.status] || 'bg-ink/10 text-ink/50'">
        <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
        <span x-text="lbl[t.status] || t.status"></span>
    </span>
</div>

{{-- Le calcul, seulement s'il y a des frais --}}
<template x-if="t.hasFee">
    <div class="mt-5 space-y-1.5 rounded-3xl {{ $card ?? 'bg-white' }} px-4 py-3 text-sm">
        <div class="flex justify-between"><span class="text-ink/50">Montant</span><span x-text="t.amount"></span></div>
        <div class="flex justify-between"><span class="text-ink/50">Frais</span><span class="text-ink/70" x-text="'− ' + t.fee"></span></div>
        <div class="mt-1 flex justify-between border-t border-ink/10 pt-2">
            <span x-text="t.dir === 'in' ? 'Crédité' : 'Reçu par le destinataire'"></span>
            <span class="text-brand-500" x-text="t.net"></span>
        </div>
    </div>
</template>

{{-- Détails — les lignes vides sont masquées plutôt qu'affichées avec un tiret --}}
<div class="mt-3 overflow-hidden rounded-3xl {{ $card ?? 'bg-white' }} text-sm">
    <template x-for="row in [['Moyen', t.method], ['Pays', t.country], ['Client', t.name], ['Email', t.email], ['Téléphone', t.phone]].filter(r => r[1] && r[1] !== '—')" :key="row[0]">
        <div class="flex items-center justify-between gap-3 border-b border-ink/5 px-4 py-3 last:border-0">
            <span class="shrink-0 text-ink/45" x-text="row[0]"></span>
            <span class="min-w-0 truncate text-right" x-text="row[1]"></span>
        </div>
    </template>
</div>

{{-- Référence : utile au support, donc copiable --}}
<template x-if="t.token && t.token !== '—'">
    <div class="mt-3 flex items-center gap-3 rounded-3xl {{ $card ?? 'bg-white' }} px-4 py-3" x-data="{ copied: false }">
        <div class="min-w-0">
            <p class="text-xs text-ink/45">Référence</p>
            <p class="truncate text-sm" x-text="t.token"></p>
        </div>
        <button type="button"
                x-on:click="navigator.clipboard.writeText(t.token); copied = true; setTimeout(() => copied = false, 1500)"
                class="ml-auto shrink-0 rounded-full bg-ink/5 px-3 py-1.5 text-xs transition-colors hover:bg-ink hover:text-brand-50">
            <span x-show="!copied">Copier</span>
            <span x-show="copied" x-cloak class="text-green-600">Copié ✓</span>
        </button>
    </div>
</template>

<template x-if="t.env === 'Test'">
    <p class="mt-3 rounded-2xl bg-amber-100 px-4 py-2.5 text-xs text-amber-700">Transaction de test — aucun argent réel n'a circulé.</p>
</template>
