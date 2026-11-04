# Shopify (4 nov. 2026, demandé) : la demande d'app Shopify passe dans la page API : un bouton dans l'en-tête, une
# feuille en étapes (pages/_shopify-feuille), par-dessus l'écran de droite sur ordinateur ; /api?shopify=1 l'ouvre.
from pathlib import Path

p = Path('/home/admin/domains/tchin.tech/tchin_app/resources/views/pages/api.blade.php')
t = p.read_text(encoding='utf-8')
if '_shopify-feuille' in t:
    print('déjà fait')
    raise SystemExit


def r(avant, apres):
    global t
    assert t.count(avant) == 1, avant[:80]
    t = t.replace(avant, apres)


r("""    $carteApps = [];
@endphp""", """    $carteApps = [];
    // Shopify (4 nov. 2026) : la demande d'app de sa boutique, en étapes (pages/_shopify-feuille).
    $icShopify = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" class="h-full w-full"><path d="M5 8h14l-1.2 12.2a1 1 0 0 1-1 .8H7.2a1 1 0 0 1-1-.8z"/><path d="M9 10V6.5a3 3 0 0 1 6 0V10"/></svg>';
@endphp""")
r("""        <button type="button" x-on:click="sheet = 'mcp'" aria-label="Serveur MCP\"""", """        <button type="button" x-on:click="openShopify()" aria-label="Shopify" title="Shopify" class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-white p-2 text-ink/70 ring-1 ring-ink/10 transition-colors hover:bg-ink hover:text-brand-300">{!! $icShopify !!}</button>
        <button type="button" x-on:click="sheet = 'mcp'" aria-label="Serveur MCP\"""")
r("""    <div x-show="sheet === 'pending'" x-cloak data-feuille class="fixed inset-0 z-[100]">""", """    @include('pages._shopify-feuille')

    <div x-show="sheet === 'pending'" x-cloak data-feuille class="fixed inset-0 z-[100]">""")
r("""                    if (['test', 'mcp', 'pending', 'ecrans'].includes(fe)) { this.sheet = fe }""",
  """                    if (['test', 'mcp', 'pending', 'ecrans', 'shopify'].includes(fe)) { this.sheet = fe }""")
r("""                try {
                    const ok = sessionStorage.getItem('tchin_api_retour');""", """                // /api?shopify=1 (depuis la page Shopify) : la feuille Shopify s'ouvre.
                if (new URLSearchParams(window.location.search).get('shopify')) { this.$nextTick(() => this.openShopify()) }
                try {
                    const ok = sessionStorage.getItem('tchin_api_retour');""")
r("""            openTest() {""", """            openShopify() {
                if (this.kyc === 'pending') { this.sheet = 'pending'; return }
                if (this.kyc !== 'approved') { window.location.href = this.verifyUrl; return }
                this.sheet = 'shopify';
            },
            openTest() {""")
p.write_text(t, encoding='utf-8')
print('ok')
