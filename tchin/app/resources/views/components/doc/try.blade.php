@props([
    'method' => 'GET',
    'path'   => '/methods',
    'body'   => null,      // JSON par défaut proposé au marchand
    'title'  => 'Essayer maintenant',
])
@php
    $api = rtrim(config('tchin.url', 'https://tchin.tech'), '/').'/api/v1';
@endphp

{{-- Console d'essai : l'appel part du navigateur du marchand directement vers
     notre API. Les clés ne transitent pas par un intermédiaire. --}}
<div class="my-6 overflow-hidden rounded-[1.25rem] border border-ink/10 bg-white"
     x-data="docTry({ method: @js($method), path: @js($path), base: @js($api), body: @js($body) })">

    <div class="flex items-center gap-2.5 border-b border-ink/10 px-4 py-3">
        <span class="rounded-full px-2.5 py-1 text-[0.68rem] tracking-wide
                     {{ $method === 'GET' ? 'bg-brand-100 text-ink' : 'bg-ink text-brand-50' }}">{{ $method }}</span>
        <code class="min-w-0 flex-1 truncate text-xs text-ink/60">/api/v1{{ $path }}</code>
        <span class="shrink-0 text-[0.68rem] uppercase tracking-[0.14em] text-ink/35">{{ $title }}</span>
    </div>

    <div class="space-y-3 p-4">

        {{-- Clés --}}
        <div class="grid gap-2 sm:grid-cols-2">
            <label class="block">
                <span class="text-[0.7rem] text-ink/45">Clé publique</span>
                <input type="text" x-model="pub" x-on:input="sauver()" placeholder="tchin_pk_…"
                       class="mt-1 w-full rounded-xl border border-ink/15 bg-brand-50 px-3 py-2 font-mono text-xs outline-none focus:border-brand-500">
            </label>
            <label class="block">
                <span class="text-[0.7rem] text-ink/45">Clé privée</span>
                <input type="password" x-model="sec" x-on:input="sauver()" placeholder="tchin_sk_…"
                       class="mt-1 w-full rounded-xl border border-ink/15 bg-brand-50 px-3 py-2 font-mono text-xs outline-none focus:border-brand-500">
            </label>
        </div>

        <label class="flex items-center gap-2 text-[0.72rem] text-ink/50">
            <input type="checkbox" x-model="memoriser" x-on:change="sauver()" class="h-3.5 w-3.5 rounded border-ink/25">
            Garder les clés dans ce navigateur
        </label>

        {{-- Corps de la requête --}}
        @if ($body)
            <label class="block">
                <span class="text-[0.7rem] text-ink/45">Corps de la requête (JSON)</span>
                <textarea x-model="corps" rows="8"
                          class="mt-1 w-full rounded-xl border border-ink/15 bg-brand-50 px-3 py-2.5 font-mono text-xs leading-relaxed outline-none focus:border-brand-500"></textarea>
            </label>
        @endif

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" x-on:click="envoyer()" x-bind:disabled="occupe || !pub || !sec"
                    x-bind:class="(occupe || !pub || !sec) ? 'cursor-not-allowed bg-ink/20 text-ink/40' : 'bg-ink text-brand-50 hover:bg-coal'"
                    class="rounded-full px-5 py-2.5 text-sm transition-colors">
                <span x-show="!occupe">Envoyer la requête</span>
                <span x-show="occupe" x-cloak>Envoi…</span>
            </button>
            <button type="button" x-show="reponse" x-cloak x-on:click="reponse = null; statut = null"
                    class="rounded-full border border-ink/15 px-4 py-2.5 text-sm text-ink/60 hover:bg-brand-50">Effacer</button>
            <span x-show="!pub || !sec" class="text-[0.72rem] text-ink/40">Vos clés se trouvent dans votre espace, onglet API.</span>
        </div>

        {{-- Réponse --}}
        <template x-if="reponse !== null">
            <div>
                <div class="flex items-center gap-2 pb-1.5">
                    <span class="rounded-full px-2.5 py-0.5 text-[0.68rem]"
                          x-bind:class="statut >= 200 && statut < 300 ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-600'"
                          x-text="statut ? 'HTTP ' + statut : 'Échec réseau'"></span>
                    <span class="text-[0.7rem] text-ink/40" x-text="duree ? duree + ' ms' : ''"></span>
                </div>
                <pre class="max-h-80 overflow-auto rounded-xl bg-ink px-4 py-3.5 text-[0.72rem] leading-relaxed text-brand-50"><code x-text="reponse"></code></pre>
            </div>
        </template>

        <p class="text-[0.72rem] leading-relaxed text-ink/40">
            Utilisez vos clés de <b>test</b> : en mode test aucun argent ne circule.
            Vos clés restent dans ce navigateur — elles ne sont ni enregistrées ni transmises à un tiers.
            Dans votre intégration réelle, les clés doivent rester <b>sur votre serveur</b>, jamais dans une page.
        </p>
    </div>
</div>

@once
@push('scripts')
<script>
    function docTry(opts) {
        return {
            pub: '', sec: '', memoriser: false,
            corps: opts.body || '',
            occupe: false, reponse: null, statut: null, duree: null,

            init() {
                const s = Alpine.store('cles');
                this.pub = s.pub; this.sec = s.sec; this.memoriser = s.memoriser;
            },
            sauver() {
                const s = Alpine.store('cles');
                s.memoriser = this.memoriser;
                s.set(this.pub, this.sec);
            },
            async envoyer() {
                this.occupe = true; this.reponse = null; this.statut = null;
                const t0 = performance.now();
                try {
                    const init = {
                        method: opts.method,
                        headers: {
                            'TCHIN-PUBLIC-KEY': this.pub.trim(),
                            'TCHIN-PRIVATE-KEY': this.sec.trim(),
                            'Accept': 'application/json',
                        },
                    };
                    if (opts.method !== 'GET' && this.corps.trim()) {
                        init.headers['Content-Type'] = 'application/json';
                        init.body = this.corps;
                    }
                    const r = await fetch(opts.base + opts.path, init);
                    this.statut = r.status;
                    const txt = await r.text();
                    try { this.reponse = JSON.stringify(JSON.parse(txt), null, 2); }
                    catch (e) { this.reponse = txt; }
                } catch (e) {
                    this.reponse = 'Requête impossible : ' + e.message
                        + '\n\nSi vous lisez cette page hors de doc.wintg.group, le navigateur bloque l’appel (CORS).';
                } finally {
                    this.duree = Math.round(performance.now() - t0);
                    this.occupe = false;
                }
            },
        }
    }
</script>
@endpush
@endonce
