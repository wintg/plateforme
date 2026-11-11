@extends('layouts.app')
@use('App\Support\Ssl')
@use('Illuminate\Support\Carbon')

@section('titre', 'Certificat TLS du serveur - Wintg')
@section('titre-court', 'Certificat TLS du serveur')

@section('contenu')
@php
    $sv = $etat['serveur'] ?? [];
    $pf = $sv['postfix'] ?? [];
    $cert = collect($etat['certificats'] ?? [])->first(fn ($c) => $c['domaine'] === $nom && $c['origine'] !== 'Caddy (local)');
    $pfCert = $sv['postfix_certificat'] ?? null;
    $branche = $cert && $pfCert && ($pfCert['noms'] ?? []) == ($cert['noms'] ?? []) && ($pfCert['fin'] ?? null) === ($cert['fin'] ?? '-');
    $minimum = str_contains((string) ($pf['smtpd_tls_mandatory_protocols'] ?? ''), '1.3') ? '1.3' : (str_contains((string) ($pf['smtpd_tls_mandatory_protocols'] ?? ''), '1.2') ? '1.2' : null);
    $date = fn ($c) => $c ? Carbon::parse($c['fin'])->locale('fr')->isoFormat('D MMM YYYY') : '-';
    // Un seul nom : chaque endroit où le serveur se présente doit dire $nom
    $points = [
        ['Nom de la machine', 'cpu-chip', $sv['hote'] ?? '?', true, 'Le nom du serveur.'],
        ['Adresse sur Internet', 'globe-alt', $nom, (bool) $cert, $cert ? 'Pointe ici, certificat valable jusqu’au '.$date($cert).'.' : 'Pas de certificat pour ce nom.'],
        ['Nom annoncé par les e-mails', 'envelope', $pf['myhostname'] ?? '?', ($pf['myhostname'] ?? '') === $nom, 'Ce que le serveur dit de lui quand il envoie un e-mail.'],
        ['Certificat des e-mails', 'lock-closed', $branche ? $nom : ($pfCert['sujet'] ?? '-'), $branche, $branche ? 'Le même que l’adresse sur Internet, relu chaque nuit.' : 'Certificat d’essai auto-signé.'],
    ];
    foreach ($adresses as $ip => $h) {
        // Hostinger ne change par son API que le nom inverse de l'IPv4 : celui de l'IPv6 ne bloque pas
        $v6 = str_contains($ip, ':');
        $points[] = ['Nom inverse de '.($v6 ? 'l’IPv6' : $ip), 'signal', $h['ptr'] ?? '-', ($h['ptr'] ?? '') === $nom || $v6,
            ($h['ptr'] ?? '') === $nom ? 'Le nom que donne l’adresse IP.' : ($v6 ? 'Mis par Hostinger : leur API ne le change pas pour l’IPv6 (hPanel seulement).' : 'Le nom que donne l’adresse IP (réglé chez Hostinger).')];
    }
    $tout = collect($points)->every(fn ($p) => $p[3]);
@endphp

<div x-data="actions" class="flex flex-col gap-4">

<div class="flex items-end justify-between gap-4">
    <div class="flex min-w-0 items-center gap-3">
        <span class="grid size-11 shrink-0 place-items-center rounded-xl border border-bord bg-carte text-texte"><x-heroicon-o-shield-check class="size-[1.3rem]" /></span>
        <div class="min-w-0">
            <h1 class="text-[1.5rem] leading-tight font-semibold tracking-tight">Certificat TLS du serveur</h1>
            <p class="mt-0.5 truncate font-mono text-[0.78rem] text-gris">
                @if ($etat) {{ $sv['hote'] ?? 'wintg' }} · {{ $nom }} · lu {{ Carbon::parse($etat['date'])->locale('fr')->diffForHumans() }} @else état illisible @endif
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
    {{-- Un seul nom --}}
    <section class="carte col-span-2 flex flex-col p-0">
        <div class="flex items-center gap-3 border-b border-bord px-5 py-4">
            <span class="grid size-9 shrink-0 place-items-center rounded-lg border border-bord bg-carte text-gris"><x-heroicon-o-identification class="size-[1.1rem]" /></span>
            <div class="min-w-0 flex-1">
                <h2 class="text-[0.95rem] font-semibold">Le nom du serveur</h2>
                <p class="mt-0.5 truncate text-[0.78rem] text-gris">Le serveur s’appelle {{ $sv['hote'] ?? 'wintg' }} ; sur Internet il répond à {{ $nom }}. Partout le même nom.</p>
            </div>
            @if (! $tout)
                <button type="button" class="bouton bouton-blanc bouton-petit shrink-0" x-on:click="confirmer" data-action="{{ route('ssl.serveur.unifier') }}"
                        data-titre="Tout mettre au nom {{ $nom }} ?"
                        data-texte="Les e-mails s’annoncent {{ $nom }} avec son certificat (vérifié avant), et le nom inverse des adresses IP devient {{ $nom }} chez Hostinger. Rien d’autre ne change."
                        data-bouton="Tout mettre au même nom">
                    Tout mettre au nom {{ $nom }}
                </button>
            @endif
        </div>
        @foreach ($points as [$titre, $icone, $valeur, $ok, $phrase])
            <div class="flex items-center gap-4 border-b border-bord px-5 py-3 last:border-b-0">
                <x-dynamic-component :component="'heroicon-o-'.$icone" class="size-4 shrink-0 text-gris-2" />
                <span class="w-[13rem] shrink-0 text-[0.82rem]">{{ $titre }}</span>
                <span class="w-[13rem] shrink-0 truncate font-mono text-[0.8rem] {{ $ok ? 'text-texte' : 'text-[#e9a58c]' }}">{{ $valeur }}</span>
                <span class="min-w-0 flex-1 truncate text-[0.76rem] text-gris">{{ $phrase }}</span>
                @if ($ok)
                    <x-heroicon-o-check-circle class="size-5 shrink-0 text-vert" />
                @else
                    <x-heroicon-o-exclamation-circle class="size-5 shrink-0 text-[#e9a58c]" />
                @endif
            </div>
        @endforeach
    </section>

    {{-- Versions de TLS --}}
    <form method="post" action="{{ route('ssl.serveur.protocoles') }}" x-data="envoi" x-on:submit="envoyer" class="carte flex flex-col gap-4">
        @csrf
        <div class="flex items-start gap-3">
            <span class="grid size-9 shrink-0 place-items-center rounded-lg border border-bord bg-carte text-gris"><x-heroicon-o-lock-closed class="size-[1.1rem]" /></span>
            <div class="min-w-0 flex-1">
                <h2 class="text-[0.95rem] font-semibold">Versions de TLS</h2>
                <p class="mt-0.5 text-[0.78rem] text-gris">Sites : TLS 1.2 et 1.3. E-mails :</p>
            </div>
        </div>
        <p class="flex items-center gap-2 rounded-lg border border-[#1d3a29] bg-[#0e1b13] px-3 py-2.5 text-[0.82rem] text-[#c9f5da]">
            <x-heroicon-o-check-circle class="size-4 shrink-0" /> Réglage actuel : {{ $minimum === '1.3' ? 'TLS 1.3 seulement' : ($minimum === '1.2' ? 'TLS 1.2 au moins' : 'par défaut') }}
        </p>
        <div class="reglage-choix">
            <label><input type="radio" name="minimum" value="1.2" @checked($minimum !== '1.3')><span>1.2 au moins (conseillé)</span></label>
            <label><input type="radio" name="minimum" value="1.3" @checked($minimum === '1.3')><span>1.3 seulement</span></label>
        </div>
        <p class="text-[0.72rem] text-gris-2">1.2 au moins accepte les connexions sûres d’aujourd’hui. 1.3 seulement peut bloquer de vieux serveurs de messagerie.</p>
        <button type="submit" x-bind:disabled="envoi" class="bouton mt-auto self-start"><span x-show="pasEnvoi">Enregistrer</span><span x-show="envoi" x-cloak>Vérification…</span></button>
    </form>
</div>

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
        @foreach (['https' => ['Sites (port 443)', 'globe-alt'], 'smtp' => ['E-mails (port 25)', 'envelope']] as $k => [$titre, $icone])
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
