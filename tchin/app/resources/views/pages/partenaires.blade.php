@php
    use App\Http\Controllers\Admin\TrustController;

    // Les mêmes logos que le bandeau de l'accueil : une seule liste, réglée
    // dans l'administration (« Confiance »). En ajouter un là-bas le fait
    // paraître ici aussi.
    $logos = TrustController::logos();

    /*
     * Autant de colonnes que de logos, jusqu'à quatre.
     *
     * Une grille de quatre colonnes pour trois logos laisse une case vide au
     * bout de la rangée, et ça se voit. Les classes sont écrites en toutes
     * lettres : Tailwind ne compile que ce qu'il lit.
     */
    $colonnes = [
        2 => 'sm:grid-cols-2',
        3 => 'sm:grid-cols-3',
        4 => 'sm:grid-cols-3 lg:grid-cols-4',
    ][min(4, max(2, count($logos)))] ?? 'sm:grid-cols-3 lg:grid-cols-4';

    $fleche = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4" aria-hidden="true"><path d="M7 17 17 7M9 7h8v8" stroke-linecap="round" stroke-linejoin="round"/></svg>';
@endphp

<x-layouts.public title="Partenaires"
                  description="Les entreprises et les plateformes qui travaillent avec Tchin. Devenir partenaire : écrivez-nous.">

    {{-- ===== HERO — les proportions de l'accueil ===== --}}
    <section class="mx-auto w-[92%] max-w-3xl pb-2 pt-8 text-center sm:pt-12 lg:pt-14">
        <h1 class="text-balance text-[2rem] leading-[1.06] tracking-tight sm:text-[2.75rem] lg:text-[3.25rem]">
            Ceux qui avancent<br><span class="grad-warm">avec nous.</span>
        </h1>

        <p class="mx-auto mt-4 max-w-xl text-pretty text-[15px] leading-relaxed text-ink/60 sm:text-base">
            Des entreprises, des plateformes et des équipes qui utilisent Tchin ou construisent avec nous.
        </p>
    </section>

    {{-- ===== ILS NOUS FONT CONFIANCE =====
         Une carte blanche en deux parts : le titre tient la gauche, les logos
         occupent la droite.

         Les filets : chaque case porte un trait à gauche et en haut, décalé
         d'un pixel vers l'extérieur — le cadre les coupe, il ne reste donc que
         les traits INTÉRIEURS. Un fond gris avec des écarts d'un pixel aurait
         été plus court à écrire, mais la case manquante d'une rangée
         incomplète serait apparue en gris. --}}
    @if ($logos)
        <section class="mx-auto w-[92%] py-12 lg:py-16">
            {{-- Aucun cadre : les logos se posent sur le motif du site, comme le
                 bandeau de l'accueil. Une carte blanche en ferait une vitrine
                 rapportée. --}}
            <div class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_minmax(0,2.4fr)] lg:items-center lg:gap-16">

                <h2 class="max-w-xs text-balance text-[1.7rem] leading-[1.15] tracking-tight sm:text-4xl">
                    Ils nous font confiance
                </h2>

                <div class="grid grid-cols-2 overflow-hidden {{ $colonnes }}">
                    @foreach ($logos as $logo)
                        <div class="-ml-px -mt-px flex items-center justify-center border-l border-t border-ink/10 px-5 py-8 sm:px-6 sm:py-10">
                            <img src="{{ $logo['url'] }}" alt="{{ $logo['nom'] ?? '' }}"
                                 class="h-8 w-auto max-w-full object-contain sm:h-10" loading="lazy" decoding="async">
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ===== DEVENIR PARTENAIRE =====
         Le bloc noir de l'accueil : le discours à gauche, la façon de nous
         joindre à droite. Rien n'est promis qui ne soit pas décidé — on
         propose d'en parler. --}}
    <section class="mx-auto w-[92%] pb-12 lg:pb-16">
        <div class="rounded-4xl bg-ink text-brand-50">
            <div class="grid gap-9 p-6 sm:p-9 lg:grid-cols-2 lg:items-center lg:gap-14 lg:p-12">

                <div>
                    <p class="text-[12px] uppercase tracking-wider text-brand-50/45">Partenariat</p>

                    <h2 class="mt-3 max-w-md text-balance text-[1.7rem] leading-[1.15] tracking-tight sm:text-4xl lg:text-[2.6rem]">
                        Devenir notre partenaire
                    </h2>

                    <p class="mt-4 max-w-md text-pretty text-[15px] leading-relaxed text-brand-50/60">
                        Vous construisez un produit qui doit encaisser en Afrique francophone, vous amenez des marchands, ou vous voyez un terrain commun&nbsp;? Écrivez-nous&nbsp;: on regarde ensemble ce qu’il y a à faire.
                    </p>
                </div>

                <div class="lg:justify-self-end">
                    <a href="{{ route('contact') }}"
                       class="group inline-flex items-center gap-2.5 rounded-full bg-brand-50 py-2.5 pl-5 pr-2.5 text-[15px] text-ink transition-colors hover:bg-brand-300">
                        Devenir partenaire
                        <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-ink text-brand-50 transition-transform group-hover:rotate-45">{!! $fleche !!}</span>
                    </a>

                    <p class="mt-4 max-w-sm text-[13px] leading-relaxed text-brand-50/45">
                        Le message part sur notre page Contact — WhatsApp ou e-mail, comme vous préférez. On répond à toute heure.
                    </p>
                </div>
            </div>
        </div>
    </section>

</x-layouts.public>
