@extends('layouts.app')
@use('App\Support\Httpd')

@section('titre', 'Configuration httpd - Wintg')
@section('titre-court', 'Configuration httpd')

@section('contenu')
<div class="flex items-end justify-between gap-4">
    <div class="flex min-w-0 items-center gap-3">
        <span class="grid size-11 shrink-0 place-items-center rounded-xl border border-bord bg-carte text-texte">
            <x-heroicon-o-globe-alt class="size-[1.3rem]" />
        </span>
        <div class="min-w-0">
            <h1 class="text-[1.5rem] leading-tight font-semibold tracking-tight">Configuration httpd</h1>
            <p class="mt-0.5 truncate font-mono text-[0.78rem] text-gris">
                Caddy {{ $etat['caddy'] ?? '' }} · {{ count($sites) }} site(s) · {{ $lu ? 'lue '.$lu->locale('fr')->diffForHumans() : 'pas encore lue sur le serveur' }}
            </p>
        </div>
    </div>
    <span class="flex shrink-0 items-center gap-1.5 text-[0.72rem] text-gris">
        <x-heroicon-o-shield-check class="size-4" /> Chaque modification est testée, l’ancienne version revient en cas d’erreur
    </span>
</div>

@if (! $etat)
    <div class="flex items-center gap-3 rounded-xl border border-bord bg-carte px-4 py-3 text-[0.82rem] text-gris">
        <x-heroicon-o-information-circle class="size-5 shrink-0" />
        Le serveur n’a pas encore envoyé la configuration de Caddy.
    </div>
@endif

<section class="carte flex flex-col p-0">
    <div class="flex items-center gap-3 border-b border-bord px-5 py-4">
        <span class="grid size-9 shrink-0 place-items-center rounded-lg border border-bord bg-carte text-gris">
            <x-heroicon-o-server-stack class="size-[1.1rem]" />
        </span>
        <div class="min-w-0 flex-1">
            <h2 class="text-[0.95rem] font-semibold">Sites</h2>
            <p class="mt-0.5 truncate text-[0.78rem] text-gris">Un fichier par site dans /etc/caddy/sites. Cliquez sur un site pour voir ou modifier sa configuration.</p>
        </div>
    </div>
    <div class="liste-httpd tete">
        <span>Site</span><span>Type</span><span>PHP</span><span>Certificat</span><span>Modifiée</span><span></span>
    </div>
    @forelse ($sites as $s)
        @php $cert = Httpd::certificat($s); @endphp
        <a href="{{ route('httpd.site', $s['site']) }}" class="liste-httpd ligne">
            <span class="flex min-w-0 flex-col">
                <span class="truncate font-mono text-[0.88rem] font-medium">{{ $s['site'] }}</span>
                <span class="truncate font-mono text-[0.72rem] text-gris-2">{{ implode(' · ', $s['adresses'] ?? []) }}</span>
            </span>
            <span><span class="badge-httpd">{{ $s['type'] ?? 'Autre' }}</span></span>
            <span class="font-mono text-[0.82rem] text-gris">{{ $s['php'] ?? '-' }}</span>
            <span class="flex min-w-0 items-center gap-2 text-[0.8rem]">
                @if ($cert)
                    <span class="size-[0.45rem] shrink-0 rounded-full {{ $cert[1] < 7 ? 'bg-rouge' : ($cert[1] < 20 ? 'bg-[#e9a58c]' : 'bg-vert') }}"></span>
                    <span class="truncate">{{ $cert[0]->locale('fr')->isoFormat('D MMM YYYY') }} <span class="text-gris-2">· {{ $cert[1] }} j</span></span>
                @else
                    <span class="text-gris-2">-</span>
                @endif
            </span>
            <span class="truncate text-[0.8rem] text-gris">{{ ! empty($s['modifie']) ? \Illuminate\Support\Carbon::parse($s['modifie'])->locale('fr')->isoFormat('D MMM [à] HH:mm') : '-' }}</span>
            <span class="flex justify-end text-gris-2"><x-heroicon-o-chevron-right class="size-4" /></span>
        </a>
    @empty
        <p class="px-5 py-6 text-[0.84rem] text-gris">Aucun site pour l’instant.</p>
    @endforelse
</section>

@if (! empty($etat['commun']))
    <section class="carte flex flex-col">
        <div class="mb-4 flex items-start gap-3">
            <span class="grid size-9 shrink-0 place-items-center rounded-lg border border-bord bg-carte text-gris">
                <x-heroicon-o-document-text class="size-[1.1rem]" />
            </span>
            <div class="min-w-0 flex-1">
                <h2 class="text-[0.95rem] font-semibold">Configuration commune</h2>
                <p class="mt-0.5 truncate text-[0.78rem] text-gris">Partagée par tous les sites (« import commun », « import laravel »). Lecture seule : les journaux se règlent dans Réglages du serveur.</p>
            </div>
            <span class="shrink-0 rounded-full border border-bord px-2.5 py-1 font-mono text-[0.72rem] text-gris">/etc/caddy/Caddyfile</span>
        </div>
        <pre class="code-httpd">{{ $etat['commun'] }}</pre>
    </section>
@endif
@endsection
