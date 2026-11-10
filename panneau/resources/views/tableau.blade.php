@extends('layouts.app')

@section('titre', 'Vue d\'ensemble - Wintg')
@section('titre-court', 'Vue d\'ensemble')

@use('App\Support\Graphe')
@use('App\Support\Machine')

@section('contenu')
@php
    $lien = fn (array $q) => route('tableau', array_merge(['serveur' => $serveur, 'periode' => $periode], $q));
    $jours = ['lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.', 'dim.'];
    $pic = null;
    foreach ($activite['grille'] as $j => $heures) {
        foreach ($heures as $h => $v) {
            if ($v !== null && ($pic === null || $v > $pic[0])) { $pic = [$v, $j, $h]; }
        }
    }
@endphp

{{-- Motifs des graphiques (hachures verticales sous les courbes, hachures en biais pour le trafic sortant) --}}
<svg class="absolute size-0" aria-hidden="true" focusable="false">
    <defs>
        <pattern id="hach-v" width="2.4" height="10" patternUnits="userSpaceOnUse"><rect width="0.7" height="10" fill="#d4d4d4" fill-opacity="0.55"/></pattern>
        <pattern id="hach-d" width="4" height="4" patternUnits="userSpaceOnUse" patternTransform="rotate(45)"><rect width="1.4" height="4" fill="#e4e4e4"/></pattern>
    </defs>
</svg>

<div class="flex items-end justify-between gap-4">
    <div class="min-w-0">
        <h1 class="text-[1.5rem] font-semibold tracking-tight">Bonjour, {{ auth()->user()->affiche() }}</h1>
        <p class="mt-0.5 truncate font-mono text-[0.78rem] text-gris">
            {{ $serveurs[$serveur]['nom'] }} · {{ $serveurs[$serveur]['lieu'] }} · {{ $fiche['plan'] }} ({{ $fiche['cpus'] }} cœurs, {{ round($fiche['memory'] / 1024) }} Go, {{ round($fiche['disk'] / 1024) }} Go)
            @if ($allume) · allumé depuis {{ Machine::duree($allume) }} @endif
        </p>
    </div>
    <div class="flex shrink-0 items-center gap-2">
        <nav class="onglets" aria-label="Serveur">
            @foreach ($serveurs as $cle => $s)
                <a href="{{ $lien(['serveur' => $cle]) }}" class="onglet {{ $cle === $serveur ? 'actif' : '' }}">{{ $s['onglet'] }}</a>
            @endforeach
        </nav>
        <nav class="onglets" aria-label="Période">
            @foreach ($periodes as $cle => $p)
                <a href="{{ $lien(['periode' => $cle]) }}" class="onglet {{ $cle === $periode ? 'actif' : '' }}">{{ $p['nom'] }}</a>
            @endforeach
        </nav>
    </div>
</div>

@if ($avis)
    <div class="flex items-center gap-3 rounded-xl border border-bord bg-carte px-4 py-2.5 text-[0.82rem]">
        <span class="grid size-7 shrink-0 place-items-center rounded-md border border-bord"><x-dynamic-component :component="'heroicon-o-'.$avis[0]" class="size-4" /></span>
        <span class="min-w-0 flex-1 truncate">{{ $avis[1] }}</span>
    </div>
@endif

{{-- Tuiles : processeur, mémoire, disque, trafic entrant et sortant --}}
<div class="grid grid-cols-5 gap-3">
    @foreach ($tuiles as $t)
        <section class="carte flex min-h-[10.5rem] min-w-0 flex-col gap-0.5 !p-4">
            <div class="mb-1 flex items-center justify-between text-[0.78rem] text-gris">
                <span class="truncate">{{ $t['nom'] }}</span>
                <span class="grid size-7 shrink-0 place-items-center rounded-md border border-bord"><x-dynamic-component :component="'heroicon-o-'.$t['icone']" class="size-4" /></span>
            </div>
            <p class="truncate text-[1.6rem] leading-tight font-semibold tracking-tight">{{ $t['valeur'] }}</p>
            <p class="flex min-w-0 items-center gap-1.5 text-[0.72rem] text-gris">
                @if ($t['ecart'] !== null)
                    <span class="shrink-0 {{ $t['ecart'] > 0 ? 'text-[#e9a58c]' : 'text-vert' }}">{{ $t['ecart'] > 0 ? '+' : '' }}{{ number_format($t['ecart'], 0, ',', ' ') }} %</span>
                @endif
                <span class="truncate">{{ $t['sous'] }}</span>
            </p>
            <div class="mt-auto h-[3.4rem] pt-2">{{ $t['graphe'] }}</div>
        </section>
    @endforeach
</div>

<div class="grid grid-cols-5 gap-3">
    {{-- Activité du processeur : 7 jours × 24 heures --}}
    <section class="carte col-span-2 flex min-w-0 flex-col">
        <div class="mb-1 flex items-center justify-between text-[0.78rem] text-gris">
            <span>Activité du processeur</span>
            <span class="font-mono text-[0.68rem] text-gris-2">7 jours · heure de Lomé</span>
        </div>
        <p class="text-[1.6rem] leading-tight font-semibold tracking-tight">{{ $pic ? Graphe::pct($pic[0]) : '-' }}</p>
        <p class="mb-4 text-[0.72rem] text-gris">{{ $pic ? 'au plus fort, '.$jours[$activite['debut']->addDays($pic[1])->dayOfWeekIso - 1].' à '.$pic[2].' h' : 'pas encore de mesure' }}</p>
        <div class="my-auto grid grid-cols-[2.2rem_1fr] gap-x-2 gap-y-[0.22rem]">
            @foreach ($activite['grille'] as $j => $heures)
                @php $date = $activite['debut']->addDays($j); @endphp
                <span class="self-center font-mono text-[0.62rem] text-gris-2">{{ $jours[$date->dayOfWeekIso - 1] }}</span>
                <div class="grid grid-cols-24 gap-[0.22rem]">
                    @foreach ($heures as $h => $v)
                        @php
                            $niveau = $v === null ? '' : ($v >= 60 ? 'n4' : ($v >= 30 ? 'n3' : ($v >= 10 ? 'n2' : 'n1')));
                        @endphp
                        <span class="case {{ $niveau }}" title="{{ $jours[$date->dayOfWeekIso - 1] }} {{ $date->format('j/m') }}, {{ $h }} h : {{ $v === null ? 'pas de mesure' : Graphe::pct($v, 1) }}"></span>
                    @endforeach
                </div>
            @endforeach
            <span></span>
            <div class="flex justify-between font-mono text-[0.6rem] text-gris-2"><span>0 h</span><span>6 h</span><span>12 h</span><span>18 h</span><span>23 h</span></div>
        </div>
        <div class="mt-4 flex items-center gap-3 text-[0.64rem] text-gris-2">
            @foreach ([['n1', '< 10 %'], ['n2', '10-30 %'], ['n3', '30-60 %'], ['n4', '60 % et +']] as [$n, $texte])
                <span class="flex items-center gap-1.5"><span class="case {{ $n }} w-2.5"></span>{{ $texte }}</span>
            @endforeach
        </div>
    </section>

    {{-- Bande passante : entrant et sortant --}}
    <section class="carte col-span-3 flex min-w-0 flex-col">
        <div class="mb-3 flex items-center justify-between gap-3">
            <h2 class="text-[0.95rem] font-semibold">Bande passante</h2>
            <div class="flex items-center gap-4 text-[0.72rem] text-gris">
                <span class="flex items-center gap-1.5"><span class="legende-plein"></span>Entrant</span>
                <span class="flex items-center gap-1.5"><span class="legende-hachure"></span>Sortant</span>
                <span class="font-mono text-gris-2">{{ $periodes[$periode]['nom'] }}</span>
            </div>
        </div>
        <div class="mb-3 flex items-end gap-10">
            <div>
                <p class="text-[0.72rem] text-gris">Reçu</p>
                <p class="text-[1.6rem] leading-tight font-semibold tracking-tight">{{ Graphe::octets($resume['entrant']) }}</p>
            </div>
            <div>
                <p class="text-[0.72rem] text-gris">Envoyé</p>
                <p class="text-[1.6rem] leading-tight font-semibold tracking-tight">{{ Graphe::octets($resume['sortant']) }}</p>
            </div>
        </div>
        <div class="relative mt-auto grid grid-cols-[3.4rem_1fr] gap-2">
            <div class="flex h-[13rem] flex-col justify-between py-0.5 text-right font-mono text-[0.6rem] text-gris-2">
                <span>{{ Graphe::octets($maxTrafic) }}</span><span>{{ Graphe::octets($maxTrafic / 2) }}</span><span>0</span>
            </div>
            <div class="h-[13rem]">{{ $bande }}</div>
            <span></span>
            <div class="flex justify-between font-mono text-[0.6rem] text-gris-2">
                @foreach ($axeX as $x)<span class="w-0 overflow-visible whitespace-nowrap">{{ $x }}</span>@endforeach
            </div>
        </div>
        @unless ($mesures)
            <p class="mt-2 text-[0.74rem] text-gris-2">Les mesures arrivent toutes les 30 minutes (Hostinger).</p>
        @endunless
    </section>
</div>

<div class="grid grid-cols-5 gap-3">
    {{-- Charge moyenne : cette période et la précédente --}}
    <section class="carte flex min-w-0 flex-col">
        <div class="mb-1 flex items-center justify-between text-[0.78rem] text-gris">
            <span>Charge moyenne</span>
        </div>
        <div class="mb-3 flex flex-wrap items-center gap-x-3 gap-y-1 text-[0.68rem] text-gris">
            <span class="flex items-center gap-1.5"><span class="legende-plein"></span>{{ $periodes[$periode]['nom'] }}</span>
            @if ($charges[0][2] !== null)<span class="flex items-center gap-1.5"><span class="legende-hachure"></span>Avant</span>@endif
        </div>
        <div class="min-h-[9rem] flex-1">{{ $comparaison }}</div>
        <div class="mt-1.5 grid grid-cols-3 text-center text-[0.62rem]">
            @foreach ($charges as $c)
                <span class="flex flex-col"><span class="truncate text-gris-2">{{ $c[0] }}</span><span class="font-mono text-texte">{{ Graphe::pct($c[1]) }}</span></span>
            @endforeach
        </div>
    </section>

    {{-- Mémoire par service --}}
    <section class="carte flex min-w-0 flex-col">
        <div class="mb-3 text-[0.78rem] text-gris">Mémoire par service</div>
        @if ($anneau)
            <div class="relative mx-auto size-[8.5rem]">
                {{ $anneau['svg'] }}
                <div class="absolute inset-0 flex flex-col items-center justify-center">
                    <span class="text-[1.35rem] leading-none font-semibold">{{ Graphe::pct($anneau['pct']) }}</span>
                    <span class="mt-1 text-[0.62rem] text-gris">utilisée</span>
                </div>
            </div>
            <ul class="mt-3 flex flex-col gap-1 text-[0.68rem]">
                @foreach ($anneau['segments'] as $s)
                    <li class="flex items-center gap-2" title="{{ $s[2] }}">
                        <svg viewBox="0 0 10 10" class="size-2.5 shrink-0"><rect width="10" height="10" rx="2" fill="{{ $s[1] }}"/></svg>
                        <span class="min-w-0 flex-1 truncate text-gris">{{ $s[3] }}</span>
                        <span class="shrink-0 font-mono text-gris-2">{{ Graphe::octets($s[0]) }}</span>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="text-[0.78rem] text-gris-2">{{ $serveur === 'nouveau' ? 'Inventaire en attente (toutes les 15 min).' : 'Détail par service : seulement pour ce serveur.' }}</p>
        @endif
    </section>

    {{-- Analyse et coûts --}}
    <section class="carte col-span-3 flex min-w-0 flex-col">
        <div class="mb-3 flex items-center justify-between">
            <h2 class="text-[0.95rem] font-semibold">Analyse et coûts</h2>
            <span class="font-mono text-[0.68rem] text-gris-2">moyennes 7 jours</span>
        </div>
        <ul class="flex flex-col gap-2.5">
            @foreach ($analyse as [$icone, $texte])
                <li class="flex items-start gap-3 text-[0.8rem] leading-snug">
                    <span class="mt-0.5 grid size-6 shrink-0 place-items-center rounded-md border border-bord"><x-dynamic-component :component="'heroicon-o-'.$icone" class="size-3.5 {{ in_array($icone, ['banknotes', 'check-circle']) ? 'text-vert' : ($icone === 'exclamation-triangle' ? 'text-[#e9a58c]' : 'text-gris') }}" /></span>
                    <span class="text-texte/90">{{ $texte }}</span>
                </li>
            @endforeach
        </ul>
    </section>
</div>

{{-- Outils installés (inventaire de ce serveur, toutes les 15 min) --}}
@if ($inventaire)
    <section class="carte">
        <div class="mb-4 flex items-center justify-between gap-4">
            <div>
                <h2 class="text-[0.95rem] font-semibold">Outils installés</h2>
                <p class="mt-0.5 text-[0.72rem] text-gris">{{ count($inventaire['services']) }} services et {{ count($inventaire['outils']) }} outils · relevé il y a {{ $inventaire['age'] ?? '?' }} min</p>
            </div>
        </div>

        <div class="mb-4 grid grid-cols-4 gap-3">
            @php
                $maj = $inventaire['mises_a_jour'];
                $sauv = $inventaire['sauvegarde'];
                $resumes = [
                    ['arrow-path', 'Mises à jour', $maj['total'] ? $maj['total'].' en attente' : 'À jour', $maj['securite'] ? $maj['securite'].' de sécurité (installées seules la nuit)' : 'Rien de sécurité en attente', $maj['securite'] > 0],
                    ['archive-box', 'Sauvegarde', $sauv['date'] ? \Illuminate\Support\Carbon::parse($sauv['date'])->locale('fr')->diffForHumans() : 'Aucune', ($sauv['erreurs'] ? $sauv['erreurs'].' erreur(s) · ' : 'Sans erreur · ').'dépôt '.Graphe::octets($sauv['depot']), (bool) $sauv['erreurs']],
                    ['cube', 'Docker', $inventaire['docker']['conteneurs'].' conteneur(s) en marche', $inventaire['docker']['images'].' image(s)', false],
                    ['arrow-path-rounded-square', 'Redémarrage', $inventaire['redemarrage'] ? 'Nécessaire' : 'Pas nécessaire', $inventaire['redemarrage'] ? 'Pour finir des mises à jour' : 'Le système est à jour', $inventaire['redemarrage']],
                ];
            @endphp
            @foreach ($resumes as [$icone, $titre, $valeur, $detail, $alerte])
                <div class="flex items-center gap-3 rounded-xl border border-bord bg-carte p-3">
                    <span class="grid size-9 shrink-0 place-items-center rounded-lg border border-bord {{ $alerte ? 'text-[#e9a58c]' : 'text-gris' }}"><x-dynamic-component :component="'heroicon-o-'.$icone" class="size-4" /></span>
                    <div class="flex min-w-0 flex-col">
                        <span class="text-[0.7rem] text-gris">{{ $titre }}</span>
                        <span class="truncate text-[0.86rem] font-medium">{{ $valeur }}</span>
                        <span class="truncate text-[0.66rem] text-gris-2">{{ $detail }}</span>
                    </div>
                </div>
            @endforeach
        </div>

        @php $maxMem = max(1, ...array_column($inventaire['services'], 'memoire')); @endphp
        <div class="grid grid-cols-4 gap-3">
            @foreach ($inventaire['services'] as $s)
                <div class="flex min-w-0 flex-col gap-2 rounded-xl border border-bord bg-carte p-3">
                    <div class="flex items-center gap-2">
                        <span class="size-1.5 shrink-0 rounded-full {{ $s['actif'] ? 'bg-vert' : 'bg-rouge' }}" title="{{ $s['actif'] ? 'En marche' : 'Arrêté' }}"></span>
                        <span class="min-w-0 flex-1 truncate text-[0.84rem] font-medium">{{ $s['nom'] }}</span>
                        @if ($s['version'])<span class="shrink-0 font-mono text-[0.64rem] text-gris-2">{{ $s['version'] }}</span>@endif
                    </div>
                    <span class="truncate text-[0.68rem] text-gris">{{ $s['role'] }}</span>
                    <div class="mt-auto flex items-center gap-2">
                        <div class="jauge-fine flex-1"><div x-data="jauge" data-pourcent="{{ round($s['memoire'] / $maxMem * 100) }}" class="jauge-fine-plein"></div></div>
                        <span class="shrink-0 font-mono text-[0.64rem] text-gris" title="Mémoire utilisée">{{ Graphe::octets($s['memoire']) }}</span>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-4 grid grid-cols-[1fr_1fr] gap-6">
            <div>
                <p class="mb-2 text-[0.72rem] text-gris">Outils sans service</p>
                <div class="flex flex-wrap gap-1.5">
                    @foreach ($inventaire['outils'] as $o)
                        <span class="rounded-md border border-bord bg-carte px-2 py-1 text-[0.7rem]" title="{{ $o['role'] }}">{{ $o['nom'] }} <span class="font-mono text-gris-2">{{ $o['version'] ?: '-' }}</span></span>
                    @endforeach
                </div>
            </div>
            <div>
                <p class="mb-2 text-[0.72rem] text-gris">Place sur le disque</p>
                @php $maxDos = max(1, ...array_column($inventaire['dossiers'], 'octets')); @endphp
                <div class="flex flex-col gap-1.5">
                    @foreach (collect($inventaire['dossiers'])->sortByDesc('octets') as $d)
                        <div class="grid grid-cols-[8.5rem_1fr_4.2rem] items-center gap-2 text-[0.7rem]" title="{{ $d['chemin'] }}">
                            <span class="truncate text-gris">{{ $d['nom'] }}</span>
                            <div class="jauge-fine"><div x-data="jauge" data-pourcent="{{ round($d['octets'] / $maxDos * 100) }}" class="jauge-fine-plein"></div></div>
                            <span class="text-right font-mono text-gris-2">{{ Graphe::octets($d['octets']) }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>
@endif
@endsection
