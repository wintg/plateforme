# Page API (4 nov. 2026, demandé) : en-tête léger (titre, Outils, Créer ou Brancher), onglets Applications | Shopify,
# feuille « Outils » (comptes test, vidéo, documentation, serveur MCP, écrans clients), onglet et feuilles Shopify.
from pathlib import Path
import sys

p = Path(sys.argv[1] if len(sys.argv) > 1 else 'resources/views/pages/api.blade.php')
t = p.read_bytes().decode('utf-8').replace('\r\n', '\n')
if "ongletChoisir('apps')" in t:
    print('déjà fait')
    raise SystemExit


def r(avant, apres):
    global t
    assert t.count(avant) == 1, avant[:90]
    t = t.replace(avant, apres)


# Les données Shopify et l'icône des outils.
r("""    // Shopify (4 nov. 2026) : la demande d'app de sa boutique, en étapes (pages/_shopify-feuille).
    $icShopify = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" class="h-full w-full"><path d="M5 8h14l-1.2 12.2a1 1 0 0 1-1 .8H7.2a1 1 0 0 1-1-.8z"/><path d="M9 10V6.5a3 3 0 0 1 6 0V10"/></svg>';""",
  """    // Shopify (4 nov. 2026) : l'onglet Shopify et ses feuilles (pages/_shopify-onglet, pages/_shopify-feuille).
    $shopify = \\App\\Support\\ShopifyPage::donnees(auth()->user(), $apps, request()->query('relier'));
    // Les outils (comptes test, vidéo, documentation, MCP, écrans) : une feuille, au lieu d'une rangée d'icônes.
    $icOutils = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5"><rect x="4" y="4" width="6.5" height="6.5" rx="1.6"/><rect x="13.5" y="4" width="6.5" height="6.5" rx="1.6"/><rect x="4" y="13.5" width="6.5" height="6.5" rx="1.6"/><rect x="13.5" y="13.5" width="6.5" height="6.5" rx="1.6"/></svg>';""")

r("""tauxEncaissement: @js($tauxEncaissement), tauxVersement: @js($tauxVersement) })\"""",
  """tauxEncaissement: @js($tauxEncaissement), tauxVersement: @js($tauxVersement), shopify: @js($shopify) })\"""")

# L'en-tête : le titre, Outils, et Créer (applications) ou Brancher (Shopify) ; puis les onglets.
debut = t.index("    {{-- L'en-tête sur une ligne --}}")
fin = t.index("    {{-- Les applications en liste, reliées par la chaîne comme l'accueil --}}")
t = t[:debut] + """    {{-- L'en-tête (4 nov. 2026) : le titre, les Outils (une feuille), et Créer ou Brancher selon l'onglet --}}
    <div class="flex items-center gap-1.5">
        <h1 class="min-w-0 truncate text-[1.0909rem] lg:text-xl">API</h1>
        <span class="flex-1"></span>
        <button type="button" x-on:click="sheet = 'outils'" class="inline-flex h-8 shrink-0 items-center gap-1.5 rounded-full bg-white pl-2.5 pr-3 text-[0.7273rem] text-ink/70 ring-1 ring-ink/10 transition-colors hover:bg-ink hover:text-brand-50">{!! $icOutils !!} Outils</button>
        <button type="button" x-show="onglet === 'apps'" x-on:click="create()" class="inline-flex h-8 shrink-0 items-center gap-1 rounded-full bg-ink pl-2.5 pr-3 text-[0.7273rem] text-brand-50 transition-colors hover:bg-coal">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5"><path d="M12 5v14M5 12h14" stroke-linecap="round"/></svg>
            Créer
        </button>
        <button type="button" x-show="onglet === 'shopify'" x-cloak x-on:click="shBrancher()" class="inline-flex h-8 shrink-0 items-center gap-1 rounded-full bg-ink pl-2.5 pr-3 text-[0.7273rem] text-brand-50 transition-colors hover:bg-coal">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5"><path d="M12 5v14M5 12h14" stroke-linecap="round"/></svg>
            Brancher
        </button>
    </div>

    {{-- Les onglets : les applications, les boutiques Shopify --}}
    <div class="mt-3 grid grid-cols-2 gap-1 rounded-full bg-ink/5 p-1">
        <button type="button" x-on:click="ongletChoisir('apps')" class="flex items-center justify-center gap-1.5 rounded-full py-1.5 text-[0.7273rem] transition"
                x-bind:class="onglet === 'apps' ? 'bg-white text-ink shadow-sm' : 'text-ink/55'">
            Applications <span class="text-ink/40">{{ $apps->count() }}</span>
        </button>
        <button type="button" x-on:click="ongletChoisir('shopify')" class="flex items-center justify-center gap-1.5 rounded-full py-1.5 text-[0.7273rem] transition"
                x-bind:class="onglet === 'shopify' ? 'bg-white text-ink shadow-sm' : 'text-ink/55'">
            <img src="{{ $shopify['logo'] }}" alt="" class="h-4 w-4 rounded-full object-cover"> Shopify <span class="text-ink/40">{{ count($shopify['boutiques']) + count($shopify['demandes']) }}</span>
        </button>
    </div>

""" + t[fin:]

r("""    {{-- Les applications en liste, reliées par la chaîne comme l'accueil --}}
    <div class="mt-3">""", """    {{-- Les applications en liste, reliées par la chaîne comme l'accueil --}}
    <div class="mt-1" x-show="onglet === 'apps'">""")

# L'onglet Shopify, juste après la liste des applications ; la feuille des outils avec les autres feuilles.
r("""    {{-- ================= FEUILLES (dans l'écran de droite sur ordinateur large) ================= --}}""",
  """    @include('pages._shopify-onglet')

    {{-- ================= FEUILLES (dans l'écran de droite sur ordinateur large) ================= --}}

    {{-- Les outils (4 nov. 2026) : ce que l'en-tête montrait en icônes, avec un mot pour chacun --}}
    <div x-show="sheet === 'outils'" x-cloak data-feuille class="fixed inset-0 z-[100]">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="close()"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="close()">
            <div class="mx-auto max-h-[90vh] w-full max-w-sm overflow-y-auto rounded-4xl bg-brand-50 p-5 shadow-warm" x-on:click.stop>
                <p class="text-base">Outils</p>
                <div class="mt-3 divide-y divide-ink/10 overflow-hidden rounded-3xl bg-white ring-1 ring-ink/10">
                    <button type="button" x-on:click="openTest()" class="flex w-full items-center gap-3 px-4 py-3 text-left transition hover:bg-brand-50">
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-ink/5 p-2 text-ink/70">{!! $icFiole !!}</span>
                        <span class="min-w-0 flex-1"><span class="block text-sm">Comptes test</span><span class="block text-[0.6667rem] text-ink/50">Des numéros pour essayer sans argent réel.</span></span>
                    </button>
                    <a href="{{ config('tchin.docs_url') }}" target="_blank" rel="noopener" class="flex w-full items-center gap-3 px-4 py-3 text-left transition hover:bg-brand-50">
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-ink/5 p-2 text-ink/70">{!! $icDoc !!}</span>
                        <span class="min-w-0 flex-1"><span class="block text-sm">Documentation</span><span class="block text-[0.6667rem] text-ink/50">Les guides et la référence de l’API.</span></span>
                    </a>
                    @if ($youtube)
                        <a href="{{ $youtube }}" target="_blank" rel="noopener" class="flex w-full items-center gap-3 px-4 py-3 text-left transition hover:bg-brand-50">
                            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full text-white" style="background:#FF0000"><svg viewBox="0 0 24 24" fill="currentColor" class="h-3.5 w-3.5"><path d="M9.5 8.3v7.4L16 12z"/></svg></span>
                            <span class="min-w-0 flex-1"><span class="block text-sm">Vidéo</span><span class="block text-[0.6667rem] text-ink/50">Intégrer l’API, pas à pas.</span></span>
                        </a>
                    @endif
                    <button type="button" x-on:click="sheet = 'mcp'" class="flex w-full items-center gap-3 px-4 py-3 text-left transition hover:bg-brand-50">
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-ink/5 p-2 text-ink/70">{!! $icMcp !!}</span>
                        <span class="min-w-0 flex-1"><span class="block text-sm">Serveur MCP</span><span class="block text-[0.6667rem] text-ink/50">Brancher Tchin à une IA (ChatGPT, Claude…).</span></span>
                    </button>
                    @if ($caisseOk)
                        <button type="button" x-on:click="sheet = 'ecrans'" class="flex w-full items-center gap-3 px-4 py-3 text-left transition hover:bg-brand-50">
                            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-ink/5 p-2 text-ink/70">{!! $icEcran !!}</span>
                            <span class="min-w-0 flex-1"><span class="block text-sm">Écrans clients</span><span class="block text-[0.6667rem] text-ink/50">Le paiement en caisse, sur l’écran du client.</span></span>
                        </button>
                    @endif
                </div>
                <button type="button" x-on:click="close()" class="mt-4 w-full rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-coal">Fermer</button>
            </div>
        </div>
    </div>""")

# Le JavaScript : la logique Shopify fusionnée, les feuilles Shopify dans l'écran de droite, plus de feuille « shopify ».
r("""        return {
            sheet: null, step: 1, logoPreview: null, seul: seul, copie: '',""", """        return Object.assign({
            sheet: null, step: 1, logoPreview: null, seul: seul, copie: '',""")
r("""                if (data.ok) { this.keys = data } else { this.unlocked = false; this.msg = data.message || 'Vérification requise.' }
            },
        };
    }
</script>""", """                if (data.ok) { this.keys = data } else { this.unlocked = false; this.msg = data.message || 'Vérification requise.' }
            },
        }, shopifyMixin(opts.shopify));
    }
</script>""")
r("""                if (seul) {
                    const q = new URLSearchParams(window.location.search), fe = q.get('feuille');""", """                if (this.shopifyInit(seul)) { return }
                if (seul) {
                    const q = new URLSearchParams(window.location.search), fe = q.get('feuille');""")
r("""                    if (['test', 'mcp', 'pending', 'ecrans', 'shopify'].includes(fe)) { this.sheet = fe }""",
  """                    if (['test', 'mcp', 'pending', 'ecrans', 'outils'].includes(fe)) { this.sheet = fe }""")
r("""                    if (['actions', 'edit', 'delete', 'view'].includes(v) && this.f.id) { q.set('a', this.f.id) }""",
  """                    if (['actions', 'edit', 'delete', 'view'].includes(v) && this.f.id) { q.set('a', this.f.id) }
                    if (v === 'shopify-boutique' && this.shB) { q.set('b', this.shB.id) }
                    if (v === 'shopify-demande' && this.shD) { q.set('d', this.shD.id) }
                    if (v === 'shopify-relier' && this.sh.relier) { q.set('relier', this.sh.relier.jeton) }""")
r("""                // /api?shopify=1 (depuis la page Shopify) : la feuille Shopify s'ouvre.
                if (new URLSearchParams(window.location.search).get('shopify')) { this.$nextTick(() => this.openShopify()) }
""", "")
r("""            openShopify() {
                if (this.kyc === 'pending') { this.sheet = 'pending'; return }
                if (this.kyc !== 'approved') { window.location.href = this.verifyUrl; return }
                this.sheet = 'shopify';
            },
""", "")
p.write_bytes(t.encode('utf-8'))
print('ok')
