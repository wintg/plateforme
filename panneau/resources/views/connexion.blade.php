@extends('layouts.tw')

@section('titre', 'Wintg - Connexion')

@section('corps')
<main class="grid min-h-screen grid-cols-[1.12fr_1fr] gap-3 p-3">
    {{-- À gauche : la grille de cases. Elle dessine l'erreur (croix), le blocage (cadenas) ou la déconnexion (coche). --}}
    @php
        $erreur = $errors->first();
        $motif = $erreur ? (str_starts_with($erreur, 'Trop d') ? 'bloque' : 'erreur') : (session('message') ? 'ok' : '');
        $texte = $erreur ?: session('message');
    @endphp
    <section class="relative overflow-hidden rounded-2xl border border-bord bg-surface">
        <div x-data="grille" data-motif="{{ $motif }}" class="absolute inset-6 grid grid-cols-17 content-start gap-[0.35rem] overflow-hidden" aria-hidden="true"></div>
        <div class="absolute inset-x-0 bottom-0 flex flex-col gap-4 bg-linear-to-t from-surface from-45% to-transparent px-8 pt-32 pb-8">
            @if ($texte)
                <p class="max-w-[30rem] text-[1.6rem] leading-tight font-semibold tracking-tight {{ $erreur ? 'text-red-200' : 'text-texte' }}" role="alert">{{ $texte }}</p>
            @endif
            <img src="/img/wintg-logo.svg" alt="" class="h-12 w-auto self-start">
            <p class="font-mono text-[0.7rem] tracking-[0.2em] text-gris">PANNEAU D'ADMINISTRATION · SERVEURS · SITES · SAUVEGARDES</p>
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

        </div>

        <p class="absolute bottom-6 text-[0.72rem] text-gris-2">© {{ date('Y') }} Wintg · Lomé</p>
    </section>
</main>
@endsection
