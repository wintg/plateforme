{{-- Le journal des connexions ($connexions). --}}
<div class="flex flex-col">
    <div class="grid grid-cols-[10rem_1fr_9rem_9rem_11rem] gap-4 pb-2 text-[0.72rem] text-gris-2">
        <span>Date</span><span>Identifiant</span><span>Adresse IP</span><span>Appareil</span><span class="text-right">Résultat</span>
    </div>
    @forelse ($connexions as $c)
        <div class="grid grid-cols-[10rem_1fr_9rem_9rem_11rem] items-center gap-4 border-t border-bord py-3 text-[0.84rem]">
            <span class="text-gris">@include('partials.date', ['d' => $c->created_at])</span>
            <span class="truncate font-medium">{{ $c->username_tape }}</span>
            <span class="font-mono text-[0.78rem] text-gris">{{ $c->ip }}</span>
            <span class="truncate text-gris">{{ $c->appareil() }}</span>
            <span class="flex justify-end">
                @if ($c->reussie)
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-[#1d3a29] bg-[#0e1b13] px-2.5 py-0.5 text-[0.72rem] text-[#c9f5da]">
                        <span class="size-[0.4rem] rounded-full bg-vert"></span>Connecté
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-[#3d1d1d] bg-[#1b0e0e] px-2.5 py-0.5 text-[0.72rem] text-red-200">
                        <span class="size-[0.4rem] rounded-full bg-rouge"></span>{{ $c->motifLisible() }}
                    </span>
                @endif
            </span>
        </div>
    @empty
        <p class="border-t border-bord py-6 text-center text-[0.84rem] text-gris">Aucune connexion pour l'instant.</p>
    @endforelse
</div>
