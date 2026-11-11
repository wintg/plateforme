@extends('layouts.app')
@use('App\Support\Adresses')

@section('titre', 'Adresses IP - Wintg')
@section('titre-court', 'Adresses IP')

@section('contenu')
@php
    $bloquees = $etat['bloquees'] ?? [];
    $confiance = $etat['confiance'] ?? [];
    $badge = 'rounded-full border border-bord px-2.5 py-1 text-gris';
@endphp

<div x-data="actions" class="flex flex-col gap-4">

<div class="flex items-end justify-between gap-4">
    <div class="flex min-w-0 items-center gap-3">
        <span class="grid size-11 shrink-0 place-items-center rounded-xl border border-bord bg-carte text-texte">
            <x-heroicon-o-signal class="size-[1.3rem]" />
        </span>
        <div class="min-w-0">
            <h1 class="text-[1.5rem] leading-tight font-semibold tracking-tight">Adresses IP</h1>
            <p class="mt-0.5 truncate font-mono text-[0.78rem] text-gris">
                {{ count($adresses) }} adresse(s) · {{ count($bloquees) }} bloquée(s) · {{ $lu ? 'lues '.$lu->locale('fr')->diffForHumans() : 'pas encore lues sur le serveur' }}
            </p>
        </div>
    </div>
    <span class="flex shrink-0 items-center gap-1.5 text-[0.72rem] text-gris">
        <x-heroicon-o-shield-check class="size-4" /> Les adresses de ce serveur ne peuvent jamais être bloquées
    </span>
</div>

@if (! $etat)
    <div class="flex items-center gap-3 rounded-xl border border-bord bg-carte px-4 py-3 text-[0.82rem] text-gris">
        <x-heroicon-o-information-circle class="size-5 shrink-0" /> Le serveur n’a pas encore envoyé ses adresses.
    </div>
@endif

{{-- Les adresses du serveur : une carte par version, de même hauteur --}}
<div class="grid grid-cols-2 gap-4">
    @foreach ($adresses as $v => $a)
        <section class="carte flex flex-col">
            <div class="mb-4 flex items-start gap-3">
                <span class="grid size-9 shrink-0 place-items-center rounded-lg border border-bord bg-carte text-gris">
                    <x-heroicon-o-server-stack class="size-[1.1rem]" />
                </span>
                <div class="min-w-0 flex-1">
                    <h2 class="text-[0.95rem] font-semibold">IPv{{ $v }}</h2>
                    <p class="mt-0.5 truncate text-[0.78rem] text-gris">{{ $v === 4 ? 'L’adresse principale, celle que tout le monde connaît.' : 'La nouvelle génération d’adresses, de plus en plus utilisée.' }}</p>
                </div>
                <span class="shrink-0 {{ $badge }} font-mono text-[0.72rem]">{{ $a['interface'] }}</span>
            </div>
            <p class="mb-3 truncate font-mono text-[1.3rem] font-semibold tracking-tight">{{ $a['adresse'] }}</p>
            <dl class="flex flex-col divide-y divide-bord">
                <div class="flex items-center justify-between gap-4 py-2 text-[0.8rem]">
                    <dt class="shrink-0 text-gris">Réseau</dt><dd class="truncate font-mono text-[0.76rem]">{{ $a['adresse'] }}/{{ $a['prefixe'] }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4 py-2 text-[0.8rem]">
                    <dt class="shrink-0 text-gris">Passerelle</dt><dd class="truncate font-mono text-[0.76rem]">{{ $a['passerelle'] ?? '-' }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4 py-2 text-[0.8rem]">
                    <dt class="shrink-0 text-gris">Nom inverse</dt>
                    <dd class="flex min-w-0 items-center gap-2">
                        <span class="truncate font-mono text-[0.76rem]">{{ $a['ptr'] ?? '-' }}</span>
                        @if ($a['ptr'])
                            <span class="shrink-0 rounded-full border px-2 py-0.5 text-[0.66rem] {{ $a['confirme'] ? 'border-[#1d3a29] text-[#c9f5da]' : 'border-[#d97757]/40 text-[#e9a58c]' }}">{{ $a['confirme'] ? 'confirmé' : 'non confirmé' }}</span>
                        @endif
                    </dd>
                </div>
                <div class="flex items-start justify-between gap-4 py-2 text-[0.8rem]">
                    <dt class="shrink-0 text-gris">Domaines ici</dt>
                    <dd class="flex min-w-0 flex-wrap justify-end gap-1.5">
                        @forelse ($a['domaines'] as $dom)
                            <a href="{{ route('dns.domaine', $dom) }}" class="badge-httpd font-mono transition hover:text-texte">{{ App\Support\Dns::lisible($dom) }}</a>
                        @empty
                            <span class="text-gris-2">aucun</span>
                        @endforelse
                    </dd>
                </div>
            </dl>
            <div class="mt-auto flex items-center gap-3 pt-4">
                <button type="button" class="bouton" x-on:click="ouvrir" data-cible="ptr-{{ $v }}" @disabled(! $a['id'])>Changer le nom inverse</button>
                <span class="truncate text-[0.72rem] text-gris-2">Le nom montré aux autres serveurs quand celui-ci envoie un e-mail.</span>
            </div>
        </section>

        <dialog id="ptr-{{ $v }}" x-data="fenetre" class="fenetre" @if ($errors->getBag('ptr'.$v)->any()) data-ouvrir-auto="1" @endif>
            <h2 class="text-[1.1rem] font-semibold tracking-tight">Nom inverse de {{ $a['adresse'] }}</h2>
            <p class="mt-1 text-[0.84rem] text-gris">Pour que les e-mails partis d’ici soient bien reçus, ce nom doit d’abord pointer vers cette adresse ({{ $v === 4 ? 'A' : 'AAAA' }} dans Administration DNS).</p>
            <form method="post" action="{{ route('ip.nomInverse', $v) }}" x-data="envoi" x-on:submit="envoyer" class="mt-5 flex flex-col gap-4" novalidate>
                @csrf
                <label class="flex flex-col gap-1.5">
                    <span class="text-[0.78rem] text-gris">Nom complet</span>
                    <span class="champ-boite {{ $errors->getBag('ptr'.$v)->any() ? 'faux' : '' }}">
                        <x-heroicon-o-at-symbol class="size-[1.1rem] shrink-0 text-gris-2" />
                        <input type="text" name="nom" value="{{ old('nom', $a['ptr']) }}" maxlength="253" autocomplete="off" spellcheck="false" class="font-mono" placeholder="mail.wintg.group">
                    </span>
                </label>
                @if ($errors->getBag('ptr'.$v)->any())
                    <p class="text-[0.82rem] text-red-200">{{ $errors->getBag('ptr'.$v)->first() }}</p>
                @endif
                <div class="flex justify-end gap-3">
                    <button type="button" x-on:click="fermer" class="bouton">Annuler</button>
                    <button type="submit" x-bind:disabled="envoi" class="bouton bouton-blanc">
                        <span x-show="pasEnvoi">Enregistrer</span>
                        <span x-show="envoi" x-cloak class="flex items-center gap-2"><x-heroicon-o-arrow-path class="size-4 animate-tourne" /> Envoi à Hostinger…</span>
                    </button>
                </div>
            </form>
        </dialog>
    @endforeach
</div>

{{-- Les adresses bloquées --}}
<section class="carte flex flex-col p-0">
    <div class="flex items-center gap-3 border-b border-bord px-5 py-4">
        <span class="grid size-9 shrink-0 place-items-center rounded-lg border border-bord bg-carte text-gris">
            <x-heroicon-o-no-symbol class="size-[1.1rem]" />
        </span>
        <div class="min-w-0 flex-1">
            <h2 class="text-[0.95rem] font-semibold">Adresses bloquées</h2>
            <p class="mt-0.5 truncate text-[0.78rem] text-gris">Bloquées par CrowdSec (attaques vues dans les journaux), la protection SSH, ou à la main.</p>
        </div>
        @isset($etat['communautaire'])
            <span class="shrink-0 {{ $badge }} text-[0.72rem]">+ {{ number_format($etat['communautaire'], 0, ',', ' ') }} par la liste communautaire</span>
        @endisset
        <button type="button" class="bouton bouton-blanc shrink-0" x-on:click="ouvrir" data-cible="bloquer"><x-heroicon-o-plus class="size-4" /> Bloquer une adresse</button>
    </div>
    @if ($bloquees)
        <div class="liste-ip tete"><span>Adresse</span><span>Motif</span><span>Par</span><span>Reste</span><span></span></div>
        @foreach ($bloquees as $b)
            <div class="liste-ip ligne">
                <span class="flex min-w-0 items-center gap-2">
                    <span class="truncate font-mono text-[0.84rem]">{{ $b['adresse'] }}</span>
                    @if (! empty($b['pays']))<span class="badge-httpd font-mono">{{ $b['pays'] }}</span>@endif
                </span>
                <span class="truncate text-[0.8rem] text-gris" title="{{ $b['motif'] }}">{{ Adresses::motif((string) $b['motif']) }}</span>
                <span class="text-[0.8rem]">{{ $b['source'] }}</span>
                <span class="font-mono text-[0.76rem] text-gris">{{ $b['reste'] ? preg_replace('/(\d+)\.\d+s$/', '$1s', $b['reste']) : '-' }}</span>
                <span class="flex justify-end">
                    <button type="button" class="bouton bouton-petit" x-on:click="confirmer"
                            data-action="{{ route('ip.debloquer', ['a' => $b['adresse']]) }}" data-methode="POST"
                            data-titre="Débloquer {{ $b['adresse'] }} ?" data-texte="Elle pourra de nouveau joindre le serveur. Si elle recommence, elle sera rebloquée."
                            data-bouton="Débloquer">
                        Débloquer
                    </button>
                </span>
            </div>
        @endforeach
    @else
        <p class="px-5 py-6 text-[0.84rem] text-gris">Aucune adresse bloquée en ce moment.</p>
    @endif
</section>

{{-- Les adresses de confiance --}}
<section class="carte flex flex-col p-0">
    <div class="flex items-center gap-3 border-b border-bord px-5 py-4">
        <span class="grid size-9 shrink-0 place-items-center rounded-lg border border-bord bg-carte text-gris">
            <x-heroicon-o-shield-check class="size-[1.1rem]" />
        </span>
        <div class="min-w-0 flex-1">
            <h2 class="text-[0.95rem] font-semibold">Adresses de confiance</h2>
            <p class="mt-0.5 truncate text-[0.78rem] text-gris">Jamais bloquées, même après des erreurs. Ajoutez par exemple l’adresse de votre bureau.</p>
        </div>
        <button type="button" class="bouton bouton-blanc shrink-0" x-on:click="ouvrir" data-cible="confiance"><x-heroicon-o-plus class="size-4" /> Ajouter</button>
    </div>
    <div class="liste-confiance tete"><span>Adresse</span><span>Nom</span><span></span></div>
    @foreach ($confiance as $c)
        <div class="liste-confiance ligne">
            <span class="truncate font-mono text-[0.84rem]">{{ $c['adresse'] }}</span>
            <span class="truncate text-[0.8rem] text-gris">{{ $c['nom'] ?: '-' }}</span>
            <span class="flex justify-end">
                @if ($c['protegee'])
                    <span class="badge-httpd">Toujours</span>
                @else
                    <button type="button" class="bouton bouton-petit bouton-danger" x-on:click="confirmer"
                            data-action="{{ route('ip.confiance.retirer', ['a' => $c['adresse']]) }}" data-methode="POST" data-danger="1"
                            data-titre="Retirer {{ $c['adresse'] }} ?" data-texte="Elle pourra être bloquée comme n’importe quelle autre adresse."
                            data-bouton="Retirer">
                        Retirer
                    </button>
                @endif
            </span>
        </div>
    @endforeach
</section>

{{-- Bloquer une adresse --}}
<dialog id="bloquer" x-data="fenetre" class="fenetre" @if ($errors->bloquer->any()) data-ouvrir-auto="1" @endif>
    <h2 class="text-[1.1rem] font-semibold tracking-tight">Bloquer une adresse</h2>
    <p class="mt-1 text-[0.84rem] text-gris">Elle ne pourra plus joindre aucun site du serveur pendant la durée choisie.</p>
    <form method="post" action="{{ route('ip.bloquer') }}" x-data="envoi" x-on:submit="envoyer" class="mt-5 flex flex-col gap-4" novalidate>
        @csrf
        <label class="flex flex-col gap-1.5">
            <span class="text-[0.78rem] text-gris">Adresse ou plage</span>
            <span class="champ-boite {{ $errors->bloquer->any() ? 'faux' : '' }}">
                <x-heroicon-o-no-symbol class="size-[1.1rem] shrink-0 text-gris-2" />
                <input type="text" name="adresse" value="{{ old('adresse') }}" maxlength="64" autocomplete="off" spellcheck="false" class="font-mono" placeholder="203.0.113.7 ou 203.0.113.0/24">
            </span>
        </label>
        <div class="flex flex-col gap-1.5">
            <span class="text-[0.78rem] text-gris">Pendant</span>
            <div class="reglage-choix">
                @foreach (Adresses::DUREES as $cle => $libelle)
                    <label><input type="radio" name="duree" value="{{ $cle }}" @checked(old('duree', '4h') === $cle)><span>{{ $libelle }}</span></label>
                @endforeach
            </div>
        </div>
        @if ($errors->bloquer->any())
            <p class="text-[0.82rem] text-red-200">{{ $errors->bloquer->first() }}</p>
        @endif
        <div class="flex justify-end gap-3">
            <button type="button" x-on:click="fermer" class="bouton">Annuler</button>
            <button type="submit" x-bind:disabled="envoi" class="bouton bouton-blanc">
                <span x-show="pasEnvoi">Bloquer</span>
                <span x-show="envoi" x-cloak class="flex items-center gap-2"><x-heroicon-o-arrow-path class="size-4 animate-tourne" /> Blocage…</span>
            </button>
        </div>
    </form>
</dialog>

{{-- Ajouter une adresse de confiance --}}
<dialog id="confiance" x-data="fenetre" class="fenetre" @if ($errors->confiance->any()) data-ouvrir-auto="1" @endif>
    <h2 class="text-[1.1rem] font-semibold tracking-tight">Ajouter une adresse de confiance</h2>
    <p class="mt-1 text-[0.84rem] text-gris">Elle ne sera jamais bloquée, ni par CrowdSec ni par la protection SSH.</p>
    <form method="post" action="{{ route('ip.confiance') }}" x-data="envoi" x-on:submit="envoyer" class="mt-5 flex flex-col gap-4" novalidate>
        @csrf
        <label class="flex flex-col gap-1.5">
            <span class="text-[0.78rem] text-gris">Adresse ou plage</span>
            <span class="champ-boite {{ $errors->confiance->has('adresse') ? 'faux' : '' }}" x-data="remplir">
                <x-heroicon-o-shield-check class="size-[1.1rem] shrink-0 text-gris-2" />
                <input type="text" name="adresse" value="{{ old('adresse') }}" maxlength="64" autocomplete="off" spellcheck="false" class="font-mono" placeholder="41.207.0.10">
                <button type="button" x-on:click="remplir" data-valeur="{{ $monIp }}" class="shrink-0 rounded-md border border-bord px-2 py-1 text-[0.7rem] whitespace-nowrap text-gris transition hover:text-texte">Mon adresse</button>
            </span>
            <span class="text-[0.72rem] text-gris-2">Votre adresse en ce moment : <span class="font-mono">{{ $monIp }}</span></span>
        </label>
        <label class="flex flex-col gap-1.5">
            <span class="text-[0.78rem] text-gris">Nom (pour s’en souvenir)</span>
            <span class="champ-boite {{ $errors->confiance->has('nom') ? 'faux' : '' }}">
                <input type="text" name="nom" value="{{ old('nom') }}" maxlength="40" autocomplete="off" placeholder="Bureau Lomé">
            </span>
        </label>
        @if ($errors->confiance->any())
            <p class="text-[0.82rem] text-red-200">{{ $errors->confiance->first() }}</p>
        @endif
        <div class="flex justify-end gap-3">
            <button type="button" x-on:click="fermer" class="bouton">Annuler</button>
            <button type="submit" x-bind:disabled="envoi" class="bouton bouton-blanc">
                <span x-show="pasEnvoi">Ajouter</span>
                <span x-show="envoi" x-cloak class="flex items-center gap-2"><x-heroicon-o-arrow-path class="size-4 animate-tourne" /> Ajout…</span>
            </button>
        </div>
    </form>
</dialog>

</div>
@endsection
