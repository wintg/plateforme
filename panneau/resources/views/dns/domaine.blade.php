@extends('layouts.app')
@use('App\Support\Dns')
@use('App\Http\Controllers\DnsController')
@use('Illuminate\Support\Carbon')

@section('titre', $domaine.' - Administration DNS - Wintg')
@section('titre-court', 'Administration DNS')
@section('titre-court-2', Dns::lisible($domaine))

@section('contenu')
@php
    $types = collect($lignes ?? [])->pluck('type')->unique()->values();
    $erreurs = $errors->dns;
    $modif = (bool) old('ancien');
    $fin = ! empty($fiche['expire']) ? Carbon::parse($fiche['expire']) : null;
@endphp

<div x-data="actions">
<div x-data="dns" data-exemples="{{ json_encode(Dns::EXEMPLES, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}" class="flex flex-col gap-4">

    <div class="flex items-end justify-between gap-4">
        <div class="flex min-w-0 items-center gap-3">
            <a href="{{ route('dns') }}" aria-label="Tous les domaines" class="grid size-11 shrink-0 place-items-center rounded-xl border border-bord bg-carte text-gris transition hover:text-texte">
                <x-heroicon-o-arrow-left class="size-[1.2rem]" />
            </a>
            <div class="min-w-0">
                <h1 class="truncate font-mono text-[1.5rem] leading-tight font-semibold tracking-tight">{{ Dns::lisible($domaine) }}</h1>
                <p class="mt-0.5 truncate font-mono text-[0.78rem] text-gris">
                    {{ $lignes === null ? 'zone illisible' : count($lignes).' enregistrement(s)' }} · serveurs DNS : {{ $serveurs ? implode(', ', $serveurs) : 'aucun' }}
                </p>
            </div>
        </div>
        <div class="flex shrink-0 items-center gap-2 text-[0.72rem]">
            <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 {{ $chezHostinger ? 'border-[#1d3a29] bg-[#0e1b13] text-[#c9f5da]' : 'border-[#d97757]/40 text-[#e9a58c]' }}">
                <span class="size-[0.4rem] rounded-full {{ $chezHostinger ? 'bg-vert' : 'bg-[#e9a58c]' }}"></span>
                {{ $chezHostinger ? 'Zone active chez Hostinger' : 'Serveurs DNS ailleurs' }}
            </span>
            @if ($lignes !== null && ! $plan)
                <span class="inline-flex items-center gap-1.5 rounded-full border border-[#1d3a29] bg-[#0e1b13] px-2.5 py-1 text-[#c9f5da]">
                    <x-heroicon-o-check class="size-3.5" /> Sur ce serveur
                </span>
            @endif
            @if ($fin)
                <span class="badge-httpd">Expire le {{ $fin->locale('fr')->isoFormat('D MMM YYYY') }}</span>
            @endif
        </div>
    </div>

    {{-- « Mettre sur ce serveur » : le site (@, www, *) pointe ici en un clic ; les e-mails ne bougent pas --}}
    @if ($lignes !== null && $plan)
        @php
            $ici = $ailleurs === [$ip['A']];
            $etapes = array_map(fn ($e) => Dns::decrirePlan($e), $plan);
        @endphp
        <section class="carte flex items-center gap-5">
            <span class="grid size-11 shrink-0 place-items-center rounded-xl border border-bord bg-carte text-texte">
                <x-heroicon-o-arrow-right-end-on-rectangle class="size-[1.3rem]" />
            </span>
            <div class="min-w-0 flex-1">
                <h2 class="text-[0.95rem] font-semibold">{{ $ici ? 'Presque sur ce serveur' : 'Ce domaine n’est pas sur ce serveur' }}</h2>
                <p class="mt-0.5 truncate text-[0.78rem] text-gris">
                    {{ $ici ? 'Il reste à compléter :' : 'Il pointe vers '.($ailleurs ? implode(', ', $ailleurs) : 'aucune adresse').'. Ce bouton change :' }}
                    {{ count($plan) }} enregistrement(s), TTL 5 min. Les e-mails ne bougent pas.
                </p>
                <div class="mt-2.5 flex flex-wrap gap-1.5">
                    @foreach ($etapes as $e)
                        <span class="badge-httpd font-mono">{{ $e }}</span>
                    @endforeach
                </div>
                @unless ($siteCaddy)
                    <p class="mt-2.5 flex items-center gap-1.5 text-[0.74rem] text-[#e9a58c]">
                        <x-heroicon-o-exclamation-triangle class="size-4 shrink-0" />
                        Aucun site n’existe encore pour ce domaine dans Configuration httpd : les visiteurs verront une erreur tant qu’il n’est pas créé.
                    </p>
                @endunless
            </div>
            <button type="button" class="bouton bouton-blanc shrink-0" x-on:click="confirmer" @disabled(! $chezHostinger)
                    data-action="{{ route('dns.ceServeur', $domaine) }}" data-methode="POST"
                    data-titre="Mettre {{ Dns::lisible($domaine) }} sur ce serveur ?"
                    data-texte="{{ $siteCaddy ? '' : 'Attention : aucun site n’existe encore pour ce domaine sur ce serveur, les visiteurs verront une erreur tant qu’il n’est pas créé. ' }}{{ implode(' · ', $etapes) }}. Les e-mails ne changent pas, et Hostinger garde une sauvegarde de la zone pour revenir en arrière."
                    data-bouton="Mettre sur ce serveur" @unless ($siteCaddy) data-danger="1" @endunless>
                <x-heroicon-o-arrow-right-end-on-rectangle class="size-4" /> Mettre sur ce serveur
            </button>
        </section>
    @endif

    @unless ($chezHostinger)
        <div class="flex items-center gap-3 rounded-xl border border-[#d97757]/30 bg-[#1b130e] px-4 py-3 text-[0.82rem] text-[#f1c3b0]">
            <x-heroicon-o-exclamation-triangle class="size-5 shrink-0 text-[#e9a58c]" />
            Les serveurs DNS de ce domaine ne sont pas ceux de Hostinger : cette zone ne sert pas tant qu’ils ne sont pas changés.
        </div>
    @endunless
    @if ($lignes === null)
        <div class="flex items-center gap-3 rounded-xl border border-rouge/30 bg-[#1b0e0e] px-4 py-3 text-[0.82rem] text-red-200">
            <x-heroicon-o-exclamation-triangle class="size-5 shrink-0 text-rouge" /> {{ $erreurZone ?: 'Zone illisible.' }}
        </div>
    @endif

    <section class="carte flex flex-col p-0">
        <div class="flex items-center gap-3 border-b border-bord px-5 py-4">
            <span class="grid size-9 shrink-0 place-items-center rounded-lg border border-bord bg-carte text-gris">
                <x-heroicon-o-list-bullet class="size-[1.1rem]" />
            </span>
            <div class="min-w-0 flex-1">
                <h2 class="text-[0.95rem] font-semibold">Enregistrements</h2>
                <p class="mt-0.5 truncate text-[0.78rem] text-gris">Où vont le site, les e-mails et les sous-domaines.</p>
            </div>
            <div class="flex shrink-0 items-center gap-1 rounded-lg border border-bord bg-carte p-1">
                <button type="button" class="filtre-dns actif" data-type="" x-on:click="filtrer">Tous</button>
                @foreach ($types as $t)
                    <button type="button" class="filtre-dns" data-type="{{ $t }}" x-on:click="filtrer">{{ $t }}</button>
                @endforeach
            </div>
            <button type="button" x-on:click="ouvrirAjout" class="bouton bouton-blanc shrink-0" @disabled($lignes === null)>
                <x-heroicon-o-plus class="size-4" /> Ajouter
            </button>
        </div>
        <div class="liste-zone tete">
            <span>Nom</span><span>Type</span><span>Valeur</span><span>TTL</span><span></span>
        </div>
        @forelse ($lignes ?? [] as $l)
            @php $vue = Dns::afficher($l['type'], $l['valeur']); $cle = DnsController::encoder($l); @endphp
            <div class="liste-zone ligne {{ $l['desactive'] ? 'opacity-50' : '' }}" data-type="{{ $l['type'] }}">
                <span class="flex min-w-0 flex-col">
                    <span class="truncate font-mono text-[0.86rem]">{{ $l['nom'] }}</span>
                    <span class="truncate font-mono text-[0.7rem] text-gris-2">{{ $l['nom'] === '@' ? $domaine : $l['nom'].'.'.$domaine }}</span>
                </span>
                <span><span class="badge-httpd font-mono">{{ $l['type'] }}</span></span>
                <span class="min-w-0 truncate font-mono text-[0.8rem]" title="{{ $vue }}">{{ $vue }}</span>
                <span class="text-[0.8rem] text-gris">{{ Dns::TTL[$l['ttl']] ?? $l['ttl'].' s' }}</span>
                <span class="flex justify-end gap-2">
                    <button type="button" class="bouton bouton-petit" x-on:click="ouvrirModif"
                            data-nom="{{ $l['nom'] }}" data-type="{{ $l['type'] }}" data-valeur="{{ $vue }}" data-ttl="{{ $l['ttl'] }}" data-ancien="{{ $cle }}">
                        Modifier
                    </button>
                    <button type="button" class="bouton bouton-petit bouton-danger" x-on:click="confirmer"
                            data-action="{{ route('dns.supprimer', [$domaine, 'e' => $cle]) }}" data-methode="POST" data-danger="1"
                            data-titre="Supprimer « {{ $l['type'] }} {{ $l['nom'] }} » ?"
                            data-texte="{{ mb_strimwidth($vue, 0, 160, '…') }} - Hostinger garde une sauvegarde de la zone."
                            data-bouton="Supprimer">
                        Supprimer
                    </button>
                </span>
            </div>
        @empty
            @if ($lignes !== null)
                <p class="px-5 py-6 text-[0.84rem] text-gris">Aucun enregistrement.</p>
            @endif
        @endforelse
    </section>

    <div class="grid grid-cols-2 gap-4">
        <section class="carte flex flex-col">
            <div class="mb-4 flex items-start gap-3">
                <span class="grid size-9 shrink-0 place-items-center rounded-lg border border-bord bg-carte text-gris">
                    <x-heroicon-o-clock class="size-[1.1rem]" />
                </span>
                <div class="min-w-0 flex-1">
                    <h2 class="text-[0.95rem] font-semibold">Sauvegardes de la zone</h2>
                    <p class="mt-0.5 truncate text-[0.78rem] text-gris">Faites par Hostinger à chaque changement (10 dernières).</p>
                </div>
            </div>
            <div class="flex flex-col">
                @forelse ($sauvegardes as $s)
                    @php $quand = $s['date'] ? Carbon::parse($s['date'])->locale('fr')->isoFormat('D MMM YYYY [à] HH:mm') : '?'; @endphp
                    <div class="flex items-center gap-3 border-t border-bord py-2.5 first:border-t-0 first:pt-0">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-[0.82rem]">{{ $quand }}</p>
                            <p class="truncate text-[0.72rem] text-gris-2">Avant : {{ mb_strtolower($s['raison']) }}</p>
                        </div>
                        <button type="button" class="bouton bouton-petit" x-on:click="confirmer"
                                data-action="{{ route('dns.restaurer', [$domaine, $s['id']]) }}" data-methode="POST"
                                data-titre="Remettre la zone du {{ $quand }} ?"
                                data-texte="Tous les enregistrements redeviennent comme à ce moment-là."
                                data-bouton="Remettre">
                            Remettre
                        </button>
                    </div>
                @empty
                    <p class="text-[0.8rem] text-gris">Aucune pour l’instant.</p>
                @endforelse
            </div>
        </section>

        <section class="carte flex flex-col">
            <div class="mb-4 flex items-start gap-3">
                <span class="grid size-9 shrink-0 place-items-center rounded-lg border border-bord bg-carte text-gris">
                    <x-heroicon-o-server-stack class="size-[1.1rem]" />
                </span>
                <div class="min-w-0 flex-1">
                    <h2 class="text-[0.95rem] font-semibold">Mettre un site sur ce serveur</h2>
                    <p class="mt-0.5 truncate text-[0.78rem] text-gris">Les trois enregistrements à avoir, puis Caddy fait le certificat seul.</p>
                </div>
            </div>
            <dl class="flex flex-col divide-y divide-bord">
                @foreach ([['A', '@', $ip['A']], ['AAAA', '@', $ip['AAAA']], ['CNAME', 'www', $domaine.'.']] as [$t, $n, $v])
                    <div class="flex items-center gap-3 py-2.5 text-[0.8rem] first:pt-0">
                        <dt class="w-[3.5rem] shrink-0"><span class="badge-httpd font-mono">{{ $t }}</span></dt>
                        <dd class="w-[3rem] shrink-0 font-mono text-gris">{{ $n }}</dd>
                        <dd class="min-w-0 flex-1 truncate font-mono">{{ $v }}</dd>
                    </div>
                @endforeach
            </dl>
            <p class="mt-auto pt-3 text-[0.72rem] text-gris-2">Changez-les juste avant de déplacer un site : avec un TTL de 5 min, tout le monde suit vite.</p>
        </section>
    </div>

    {{-- Ajouter ou modifier un enregistrement --}}
    <dialog id="dns-fenetre" class="fenetre fenetre-large" @if ($erreurs->any()) data-ouvrir-auto="1" @endif>
        <form method="post" action="{{ route('dns.enregistrer', $domaine) }}" x-data="envoi" x-on:submit="envoyer" class="flex flex-col gap-4" novalidate>
            @csrf
            <input type="hidden" name="ancien" value="{{ old('ancien') }}">
            <div class="flex items-start gap-3">
                <div class="min-w-0 flex-1">
                    <h2 data-titre-fenetre class="text-[1.1rem] font-semibold tracking-tight">{{ $modif ? 'Modifier l’enregistrement' : 'Ajouter un enregistrement' }}</h2>
                    <p class="mt-0.5 text-[0.82rem] text-gris">Hostinger le vérifie avant de l’enregistrer.</p>
                </div>
                <button type="button" x-on:click="fermerFenetre" class="bouton bouton-petit shrink-0">Fermer</button>
            </div>

            <div class="flex flex-col gap-1.5">
                <span class="text-[0.78rem] text-gris">Type</span>
                <div class="reglage-choix" x-on:change="choisirType">
                    @foreach (Dns::TYPES as $t)
                        <label><input type="radio" name="type" value="{{ $t }}" @checked(old('type', 'A') === $t)><span class="font-mono">{{ $t }}</span></label>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-[minmax(0,1fr)_minmax(0,2fr)] gap-4">
                <label class="flex min-w-0 flex-col gap-1.5">
                    <span class="text-[0.78rem] text-gris">Nom</span>
                    <span class="champ-boite">
                        <input type="text" name="nom" value="{{ old('nom', '@') }}" maxlength="253" autocomplete="off" spellcheck="false" class="font-mono" placeholder="@ ou www">
                        <span class="max-w-[50%] shrink-0 truncate font-mono text-[0.72rem] text-gris-2">.{{ $domaine }}</span>
                    </span>
                    <span class="text-[0.72rem] text-gris-2">@ = le domaine lui-même.</span>
                </label>
                <label class="flex min-w-0 flex-col gap-1.5">
                    <span class="text-[0.78rem] text-gris">Valeur</span>
                    <span class="champ-boite">
                        <input type="text" name="valeur" value="{{ old('valeur') }}" maxlength="2100" autocomplete="off" spellcheck="false" class="font-mono" x-bind:placeholder="exemple">
                        <button type="button" x-show="estA" x-on:click="remplirIp" data-ip="{{ $ip['A'] }}" class="shrink-0 rounded-md border border-bord px-2 py-1 text-[0.7rem] text-gris transition hover:text-texte">IP de ce serveur</button>
                        <button type="button" x-show="estAAAA" x-cloak x-on:click="remplirIp" data-ip="{{ $ip['AAAA'] }}" class="shrink-0 rounded-md border border-bord px-2 py-1 text-[0.7rem] text-gris transition hover:text-texte">IPv6 de ce serveur</button>
                    </span>
                    <span class="truncate text-[0.72rem] text-gris-2">Exemple : <span class="font-mono" x-text="exemple"></span></span>
                </label>
            </div>

            <div class="flex flex-col gap-1.5">
                <span class="text-[0.78rem] text-gris">TTL (temps avant que le changement soit vu partout)</span>
                <div class="reglage-choix">
                    @foreach (Dns::TTL as $s => $libelle)
                        <label><input type="radio" name="ttl" value="{{ $s }}" @checked((int) old('ttl', 14400) === $s)><span>{{ $libelle }}</span></label>
                    @endforeach
                </div>
            </div>

            @if ($erreurs->any())
                <p class="flex items-start gap-2 text-[0.82rem] text-red-200">
                    <x-heroicon-o-exclamation-circle class="mt-0.5 size-4 shrink-0 text-rouge" /> <span class="break-words">{{ $erreurs->first() }}</span>
                </p>
            @endif

            <div class="flex justify-end gap-3 pt-1">
                <button type="button" x-on:click="fermerFenetre" class="bouton">Annuler</button>
                <button type="submit" x-bind:disabled="envoi" class="bouton bouton-blanc">
                    <span x-show="pasEnvoi">Enregistrer</span>
                    <span x-show="envoi" x-cloak class="flex items-center gap-2"><x-heroicon-o-arrow-path class="size-4 animate-tourne" /> Envoi à Hostinger…</span>
                </button>
            </div>
        </form>
    </dialog>
</div>
</div>
@endsection
