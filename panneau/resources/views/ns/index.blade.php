@extends('layouts.app')
@use('App\Support\Dns')
@use('App\Support\ServeursNoms')

@section('titre', 'Serveurs de noms - Wintg')
@section('titre-court', 'Serveurs de noms')

@section('contenu')
@php
    $erreurs = $errors->ns;
    $couleurs = ['Hostinger' => 'border-[#1d3a29] bg-[#0e1b13] text-[#c9f5da]', 'Cloudflare' => 'border-bord text-texte', 'Autre' => 'border-[#d97757]/40 text-[#e9a58c]', '?' => 'border-bord text-gris-2'];
@endphp

<div x-data="serveursNoms" class="flex flex-col gap-4">

<div class="flex items-end justify-between gap-4">
    <div class="flex min-w-0 items-center gap-3">
        <span class="grid size-11 shrink-0 place-items-center rounded-xl border border-bord bg-carte text-texte">
            <x-heroicon-o-server class="size-[1.3rem]" />
        </span>
        <div class="min-w-0">
            <h1 class="text-[1.5rem] leading-tight font-semibold tracking-tight">Serveurs de noms</h1>
            <p class="mt-0.5 truncate font-mono text-[0.78rem] text-gris">
                {{ $domaines === null ? 'liste illisible' : count($domaines).' domaine(s) · déclarés chez Hostinger' }}
            </p>
        </div>
    </div>
    <span class="flex shrink-0 items-center gap-1.5 text-[0.72rem] text-gris">
        <x-heroicon-o-shield-check class="size-4" /> Chaque serveur tapé est vérifié : il doit exister
    </span>
</div>

@if ($domaines === null)
    <div class="flex items-center gap-3 rounded-xl border border-rouge/30 bg-[#1b0e0e] px-4 py-3 text-[0.82rem] text-red-200">
        <x-heroicon-o-exclamation-triangle class="size-5 shrink-0 text-rouge" />
        Hostinger ne répond pas, ou le jeton Hostinger manque (volet Claude › Connecteurs).
    </div>
@else
    <section class="carte flex flex-col p-0">
        <div class="flex items-center gap-3 border-b border-bord px-5 py-4">
            <span class="grid size-9 shrink-0 place-items-center rounded-lg border border-bord bg-carte text-gris">
                <x-heroicon-o-list-bullet class="size-[1.1rem]" />
            </span>
            <div class="min-w-0 flex-1">
                <h2 class="text-[0.95rem] font-semibold">Domaines</h2>
                <p class="mt-0.5 truncate text-[0.78rem] text-gris">Les serveurs qui gardent la zone DNS de chaque domaine. Avec ceux de Hostinger, tout se règle dans Administration DNS.</p>
            </div>
        </div>
        <div class="liste-ns tete"><span>Domaine</span><span>Serveurs de noms</span><span>Géré par</span><span>Transfert</span><span></span></div>
        @foreach ($domaines as $d)
            <div class="liste-ns ligne">
                <a href="{{ route('dns.domaine', $d['domaine']) }}" class="truncate font-mono text-[0.86rem] font-medium transition hover:text-white">{{ Dns::lisible($d['domaine']) }}</a>
                <span class="flex min-w-0 flex-wrap gap-x-3 gap-y-0.5 font-mono text-[0.76rem] text-gris">
                    @forelse ($d['serveurs'] as $s)
                        <span class="truncate">{{ $s }}</span>
                    @empty
                        <span class="text-gris-2">{{ $d['lu'] ? 'aucun' : 'illisible' }}</span>
                    @endforelse
                </span>
                <span><span class="inline-flex rounded-full border px-2.5 py-1 text-[0.72rem] {{ $couleurs[$d['fournisseur']] }}">{{ $d['fournisseur'] === '?' ? '-' : $d['fournisseur'] }}</span></span>
                <span class="flex items-center gap-1.5 text-[0.78rem] {{ $d['verrouille'] ? 'text-gris' : 'text-[#e9a58c]' }}">
                    @if ($d['verrouille'])
                        <x-heroicon-o-lock-closed class="size-4 shrink-0" /> Bloqué
                    @else
                        <x-heroicon-o-lock-open class="size-4 shrink-0" /> Ouvert
                    @endif
                </span>
                <span class="flex justify-end">
                    <button type="button" class="bouton bouton-petit" x-on:click="ouvrir" @disabled(! $d['lu'])
                            data-action="{{ route('ns.modifier', $d['domaine']) }}" data-domaine="{{ Dns::lisible($d['domaine']) }}"
                            data-serveurs="{{ json_encode($d['serveurs'], JSON_UNESCAPED_SLASHES) }}"
                            data-hostinger="{{ json_encode(ServeursNoms::paireHostinger($d['domaine']), JSON_UNESCAPED_SLASHES) }}">
                        Modifier
                    </button>
                </span>
            </div>
        @endforeach
    </section>
@endif

{{-- Changer les serveurs de noms d'un domaine --}}
<dialog id="ns-fenetre" class="fenetre fenetre-large" @if ($erreurs->any()) data-ouvrir-auto="1" @endif>
    <form method="post" action="{{ old('domaine') ? route('ns.modifier', old('domaine')) : '' }}" x-data="envoi" x-on:submit="envoyer" class="flex flex-col gap-4" novalidate>
        @csrf
        <div class="flex items-start gap-3">
            <div class="min-w-0 flex-1">
                <h2 data-titre-fenetre class="text-[1.1rem] font-semibold tracking-tight">Serveurs de noms{{ old('domaine') ? ' de '.Dns::lisible(old('domaine')) : '' }}</h2>
                <p class="mt-0.5 text-[0.82rem] text-gris">Deux au moins. Le monde entier suit en quelques heures (jusqu’à 48 h).</p>
            </div>
            <button type="button" x-on:click="fermerFenetre" class="bouton bouton-petit shrink-0">Fermer</button>
        </div>
        <div class="grid grid-cols-2 gap-4">
            @foreach (['ns1', 'ns2', 'ns3', 'ns4'] as $i => $c)
                <label class="flex min-w-0 flex-col gap-1.5">
                    <span class="text-[0.78rem] text-gris">Serveur {{ $i + 1 }}{{ $i > 1 ? ' (facultatif)' : '' }}</span>
                    <span class="champ-boite {{ $erreurs->has($c) ? 'faux' : '' }}">
                        <x-heroicon-o-server class="size-[1.1rem] shrink-0 text-gris-2" />
                        <input type="text" name="{{ $c }}" value="{{ old($c) }}" maxlength="253" autocomplete="off" spellcheck="false" class="font-mono" placeholder="{{ $i < 2 ? 'ns'.($i + 1).'.exemple.com' : '' }}">
                    </span>
                </label>
            @endforeach
        </div>
        {{-- Chez Hostinger, chaque domaine n'est connu que de SA paire : on remet celle vue pour ce domaine --}}
        <button type="button" x-on:click="hostinger" data-bouton-hostinger data-serveurs="{{ old('domaine') ? json_encode(ServeursNoms::paireHostinger(old('domaine'))) : '[]' }}"
                class="flex items-center gap-2 self-start rounded-lg border border-bord px-3 py-2 text-[0.78rem] text-gris transition hover:text-texte">
            <x-heroicon-o-arrow-uturn-left class="size-4" /> Remettre ceux de Hostinger <span data-paire class="font-mono text-gris-2"></span>
        </button>
        <p class="flex items-start gap-2 rounded-lg border border-[#d97757]/30 bg-[#1b130e] px-3 py-2.5 text-[0.78rem] text-[#f1c3b0]">
            <x-heroicon-o-exclamation-triangle class="mt-0.5 size-4 shrink-0 text-[#e9a58c]" />
            Chaque serveur est interrogé avant : s’il ne connaît pas la zone du domaine, le changement est refusé. Avec d’autres serveurs que ceux de Hostinger, la page Administration DNS ne commande plus ce domaine.
        </p>
        @if ($erreurs->any())
            <p class="flex items-start gap-2 text-[0.82rem] text-red-200">
                <x-heroicon-o-exclamation-circle class="mt-0.5 size-4 shrink-0 text-rouge" /> <span>{{ $erreurs->first() }}</span>
            </p>
        @endif
        <div class="flex justify-end gap-3">
            <button type="button" x-on:click="fermerFenetre" class="bouton">Annuler</button>
            <button type="submit" x-bind:disabled="envoi" class="bouton bouton-danger">
                <span x-show="pasEnvoi">Changer les serveurs</span>
                <span x-show="envoi" x-cloak class="flex items-center gap-2"><x-heroicon-o-arrow-path class="size-4 animate-tourne" /> Envoi à Hostinger…</span>
            </button>
        </div>
    </form>
</dialog>

</div>
@endsection
