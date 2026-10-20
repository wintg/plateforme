<x-layouts.admin title="Photos de profil">
    <div class="mx-auto max-w-3xl pb-24">
        <x-adm.head title="Photos de profil"
                    :sub="'Les sept photos proposées aux marchands dans leur profil'"
                    icon="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zm-7 9a7 7 0 0 1 14 0" />

        <div class="mt-6 rounded-[1.5rem] border border-brand-300/40 bg-brand-100/50 p-5">
            <p class="text-sm leading-relaxed text-ink/70">
                Le marchand touche l’appareil photo de son profil : ces photos s’affichent quatre par ligne,
                suivies de sa galerie. Chaque image est recadrée au carré. Remplacer une photo la change
                pour tous ceux qui l’avaient choisie ; vider une case les ramène au logo Tchin.
            </p>
        </div>

        @if (session('ok'))
            <p class="mt-4 rounded-2xl bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('ok') }}</p>
        @endif
        @if ($errors->any())
            <p class="mt-4 rounded-2xl bg-red-50 px-4 py-3 text-sm text-red-600">{{ $errors->first() }}</p>
        @endif

        <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
            @foreach ($cases as $n => $c)
                <div class="rounded-[1.5rem] border border-ink/10 bg-white p-4 text-center">
                    <p class="text-xs text-ink/45">Photo {{ $n }}</p>

                    @if ($c['url'])
                        <img src="{{ $c['url'] }}" alt="" class="mx-auto mt-3 h-20 w-20 rounded-full object-cover ring-1 ring-ink/10">
                        <p class="mt-2 text-[11px] text-ink/40">{{ $c['choix'] }} marchand{{ $c['choix'] > 1 ? 's' : '' }}</p>
                    @else
                        <span class="mx-auto mt-3 grid h-20 w-20 place-items-center rounded-full border border-dashed border-ink/20 text-xs text-ink/35">Vide</span>
                        <p class="mt-2 text-[11px] text-ink/40">&nbsp;</p>
                    @endif

                    {{-- Choisir le fichier l'envoie aussitôt. --}}
                    <form method="POST" action="{{ route('admin.avatars.update') }}" enctype="multipart/form-data" class="mt-3">
                        @csrf
                        <input type="hidden" name="n" value="{{ $n }}">
                        <label class="block cursor-pointer rounded-full bg-ink px-3 py-2 text-xs text-brand-50 transition-colors hover:bg-brand-500">
                            {{ $c['url'] ? 'Remplacer' : 'Ajouter' }}
                            <input type="file" name="photo" accept="image/png,image/jpeg,image/webp" class="sr-only" onchange="this.form.submit()">
                        </label>
                    </form>

                    @if ($c['url'])
                        <form method="POST" action="{{ route('admin.avatars.destroy') }}" class="mt-1.5"
                              onsubmit="return confirm('Vider la case {{ $n }} ?{{ $c['choix'] ? ' '.$c['choix'].' marchand(s) reviendront au logo Tchin.' : '' }}')">
                            @csrf
                            <input type="hidden" name="n" value="{{ $n }}">
                            <button class="w-full rounded-full px-3 py-1.5 text-xs text-red-600 transition-colors hover:bg-red-50">Vider</button>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</x-layouts.admin>
