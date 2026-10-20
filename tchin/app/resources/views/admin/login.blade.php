@php
    $sbLogo = \App\Models\Setting::get('logo', config('tchin.logo'));
@endphp
<x-layouts.base title="Connexion admin">
<div class="min-h-[100dvh] lg:flex">

    {{-- ===== Le volet sombre : on sait tout de suite où l'on entre. ===== --}}
    <div class="relative hidden overflow-hidden bg-ink px-12 py-14 text-brand-50 lg:flex lg:w-[46%] lg:flex-col">
        <span class="absolute -right-24 -top-24 h-72 w-72 rounded-full bg-brand-500/15"></span>
        <span class="absolute -bottom-28 -left-16 h-80 w-80 rounded-full bg-brand-300/10"></span>

        <div class="relative flex items-center gap-2.5">
            @if ($sbLogo)
                <img src="{{ $sbLogo }}" alt="Tchin" class="h-8 w-auto object-contain">
            @else
                <svg viewBox="0 0 32 32" class="h-9 w-9"><circle cx="16" cy="16" r="15" fill="#F2A949"/><path d="M16 7a9 9 0 0 1 0 18z" fill="#161616"/></svg>
            @endif
            <span class="text-xl tracking-tight">Tchin</span>
            <span class="rounded-full bg-white/10 px-2 py-0.5 text-[10px] uppercase tracking-[0.14em] text-brand-50/70">Admin</span>
        </div>

        <div class="relative mt-auto">
            <h2 class="max-w-sm text-balance text-3xl leading-tight tracking-tight">Le back-office de Tchin</h2>
            <p class="mt-4 max-w-sm text-sm leading-relaxed text-brand-50/50">
                Marchands, transactions, trésorerie, vérifications d'identité et réglages de la plateforme.
                Chaque action est journalisée.
            </p>

            <div class="mt-8 flex flex-wrap gap-2 text-[11px] text-brand-50/40">
                <span class="rounded-full bg-white/[0.07] px-3 py-1.5">Accès restreint</span>
                <span class="rounded-full bg-white/[0.07] px-3 py-1.5">Tentatives limitées</span>
                <span class="rounded-full bg-white/[0.07] px-3 py-1.5">Journal d'audit</span>
            </div>
        </div>
    </div>

    {{-- ===== Le formulaire ===== --}}
    <div class="flex flex-1 items-center justify-center bg-brand-50 px-5 py-14">
        <div class="w-full max-w-sm" x-data="{ show: false, loading: false }">

            <div class="flex items-center justify-center gap-2.5 lg:hidden">
                @if ($sbLogo)
                    <img src="{{ $sbLogo }}" alt="Tchin" class="h-8 w-auto object-contain">
                @else
                    <svg viewBox="0 0 32 32" class="h-9 w-9"><circle cx="16" cy="16" r="15" fill="#161616"/><path d="M16 7a9 9 0 0 1 0 18z" fill="#F2A949"/></svg>
                @endif
                <span class="text-xl tracking-tight">Tchin</span>
            </div>

            <h1 class="mt-6 text-2xl tracking-tight lg:mt-0">Connexion</h1>
            <p class="mt-1.5 text-sm text-ink/50">Espace administrateur — accès réservé.</p>

            @if ($errors->any())
                <p role="alert" aria-live="polite" class="mt-5 rounded-2xl bg-red-50 px-4 py-3 text-sm text-red-600">{{ $errors->first() }}</p>
            @endif

            <form method="POST" action="{{ route('admin.login.post') }}" class="mt-6 space-y-4" x-on:submit="loading = true">
                @csrf
                <div>
                    <label for="username" class="mb-1.5 block text-xs text-ink/55">Identifiant</label>
                    <input id="username" name="username" value="{{ old('username') }}" autofocus autocomplete="username"
                           class="w-full rounded-2xl border border-ink/15 bg-white px-4 py-3.5 text-sm outline-none transition focus:border-brand-500">
                </div>

                <div>
                    <label for="password" class="mb-1.5 block text-xs text-ink/55">Mot de passe</label>
                    <div class="relative">
                        <input id="password" x-bind:type="show ? 'text' : 'password'" name="password" autocomplete="current-password"
                               class="w-full rounded-2xl border border-ink/15 bg-white px-4 py-3.5 pr-12 text-sm outline-none transition focus:border-brand-500">
                        <button type="button" x-on:click="show = !show" x-bind:aria-label="show ? 'Masquer le mot de passe' : 'Afficher le mot de passe'"
                                class="absolute inset-y-0 right-0 grid w-12 place-items-center text-ink/40 transition-colors hover:text-ink/70">
                            <svg x-show="!show" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-5 w-5"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z" stroke-linecap="round" stroke-linejoin="round"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg x-show="show" x-cloak viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-5 w-5"><path d="M3 3l18 18M10.6 10.6a3 3 0 0 0 4.2 4.2M9.9 5.2A9.7 9.7 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-3.2 3.9M6.1 6.1A17 17 0 0 0 2 12s3.5 7 10 7a9.7 9.7 0 0 0 3.1-.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </button>
                    </div>
                </div>

                <button x-bind:disabled="loading" class="w-full rounded-full bg-ink px-6 py-3.5 text-sm text-brand-50 transition-colors hover:bg-brand-500 disabled:opacity-60">
                    <span x-show="!loading">Se connecter</span>
                    <span x-show="loading" x-cloak>Connexion…</span>
                </button>
            </form>

            <p class="mt-6 text-center text-xs text-ink/35">Chaque connexion est enregistrée.</p>
        </div>
    </div>
</div>
</x-layouts.base>
