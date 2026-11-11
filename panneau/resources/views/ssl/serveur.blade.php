@extends('layouts.app')
@use('App\Support\Ssl')
@use('Illuminate\Support\Carbon')

@section('titre', 'Certificat TLS du serveur - Wintg')
@section('titre-court', 'Certificat TLS du serveur')

@section('contenu')
@php
    $sv = $etat['serveur'] ?? [];
    $pf = $sv['postfix'] ?? [];
    $site = collect($etat['certificats'] ?? [])->firstWhere('domaine', 'wintg.org');
    $nomCert = $sv['nom_certificat'] ?? null;
    $pfCert = $sv['postfix_certificat'] ?? null;
    $branche = $nomCert && $pfCert && ($pfCert['fin'] ?? null) === ($nomCert['fin'] ?? '-') && ($pfCert['noms'] ?? []) == ($nomCert['noms'] ?? []);
    $minimum = str_contains((string) ($pf['smtpd_tls_mandatory_protocols'] ?? ''), '1.3') ? '1.3' : (str_contains((string) ($pf['smtpd_tls_mandatory_protocols'] ?? ''), '1.2') ? '1.2' : null);
    $date = fn ($c) => $c ? Carbon::parse($c['fin'])->locale('fr')->isoFormat('D MMM YYYY') : '-';
    $lignes = [
        ['Sites (HTTPS)', 'globe-alt', $site, $site ? 'Let’s Encrypt, renouvelé par Caddy' : 'aucun', $site ? 'ok' : 'attention'],
        ['E-mails (Postfix)', 'envelope', $pfCert, $branche ? 'Celui du nom du serveur, relu chaque nuit' : (Ssl::autoSigne($pfCert) ? 'Certificat d’essai auto-signé (« snakeoil ») : à remplacer' : 'Fichier posé à la main'), $branche ? 'ok' : 'attention'],
        ['Nom du serveur', 'server', $nomCert, $nomCert ? 'Let’s Encrypt, renouvelé par Caddy' : ($sv['nom'] ? 'demandé, pas encore arrivé' : 'pas encore de nom complet'), $nomCert ? 'ok' : 'attention'],
        ['Adresse IP', 'signal', $sv['ip_certificat'] ?? null, 'Certificat interne de Caddy, refait quand on s’en sert', 'neutre'],
    ];
    $points = ['ok' => 'bg-vert', 'attention' => 'bg-[#e9a58c]', 'neutre' => 'bg-gris-2'];
@endphp

<div x-data="actions" class="flex flex-col gap-4">

<div class="flex items-end justify-between gap-4">
    <div class="flex min-w-0 items-center gap-3">
        <span class="grid size-11 shrink-0 place-items-center rounded-xl border border-bord bg-carte text-texte"><x-heroicon-o-shield-check class="size-[1.3rem]" /></span>
        <div class="min-w-0">
            <h1 class="text-[1.5rem] leading-tight font-semibold tracking-tight">Certificat TLS du serveur</h1>
            <p class="mt-0.5 truncate font-mono text-[0.78rem] text-gris">
                @if ($etat) machine : {{ $sv['hote'] ?? '?' }} · nom complet : {{ $sv['nom'] ?? 'aucun' }} · lu {{ Carbon::parse($etat['date'])->locale('fr')->diffForHumans() }} @else état illisible @endif
            </p>
        </div>
    </div>
</div>

@if (! $etat)
    <div class="flex items-center gap-3 rounded-xl border border-rouge/30 bg-[#1b0e0e] px-4 py-3 text-[0.82rem] text-red-200">
        <x-heroicon-o-exclamation-triangle class="size-5 shrink-0 text-rouge" /> Le serveur n’a pas encore répondu : rechargez la page dans un instant.
    </div>
@else

<div class="grid grid-cols-3 gap-4">
    {{-- Le nom complet du serveur --}}
    <form method="post" action="{{ route('ssl.serveur.nom') }}" x-data="envoi" x-on:submit="envoyer" class="carte col-span-2 flex flex-col gap-4" novalidate>
        @csrf
        <div class="flex items-start gap-3">
            <span class="grid size-9 shrink-0 place-items-center rounded-lg border border-bord bg-carte text-gris"><x-heroicon-o-identification class="size-[1.1rem]" /></span>
            <div class="min-w-0 flex-1">
                <h2 class="text-[0.95rem] font-semibold">Nom complet du serveur</h2>
                <p class="mt-0.5 text-[0.78rem] text-gris">Ex. wintg.wintg.org. Le DNS est créé chez Hostinger s’il manque, Caddy obtient le certificat (une minute), puis les e-mails l’utilisent.</p>
            </div>
        </div>
        <div class="flex items-start gap-3">
            <span class="champ-boite flex-1 {{ $errors->nom->any() ? 'faux' : '' }}">
                <x-heroicon-o-server class="size-[1.1rem] shrink-0 text-gris-2" />
                <input type="text" name="nom" value="{{ old('nom', $suggestion) }}" maxlength="253" autocomplete="off" spellcheck="false" class="font-mono">
            </span>
            <button type="submit" x-bind:disabled="envoi" class="bouton bouton-blanc shrink-0">
                <span x-show="pasEnvoi">{{ $sv['nom'] ? 'Changer de nom' : 'Obtenir le certificat' }}</span>
                <span x-show="envoi" x-cloak class="flex items-center gap-2"><x-heroicon-o-arrow-path class="size-4 animate-tourne" /> Une minute…</span>
            </button>
        </div>
        @if ($errors->nom->any())
            <p class="flex items-start gap-2 text-[0.82rem] text-red-200"><x-heroicon-o-exclamation-circle class="mt-0.5 size-4 shrink-0 text-rouge" /> {{ $errors->nom->first() }}</p>
        @endif
        <p class="mt-auto flex items-start gap-2 rounded-lg border border-bord bg-carte px-3 py-2.5 text-[0.76rem] text-gris">
            <x-heroicon-o-information-circle class="mt-0.5 size-4 shrink-0" />
            <span>Nom annoncé par les e-mails : <span class="font-mono text-texte">{{ $pf['myhostname'] ?? '?' }}</span>. À changer avec le même nom dans
                <a href="{{ route('reglages', 'email') }}" class="text-texte underline">Réglages › E-mail</a> et
                <a href="{{ route('ip') }}" class="text-texte underline">Adresses IP › nom inverse</a>, le jour où Tchin envoie ses e-mails d’ici.</span>
        </p>
    </form>

    {{-- Versions de TLS --}}
    <form method="post" action="{{ route('ssl.serveur.protocoles') }}" x-data="envoi" x-on:submit="envoyer" class="carte flex flex-col gap-4">
        @csrf
        <div class="flex items-start gap-3">
            <span class="grid size-9 shrink-0 place-items-center rounded-lg border border-bord bg-carte text-gris"><x-heroicon-o-lock-closed class="size-[1.1rem]" /></span>
            <div class="min-w-0 flex-1">
                <h2 class="text-[0.95rem] font-semibold">Versions de TLS</h2>
                <p class="mt-0.5 text-[0.78rem] text-gris">Sites : TLS 1.2 et 1.3 (Caddy). E-mails :</p>
            </div>
        </div>
        <div class="reglage-choix">
            <label><input type="radio" name="minimum" value="1.2" @checked($minimum !== '1.3')><span>1.2 au moins</span></label>
            <label><input type="radio" name="minimum" value="1.3" @checked($minimum === '1.3')><span>1.3 seulement</span></label>
        </div>
        <p class="text-[0.72rem] text-gris-2">{{ $minimum ? 'Actuel : '.$pf['smtpd_tls_mandatory_protocols'] : 'Actuel : réglage par défaut de Postfix (TLS 1.2 et plus)' }}. 1.3 seulement peut bloquer de vieux serveurs de messagerie.</p>
        <button type="submit" x-bind:disabled="envoi" class="bouton mt-auto self-start"><span x-show="pasEnvoi">Enregistrer</span><span x-show="envoi" x-cloak>Vérification…</span></button>
    </form>
</div>

{{-- Les certificats utilisés --}}
<section class="carte flex flex-col p-0">
    <div class="flex items-center gap-3 border-b border-bord px-5 py-4">
        <span class="grid size-9 shrink-0 place-items-center rounded-lg border border-bord bg-carte text-gris"><x-heroicon-o-document-check class="size-[1.1rem]" /></span>
        <div class="min-w-0 flex-1">
            <h2 class="text-[0.95rem] font-semibold">Certificats du serveur</h2>
            <p class="mt-0.5 truncate text-[0.78rem] text-gris">Ce que le serveur présente quand on se connecte à lui en chiffré.</p>
        </div>
        @if ($nomCert && ! $branche)
            <button type="button" class="bouton bouton-blanc bouton-petit shrink-0" x-on:click="confirmer" data-action="{{ route('ssl.serveur.postfix') }}"
                    data-titre="Utiliser le certificat de {{ $sv['nom'] }} pour les e-mails ?" data-texte="Postfix le prend tout de suite (vérifié avant) et le relit chaque nuit, quand Caddy l’a renouvelé." data-bouton="Utiliser">
                Utiliser pour les e-mails
            </button>
        @endif
    </div>
    <div class="liste-tls tete"><span>Service</span><span>Certificat</span><span>Émetteur</span><span>Jusqu’au</span><span>État</span></div>
    @foreach ($lignes as [$titre, $icone, $c, $phrase, $niveau])
        <div class="liste-tls ligne">
            <span class="flex items-center gap-2 text-[0.84rem] font-medium"><x-dynamic-component :component="'heroicon-o-'.$icone" class="size-4 shrink-0 text-gris-2" /> {{ $titre }}</span>
            <span class="truncate font-mono text-[0.76rem] text-gris">{{ $c ? implode(', ', $c['noms'] ?: [$c['sujet']]) : '-' }}</span>
            <span class="truncate text-[0.8rem]">{{ $c['emetteur'] ?? '-' }}</span>
            <span class="text-[0.8rem]">{{ $date($c) }}</span>
            <span class="flex min-w-0 items-center gap-2 text-[0.78rem] {{ $niveau === 'attention' ? 'text-[#e9a58c]' : 'text-gris' }}">
                <span class="size-[0.45rem] shrink-0 rounded-full {{ $points[$niveau] }}"></span><span class="truncate">{{ $phrase }}</span>
            </span>
        </div>
    @endforeach
</section>

{{-- Essais en direct --}}
<section class="carte flex flex-col p-0">
    <div class="flex items-center gap-3 border-b border-bord px-5 py-4">
        <span class="grid size-9 shrink-0 place-items-center rounded-lg border border-bord bg-carte text-gris"><x-heroicon-o-bolt class="size-[1.1rem]" /></span>
        <div class="min-w-0 flex-1">
            <h2 class="text-[0.95rem] font-semibold">Essais de connexion</h2>
            <p class="mt-0.5 truncate text-[0.78rem] text-gris">Le serveur se connecte à lui-même, comme un visiteur ou un serveur de messagerie (toutes les 10 min au plus).</p>
        </div>
    </div>
    <div class="grid grid-cols-2 divide-x divide-bord">
        @foreach (['https' => ['Sites (port 443)', 'globe-alt'], 'smtp' => ['E-mails (port 25, STARTTLS)', 'envelope']] as $k => [$titre, $icone])
            @php $t = $sv['tests'][$k] ?? []; @endphp
            <div class="flex items-center gap-4 px-5 py-4">
                <x-dynamic-component :component="'heroicon-o-'.$icone" class="size-5 shrink-0 text-gris-2" />
                <div class="min-w-0 flex-1">
                    <p class="text-[0.84rem] font-medium">{{ $titre }}</p>
                    <p class="truncate font-mono text-[0.76rem] text-gris">{{ $t['protocole'] ?? '-' }} · {{ $t['chiffre'] ?? '-' }}</p>
                </div>
                @if (! empty($t['protocole']))
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-[#1d3a29] bg-[#0e1b13] px-2.5 py-1 text-[0.72rem] text-[#c9f5da]"><x-heroicon-o-check class="size-3.5" /> Chiffré</span>
                @else
                    <span class="inline-flex rounded-full border border-rouge/40 px-2.5 py-1 text-[0.72rem] text-red-200">Pas de réponse</span>
                @endif
            </div>
        @endforeach
    </div>
</section>

@endif
</div>
@endsection
