<x-layouts.admin title="Administrateurs">
  <div x-data="{ add: false, pwId: null, pwName: '', delId: null, delName: '' }">
    <x-adm.head title="Administrateurs" :sub="'Qui peut entrer dans ce panneau'" icon="M16 11a4 4 0 1 0-4-4 4 4 0 0 0 4 4zm-8 8a6 6 0 0 1 12 0M4 8v4M2 10h4">
        <x-slot:actions>
            <button x-on:click="add = true" class="rounded-full bg-ink px-5 py-2.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">+ Ajouter</button>
        </x-slot:actions>
    </x-adm.head>

    <div class="mt-5 space-y-2">
        @forelse ($admins as $a)
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-[1.5rem] border border-ink/10 bg-white p-4">
                <div>
                    <p class="text-sm">{{ $a->username }}
                        @if ($a->id === $currentId)<span class="ml-1.5 rounded-full bg-green-100 px-2.5 py-0.5 text-[11px] text-green-700">vous</span>@endif
                    </p>
                    <p class="text-xs text-ink/45">Créé le {{ $a->created_at?->format('d/m/Y') ?? '—' }}</p>
                </div>
                <div class="flex items-center gap-2">
                    <button x-on:click="pwId = {{ $a->id }}; pwName = @js($a->username)" class="rounded-full border border-ink/15 bg-white px-4 py-2.5 text-sm transition-colors hover:border-brand-500">Mot de passe</button>
                    @if ($a->id !== $currentId && $admins->count() > 1)
                        <button type="button" x-on:click="delId = {{ $a->id }}; delName = @js($a->username)" class="rounded-full border border-red-200 bg-red-50 px-4 py-2 text-sm text-red-600 hover:bg-red-100">Supprimer</button>
                    @endif
                </div>
            </div>
        @empty
            <div class="rounded-2xl border border-dashed border-ink/15 bg-white/50 p-10 text-center text-sm text-ink/55">
                <svg class="mx-auto mb-3 h-8 w-8 text-ink/25" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z"/></svg>
                Aucun administrateur pour le moment.
            </div>
        @endforelse
    </div>

    {{-- Ajouter --}}
    <div x-show="add" x-cloak class="fixed inset-0 z-[100]">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="add=false"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="add=false">
            <div class="mx-auto w-full max-w-sm rounded-4xl border border-ink/10 bg-brand-50 p-6 shadow-warm" x-on:click.stop x-data="{ show: false }">
                <h2 class="text-lg">Nouvel administrateur</h2>
                <form method="POST" action="{{ route('admin.admins.store') }}" class="mt-4 space-y-3">
                    @csrf
                    <input name="username" required maxlength="40" placeholder="Identifiant" autocomplete="off" class="w-full rounded-2xl border border-ink/15 bg-white px-4 py-3 text-sm outline-none transition focus:border-brand-500">
                    <div class="relative">
                        <input x-bind:type="show ? 'text' : 'password'" name="password" required minlength="6" placeholder="Mot de passe (min. 6)" autocomplete="new-password" class="w-full rounded-xl border border-ink/15 bg-white px-4 py-3 pr-11 text-sm outline-none focus:border-brand-500">
                        <button type="button" x-on:click="show = !show" class="absolute inset-y-0 right-0 flex items-center px-3 text-ink/40 hover:text-ink/70" aria-label="Afficher/masquer le mot de passe">
                            <svg x-show="!show" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
                            <svg x-show="show" x-cloak class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88"/></svg>
                        </button>
                    </div>
                    <div class="flex gap-2 pt-1"><button type="button" x-on:click="add=false" class="flex-1 rounded-full border border-ink/15 bg-white px-4 py-3 text-sm hover:bg-brand-50">Annuler</button><button class="flex-1 rounded-full bg-ink px-4 py-3 text-sm text-brand-50 transition-colors hover:bg-coal">Créer</button></div>
                </form>
            </div>
        </div>
    </div>

    {{-- Changer mot de passe --}}
    <div x-show="pwId !== null" x-cloak class="fixed inset-0 z-[100]">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="pwId=null"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="pwId=null">
            <div class="mx-auto w-full max-w-sm rounded-4xl border border-ink/10 bg-brand-50 p-6 shadow-warm" x-on:click.stop x-data="{ show: false }">
                <h2 class="text-lg">Mot de passe — <span x-text="pwName"></span></h2>
                <form method="POST" x-bind:action="@js(route('admin.admins.password', ['admin' => '__ID__'])).replace('__ID__', pwId)" class="mt-4 space-y-3">
                    @csrf
                    <div class="relative">
                        <input x-bind:type="show ? 'text' : 'password'" name="password" required minlength="6" placeholder="Nouveau mot de passe (min. 6)" autocomplete="new-password" class="w-full rounded-xl border border-ink/15 bg-white px-4 py-3 pr-11 text-sm outline-none focus:border-brand-500">
                        <button type="button" x-on:click="show = !show" class="absolute inset-y-0 right-0 flex items-center px-3 text-ink/40 hover:text-ink/70" aria-label="Afficher/masquer le mot de passe">
                            <svg x-show="!show" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
                            <svg x-show="show" x-cloak class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88"/></svg>
                        </button>
                    </div>
                    <div class="flex gap-2 pt-1"><button type="button" x-on:click="pwId=null" class="flex-1 rounded-full border border-ink/15 bg-white px-4 py-3 text-sm hover:bg-brand-50">Annuler</button><button class="flex-1 rounded-full bg-ink px-4 py-3 text-sm text-brand-50 transition-colors hover:bg-coal">Mettre à jour</button></div>
                </form>
            </div>
        </div>
    </div>

    {{-- Confirmation suppression --}}
    <div x-show="delId !== null" x-cloak class="fixed inset-0 z-[100]">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="delId=null"></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="delId=null">
            <div class="mx-auto w-full max-w-sm rounded-4xl border border-ink/10 bg-brand-50 p-6 shadow-warm" x-on:click.stop>
                <h2 class="text-lg">Supprimer l'administrateur</h2>
                <p class="mt-2 text-sm text-ink/60">Cette action est définitive. Le compte <span class="font-medium text-ink" x-text="delName"></span> perdra tout accès au back-office.</p>
                <form method="POST" x-bind:action="@js(route('admin.admins.destroy', ['admin' => '__ID__'])).replace('__ID__', delId)" class="mt-4 flex gap-2">
                    @csrf
                    <button type="button" x-on:click="delId=null" class="flex-1 rounded-full border border-ink/15 bg-white px-4 py-3 text-sm hover:bg-brand-50">Annuler</button>
                    <button class="flex-1 rounded-full border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-600 hover:bg-red-100">Supprimer</button>
                </form>
            </div>
        </div>
    </div>
  </div>
</x-layouts.admin>
