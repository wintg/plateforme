@extends('layouts.app')
@use('Illuminate\Support\Carbon')

@section('titre', 'Configuration multi-serveur - Wintg')
@section('titre-court', 'Configuration multi-serveur')

@section('contenu')
@php
    $erreurs = $errors->multi;
    $zones = count($pdns['zones'] ?? []);
    $badges = [
        'a_jour' => ['bg-vert', 'text-texte', 'À jour'],
        'retard' => ['bg-[#e9a58c]', 'text-[#e9a58c]', 'En retard'],
        'vide' => ['bg-[#e9a58c]', 'text-[#e9a58c]', 'Aucune zone reçue'],
        'injoignable' => ['bg-rouge', 'text-red-200', 'Injoignable'],
        'coupee' => ['bg-gris-2', 'text-gris', 'Copie coupée'],
    ];
@endphp

<div x-data="actions" class="flex flex-col gap-4">

<div class="flex items-end justify-between gap-4">
    <div class="flex min-w-0 items-center gap-3">
        <span class="grid size-11 shrink-0 place-items-center rounded-xl border border-bord bg-carte text-texte">
            <x-heroicon-o-link class="size-[1.3rem]" />
        </span>
        <div class="min-w-0">
            <h1 class="text-[1.5rem] leading-tight font-semibold tracking-tight">Configuration multi-serveur</h1>
            <p class="mt-0.5 truncate font-mono text-[0.78rem] text-gris">
                {{ count($serveurs) ? count($serveurs).' serveur(s) lié(s)' : 'aucun serveur lié' }} · copie des zones DNS
            </p>
        </div>
    </div>
    <button type="button" class="bouton bouton-blanc shrink-0" x-on:click="ouvrir" data-cible="multi-fenetre">
        <x-heroicon-o-plus class="size-4" /> Ajouter un serveur
    </button>
</div>

{{-- Ce serveur : il garde les originaux et les envoie --}}
<section class="carte flex flex-col p-0">
    <div class="flex items-center gap-3 border-b border-bord px-5 py-4">
        <span class="grid size-9 shrink-0 place-items-center rounded-lg border border-bord bg-carte text-gris">
            <x-heroicon-o-server class="size-[1.1rem]" />
        </span>
        <div class="min-w-0 flex-1">
            <h2 class="text-[0.95rem] font-semibold">Ce serveur</h2>
            <p class="mt-0.5 truncate text-[0.78rem] text-gris">Il garde nos zones DNS (copiées de Hostinger) et les envoie aux serveurs liés à chaque changement.</p>
        </div>
    </div>
    <div class="liste-multi tete"><span>Nom</span><span>Adresses IP</span><span>Serveur DNS</span><span>Zones</span><span>Rôle</span></div>
    <div class="liste-multi ligne">
        <span class="truncate font-mono text-[0.86rem] font-medium">{{ $ici['nom'] ?? 'wintg' }}</span>
        <span class="flex min-w-0 flex-col gap-0.5 font-mono text-[0.76rem] text-gris">
            <span class="truncate">{{ $ici['ip'] ?? '-' }}</span>
            @if (! empty($ici['ipv6'])) <span class="truncate">{{ $ici['ipv6'] }}</span> @endif
        </span>
        <span class="flex items-center gap-1.5 text-[0.78rem]">
            @if ($pdns)
                <span class="size-[0.45rem] shrink-0 rounded-full bg-vert"></span> PowerDNS {{ $pdns['version'] }}
            @else
                <span class="size-[0.45rem] shrink-0 rounded-full bg-rouge"></span> <span class="text-red-200">Ne répond pas</span>
            @endif
        </span>
        <span class="text-[0.8rem]">{{ $zones }} zone{{ $zones > 1 ? 's' : '' }}</span>
        <span><span class="inline-flex rounded-full border border-bord bg-carte px-2.5 py-1 text-[0.72rem] text-texte">Principal</span></span>
    </div>
</section>

{{-- Les serveurs liés --}}
<section class="carte flex flex-col p-0">
    <div class="flex items-center gap-3 border-b border-bord px-5 py-4">
        <span class="grid size-9 shrink-0 place-items-center rounded-lg border border-bord bg-carte text-gris">
            <x-heroicon-o-server-stack class="size-[1.1rem]" />
        </span>
        <div class="min-w-0 flex-1">
            <h2 class="text-[0.95rem] font-semibold">Serveurs liés</h2>
            <p class="mt-0.5 truncate text-[0.78rem] text-gris">Ils reçoivent la copie des zones : si ce serveur tombe, ils peuvent répondre à sa place.</p>
        </div>
    </div>
    @if ($serveurs)
        <div class="liste-multi tete"><span>Nom</span><span>Adresses IP</span><span>Copie des zones</span><span>État</span><span></span></div>
        @foreach ($serveurs as $s)
            @php [$point, $couleur, $libelle] = $badges[$etats[$s['id']]['etat'] ?? 'injoignable']; $e = $etats[$s['id']] ?? null; @endphp
            <div class="liste-multi ligne">
                <span class="flex min-w-0 flex-col">
                    <span class="truncate text-[0.86rem] font-medium">{{ $s['nom'] }}</span>
                    <span class="truncate text-[0.7rem] text-gris-2">ajouté le {{ Carbon::createFromTimestamp($s['le'])->locale('fr')->isoFormat('D MMM YYYY') }} par {{ $s['par'] }}</span>
                </span>
                <span class="flex min-w-0 flex-col gap-0.5 font-mono text-[0.76rem] text-gris">
                    @foreach (array_filter([$s['ip4'], $s['ip6']]) as $ip) <span class="truncate">{{ $ip }}</span> @endforeach
                </span>
                <span>
                    <form method="post" action="{{ route('multi.basculer', $s['id']) }}" x-data="envoi" x-on:submit="envoyer">
                        @csrf
                        <button type="submit" x-bind:disabled="envoi" class="choix-ns py-1.5">
                            <span class="size-[0.45rem] shrink-0 rounded-full {{ $s['zones'] ? 'bg-vert' : 'bg-gris-2' }}"></span>
                            {{ $s['zones'] ? 'Activée' : 'Coupée' }}
                        </button>
                    </form>
                </span>
                <span class="flex min-w-0 items-center gap-1.5 text-[0.78rem]">
                    <span class="size-[0.45rem] shrink-0 rounded-full {{ $point }}"></span>
                    <span class="truncate {{ $couleur }}">{{ $libelle }}@if ($e && in_array($e['etat'], ['a_jour', 'retard'], true)) · {{ $e['a_jour'] }}/{{ $e['total'] }}@endif</span>
                </span>
                <span class="flex justify-end">
                    <button type="button" class="bouton bouton-petit" x-on:click="confirmer"
                            data-action="{{ route('multi.retirer', $s['id']) }}" data-methode="DELETE"
                            data-titre="Retirer {{ $s['nom'] }} ?" data-texte="Il ne recevra plus la copie des zones (les transferts lui seront refusés). Rien n’est effacé sur ce serveur-là."
                            data-bouton="Retirer" data-danger="1">Retirer</button>
                </span>
            </div>
        @endforeach
    @else
        <div class="flex items-center gap-3 px-5 py-6 text-[0.82rem] text-gris">
            <x-heroicon-o-information-circle class="size-5 shrink-0 text-gris-2" />
            Aucun serveur lié pour l’instant. Le jour où Wintg a un 2e serveur, ajoutez-le ici : il gardera une copie de toutes les zones.
        </div>
    @endif
</section>

{{-- Ajouter un serveur lié --}}
<dialog id="multi-fenetre" x-data="fenetre" class="fenetre fenetre-large" @if ($erreurs->any()) data-ouvrir-auto="1" @endif>
    <form method="post" action="{{ route('multi.ajouter') }}" x-data="envoi" x-on:submit="envoyer" class="flex flex-col gap-4" novalidate>
        @csrf
        <div class="flex items-start gap-3">
            <div class="min-w-0 flex-1">
                <h2 class="text-[1.1rem] font-semibold tracking-tight">Ajouter un serveur</h2>
                <p class="mt-0.5 text-[0.82rem] text-gris">Un autre serveur à nous, qui recevra la copie de toutes les zones.</p>
            </div>
            <button type="button" x-on:click="fermer" class="bouton bouton-petit shrink-0">Fermer</button>
        </div>
        <label class="flex min-w-0 flex-col gap-1.5">
            <span class="text-[0.78rem] text-gris">Nom</span>
            <span class="champ-boite {{ $erreurs->has('nom') ? 'faux' : '' }}">
                <x-heroicon-o-tag class="size-[1.1rem] shrink-0 text-gris-2" />
                <input type="text" name="nom" value="{{ old('nom') }}" maxlength="40" autocomplete="off" placeholder="wintg-2">
            </span>
        </label>
        <div class="grid grid-cols-2 gap-4">
            <label class="flex min-w-0 flex-col gap-1.5">
                <span class="text-[0.78rem] text-gris">Adresse IPv4</span>
                <span class="champ-boite {{ $erreurs->has('ip4') ? 'faux' : '' }}">
                    <x-heroicon-o-signal class="size-[1.1rem] shrink-0 text-gris-2" />
                    <input type="text" name="ip4" value="{{ old('ip4') }}" maxlength="15" autocomplete="off" spellcheck="false" class="font-mono" placeholder="203.0.113.10">
                </span>
            </label>
            <label class="flex min-w-0 flex-col gap-1.5">
                <span class="text-[0.78rem] text-gris">Adresse IPv6 (facultatif)</span>
                <span class="champ-boite {{ $erreurs->has('ip6') ? 'faux' : '' }}">
                    <x-heroicon-o-signal class="size-[1.1rem] shrink-0 text-gris-2" />
                    <input type="text" name="ip6" value="{{ old('ip6') }}" maxlength="45" autocomplete="off" spellcheck="false" class="font-mono" placeholder="2001:db8::10">
                </span>
            </label>
        </div>
        <div class="flex flex-col gap-1.5">
            <span class="text-[0.78rem] text-gris">Lui envoyer la copie des zones</span>
            <div class="reglage-choix">
                <label><input type="radio" name="zones" value="1" @checked(old('zones', '1') === '1')><span>Oui</span></label>
                <label><input type="radio" name="zones" value="0" @checked(old('zones') === '0')><span>Pas encore</span></label>
            </div>
        </div>
        <div class="flex flex-col gap-2 rounded-lg border border-bord bg-carte px-3 py-2.5 text-[0.78rem] text-gris">
            <span class="flex items-center gap-2 text-texte"><x-heroicon-o-command-line class="size-4 shrink-0" /> Sur l’autre serveur (PowerDNS)</span>
            <span class="font-mono text-[0.74rem] leading-relaxed whitespace-pre text-gris">secondary=yes
autosecondary=yes
pdnsutil autoprimary add {{ $ici['ip'] ?? '2.24.63.55' }} ns1.wintg.org</span>
            <span>et le port 53 ouvert pour {{ $ici['ip'] ?? '2.24.63.55' }}. Les zones arrivent alors toutes seules.</span>
        </div>
        @if ($erreurs->any())
            <p class="flex items-start gap-2 text-[0.82rem] text-red-200">
                <x-heroicon-o-exclamation-circle class="mt-0.5 size-4 shrink-0 text-rouge" /> <span>{{ $erreurs->first() }}</span>
            </p>
        @endif
        <div class="flex justify-end gap-3">
            <button type="button" x-on:click="fermer" class="bouton">Annuler</button>
            <button type="submit" x-bind:disabled="envoi" class="bouton bouton-blanc">
                <span x-show="pasEnvoi">Ajouter</span>
                <span x-show="envoi" x-cloak class="flex items-center gap-2"><x-heroicon-o-arrow-path class="size-4 animate-tourne" /> Réglage du serveur…</span>
            </button>
        </div>
    </form>
</dialog>

</div>
@endsection
