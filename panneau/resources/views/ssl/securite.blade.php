@extends('layouts.app')
@use('App\Support\Dns')
@use('Illuminate\Support\Carbon')

@section('titre', 'security.txt - Wintg')
@section('titre-court', 'security.txt')

@section('contenu')
@php
    $champs = $conf['champs'] ?? [];
    $actif = ($conf['actif'] ?? false) && ! empty($etat['securite_txt']['contenu']);
    $contacts = old('contact', $champs['contact'] ?? ['mailto:contact@wintg.group']);
    $expire = $champs['expire'] ?? null;
    $jours = $expire ? (int) floor(now()->diffInDays(Carbon::parse($expire), false)) : null;
    $erreurs = $errors->securite;
    $presents = collect($rapport)->where('present', true)->count();
@endphp

<div x-data="actions" class="flex flex-col gap-4">

<div class="flex items-end justify-between gap-4">
    <div class="flex min-w-0 items-center gap-3">
        <span class="grid size-11 shrink-0 place-items-center rounded-xl border border-bord bg-carte text-texte"><x-heroicon-o-document-check class="size-[1.3rem]" /></span>
        <div class="min-w-0">
            <h1 class="text-[1.5rem] leading-tight font-semibold tracking-tight">security.txt</h1>
            <p class="mt-0.5 truncate font-mono text-[0.78rem] text-gris">RFC 9116 · /.well-known/security.txt sur chaque site · {{ $presents }}/{{ count($rapport) }} domaine(s) le servent</p>
        </div>
    </div>
    @if ($actif)
        <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full border px-2.5 py-1 text-[0.72rem] {{ $jours !== null && $jours < 30 ? 'border-[#d97757]/40 text-[#e9a58c]' : 'border-[#1d3a29] bg-[#0e1b13] text-[#c9f5da]' }}">
            <x-heroicon-o-check class="size-3.5" /> Publié · valable jusqu’au {{ Carbon::parse($expire)->locale('fr')->isoFormat('D MMM YYYY') }}{{ ($champs['auto'] ?? false) ? ' · prolongé tout seul' : '' }}
        </span>
    @else
        <span class="inline-flex shrink-0 rounded-full border border-bord px-2.5 py-1 text-[0.72rem] text-gris">Pas publié</span>
    @endif
</div>

@if (! $etat)
    <div class="flex items-center gap-3 rounded-xl border border-rouge/30 bg-[#1b0e0e] px-4 py-3 text-[0.82rem] text-red-200">
        <x-heroicon-o-exclamation-triangle class="size-5 shrink-0 text-rouge" /> Le serveur n’a pas encore répondu : rechargez la page dans un instant.
    </div>
@else

<div class="grid grid-cols-2 gap-4">
    <form method="post" action="{{ route('ssl.securite.enregistrer') }}" x-data="envoi" x-on:submit="envoyer" class="carte flex flex-col gap-4" novalidate>
        @csrf
        <div class="flex items-start gap-3">
            <span class="grid size-9 shrink-0 place-items-center rounded-lg border border-bord bg-carte text-gris"><x-heroicon-o-pencil-square class="size-[1.1rem]" /></span>
            <div class="min-w-0 flex-1">
                <h2 class="text-[0.95rem] font-semibold">Le fichier</h2>
                <p class="mt-0.5 text-[0.78rem] text-gris">Qui prévenir quand quelqu’un trouve une faille sur nos sites. Le même fichier pour tous les domaines de ce serveur.</p>
            </div>
        </div>
        <div class="flex flex-col gap-1.5">
            <span class="text-[0.78rem] text-gris">Contact (au moins un : mailto:, tel: ou https://)</span>
            @for ($i = 0; $i < 3; $i++)
                <span class="champ-boite {{ $erreurs->has('contact.'.$i) ? 'faux' : '' }}">
                    <x-heroicon-o-at-symbol class="size-[1.1rem] shrink-0 text-gris-2" />
                    <input type="text" name="contact[]" value="{{ $contacts[$i] ?? '' }}" maxlength="300" autocomplete="off" spellcheck="false" class="font-mono" placeholder="{{ ['mailto:securite@wintg.group', 'tel:+228…', 'https://wintg.group/contact'][$i] }}">
                </span>
            @endfor
        </div>
        <div class="grid grid-cols-2 gap-4">
            <label class="flex flex-col gap-1.5">
                <span class="text-[0.78rem] text-gris">Valable jusqu’au (moins d’un an)</span>
                <span class="champ-boite {{ $erreurs->has('expire') ? 'faux' : '' }}">
                    <input type="date" name="expire" value="{{ old('expire', $expire ?: now()->addYear()->subDay()->toDateString()) }}" max="{{ now()->addYear()->toDateString() }}">
                </span>
            </label>
            <label class="flex flex-col gap-1.5">
                <span class="text-[0.78rem] text-gris">Langues</span>
                <span class="champ-boite {{ $erreurs->has('langues') ? 'faux' : '' }}">
                    <input type="text" name="langues" value="{{ old('langues', $champs['langues'] ?? 'fr, en') }}" maxlength="40" class="font-mono">
                </span>
            </label>
        </div>
        <div class="grid grid-cols-2 gap-4">
            @foreach (['politique' => 'Politique (page https://)', 'remerciements' => 'Remerciements', 'chiffrement' => 'Clé de chiffrement (PGP)', 'recrutement' => 'Recrutement'] as $c => $l)
                <label class="flex min-w-0 flex-col gap-1.5">
                    <span class="text-[0.78rem] text-gris">{{ $l }} <span class="text-gris-2">(facultatif)</span></span>
                    <span class="champ-boite {{ $erreurs->has($c) ? 'faux' : '' }}">
                        <input type="url" name="{{ $c }}" value="{{ old($c, $champs[$c] ?? '') }}" maxlength="300" spellcheck="false" class="font-mono" placeholder="https://…">
                    </span>
                </label>
            @endforeach
        </div>
        <div class="flex flex-col gap-1.5">
            <span class="text-[0.78rem] text-gris">Prolonger tout seul (un an de plus, 30 jours avant la fin)</span>
            <div class="reglage-choix">
                <label><input type="radio" name="auto" value="1" @checked((string) old('auto', ($champs['auto'] ?? true) ? '1' : '0') === '1')><span>Oui</span></label>
                <label><input type="radio" name="auto" value="0" @checked((string) old('auto', ($champs['auto'] ?? true) ? '1' : '0') === '0')><span>Non</span></label>
            </div>
        </div>
        @if ($erreurs->any())
            <p class="flex items-start gap-2 text-[0.82rem] text-red-200"><x-heroicon-o-exclamation-circle class="mt-0.5 size-4 shrink-0 text-rouge" /> {{ $erreurs->first() }}</p>
        @endif
        <div class="mt-auto flex items-center gap-3">
            <button type="submit" x-bind:disabled="envoi" class="bouton bouton-blanc">
                <span x-show="pasEnvoi">{{ $actif ? 'Enregistrer' : 'Publier' }}</span>
                <span x-show="envoi" x-cloak class="flex items-center gap-2"><x-heroicon-o-arrow-path class="size-4 animate-tourne" /> Publication…</span>
            </button>
            @if ($actif)
                <button type="button" class="bouton" x-on:click="confirmer" data-action="{{ route('ssl.securite.retirer') }}" data-titre="Retirer le security.txt ?"
                        data-texte="Les sites répondront « introuvable » à /.well-known/security.txt. Les champs restent gardés pour le republier." data-bouton="Retirer" data-danger="1">Retirer</button>
            @endif
        </div>
    </form>

    <section class="carte flex flex-col">
        <div class="mb-4 flex items-start gap-3">
            <span class="grid size-9 shrink-0 place-items-center rounded-lg border border-bord bg-carte text-gris"><x-heroicon-o-eye class="size-[1.1rem]" /></span>
            <div class="min-w-0 flex-1">
                <h2 class="text-[0.95rem] font-semibold">Ce que voient les visiteurs</h2>
                <p class="mt-0.5 truncate text-[0.78rem] text-gris">https://wintg.org/.well-known/security.txt</p>
            </div>
        </div>
        @if ($actif)
            <pre class="flex-1 overflow-auto rounded-lg border border-bord bg-fond p-4 font-mono text-[0.74rem] leading-relaxed whitespace-pre text-gris">{{ $etat['securite_txt']['contenu'] }}</pre>
        @else
            <p class="flex flex-1 items-center justify-center rounded-lg border border-dashed border-bord p-6 text-center text-[0.82rem] text-gris">Rien pour l’instant : remplissez le fichier et publiez-le.</p>
        @endif
    </section>
</div>

<section class="carte flex flex-col p-0">
    <div class="flex items-center gap-3 border-b border-bord px-5 py-4">
        <span class="grid size-9 shrink-0 place-items-center rounded-lg border border-bord bg-carte text-gris"><x-heroicon-o-clipboard-document-list class="size-[1.1rem]" /></span>
        <div class="min-w-0 flex-1">
            <h2 class="text-[0.95rem] font-semibold">Rapport</h2>
            <p class="mt-0.5 truncate text-[0.78rem] text-gris">Chaque domaine du compte, lu comme un visiteur (toutes les 10 min au plus). Ceux de l’ancien serveur auront le fichier après la bascule.</p>
        </div>
    </div>
    <div class="liste-secu tete"><span>Domaine</span><span>Serveur</span><span>État</span><span>Contact</span><span>Expire</span></div>
    @forelse ($rapport as $r)
        @php
            $etatR = $r['present'] ? ($r['jours'] !== null && $r['jours'] < 0 ? ['Expiré', 'bg-rouge', 'text-red-200'] : ($r['jours'] !== null && $r['jours'] < 30 ? ['Expire bientôt', 'bg-[#e9a58c]', 'text-[#e9a58c]'] : ['Présent', 'bg-vert', 'text-texte'])) : ['Absent'.($r['code'] ? ' ('.$r['code'].')' : ''), 'bg-gris-2', 'text-gris'];
        @endphp
        <div class="liste-secu ligne">
            <span class="truncate font-mono text-[0.84rem] font-medium">{{ Dns::lisible($r['domaine']) }}</span>
            <span class="text-[0.8rem] {{ $r['ici'] ? '' : 'text-gris-2' }}">{{ $r['ici'] ? 'Celui-ci' : 'Ailleurs' }}</span>
            <span class="flex items-center gap-1.5 text-[0.78rem] {{ $etatR[2] }}"><span class="size-[0.45rem] rounded-full {{ $etatR[1] }}"></span>{{ $etatR[0] }}</span>
            <span class="truncate font-mono text-[0.74rem] text-gris">{{ $r['contact'] ?? '-' }}</span>
            <span class="text-[0.8rem] text-gris">{{ $r['expire'] ? Carbon::parse($r['expire'])->locale('fr')->isoFormat('D MMM YYYY') : '-' }}</span>
        </div>
    @empty
        <p class="px-5 py-4 text-[0.82rem] text-gris">Rapport en préparation : rechargez la page dans un instant.</p>
    @endforelse
</section>

@endif
</div>
@endsection
