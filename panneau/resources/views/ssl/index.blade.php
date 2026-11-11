@extends('layouts.app')
@use('App\Support\Ssl')
@use('Illuminate\Support\Carbon')

@section('titre', 'Certificats SSL - Wintg')
@section('titre-court', 'Certificats SSL')

@section('contenu')
@php
    $certs = collect($etat['certificats'] ?? [])->reject(fn ($c) => $c['origine'] === 'Caddy (local)')->sortBy('jours')->values();
    $couleurs = ['ok' => 'border-[#1d3a29] bg-[#0e1b13] text-[#c9f5da]', 'bientot' => 'border-[#d97757]/40 text-[#e9a58c]', 'expire' => 'border-rouge/40 bg-[#1b0e0e] text-red-200'];
@endphp

<div x-data="actions" class="flex flex-col gap-4">

<div class="flex items-end justify-between gap-4">
    <div class="flex min-w-0 items-center gap-3">
        <span class="grid size-11 shrink-0 place-items-center rounded-xl border border-bord bg-carte text-texte"><x-heroicon-o-lock-closed class="size-[1.3rem]" /></span>
        <div class="min-w-0">
            <h1 class="text-[1.5rem] leading-tight font-semibold tracking-tight">Certificats SSL</h1>
            <p class="mt-0.5 truncate font-mono text-[0.78rem] text-gris">
                {{ $etat ? $certs->count().' certificat(s) · lu '.Carbon::parse($etat['date'])->locale('fr')->diffForHumans() : 'état illisible' }}
            </p>
        </div>
    </div>
    @if ($etat)
        <button type="button" class="bouton bouton-blanc shrink-0" x-on:click="ouvrir" data-cible="ssl-demande">
            <x-heroicon-o-plus class="size-4" /> Demander un certificat
        </button>
    @endif
</div>

@if (! $etat)
    <div class="flex items-center gap-3 rounded-xl border border-rouge/30 bg-[#1b0e0e] px-4 py-3 text-[0.82rem] text-red-200">
        <x-heroicon-o-exclamation-triangle class="size-5 shrink-0 text-rouge" /> Le serveur n’a pas encore répondu : rechargez la page dans un instant.
    </div>
@else

<section class="carte flex flex-col p-0">
    <div class="flex items-center gap-3 border-b border-bord px-5 py-4">
        <span class="grid size-9 shrink-0 place-items-center rounded-lg border border-bord bg-carte text-gris"><x-heroicon-o-shield-check class="size-[1.1rem]" /></span>
        <div class="min-w-0 flex-1">
            <h2 class="text-[0.95rem] font-semibold">Certificats</h2>
            <p class="mt-0.5 truncate text-[0.78rem] text-gris">Renouvelés automatiquement 30 jours avant la fin : rien à faire. Une alerte Telegram part si un renouvellement bloque.</p>
        </div>
    </div>
    <div class="liste-ssl tete"><span>Domaine</span><span>Émetteur</span><span>Valable jusqu’au</span><span>Reste</span><span>Renouvellement</span><span></span></div>
    @forelse ($certs as $c)
        <div class="liste-ssl ligne">
            <span class="truncate font-mono text-[0.86rem] font-medium">{{ $c['domaine'] }}</span>
            <span class="truncate text-[0.8rem]">{{ $c['emetteur'] }} <span class="text-gris-2">· {{ $c['autorite'] }}</span></span>
            <span class="text-[0.8rem]">{{ Carbon::parse($c['fin'])->locale('fr')->isoFormat('D MMM YYYY') }}</span>
            <span><span class="inline-flex rounded-full border px-2.5 py-1 text-[0.72rem] {{ $couleurs[Ssl::etatJours($c['jours'])] }}">{{ $c['jours'] < 0 ? 'expiré' : $c['jours'].' jours' }}</span></span>
            <span class="flex items-center gap-1.5 text-[0.78rem]"><x-heroicon-o-arrow-path class="size-3.5 text-vert" /> Automatique</span>
            <span class="flex justify-end">
                <button type="button" class="bouton bouton-petit" x-on:click="confirmer" data-action="{{ route('ssl.renouveler') }}?domaine={{ urlencode($c['domaine']) }}"
                        data-titre="Renouveler le certificat de {{ $c['domaine'] }} ?"
                        data-texte="Inutile en temps normal : il se renouvelle tout seul. Ici, un nouveau est demandé tout de suite (une minute environ, le site peut couper quelques secondes). Sans réponse en 80 s, l’ancien revient. Pas plus de 5 fois par semaine (limite de Let’s Encrypt)."
                        data-bouton="Renouveler maintenant">Renouveler maintenant</button>
            </span>
        </div>
    @empty
        <p class="px-5 py-4 text-[0.82rem] text-gris">Aucun certificat pour l’instant.</p>
    @endforelse
</section>

<section class="carte flex flex-col p-0">
    <div class="flex items-center gap-3 border-b border-bord px-5 py-4">
        <span class="grid size-9 shrink-0 place-items-center rounded-lg border border-bord bg-carte text-gris"><x-heroicon-o-window class="size-[1.1rem]" /></span>
        <div class="min-w-0 flex-1">
            <h2 class="text-[0.95rem] font-semibold">Sites</h2>
            <p class="mt-0.5 truncate text-[0.78rem] text-gris">Certificat automatique (gratuit) par défaut ; un certificat acheté peut être posé à la main.</p>
        </div>
    </div>
    <div class="liste-ssl-site tete"><span>Site</span><span>Domaines</span><span>Certificat</span><span></span></div>
    @foreach ($etat['sites'] as $s)
        @php $id = 'perso-'.$s['site']; $sac = $errors->getBag($id); @endphp
        <div class="liste-ssl-site ligne">
            <span class="truncate font-mono text-[0.86rem] font-medium">{{ $s['site'] }}</span>
            <span class="flex min-w-0 flex-wrap gap-x-3 font-mono text-[0.76rem] text-gris">
                @foreach ($s['domaines'] as $d)
                    <span class="{{ in_array($d, $s['sans_certificat'], true) ? 'text-[#e9a58c]' : '' }}">{{ $d }}{{ in_array($d, $s['sans_certificat'], true) ? ' (en attente)' : '' }}</span>
                @endforeach
            </span>
            <span class="truncate text-[0.8rem]">
                @if ($s['perso'])
                    Personnalisé · {{ $s['perso']['emetteur'] }} · jusqu’au {{ Carbon::parse($s['perso']['fin'])->locale('fr')->isoFormat('D MMM YYYY') }}
                @else
                    <span class="text-gris">Automatique (Let’s Encrypt)</span>
                @endif
            </span>
            <span class="flex justify-end gap-2">
                @if ($s['perso'])
                    <button type="button" class="bouton bouton-petit" x-on:click="confirmer" data-action="{{ route('ssl.automatique', $s['site']) }}"
                            data-titre="Revenir au certificat automatique ?" data-texte="Le certificat posé à la main est retiré ; Caddy en obtient un gratuit dans les minutes qui suivent." data-bouton="Revenir à l’automatique">Automatique</button>
                @endif
                <button type="button" class="bouton bouton-petit" x-on:click="ouvrir" data-cible="{{ $id }}">{{ $s['perso'] ? 'Remplacer' : 'Certificat personnalisé' }}</button>
            </span>
        </div>
        <dialog id="{{ $id }}" x-data="fenetre" class="fenetre fenetre-large" @if ($sac->any()) data-ouvrir-auto="1" @endif>
            <form method="post" action="{{ route('ssl.perso', $s['site']) }}" x-data="envoi" x-on:submit="envoyer" class="flex flex-col gap-4" novalidate>
                @csrf
                <div class="flex items-start gap-3">
                    <div class="min-w-0 flex-1">
                        <h2 class="text-[1.1rem] font-semibold tracking-tight">Certificat personnalisé · {{ $s['site'] }}</h2>
                        <p class="mt-0.5 text-[0.82rem] text-gris">Il doit couvrir {{ implode(', ', $s['domaines']) }}. Vérifié (clé, dates, noms), puis Caddy est rechargé ; si un site ne répond plus, rien ne change.</p>
                    </div>
                    <button type="button" x-on:click="fermer" class="bouton bouton-petit shrink-0">Fermer</button>
                </div>
                @foreach ([['certificat', 'Certificat et sa chaîne (PEM)', '-----BEGIN CERTIFICATE-----'], ['cle', 'Clé privée (PEM)', '-----BEGIN PRIVATE KEY-----']] as [$c, $l, $ex])
                    <label class="flex flex-col gap-1.5">
                        <span class="text-[0.78rem] text-gris">{{ $l }}</span>
                        <textarea name="{{ $c }}" rows="6" spellcheck="false" autocomplete="off" placeholder="{{ $ex }}" class="champ-zone font-mono text-[0.74rem]"></textarea>
                    </label>
                @endforeach
                @if ($sac->any())
                    <p class="flex items-start gap-2 text-[0.82rem] text-red-200"><x-heroicon-o-exclamation-circle class="mt-0.5 size-4 shrink-0 text-rouge" /> {{ $sac->first() }}</p>
                @endif
                <div class="flex justify-end gap-3">
                    <button type="button" x-on:click="fermer" class="bouton">Annuler</button>
                    <button type="submit" x-bind:disabled="envoi" class="bouton bouton-blanc">
                        <span x-show="pasEnvoi">Poser le certificat</span>
                        <span x-show="envoi" x-cloak class="flex items-center gap-2"><x-heroicon-o-arrow-path class="size-4 animate-tourne" /> Vérification…</span>
                    </button>
                </div>
            </form>
        </dialog>
    @endforeach
</section>

<dialog id="ssl-demande" x-data="fenetre" class="fenetre fenetre-large" @if ($errors->demande->any()) data-ouvrir-auto="1" @endif>
    <form method="post" action="{{ route('ssl.demander') }}" x-data="envoi" x-on:submit="envoyer" class="flex flex-col gap-4" novalidate>
        @csrf
        <div class="flex items-start gap-3">
            <div class="min-w-0 flex-1">
                <h2 class="text-[1.1rem] font-semibold tracking-tight">Demander un certificat</h2>
                <p class="mt-0.5 text-[0.82rem] text-gris">Pour un nouveau site : un domaine (exemple.com) ou un sous-domaine (boutique.exemple.com). Un site « en préparation » est créé, à régler ensuite dans Configuration httpd.</p>
            </div>
            <button type="button" x-on:click="fermer" class="bouton bouton-petit shrink-0">Fermer</button>
        </div>
        <label class="flex flex-col gap-1.5">
            <span class="text-[0.78rem] text-gris">Domaine ou sous-domaine</span>
            <span class="champ-boite {{ $errors->demande->has('domaine') ? 'faux' : '' }}">
                <x-heroicon-o-globe-alt class="size-[1.1rem] shrink-0 text-gris-2" />
                <input type="text" name="domaine" value="{{ old('domaine') }}" maxlength="253" autocomplete="off" spellcheck="false" class="font-mono" placeholder="exemple.com ou boutique.exemple.com">
            </span>
        </label>
        <div class="flex flex-col gap-1.5">
            <span class="text-[0.78rem] text-gris">Aussi www (www.exemple.com mène au site ; ignoré pour un sous-domaine)</span>
            <div class="reglage-choix">
                <label><input type="radio" name="www" value="1" @checked(old('www', '1') === '1')><span>Oui</span></label>
                <label><input type="radio" name="www" value="0" @checked(old('www') === '0')><span>Non</span></label>
            </div>
        </div>
        <p class="flex items-start gap-2 rounded-lg border border-bord bg-carte px-3 py-2.5 text-[0.78rem] text-gris">
            <x-heroicon-o-arrow-path class="mt-0.5 size-4 shrink-0" /> <span>Gratuit et renouvelé tout seul. Un sous-domaine de nos domaines est ajouté tout seul dans le DNS ; un domaine principal doit déjà pointer ici (Administration DNS › « Mettre sur ce serveur »).</span>
        </p>
        @if ($errors->demande->any())
            <p class="flex items-start gap-2 text-[0.82rem] text-red-200"><x-heroicon-o-exclamation-circle class="mt-0.5 size-4 shrink-0 text-rouge" /> {{ $errors->demande->first() }}</p>
        @endif
        <div class="flex justify-end gap-3">
            <button type="button" x-on:click="fermer" class="bouton">Annuler</button>
            <button type="submit" x-bind:disabled="envoi" class="bouton bouton-blanc">
                <span x-show="pasEnvoi">Demander</span>
                <span x-show="envoi" x-cloak class="flex items-center gap-2"><x-heroicon-o-arrow-path class="size-4 animate-tourne" /> Une minute…</span>
            </button>
        </div>
    </form>
</dialog>
@endif
</div>
@endsection
