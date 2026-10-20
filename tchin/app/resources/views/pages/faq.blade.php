@php
    use App\Models\Faq;

    // La base d'abord ; si elle ne répond pas, une page d'attente plutôt
    // qu'une erreur.
    try {
        $faqs = Faq::ordonnees()->get();
    } catch (\Throwable $e) {
        $faqs = collect();
    }

    $ct = (array) config('tchin.contact', []);

    $lignes = $ct['whatsapp_lignes']
        ?? [['numero' => $ct['whatsapp'] ?? '', 'affiche' => $ct['whatsapp_display'] ?? '']];

    $nombre = $faqs->count();
@endphp

<x-layouts.public title="FAQ" description="Questions fréquentes sur Tchin : sécurité, pays couverts, paiement sans site internet, tableau de bord, retraits et environnement de test.">

    {{-- ===== HERO =====
         Les proportions du hero de l'accueil et de la page Contact. --}}
    <section class="mx-auto max-w-3xl px-5 pb-4 pt-8 text-center sm:pt-12 lg:pt-14">
        @if ($nombre)
            <div class="inline-flex items-center gap-2 rounded-full border border-ink/15 py-1 pl-1 pr-3 sm:gap-3 sm:py-1.5 sm:pl-1.5 sm:pr-4">
                <span class="grid h-6 w-6 place-items-center rounded-full bg-ink text-[12px] leading-none text-brand-50 sm:h-8 sm:w-8 sm:text-sm" aria-hidden="true">?</span>
                <span class="text-[11px] leading-none text-ink/60 sm:text-sm">{{ $nombre }} {{ $nombre > 1 ? 'questions fréquentes' : 'question fréquente' }}</span>
            </div>
        @endif

        <h1 class="mt-5 text-balance text-[2rem] leading-[1.06] tracking-tight sm:text-[2.75rem] lg:text-[3.25rem]">
            Vos questions,<br><span class="grad-warm">nos réponses.</span>
        </h1>

        <p class="mx-auto mt-4 max-w-xl text-pretty text-[15px] leading-relaxed text-ink/60 sm:text-base">
            L’essentiel sur Tchin, sans détour.
        </p>
    </section>

    {{-- ===== LES QUESTIONS =====
         Toutes les réponses visibles d'emblée : pour quelques questions, un
         accordéon ne fait que cacher ce qu'on est venu lire. La grille prend
         la largeur ; les cartes d'une même ligne gardent la même hauteur. --}}
    <section class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-10 lg:py-12">
        @if ($faqs->isEmpty())
            <div class="rounded-4xl bg-white px-6 py-12 text-center text-[15px] text-ink/55 sm:px-10">
                Les questions arrivent. En attendant, écrivez-nous : nous répondons 24h/24 et 7j/7.
            </div>
        @else
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($faqs as $i => $faq)
                    <article class="flex flex-col rounded-4xl bg-white p-6 sm:p-8">
                        <span class="text-[13px] tabular-nums text-brand-500">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                        <h2 class="mt-3 text-balance text-xl leading-snug tracking-tight">{{ $faq->question }}</h2>
                        <p class="mt-3 whitespace-pre-line text-[15px] leading-relaxed text-ink/60">{{ $faq->reponseAffichee() }}</p>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    {{-- ===== UNE AUTRE QUESTION =====
         Le bloc noir des autres pages : le texte à gauche, les deux numéros à
         droite. Noir franc, rien de posé dessus. --}}
    <section class="mx-auto max-w-7xl px-4 pb-10 sm:px-6 lg:px-10 lg:pb-16">
        <div class="rounded-4xl bg-ink text-brand-50">
            <div class="grid gap-8 p-6 sm:p-9 lg:grid-cols-2 lg:items-center lg:gap-14 lg:p-12">
                <div>
                    <h2 class="max-w-md text-balance text-[1.7rem] leading-[1.15] tracking-tight sm:text-4xl">
                        Une autre question&nbsp;?
                    </h2>
                    <p class="mt-4 max-w-md text-pretty text-[15px] leading-relaxed text-brand-50/60">
                        Écrivez-nous sur WhatsApp : nous répondons 24h/24 et 7j/7.
                    </p>
                    <a href="{{ route('contact') }}" class="mt-5 inline-flex items-center gap-1.5 text-sm text-brand-50/60 transition-colors hover:text-brand-300">
                        Tous nos contacts
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5" aria-hidden="true"><path d="M7 17 17 7M9 7h8v8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </a>
                </div>

                <div class="grid gap-3 md:grid-cols-2 lg:grid-cols-1">
                    @foreach ($lignes as $l)
                        <x-public.tuile-whatsapp :numero="$l['numero']" :affiche="$l['affiche']" />
                    @endforeach
                </div>
            </div>
        </div>
    </section>

</x-layouts.public>
