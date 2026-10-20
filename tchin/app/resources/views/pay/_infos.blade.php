{{-- Infos client : nom / email / (montant si libre) --}}
<div class="space-y-4">
    @unless ($link->is_fixed)
        <div>
            <label class="mb-1 block text-xs font-medium text-ink/55">Montant à payer</label>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 right-0 grid w-14 place-items-center text-xs text-ink/40">FCFA</span>
                <input type="number" name="amount" x-model="amount" min="100" step="1" inputmode="numeric" placeholder="0"
                       class="w-full rounded-2xl border border-ink/15 bg-white px-4 py-3.5 pr-14 text-sm shadow-sm outline-none transition focus:border-brand-500 focus:ring-2 focus:ring-brand-300/40">
            </div>
        </div>
    @endunless
    <div>
        <label class="mb-1 block text-xs font-medium text-ink/55">Nom complet</label>
        <div class="relative">
            <span class="pointer-events-none absolute inset-y-0 left-0 grid w-11 place-items-center text-ink/35">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-5 w-5"><circle cx="12" cy="9" r="3.2"/><path d="M5.8 19a6.2 6.2 0 0 1 12.4 0" stroke-linecap="round"/></svg>
            </span>
            <input name="name" x-model="name" maxlength="80" placeholder="Ex. Awa Diop"
                   class="w-full rounded-2xl border border-ink/15 bg-white py-3.5 pl-11 pr-4 text-sm shadow-sm outline-none transition focus:border-brand-500 focus:ring-2 focus:ring-brand-300/40">
        </div>
    </div>
    <div>
        <label class="mb-1 block text-xs font-medium text-ink/55">Adresse email</label>
        <div class="relative">
            <span class="pointer-events-none absolute inset-y-0 left-0 grid w-11 place-items-center text-ink/35">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-5 w-5"><rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="M4 7l8 6 8-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </span>
            <input type="email" name="email" x-model="email" maxlength="120" inputmode="email" placeholder="vous@email.com"
                   class="w-full rounded-2xl border border-ink/15 bg-white py-3.5 pl-11 pr-4 text-sm shadow-sm outline-none transition focus:border-brand-500 focus:ring-2 focus:ring-brand-300/40">
        </div>
    </div>
    <p class="flex items-center gap-1.5 text-[11px] text-ink/40">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-3.5 w-3.5"><rect x="5" y="10.5" width="14" height="9.5" rx="2"/><path d="M8 10.5V8a4 4 0 0 1 8 0v2.5" stroke-linecap="round"/></svg>
        Vos informations sont confidentielles et sécurisées.
    </p>
</div>
