@php
    $fmt = fn ($n) => number_format((int) $n, 0, ',', ' ');

    /* Chaque état a sa couleur et son explication : le visiteur ne doit jamais
       avoir à deviner si son argent est parti, arrivé, ou bloqué. */
    $etats = [
        \App\Models\Envoi::EN_ATTENTE   => ['amber', 'En attente de votre paiement', 'Une demande vient d’arriver sur votre téléphone : validez-la tout de suite, elle expire au bout de quelques dizaines de secondes. Cette page se met à jour toute seule.'],
        \App\Models\Envoi::PAYE         => ['amber', 'Paiement reçu', 'Nous versons maintenant l’argent au destinataire.'],
        \App\Models\Envoi::VERSE        => ['amber', 'Versement en cours', 'L’ordre est parti vers le réseau du destinataire.'],
        \App\Models\Envoi::TERMINE      => ['green', 'Argent envoyé', 'Le destinataire a été crédité.'],
        \App\Models\Envoi::ECHOUE       => ['red',   'Envoi échoué', 'Rien n’a été prélevé sur votre compte. Vérifiez que votre compte mobile money est bien approvisionné et actif, puis réessayez.'],
        \App\Models\Envoi::A_REMBOURSER => ['amber', 'Versement en difficulté', 'Votre paiement a bien été reçu, mais le réseau du destinataire ne répond pas. Nous réessayons chaque minute pendant une heure ; passé ce délai, vous êtes remboursé automatiquement. Vous n’avez rien à faire.'],
        \App\Models\Envoi::REMBOURSE    => ['green', 'Vous avez été remboursé', 'Le versement n’a pas pu aboutir, l’argent vous a donc été rendu sur le numéro qui a payé. Le détail est ci-dessous.'],
    ];
    [$ton, $titre, $detail] = $etats[$envoi->status] ?? ['amber', $envoi->libelle(), ''];

    $tons = [
        'green' => ['bg-green-50 border-green-200', 'text-green-700'],
        'amber' => ['bg-amber-50 border-amber-200', 'text-amber-700'],
        'red'   => ['bg-red-50 border-red-200',     'text-red-600'],
    ];
@endphp

<x-layouts.public title="Suivi de l'envoi {{ $envoi->reference }}">

<div class="mx-auto max-w-lg px-4 py-10 sm:py-16"
     @if ($envoi->enCours()) x-data x-init="setTimeout(() => window.location.reload(), 12000)" @endif>

    @if ($errors->any())
        <div class="mb-5 rounded-3xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-700">
            @foreach ($errors->all() as $e)<p class="m-0">{{ $e }}</p>@endforeach
        </div>
    @endif

    {{-- ===== ÉTAT ===== --}}
    <div class="rounded-[2rem] border {{ $tons[$ton][0] }} px-6 py-7 text-center">
        <p class="text-xl {{ $tons[$ton][1] }}">{{ $titre }}</p>
        @if ($detail)
            <p class="mx-auto mt-2 max-w-xs text-sm leading-relaxed text-ink/55">{{ $detail }}</p>
        @endif
        @if ($envoi->enCours())
            <p class="mt-4 text-xs text-ink/40">Actualisation automatique…</p>
        @endif
    </div>

    {{-- ===== DÉTAIL ===== --}}
    <div class="mt-4 overflow-hidden rounded-[2rem] border border-ink/10 bg-white">
        {{-- Le numéro d'envoi : la seule chose à garder pour revenir voir. --}}
        <div class="border-b border-ink/10 bg-brand-50/60 px-6 py-5" x-data="{ copie: false }">
            <p class="text-xs uppercase tracking-[0.14em] text-ink/40">Votre numéro d’envoi</p>
            <div class="mt-1 flex items-center gap-3">
                <p class="min-w-0 flex-1 truncate text-xl tracking-[0.06em]">{{ $envoi->reference }}</p>
                <button type="button"
                        x-on:click="navigator.clipboard.writeText('{{ $envoi->reference }}'); copie = true; setTimeout(() => copie = false, 1500)"
                        class="shrink-0 rounded-full bg-ink px-4 py-2 text-xs text-brand-50 transition-colors hover:bg-brand-500">
                    <span x-show="!copie">Copier</span><span x-show="copie" x-cloak>Copié ✓</span>
                </button>
            </div>
            <p class="mt-2 text-xs leading-relaxed text-ink/45">
                Notez-le. Il vous permet de revenir à tout moment voir où en est cet envoi,
                depuis <a href="{{ route('envoi') }}" class="text-brand-500 underline underline-offset-2">la page Transfert</a>.
            </p>
        </div>

        <div class="grid grid-cols-2 divide-x divide-ink/10 border-b border-ink/10">
            <div class="px-6 py-5">
                <p class="text-xs uppercase tracking-[0.14em] text-ink/40">De</p>
                <p class="mt-1.5 truncate text-sm">{{ $nomMoyenDe }}</p>
                <p class="truncate text-xs text-ink/45">{{ $nomPaysDe }} · {{ $envoi->from_phone }}</p>
            </div>
            <div class="px-6 py-5">
                <p class="text-xs uppercase tracking-[0.14em] text-ink/40">Vers</p>
                <p class="mt-1.5 truncate text-sm">{{ $nomMoyenVers }}</p>
                <p class="truncate text-xs text-ink/45">{{ $nomPaysVers }} · {{ $envoi->to_phone }}</p>
            </div>
        </div>

        <div class="px-6 py-5 text-sm">
            <div class="flex items-center justify-between py-1.5">
                <span class="text-ink/50">Montant envoyé</span>
                <span>{{ $fmt($envoi->amount) }} FCFA</span>
            </div>
            <div class="flex items-center justify-between py-1.5">
                <span class="text-ink/50">Frais</span>
                <span>{{ $fmt($envoi->fee) }} FCFA</span>
            </div>
            @if ($envoi->status === \App\Models\Envoi::REMBOURSE)
                <div class="mt-1.5 flex items-center justify-between border-t border-ink/10 pt-3">
                    <span>Remboursé sur le {{ $envoi->from_phone }}</span>
                    <span class="text-green-700">{{ $fmt($envoi->refund_amount ?: $envoi->net) }} FCFA</span>
                </div>
                @if ($envoi->refunded_at)
                    <p class="mt-1 text-xs text-ink/45">Le {{ $envoi->refunded_at->format('d/m/Y à H:i') }}</p>
                @endif
                <p class="mt-3 rounded-2xl bg-ink/[0.04] px-4 py-3 text-xs leading-relaxed text-ink/55">
                    Les frais de service ne sont pas remboursés&nbsp;: ils ont déjà servi à payer
                    l’encaissement chez votre opérateur, qui a bien eu lieu.
                </p>
            @else
                <div class="mt-1.5 flex items-center justify-between border-t border-ink/10 pt-3">
                    <span>Reçu par le destinataire</span>
                    <span class="text-brand-500">{{ $fmt($envoi->net) }} FCFA</span>
                </div>
            @endif
        </div>
    </div>

    <div class="mt-6 text-center">
        <a href="{{ route('envoi') }}" class="text-sm text-ink/55 underline-offset-4 transition-colors hover:text-brand-500 hover:underline">
            Faire un autre envoi
        </a>
    </div>
</div>

</x-layouts.public>
