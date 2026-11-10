@extends('layouts.tw')

@section('titre', 'Wintg - Connexion')

@section('corps')
@php($panne = $carte['en_panne'])
<main class="grid min-h-screen grid-cols-[1.12fr_1fr] gap-3 p-3">
    {{-- À gauche : la carte d'état des sites Wintg (une ligne par site, une case par heure, 24 h) --}}
    <section x-data="etatServices" data-url="{{ route('etat') }}"
             class="relative flex flex-col overflow-hidden rounded-2xl border border-bord bg-surface px-8 pt-8 pb-8">
        <div class="flex items-start justify-between gap-6">
            <div>
                <h2 class="text-[1.05rem] font-semibold tracking-tight">État des services</h2>
                <p class="mt-1 font-mono text-[0.68rem] tracking-[0.18em] text-gris">24 DERNIÈRES HEURES · VÉRIFIÉ CHAQUE MINUTE</p>
            </div>
            <span data-global class="inline-flex shrink-0 items-center gap-2 rounded-full border px-3 py-1 text-[0.74rem] {{ $panne ? 'border-rouge/30 bg-rouge/[0.07] text-red-200' : 'border-bord text-gris' }}">
                <span data-global-point class="size-[0.45rem] rounded-full {{ $panne ? 'bg-rouge' : 'bg-vert' }}"></span>
                <span data-global-texte>{{ $panne ? ($panne === 1 ? '1 site en panne' : $panne.' sites en panne') : 'Tout fonctionne' }}</span>
            </span>
        </div>

        <div class="mt-8 flex min-h-0 flex-1 flex-col gap-[0.32rem]">
            @foreach ($carte['services'] as $s)
                <div data-service="{{ $s['cle'] }}" class="grid min-h-0 flex-1 grid-cols-[7.5rem_1fr_4rem] items-center gap-3">
                    <span class="flex items-center gap-2 truncate text-[0.78rem] text-texte/90">
                        <span data-point class="size-[0.4rem] shrink-0 rounded-full {{ ['ok' => 'bg-vert', 'lent' => 'bg-amber-300', 'panne' => 'bg-rouge'][$s['etat']] ?? 'bg-gris-2' }}"></span>
                        {{ $s['nom'] }}
                    </span>
                    <span data-cases class="grid h-full grid-cols-24 gap-[0.26rem]">
                        @foreach ($s['cases'] as $c)
                            <span class="etat {{ $c }}"></span>
                        @endforeach
                    </span>
                    <span data-ms class="text-right font-mono text-[0.7rem] {{ $s['etat'] === 'panne' ? 'text-rouge' : 'text-gris' }}">
                        {{ $s['etat'] === 'panne' ? 'panne' : ($s['ms'] !== null ? $s['ms'].' ms' : '-') }}
                    </span>
                </div>
            @endforeach
            <div class="grid flex-none grid-cols-[7.5rem_1fr_4rem] gap-3 pt-2">
                <span></span>
                <span class="flex justify-between font-mono text-[0.62rem] text-gris-2"><span>-24 h</span><span>-18 h</span><span>-12 h</span><span>-6 h</span><span>maintenant</span></span>
                <span></span>
            </div>
        </div>

        <div class="mt-6 flex items-center gap-5 text-[0.7rem] text-gris">
            <span class="flex items-center gap-2"><span class="etat bon size-[0.7rem]"></span>En ligne</span>
            <span class="flex items-center gap-2"><span class="etat lent size-[0.7rem]"></span>Lent</span>
            <span class="flex items-center gap-2"><span class="etat incident size-[0.7rem]"></span>Incident</span>
            <span class="flex items-center gap-2"><span class="etat vide size-[0.7rem]"></span>Pas encore mesuré</span>
        </div>

        <div class="mt-8 flex items-end justify-between">
            <img src="/img/wintg-logo.svg" alt="" class="h-11 w-auto">
            <p class="font-mono text-[0.66rem] tracking-[0.18em] text-gris">SERVEURS · SITES · SAUVEGARDES</p>
        </div>
    </section>

    {{-- À droite : le formulaire --}}
    <section class="relative flex items-center justify-center">
        <div x-data="connexion" class="w-[24rem]">
            <div class="mb-12 flex items-center justify-between">
                <img src="/img/wintg-symbole.svg" alt="Wintg" class="h-7 w-auto">
                <span class="inline-flex items-center gap-2 rounded-full border border-bord px-3 py-1 text-[0.72rem] text-gris">
                    <x-heroicon-o-shield-check class="size-[0.95rem]" /> Accès sécurisé
                </span>
            </div>

            <h1 class="text-[2.1rem] leading-tight font-semibold tracking-tight">Connexion</h1>
            <p class="mt-2 text-[0.9rem] text-gris">Entrez vos identifiants d'administrateur.</p>

            @if (session('message'))
                <p class="mt-6 flex items-center gap-2 text-[0.85rem] text-texte">
                    <x-heroicon-o-check-circle class="size-5 shrink-0 text-vert" /> {{ session('message') }}
                </p>
            @endif

            @if ($errors->any())
                <p class="mt-6 flex items-center gap-2 text-[0.85rem] text-red-200" role="alert">
                    <x-heroicon-o-exclamation-circle class="size-5 shrink-0 text-rouge" /> {{ $errors->first() }}
                </p>
            @endif

            <form method="post" action="{{ route('connexion.envoyer') }}" class="mt-8 flex flex-col gap-5" x-on:submit="envoyer" novalidate>
                @csrf
                <div class="champ-ligne {{ $errors->any() ? 'faux' : '' }}">
                    <input id="identifiant" type="text" name="identifiant" value="{{ old('identifiant') }}" placeholder=" "
                           autocomplete="username" autocapitalize="none" autocorrect="off" spellcheck="false" maxlength="80" required autofocus>
                    <label for="identifiant">Identifiant</label>
                    <x-heroicon-o-user class="icone-champ" />
                </div>

                <div class="champ-ligne {{ $errors->any() ? 'faux' : '' }}">
                    <input id="mot_de_passe" type="password" name="mot_de_passe" placeholder=" " autocomplete="current-password" maxlength="200" required
                           x-ref="mdp" x-bind:type="typeMdp" x-on:keydown="touche" x-on:keyup="touche">
                    <label for="mot_de_passe">Mot de passe</label>
                    <x-heroicon-o-lock-closed class="icone-champ" />
                    <button type="button" x-on:click="basculer" x-bind:aria-label="libelleOeil" aria-label="Afficher le mot de passe"
                            class="absolute right-0 bottom-2 grid size-9 place-items-center rounded-lg text-gris transition hover:text-texte">
                        <span x-show="pasVoir"><x-heroicon-o-eye class="size-5" /></span>
                        <span x-show="voir" x-cloak><x-heroicon-o-eye-slash class="size-5" /></span>
                    </button>
                </div>

                <p x-show="majuscules" x-cloak class="-mt-2 flex items-center gap-2 text-[0.78rem] text-amber-200/90">
                    <x-heroicon-o-exclamation-triangle class="size-4" /> Majuscules activées
                </p>

                <button type="submit" x-bind:disabled="envoi"
                        class="group mt-4 flex h-12 w-full items-center justify-center rounded-xl bg-white text-[0.92rem] font-semibold text-black transition hover:bg-neutral-200 disabled:cursor-wait disabled:opacity-80">
                    <span x-show="pasEnvoi" class="flex items-center gap-2">
                        Se connecter <x-heroicon-o-arrow-right class="size-4 transition group-hover:translate-x-0.5" />
                    </span>
                    <span x-show="envoi" x-cloak class="flex items-center gap-2">
                        <span class="size-4 animate-tourne rounded-full border-[0.125rem] border-black/20 border-t-black"></span>Connexion…
                    </span>
                </button>
            </form>

            <p class="mt-10 flex items-center gap-2 text-[0.76rem] text-gris">
                <x-heroicon-o-finger-print class="size-4 shrink-0" />
                Chaque accès est enregistré et signalé.
            </p>
        </div>

        <p class="absolute bottom-6 text-[0.72rem] text-gris-2">© {{ date('Y') }} Wintg · Lomé</p>
    </section>
</main>
@endsection
