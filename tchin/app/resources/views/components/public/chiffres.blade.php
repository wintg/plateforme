@php
    $c = \App\Services\Chiffres::accueil();

    // Une mesure absente — base injoignable — ne s'affiche pas. Mieux vaut un
    // chiffre de moins qu'un zéro qui ment.
    // L'espace des milliers est insécable et fine : « 72 000 » ne se coupe
    // jamais en deux.
    $valeur = fn (?array $m) => $m ? number_format($m['affiche'], 0, ',', "\u{202F}") : null;
@endphp

@if ($c['marchands'])
    <section class="mx-auto w-[92%] py-10 lg:py-14">
        <div class="flex flex-col gap-8 lg:flex-row lg:items-center lg:justify-between lg:gap-16">

            <h2 class="max-w-md text-balance text-[1.7rem] leading-[1.15] tracking-tight sm:text-4xl">
                Nous propulsons la croissance de
                <span class="grad-warm">{{ $c['marchands']['plus'] ? 'plus de ' : '' }}{{ $valeur($c['marchands']) }} marchands</span>.
            </h2>

            {{-- Deux mesures seulement : le nombre de marchands est déjà dans la
                 phrase, le répéter ne dirait rien de neuf. --}}
            <div class="grid shrink-0 grid-cols-2 gap-6 sm:gap-12">
                @foreach ([['operations', 'transactions'], ['volume', 'F CFA de volume']] as [$cle, $libelle])
                    <div>
                        {{-- « plus de » en petit, devant : c'est le nombre qu'on
                             lit. Du même corps, les deux ne tenaient pas sur une
                             ligne de téléphone. --}}
                        @if ($c[$cle]['plus'])
                            <span class="block text-[0.7273rem] leading-none text-ink/45">plus de</span>
                        @endif
                        <p class="mt-0.5 whitespace-nowrap text-3xl leading-none tracking-tight text-brand-500 sm:text-4xl">{{ $valeur($c[$cle]) }}</p>
                        <p class="mt-2 text-sm text-ink/60">{{ $libelle }}</p>
                        <p class="text-[0.7273rem] text-ink/40">ces {{ $c['jours'] }} derniers jours</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endif
