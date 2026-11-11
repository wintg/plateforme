@use('App\Support\Dns')
{{-- Changer les serveurs de noms d'un domaine (page du domaine, Administration DNS) ; composant serveursNoms --}}
@php $erreursNs = $errors->ns; @endphp
<dialog id="ns-fenetre" class="fenetre fenetre-large" @if ($erreursNs->any()) data-ouvrir-auto="1" @endif>
    <form method="post" action="{{ route('ns.modifier', $domaine) }}" x-data="envoi" x-on:submit="envoyer" class="flex flex-col gap-4" novalidate>
        @csrf
        <div class="flex items-start gap-3">
            <div class="min-w-0 flex-1">
                <h2 class="text-[1.1rem] font-semibold tracking-tight">Serveurs de noms de {{ Dns::lisible($domaine) }}</h2>
                <p class="mt-0.5 text-[0.82rem] text-gris">Ceux qui gardent la zone. Deux au moins ; le monde suit en quelques heures (jusqu’à 48 h).</p>
            </div>
            <button type="button" x-on:click="fermerNs" class="bouton bouton-petit shrink-0">Fermer</button>
        </div>
        <div class="flex flex-wrap gap-2">
            @if ($nsHostinger)
                <button type="button" x-on:click="nsRemplir" data-serveurs="{{ json_encode($nsHostinger) }}" class="choix-ns">
                    <x-heroicon-o-building-office class="size-4 shrink-0" /> Ceux de Hostinger <span class="font-mono text-gris-2">{{ implode(', ', $nsHostinger) }}</span>
                </button>
            @endif
            <button type="button" x-on:click="nsRemplir" data-serveurs="{{ json_encode($nsNotres) }}" class="choix-ns">
                <x-heroicon-o-server-stack class="size-4 shrink-0" /> Les nôtres <span class="font-mono text-gris-2">{{ implode(', ', $nsNotres) }}</span>
            </button>
        </div>
        <div class="grid grid-cols-2 gap-4">
            @foreach (['ns1', 'ns2', 'ns3', 'ns4'] as $i => $c)
                <label class="flex min-w-0 flex-col gap-1.5">
                    <span class="text-[0.78rem] text-gris">Serveur {{ $i + 1 }}{{ $i > 1 ? ' (facultatif)' : '' }}</span>
                    <span class="champ-boite {{ $erreursNs->has($c) ? 'faux' : '' }}">
                        <x-heroicon-o-server class="size-[1.1rem] shrink-0 text-gris-2" />
                        <input type="text" name="{{ $c }}" value="{{ old($c, $nsDeclares[$i] ?? '') }}" maxlength="253" autocomplete="off" spellcheck="false" class="font-mono" placeholder="{{ $i < 2 ? 'ns'.($i + 1).'.exemple.com' : '' }}">
                    </span>
                </label>
            @endforeach
        </div>
        <p class="flex items-start gap-2 rounded-lg border border-[#d97757]/30 bg-[#1b130e] px-3 py-2.5 text-[0.78rem] text-[#f1c3b0]">
            <x-heroicon-o-exclamation-triangle class="mt-0.5 size-4 shrink-0 text-[#e9a58c]" />
            Chaque serveur est interrogé avant : s’il ne garde pas la zone de ce domaine, rien n’est changé. Les nôtres reçoivent d’abord une copie à jour de la zone.
        </p>
        @if ($erreursNs->any())
            <p class="flex items-start gap-2 text-[0.82rem] text-red-200">
                <x-heroicon-o-exclamation-circle class="mt-0.5 size-4 shrink-0 text-rouge" /> <span>{{ $erreursNs->first() }}</span>
            </p>
        @endif
        <div class="flex justify-end gap-3">
            <button type="button" x-on:click="fermerNs" class="bouton">Annuler</button>
            <button type="submit" x-bind:disabled="envoi" class="bouton bouton-danger">
                <span x-show="pasEnvoi">Changer les serveurs</span>
                <span x-show="envoi" x-cloak class="flex items-center gap-2"><x-heroicon-o-arrow-path class="size-4 animate-tourne" /> Vérification…</span>
            </button>
        </div>
    </form>
</dialog>
