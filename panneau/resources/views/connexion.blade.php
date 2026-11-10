@extends('layouts.tw')

@section('titre', 'Wintg - Connexion')

@section('corps')
<main class="grid min-h-screen grid-cols-[1.12fr_1fr] gap-3 p-3">
    {{-- À gauche : la carte de cases animées et le logo Wintg --}}
    <section class="relative overflow-hidden rounded-2xl border border-bord bg-surface" aria-hidden="true">
        <div x-data="grille" class="absolute inset-6 grid grid-cols-16 content-start gap-[0.35rem] overflow-hidden"></div>
        <div class="absolute inset-x-0 bottom-0 flex flex-col gap-4 bg-linear-to-t from-surface from-45% to-transparent px-8 pt-32 pb-8">
            <img src="/img/wintg-logo.svg" alt="" class="h-12 w-auto self-start">
            <p class="font-mono text-[0.7rem] tracking-[0.2em] text-gris">PANNEAU D'ADMINISTRATION · SERVEURS · SITES · SAUVEGARDES</p>
        </div>
    </section>

    {{-- À droite : le formulaire --}}
    <section class="relative flex items-center justify-center">
        <div x-data="connexion" class="w-[25rem]">
            <div class="mb-10 flex items-center justify-between">
                <img src="/img/wintg-symbole.svg" alt="Wintg" class="h-7 w-auto">
                <span class="inline-flex items-center gap-2 rounded-full border border-bord px-3 py-1 text-[0.72rem] text-gris">
                    <span class="size-[0.4rem] rounded-full bg-vert"></span>Accès sécurisé
                </span>
            </div>

            <h1 class="text-[2rem] leading-tight font-semibold tracking-tight">Connexion</h1>
            <p class="mt-2 text-[0.9rem] text-gris">Entrez vos identifiants d'administrateur.</p>

            @if (session('message'))
                <div class="mt-6 flex items-center gap-3 rounded-xl border border-bord bg-carte px-4 py-3 text-[0.85rem]">
                    @include('partials.icone', ['n' => 'ok', 'c' => 'size-4 shrink-0 text-vert'])
                    <span>{{ session('message') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div class="mt-6 flex items-center gap-3 rounded-xl border border-rouge/30 bg-rouge/[0.07] px-4 py-3 text-[0.85rem] text-red-200" role="alert">
                    @include('partials.icone', ['n' => 'alerte', 'c' => 'size-4 shrink-0 text-rouge'])
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form method="post" action="{{ route('connexion.envoyer') }}" class="mt-8 flex flex-col gap-3" x-on:submit="envoyer" novalidate>
                @csrf
                <div class="champ-flottant {{ $errors->any() ? 'faux' : '' }}">
                    <input id="identifiant" type="text" name="identifiant" value="{{ old('identifiant') }}" placeholder=" "
                           autocomplete="username" autocapitalize="none" autocorrect="off" spellcheck="false" maxlength="80" required autofocus>
                    <label for="identifiant">Identifiant</label>
                    @include('partials.icone', ['n' => 'utilisateur', 'c' => 'icone-champ'])
                </div>

                <div class="champ-flottant {{ $errors->any() ? 'faux' : '' }}">
                    <input id="mot_de_passe" type="password" name="mot_de_passe" placeholder=" " autocomplete="current-password" maxlength="200" required
                           x-ref="mdp" x-bind:type="typeMdp" x-on:keydown="touche" x-on:keyup="touche">
                    <label for="mot_de_passe">Mot de passe</label>
                    @include('partials.icone', ['n' => 'cadenas', 'c' => 'icone-champ'])
                    <button type="button" x-on:click="basculer" x-bind:aria-label="libelleOeil" aria-label="Afficher le mot de passe"
                            class="absolute top-1/2 right-3 grid size-8 -translate-y-1/2 place-items-center rounded-lg text-gris transition hover:bg-white/5 hover:text-texte">
                        <span x-show="pasVoir">@include('partials.icone', ['n' => 'oeil', 'c' => 'size-[1.1rem]'])</span>
                        <span x-show="voir" x-cloak>@include('partials.icone', ['n' => 'oeil-barre', 'c' => 'size-[1.1rem]'])</span>
                    </button>
                </div>

                <p x-show="majuscules" x-cloak class="flex items-center gap-2 px-1 text-[0.78rem] text-amber-200/90">
                    @include('partials.icone', ['n' => 'alerte', 'c' => 'size-[0.95rem]']) Majuscules activées
                </p>

                <button type="submit" x-bind:disabled="envoi"
                        class="group mt-3 flex h-12 w-full items-center justify-center rounded-xl bg-white text-[0.92rem] font-semibold text-black transition hover:bg-neutral-200 disabled:cursor-wait disabled:opacity-80">
                    <span x-show="pasEnvoi" class="flex items-center gap-2">
                        Se connecter @include('partials.icone', ['n' => 'fleche', 'c' => 'size-4 transition group-hover:translate-x-0.5'])
                    </span>
                    <span x-show="envoi" x-cloak class="flex items-center gap-2">
                        <span class="size-4 animate-tourne rounded-full border-[0.125rem] border-black/20 border-t-black"></span>Connexion…
                    </span>
                </button>
            </form>

            <div class="mt-8 flex items-center gap-3 border-t border-bord pt-6 text-[0.78rem] text-gris">
                @include('partials.icone', ['n' => 'bouclier', 'c' => 'size-4 shrink-0'])
                <span>Connexion chiffrée · chaque accès est enregistré et signalé</span>
            </div>
        </div>

        <p class="absolute bottom-6 text-[0.72rem] text-gris-2">© {{ date('Y') }} Wintg · Lomé</p>
    </section>
</main>
@endsection
