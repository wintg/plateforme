{{-- Bottomsheet détail transaction (mobile) — scope Alpine attendu : txOpen, t, lbl, pill --}}
<div x-show="txOpen" x-cloak class="fixed inset-0 z-[100]">
    <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="txOpen=false"></div>
    <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="txOpen=false">
        <div class="mx-auto max-h-[90vh] w-full max-w-sm overflow-y-auto rounded-4xl border border-ink/10 bg-brand-50 p-6 shadow-warm" x-on:click.stop>

            @include('pages._tx-body')

            <button type="button" x-on:click="txOpen=false" class="mt-5 w-full rounded-full bg-ink px-4 py-3 text-sm text-brand-50 transition-colors hover:bg-coal">Fermer</button>
        </div>
    </div>
</div>
