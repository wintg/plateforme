{{-- Le clavier du Tchin PIN (21 oct. 2026) : les 6 points, puis les touches à l'écran, comme les autres
     claviers de Tchin (components/clavier-pin). Les chiffres du clavier physique marchent aussi.
     $cible : « action » (une action de Letou), « feuille » (ouvrir/verrouiller une discussion), « live ». --}}
<div class="lt-pin-points" x-bind:class="{ 'lt-secoue': pinSecoue === '{{ $cible }}' }">
    <template x-for="i in 6" :key="'{{ $cible }}' + i"><i x-bind:class="{ plein: pinDe('{{ $cible }}').length >= i }"></i></template>
</div>
<p class="lt-pin-msg" x-text="msgDe('{{ $cible }}')"></p>
<div class="lt-clavier" x-bind:class="{ 'lt-occupe': occupeDe('{{ $cible }}') }">
    <template x-for="k in ['1', '2', '3', '4', '5', '6', '7', '8', '9']" :key="'{{ $cible }}k' + k">
        <button type="button" x-on:click="touche('{{ $cible }}', k)" x-text="k"></button>
    </template>
    <button type="button" class="lt-touche-bio" x-show="cfg.biometrie" x-on:click="bioDe('{{ $cible }}')" aria-label="Biométrie">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M12 11v3m-4.5-5.5a5.5 5.5 0 0 1 9 0M5 12c0-3.9 3.1-7 7-7s7 3.1 7 7m-11 3.5c.3 1.3.8 2.5 1.5 3.5m5.5-6.5c0 2.6-.6 4.8-1.6 6.5M9 12a3 3 0 0 1 6 0"/></svg>
    </button>
    <span x-show="!cfg.biometrie"></span>
    <button type="button" x-on:click="touche('{{ $cible }}', '0')">0</button>
    <button type="button" class="lt-touche-eff" x-on:click="touche('{{ $cible }}', 'eff')" aria-label="Effacer">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5h10a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H9l-6-7 6-7Z"/><path d="m12 9.5 5 5M17 9.5l-5 5"/></svg>
    </button>
</div>
