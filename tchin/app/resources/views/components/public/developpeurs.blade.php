@php
    /*
     * L'extrait, découpé en jetons colorés.
     *
     * C'est l'appel réel de POST /api/v1/payments : seul `amount` est
     * obligatoire, `env: live` produit un vrai lien de paiement. Si l'API
     * change, cet extrait change avec elle — il est la vitrine de la
     * documentation, pas une illustration.
     */
    $teintes = [
        'cmd' => 'text-brand-50',
        'pon' => 'text-brand-50/40',
        'cle' => 'text-brand-300',
        'txt' => 'text-[#8FD694]',
        'num' => 'text-[#8AB4F8]',
    ];

    $code = [
        [['curl', 'cmd'], [' -X POST ', 'pon'], ['https://tchin.tech/api/v1/payments', 'txt'], [' \\', 'pon']],
        [['  -H ', 'pon'], ['"TCHIN-PUBLIC-KEY: tchin_pk_…"', 'txt'], [' \\', 'pon']],
        [['  -H ', 'pon'], ['"TCHIN-PRIVATE-KEY: tchin_sk_…"', 'txt'], [' \\', 'pon']],
        [['  -H ', 'pon'], ['"Content-Type: application/json"', 'txt'], [' \\', 'pon']],
        [['  -d ', 'pon'], ["'{", 'pon'], [' "amount"', 'cle'], [': ', 'pon'], ['5000', 'num'], [',', 'pon']],
        [['       ', 'pon'], ['"description"', 'cle'], [': ', 'pon'], ['"Commande CMD-1042"', 'txt'], [',', 'pon']],
        [['       ', 'pon'], ['"env"', 'cle'], [': ', 'pon'], ['"live"', 'txt'], [" }'", 'pon']],
        [[' ', 'pon']],
        [['← ', 'pon'], ['{ ', 'pon'], ['"payment_url"', 'cle'], [': ', 'pon'], ['"https://tchin.tech/pay/9d3f7a21c4"', 'txt'], [' }', 'pon']],
    ];

    $lignes = collect($code)->map(fn ($l) => collect($l)
        ->map(fn ($j) => ['t' => $j[0], 'c' => $teintes[$j[1]]])->all())->all();
@endphp

<section class="mx-auto w-[92%] py-10 lg:py-16">
    <div class="overflow-hidden rounded-4xl bg-ink text-brand-50">
        <div class="grid gap-8 p-6 sm:p-9 lg:grid-cols-2 lg:items-center lg:gap-14 lg:p-12">

            {{-- ---------- Le discours ---------- --}}
            <div>
                <h2 class="max-w-md text-balance text-[1.7rem] leading-[1.15] tracking-tight sm:text-4xl">
                    Tchin a été conçu pour les développeurs
                </h2>

                <p class="mt-4 max-w-md text-pretty text-[0.9091rem] leading-relaxed text-brand-50/60">
                    Une API REST, des webhooks signés et un environnement de test.
                    Un appel suffit pour créer un paiement ; le reste de votre application
                    n’a pas à savoir quel opérateur se trouve au bout.
                </p>

                <div class="mt-7 flex flex-wrap items-center gap-3">
                    <a href="{{ config('tchin.docs_url') }}" target="_blank" rel="noopener"
                       class="group inline-flex items-center justify-center gap-2.5 rounded-full bg-brand-50 py-2.5 pl-5 pr-2.5 text-[0.9091rem] text-ink transition-colors hover:bg-brand-300">
                        Documentation
                        <span class="grid h-7 w-7 place-items-center rounded-full bg-ink text-brand-50 transition-transform group-hover:rotate-45">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path d="M7 17 17 7M9 7h8v8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </span>
                    </a>

                    <a href="{{ config('tchin.demo_url') }}" target="_blank" rel="noopener"
                       class="inline-flex items-center justify-center gap-2 rounded-full border border-brand-50/25 px-6 py-3 text-[0.9091rem] text-brand-50 transition-colors hover:border-brand-50/60">
                        Tester l’intégration
                    </a>
                </div>
            </div>

            {{-- ---------- L'éditeur ---------- --}}
            <div x-data="editeur(@js($lignes))" x-init="preparer()" x-ref="boite"
                 class="overflow-hidden rounded-3xl bg-coal ring-1 ring-brand-50/10">

                {{-- La barre de fenêtre : trois pastilles et un nom de fichier.
                     C'est ce qui fait lire le bloc comme un terminal. --}}
                <div class="flex items-center gap-2 border-b border-brand-50/10 px-4 py-3">
                    <span class="h-2.5 w-2.5 rounded-full bg-[#FF5F57]"></span>
                    <span class="h-2.5 w-2.5 rounded-full bg-[#FEBC2E]"></span>
                    <span class="h-2.5 w-2.5 rounded-full bg-[#28C840]"></span>
                    <span class="ml-2 font-mono text-[0.6667rem] text-brand-50/40">creer-un-paiement.sh</span>
                </div>

                {{-- Le cadre défile horizontalement plutôt que de replier les
                     lignes : un appel curl coupé en deux ne se lit plus. --}}
                <div class="overflow-x-auto px-4 py-4 sm:px-5">
                    <pre class="min-h-[11.8rem] font-mono text-[0.6667rem] leading-[1.9] sm:min-h-[13.4rem] sm:text-[0.7576rem]"><template x-for="(l, i) in lignes" :key="i"><div class="whitespace-pre" :class="commencee(l) ? '' : 'opacity-0'"><template x-for="(j, k) in l" :key="k"><span :class="j.c" x-text="morceau(j)"></span></template><span x-show="courante(l)" class="caret"></span></div></template></pre>
                </div>
            </div>
        </div>
    </div>
</section>

@once
    @push('scripts')
        <script>
            /*
             * Une frappe qui ne redessine rien.
             *
             * Les jetons sont posés une fois pour toutes ; seul `vus`, le nombre
             * de caractères dévoilés, bouge. Chaque jeton sait où il commence
             * (`d`), donc sait quelle part de lui-même montrer.
             */
            function editeur(lignes) {
                return {
                    lignes,
                    vus: 0,
                    total: 0,

                    preparer() {
                        let n = 0;
                        this.lignes.forEach(l => l.forEach(j => { j.d = n; n += j.t.length; }));
                        this.total = n;

                        // Moins d'animations demandées : on montre le code, point.
                        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                            this.vus = this.total;
                            return;
                        }

                        // Taper hors de l'écran ne servirait personne — et serait
                        // fini avant qu'on y arrive.
                        const oeil = new IntersectionObserver(([e]) => {
                            if (e.isIntersecting) { oeil.disconnect(); this.taper(); }
                        }, { threshold: .35 });

                        oeil.observe(this.$refs.boite);
                    },

                    taper() {
                        if (this.vus >= this.total) {
                            setTimeout(() => { this.vus = 0; this.taper(); }, 5000);
                            return;
                        }

                        this.vus++;

                        // Un temps d'arrêt en fin de ligne : c'est ce qui donne
                        // le rythme d'une vraie frappe plutôt que d'un défilement.
                        const finDeLigne = this.lignes.some(l => this.fin(l) === this.vus);
                        setTimeout(() => this.taper(), finDeLigne ? 260 : 14 + Math.random() * 22);
                    },

                    fin(l) { const d = l[l.length - 1]; return d.d + d.t.length; },
                    commencee(l) { return this.vus > l[0].d; },
                    courante(l) { return this.vus >= l[0].d && this.vus <= this.fin(l); },

                    morceau(j) {
                        const reste = this.vus - j.d;
                        return reste <= 0 ? '' : (reste >= j.t.length ? j.t : j.t.slice(0, reste));
                    },
                };
            }
        </script>
    @endpush
@endonce
