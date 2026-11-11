@extends('layouts.app')
@use('App\Support\Php')
@use('Illuminate\Support\Carbon')

@section('titre', 'Configuration PHP - Wintg')
@section('titre-court', 'Configuration PHP')

@section('contenu')
@php
    $versions = $etat['versions'] ?? [];
    $installees = collect($versions)->filter(fn ($v) => $v['installee']);
    $panneau = $etat['panneau'] ?? '8.4';
    $ini = $versions[$panneau]['ini'] ?? [];
    $tache = $etat['tache'] ?? null;
    $finie = $tache && ! $enCours && ! empty($tache['fin']) && abs(now()->diffInMinutes(Carbon::parse($tache['fin']))) < 30;
    $erreurs = $errors->php;
    $faille = $installees->contains(fn ($v) => strtolower($v['ini']['session.upload_progress.enabled'] ?? 'on') !== 'off');
    $noms = ['installer' => 'Installation', 'mettre_a_jour' => 'Mise à jour', 'retirer' => 'Retrait', 'extension' => 'Ajout de l’extension'];
@endphp

<div x-data="actions" class="flex flex-col gap-4">

<div class="flex items-end justify-between gap-4">
    <div class="flex min-w-0 items-center gap-3">
        <span class="grid size-11 shrink-0 place-items-center rounded-xl border border-bord bg-carte text-texte">
            <x-heroicon-o-code-bracket class="size-[1.3rem]" />
        </span>
        <div class="min-w-0">
            <h1 class="text-[1.5rem] leading-tight font-semibold tracking-tight">Configuration PHP</h1>
            <p class="mt-0.5 truncate font-mono text-[0.78rem] text-gris">
                {{ $etat ? $installees->map(fn ($v) => $v['version'])->implode(' · ') : 'état illisible' }}
                @if ($etat) · lu {{ Carbon::parse($etat['date'])->locale('fr')->diffForHumans() }} @endif
            </p>
        </div>
    </div>
    <span class="flex shrink-0 items-center gap-1.5 text-[0.72rem] {{ $faille ? 'text-red-200' : 'text-gris' }}">
        <x-heroicon-o-shield-check class="size-4" />
        {{ $faille ? 'Suivi des envois actif : faille CVE-2026-115560 ouverte' : 'Faille CVE-2026-115560 : protection en place' }}
    </span>
</div>

@if (! $etat)
    <div class="flex items-center gap-3 rounded-xl border border-rouge/30 bg-[#1b0e0e] px-4 py-3 text-[0.82rem] text-red-200">
        <x-heroicon-o-exclamation-triangle class="size-5 shrink-0 text-rouge" /> Le serveur n’a pas encore répondu : rechargez la page dans un instant.
    </div>
@else

@if ($enCours)
    <div x-data="tachePhp" data-url="{{ route('php.tache') }}" class="flex items-center gap-3 rounded-xl border border-bord bg-carte px-4 py-3 text-[0.82rem]">
        <x-heroicon-o-arrow-path class="size-5 shrink-0 animate-tourne text-gris" />
        <span>{{ $noms[$tache['action']] ?? 'Action' }} {{ $tache['action'] === 'extension' ? $tache['nom'].' (PHP '.$tache['version'].')' : 'de PHP '.$tache['version'] }} en cours, depuis {{ Carbon::parse($tache['debut'])->locale('fr')->diffForHumans() }}. La page se recharge toute seule.</span>
    </div>
@elseif ($finie)
    <div class="flex items-center gap-3 rounded-xl border px-4 py-3 text-[0.82rem] {{ $tache['etat'] === 'ok' ? 'border-[#1d3a29] bg-[#0e1b13] text-[#c9f5da]' : 'border-rouge/30 bg-[#1b0e0e] text-red-200' }}">
        @if ($tache['etat'] === 'ok') <x-heroicon-o-check-circle class="size-5 shrink-0" /> @else <x-heroicon-o-exclamation-triangle class="size-5 shrink-0" /> @endif
        <span>{{ implode(' ', $tache['messages'] ?? []) }}</span>
    </div>
@endif

{{-- Versions --}}
<div class="grid grid-cols-3 gap-4">
    @foreach ($versions as $num => $v)
        @php
            $verdict = $v['installee'] ? Php::verdict($v, $net[$num] ?? null) : null;
            $fin = $v['fin_securite'] ? Carbon::parse($v['fin_securite'])->locale('fr')->isoFormat('D MMM YYYY') : null;
        @endphp
        <section class="carte flex flex-col gap-3">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-[1.35rem] leading-none font-semibold tracking-tight">PHP {{ $num }}</h2>
                    <p class="mt-1.5 font-mono text-[0.8rem] text-gris">{{ $v['installee'] ? $v['version'] : 'pas installé' }}</p>
                </div>
                @if (! $v['installee'])
                    <span class="badge-httpd">Disponible : {{ $v['candidate'] ?? '-' }}</span>
                @elseif ($verdict === 'a_jour')
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-[#1d3a29] bg-[#0e1b13] px-2.5 py-1 text-[0.72rem] text-[#c9f5da]"><x-heroicon-o-check class="size-3.5" /> À jour et sûr</span>
                @elseif ($verdict === 'maj')
                    <span class="inline-flex rounded-full border border-[#d97757]/40 px-2.5 py-1 text-[0.72rem] text-[#e9a58c]">Mise à jour : {{ $v['candidate'] }}</span>
                @else
                    <span class="inline-flex rounded-full border border-bord px-2.5 py-1 text-[0.72rem] text-gris">{{ $net[$num] }} annoncé</span>
                @endif
            </div>
            <ul class="flex flex-col gap-1.5 text-[0.8rem] text-gris">
                <li class="flex items-center gap-2"><x-heroicon-o-globe-alt class="size-4 shrink-0 text-gris-2" />
                    <span class="truncate">Dernière publiée : <span class="font-mono text-texte">{{ $net[$num] ?? '?' }}</span> (php.net)</span></li>
                <li class="flex items-center gap-2"><x-heroicon-o-calendar class="size-4 shrink-0 text-gris-2" />
                    <span class="truncate">Correctifs de sécurité jusqu’au {{ $fin ?? '?' }}</span></li>
                @if ($v['installee'])
                    <li class="flex items-center gap-2"><x-heroicon-o-server class="size-4 shrink-0 text-gris-2" />
                        <span class="truncate">{{ $v['actif'] ? 'Service en marche' : 'Service arrêté' }} · {{ count($v['extensions']) }} extensions</span></li>
                    <li class="flex items-center gap-2"><x-heroicon-o-window class="size-4 shrink-0 text-gris-2" />
                        <span class="truncate">{{ $v['sites'] ? 'Sites : '.implode(', ', $v['sites']) : 'Aucun site' }}{{ $num === $panneau ? ' (panneau)' : '' }}</span></li>
                @endif
            </ul>
            <div class="mt-auto flex gap-2 pt-1">
                @if (! $v['installee'])
                    <button type="button" class="bouton bouton-blanc bouton-petit" x-on:click="confirmer" @disabled($enCours)
                            data-action="{{ route('php.version', [$num, 'installer']) }}" data-titre="Installer PHP {{ $num }} ?"
                            data-texte="Avec les mêmes extensions et réglages que PHP {{ $panneau }}. Quelques minutes ; aucun site n’est touché." data-bouton="Installer">
                        <x-heroicon-o-arrow-down-tray class="size-4" /> Installer
                    </button>
                @else
                    <a href="{{ route('php.fichier', [$num, 'fpm']) }}" class="bouton bouton-petit"><x-heroicon-o-document-text class="size-4" /> php.ini</a>
                    <button type="button" class="bouton bouton-petit" x-on:click="confirmer" @disabled($enCours)
                            data-action="{{ route('php.version', [$num, 'mettre-a-jour']) }}" data-titre="Mettre à jour PHP {{ $num }} ?"
                            data-texte="Les paquets PHP {{ $num }} passent à la dernière version disponible, puis PHP {{ $num }} redémarre (quelques secondes de coupure{{ $num === $panneau ? ', panneau compris' : '' }})." data-bouton="Mettre à jour">
                        <x-heroicon-o-arrow-path class="size-4" /> Mettre à jour
                    </button>
                    @if ($num !== $panneau && ! $v['sites'])
                        <button type="button" class="bouton bouton-petit" x-on:click="confirmer" @disabled($enCours)
                                data-action="{{ route('php.version', [$num, 'retirer']) }}" data-titre="Retirer PHP {{ $num }} ?"
                                data-texte="Aucun site ne s’en sert. Les paquets sont retirés ; les réglages restent dans /etc/php/{{ $num }}." data-bouton="Retirer" data-danger="1">
                            Retirer
                        </button>
                    @endif
                @endif
            </div>
        </section>
    @endforeach
</div>

{{-- Réglages communs --}}
<form method="post" action="{{ route('php.reglages') }}" x-data="envoi" x-on:submit="envoyer" class="carte flex flex-col p-0" novalidate>
    @csrf
    <div class="flex items-center gap-3 border-b border-bord px-5 py-4">
        <span class="grid size-9 shrink-0 place-items-center rounded-lg border border-bord bg-carte text-gris"><x-heroicon-o-adjustments-horizontal class="size-[1.1rem]" /></span>
        <div class="min-w-0 flex-1">
            <h2 class="text-[0.95rem] font-semibold">Réglages</h2>
            <p class="mt-0.5 truncate text-[0.78rem] text-gris">Pour toutes les versions installées, les sites et la ligne de commande. Une réserve de site peut avoir ses propres limites.</p>
        </div>
        <button type="submit" x-bind:disabled="envoi" class="bouton bouton-blanc shrink-0">
            <span x-show="pasEnvoi">Enregistrer</span>
            <span x-show="envoi" x-cloak class="flex items-center gap-2"><x-heroicon-o-arrow-path class="size-4 animate-tourne" /> Vérification…</span>
        </button>
    </div>
    @if ($erreurs->any())
        <p class="flex items-center gap-2 border-b border-bord px-5 py-3 text-[0.82rem] text-red-200"><x-heroicon-o-exclamation-circle class="size-4 shrink-0 text-rouge" /> {{ $erreurs->first() }}</p>
    @endif
    <div class="grid grid-cols-3 divide-x divide-bord">
        @foreach (Php::GROUPES as [$titre, $icone, $cles])
            <div class="flex flex-col gap-4 px-5 py-4">
                <h3 class="flex items-center gap-2 text-[0.8rem] font-medium text-gris"><x-dynamic-component :component="'heroicon-o-'.$icone" class="size-4" /> {{ $titre }}</h3>
                @foreach ($cles as $cle)
                    @php [$type, $min, $max, $libelle, $unite, $aide] = Php::INI[$cle]; $nom = str_replace('.', '_', $cle); $val = old($nom, Php::valeur($cle, $ini[$cle] ?? null)); @endphp
                    <div class="flex min-w-0 flex-col gap-1.5">
                        <span class="text-[0.78rem] text-gris">{{ $libelle }}</span>
                        @if ($type === 'interrupteur')
                            <div class="reglage-choix">
                                <label><input type="radio" name="{{ $nom }}" value="1" @checked((string) $val === '1')><span>Oui</span></label>
                                <label><input type="radio" name="{{ $nom }}" value="0" @checked((string) $val === '0')><span>Non</span></label>
                            </div>
                        @elseif ($type === 'choix')
                            <div class="reglage-choix">
                                @foreach ($min as $k => $l)
                                    <label><input type="radio" name="{{ $nom }}" value="{{ $k }}" @checked($val === $k)><span>{{ $l }}</span></label>
                                @endforeach
                            </div>
                        @else
                            <span class="champ-boite {{ $erreurs->has($nom) ? 'faux' : '' }}">
                                <input type="number" name="{{ $nom }}" value="{{ $val }}" min="{{ $min }}" max="{{ $max }}" class="font-mono">
                                @if ($unite) <span class="shrink-0 text-[0.75rem] text-gris-2">{{ $unite }}</span> @endif
                            </span>
                        @endif
                        @if ($aide) <span class="text-[0.7rem] text-gris-2">{{ $aide }}</span> @endif
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>
</form>

{{-- Extensions --}}
<section class="carte flex flex-col p-0">
    <div class="flex items-center gap-3 border-b border-bord px-5 py-4">
        <span class="grid size-9 shrink-0 place-items-center rounded-lg border border-bord bg-carte text-gris"><x-heroicon-o-puzzle-piece class="size-[1.1rem]" /></span>
        <div class="min-w-0 flex-1">
            <h2 class="text-[0.95rem] font-semibold">Extensions</h2>
            <p class="mt-0.5 truncate text-[0.78rem] text-gris">Un clic active ou coupe une extension pour les sites (PHP redémarre en douceur).</p>
        </div>
    </div>
    @foreach ($installees as $num => $v)
        <div class="flex flex-col gap-3 border-b border-bord px-5 py-4 last:border-b-0">
            <div class="flex items-center justify-between gap-3">
                <span class="text-[0.85rem] font-medium">PHP {{ $num }} <span class="ml-1 text-[0.75rem] font-normal text-gris">{{ collect($v['extensions'])->where('active', true)->count() }} actives sur {{ count($v['extensions']) }}</span></span>
                <button type="button" class="bouton bouton-petit" x-on:click="ouvrir" data-cible="ext-{{ str_replace('.', '', $num) }}" @disabled($enCours)>
                    <x-heroicon-o-plus class="size-4" /> Ajouter une extension
                </button>
            </div>
            <div class="flex flex-wrap gap-1.5">
                @foreach ($v['extensions'] as $e)
                    <form method="post" action="{{ route('php.module', [$num, $e['nom']]) }}" x-data="envoi" x-on:submit="envoyer">
                        @csrf
                        <button type="submit" x-bind:disabled="envoi" class="flex items-center gap-1.5 rounded-full border px-2.5 py-1 font-mono text-[0.72rem] transition {{ $e['active'] ? 'border-bord bg-carte text-texte hover:border-gris-2' : 'border-bord/60 text-gris-2 hover:text-gris' }}">
                            <span class="size-[0.4rem] rounded-full {{ $e['active'] ? 'bg-vert' : 'bg-gris-2/50' }}"></span>{{ $e['nom'] }}
                        </button>
                    </form>
                @endforeach
            </div>
        </div>

        <dialog id="ext-{{ str_replace('.', '', $num) }}" x-data="fenetre" class="fenetre fenetre-large">
            <div x-data="filtreListe" class="flex flex-col gap-4">
                <div class="flex items-start gap-3">
                    <div class="min-w-0 flex-1">
                        <h2 class="text-[1.1rem] font-semibold tracking-tight">Ajouter une extension à PHP {{ $num }}</h2>
                        <p class="mt-0.5 text-[0.82rem] text-gris">Le paquet officiel est installé puis activé (une à deux minutes).</p>
                    </div>
                    <button type="button" x-on:click="fermer" class="bouton bouton-petit shrink-0">Fermer</button>
                </div>
                <span class="champ-boite">
                    <x-heroicon-o-magnifying-glass class="size-[1.1rem] shrink-0 text-gris-2" />
                    <input type="text" x-on:input="filtrer" autocomplete="off" spellcheck="false" placeholder="imagick, pgsql, mongodb…" class="font-mono">
                </span>
                <div class="grid max-h-[50vh] grid-cols-4 gap-1.5 overflow-y-auto">
                    @foreach ($v['installables'] as $p)
                        <form method="post" action="{{ route('php.extension', $num) }}" data-nom="{{ $p }}" x-data="envoi" x-on:submit="envoyer">
                            @csrf
                            <input type="hidden" name="nom" value="{{ $p }}">
                            <button type="submit" x-bind:disabled="envoi" class="w-full truncate rounded-lg border border-bord px-2.5 py-2 text-left font-mono text-[0.75rem] text-gris transition hover:border-gris-2 hover:text-texte">{{ $p }}</button>
                        </form>
                    @endforeach
                </div>
            </div>
        </dialog>
    @endforeach
</section>

{{-- Réserves PHP-FPM --}}
<section class="carte flex flex-col p-0">
    <div class="flex items-center gap-3 border-b border-bord px-5 py-4">
        <span class="grid size-9 shrink-0 place-items-center rounded-lg border border-bord bg-carte text-gris"><x-heroicon-o-cpu-chip class="size-[1.1rem]" /></span>
        <div class="min-w-0 flex-1">
            <h2 class="text-[0.95rem] font-semibold">Réserves PHP-FPM</h2>
            <p class="mt-0.5 truncate text-[0.78rem] text-gris">Les processus qui font tourner les sites : combien en même temps, et leurs propres limites.</p>
        </div>
    </div>
    <div class="liste-php tete"><span>Réserve</span><span>Version</span><span>Utilisateur</span><span>Mode</span><span>Processus</span><span>Mémoire</span><span>Envoi</span><span>Délai</span><span></span></div>
    @foreach ($installees as $num => $v)
        @foreach ($v['reserves'] as $r)
            @php $id = 'reserve-'.$num.'-'.$r['nom']; $sac = $errors->getBag($id); $m = fn ($x) => $x ? (int) $x : null; @endphp
            <div class="liste-php ligne">
                <span class="flex min-w-0 flex-col"><span class="truncate font-mono text-[0.84rem] font-medium">{{ $r['nom'] }}</span><span class="truncate font-mono text-[0.7rem] text-gris-2">{{ $r['socket'] }}</span></span>
                <span class="font-mono text-[0.8rem]">{{ $num }}</span>
                <span class="truncate font-mono text-[0.78rem] text-gris">{{ $r['utilisateur'] }}</span>
                <span class="text-[0.8rem]">{{ $r['pm'] }}</span>
                <span class="font-mono text-[0.8rem]">{{ $r['max_children'] }}</span>
                <span class="font-mono text-[0.8rem] {{ $r['memoire'] ? '' : 'text-gris-2' }}">{{ $r['memoire'] ?: 'commun' }}</span>
                <span class="font-mono text-[0.8rem] {{ $r['envoi'] ? '' : 'text-gris-2' }}">{{ $r['envoi'] ?: 'commun' }}</span>
                <span class="font-mono text-[0.8rem] {{ $r['timeout'] ? '' : 'text-gris-2' }}">{{ $r['timeout'] ?: '-' }}</span>
                <span class="flex justify-end"><button type="button" class="bouton bouton-petit" x-on:click="ouvrir" data-cible="{{ $id }}">Modifier</button></span>
            </div>
            <dialog id="{{ $id }}" x-data="fenetre" class="fenetre fenetre-large" @if ($sac->any()) data-ouvrir-auto="1" @endif>
                <form method="post" action="{{ route('php.reserve', [$num, $r['nom']]) }}" x-data="envoi" x-on:submit="envoyer" class="flex flex-col gap-4" novalidate>
                    @csrf
                    <div class="flex items-start gap-3">
                        <div class="min-w-0 flex-1">
                            <h2 class="text-[1.1rem] font-semibold tracking-tight">Réserve {{ $r['nom'] }} · PHP {{ $num }}</h2>
                            <p class="mt-0.5 text-[0.82rem] text-gris">{{ $r['nom'] === 'panneau' ? 'Celle du panneau : son utilisateur, son dossier et ses fonctions interdites ne changent pas ici.' : 'Vérifiée avant d’être appliquée ; PHP '.$num.' se recharge en douceur.' }}</p>
                        </div>
                        <button type="button" x-on:click="fermer" class="bouton bouton-petit shrink-0">Fermer</button>
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <span class="text-[0.78rem] text-gris">Mode</span>
                        <div class="reglage-choix">
                            @foreach (['ondemand' => 'À la demande', 'dynamic' => 'Dynamique', 'static' => 'Fixe'] as $k => $l)
                                <label><input type="radio" name="pm" value="{{ $k }}" @checked(old('pm', $r['pm']) === $k)><span>{{ $l }}</span></label>
                            @endforeach
                        </div>
                    </div>
                    <div class="grid grid-cols-3 gap-4">
                        @foreach ([['max_children', 'Processus au plus', null, $r['max_children']], ['max_requests', 'Pages avant recyclage', null, $r['max_requests'] ?? 0], ['timeout', 'Durée max d’une page', 's', $m($r['timeout'])],
                                   ['memoire', 'Mémoire (vide = commun)', 'Mo', $m($r['memoire'])], ['envoi', 'Envoi (vide = commun)', 'Mo', $m($r['envoi'])]] as [$c, $l, $u, $defaut])
                            <label class="flex min-w-0 flex-col gap-1.5">
                                <span class="text-[0.78rem] text-gris">{{ $l }}</span>
                                <span class="champ-boite {{ $sac->has($c) ? 'faux' : '' }}">
                                    <input type="number" name="{{ $c }}" value="{{ old($c, $defaut) }}" class="font-mono">
                                    @if ($u) <span class="shrink-0 text-[0.75rem] text-gris-2">{{ $u }}</span> @endif
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @if ($sac->any())
                        <p class="flex items-start gap-2 text-[0.82rem] text-red-200"><x-heroicon-o-exclamation-circle class="mt-0.5 size-4 shrink-0 text-rouge" /> {{ $sac->first() }}</p>
                    @endif
                    <div class="flex justify-end gap-3">
                        <button type="button" x-on:click="fermer" class="bouton">Annuler</button>
                        <button type="submit" x-bind:disabled="envoi" class="bouton bouton-blanc">
                            <span x-show="pasEnvoi">Enregistrer</span>
                            <span x-show="envoi" x-cloak class="flex items-center gap-2"><x-heroicon-o-arrow-path class="size-4 animate-tourne" /> Vérification…</span>
                        </button>
                    </div>
                </form>
            </dialog>
        @endforeach
    @endforeach
</section>

@endif
</div>
@endsection
