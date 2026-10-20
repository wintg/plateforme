@props(['cle'])

{{-- Pilule à remplir, posée dans le fil du texte. Vide, elle pulse doucement et
     porte un stylo : c'est ce qui dit « touche-moi », sans phrase d'explication. --}}
<button type="button" x-on:click="ouvrirChamp(@js($cle))"
        x-bind:class="rempli(@js($cle))
            ? 'border-brand-500 bg-brand-500/10 text-ink'
            : 'pilule-vide border-dashed border-brand-400 bg-brand-100/60 text-ink/55 hover:bg-brand-100'"
        class="mx-1 my-0.5 inline-flex max-w-[14rem] items-center gap-1.5 rounded-full border px-3 py-1 align-middle text-[0.9em] leading-tight transition-colors">
    <svg x-show="!rempli(@js($cle))" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
         class="h-3 w-3 shrink-0 text-brand-500"><path d="M4 20h16M6.5 16 15 7.5a1.8 1.8 0 0 0-2.5-2.5L4 13.5V16h2.5z" stroke-linecap="round" stroke-linejoin="round"/></svg>
    <span class="truncate" x-text="apercu(@js($cle))">. . . .</span>
</button>
