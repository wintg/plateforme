{{-- Un cadre à copier (page Serveur MCP) : le début du texte (ou une seule ligne) et « Copier », qui copie TOUT le texte.
     Paramètres : $titre, $texte, $ligne (vrai : une seule ligne, l'adresse du serveur MCP par exemple). --}}
<div @class(['mcp-prompt', 'mcp-prompt--ligne' => $ligne ?? false]) x-data="{ copie: false, copier() {
        const t = this.$refs.texte.value;
        const fini = () => { this.copie = true; setTimeout(() => { this.copie = false }, 2200) };
        if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(t).then(fini).catch(() => { this.$refs.texte.select(); document.execCommand('copy'); fini() }) }
        else { this.$refs.texte.select(); document.execCommand('copy'); fini() }
    } }">
    <div class="mcp-prompt__tete">
        <span>{{ $titre }}</span>
        <button type="button" class="mcp-prompt__copier" x-on:click="copier()" x-bind:class="{ 'mcp-prompt__copier--fait': copie }">
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="8" y="8" width="12" height="12" rx="2.5"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2"/></svg>
            <span x-text="copie ? 'Copié' : 'Copier'">Copier</span>
        </button>
    </div>
    <pre class="mcp-prompt__texte">{{ $texte }}</pre>
    <textarea class="mcp-prompt__tout" x-ref="texte" readonly tabindex="-1" aria-hidden="true">{{ $texte }}</textarea>
</div>
