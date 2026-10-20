<x-layouts.admin title="Identité">
    <div class="max-w-2xl"
         x-data="{
             logoPreview: null,
             faviconPreview: null,
             pickLogo(e) { const f = e.target.files && e.target.files[0]; this.logoPreview = f ? URL.createObjectURL(f) : null; },
             pickFavicon(e) { const f = e.target.files && e.target.files[0]; this.faviconPreview = f ? URL.createObjectURL(f) : null; }
         }">
        <x-adm.head title="Identité du site" :sub="'Logo, favicon et informations publiques'" icon="M4 5h16v14H4zM4 9h16" />

        <form method="POST" action="{{ route('admin.identity.update') }}" enctype="multipart/form-data" class="mt-6 space-y-4">
            @csrf

            {{-- Logo --}}
            <div class="rounded-[1.5rem] border border-ink/10 bg-white p-5">
                <p class="text-sm">Logo</p>
                <div class="mt-3 flex items-center gap-4">
                    <div class="grid h-16 w-16 shrink-0 place-items-center overflow-hidden rounded-2xl bg-brand-50">
                        <template x-if="logoPreview">
                            <img :src="logoPreview" class="h-full w-full object-contain" alt="aperçu logo">
                        </template>
                        <template x-if="!logoPreview">
                            <span class="grid h-full w-full place-items-center">
                                @if ($logo)
                                    <img src="{{ $logo }}" class="h-full w-full object-contain" alt="logo actuel">
                                @else
                                    <span class="text-[11px] text-ink/40">aucun</span>
                                @endif
                            </span>
                        </template>
                    </div>
                    <input type="file" name="logo" accept=".png,.jpg,.jpeg,.webp,.gif" x-on:change="pickLogo($event)"
                           class="block w-full text-sm text-ink/70 file:mr-3 file:rounded-full file:border-0 file:bg-ink file:px-4 file:py-2 file:text-brand-50">
                </div>
                <p class="mt-2 text-xs text-ink/45">PNG, JPG, WEBP ou GIF · max 5 Mo.</p>
            </div>

            {{-- Favicon --}}
            <div class="rounded-[1.5rem] border border-ink/10 bg-white p-5">
                <p class="text-sm">Favicon</p>
                <div class="mt-3 flex items-center gap-4">
                    <div class="favicon-preview grid h-12 w-12 shrink-0 place-items-center overflow-hidden rounded-xl border border-ink/10">
                        <template x-if="faviconPreview">
                            <img :src="faviconPreview" class="h-full w-full object-contain" alt="aperçu favicon">
                        </template>
                        <template x-if="!faviconPreview">
                            <span class="grid h-full w-full place-items-center">
                                @if ($favicon)
                                    <img src="{{ $favicon }}" class="h-full w-full object-contain" alt="favicon actuel">
                                @else
                                    <span class="text-[11px] text-ink/40">—</span>
                                @endif
                            </span>
                        </template>
                    </div>
                    <input type="file" name="favicon" accept=".png,.ico,.jpg,.jpeg,.webp" x-on:change="pickFavicon($event)"
                           class="block w-full text-sm text-ink/70 file:mr-3 file:rounded-full file:border-0 file:bg-ink file:px-4 file:py-2 file:text-brand-50">
                </div>
                <p class="mt-2 text-xs text-ink/45">PNG, ICO, JPG ou WEBP · carré, 32–512 px · max 4 Mo.</p>
            </div>

            {{-- WhatsApp --}}
            <div class="rounded-[1.5rem] border border-ink/10 bg-white p-5">
                <p class="text-sm">Lien de la chaîne WhatsApp</p>
                <input name="whatsapp_url" value="{{ $whatsapp === '#' ? '' : $whatsapp }}" placeholder="https://whatsapp.com/channel/..."
                       class="mt-3 w-full rounded-2xl border border-ink/15 bg-white px-4 py-3 text-sm outline-none transition focus:border-brand-500">
                <p class="mt-2 text-xs text-ink/45">Utilisé par le bouton « Rejoindre la chaîne » (footer + contact). Laissez vide pour masquer le bouton.</p>
            </div>

            {{-- Signature des contrats --}}
            <div class="rounded-[1.5rem] border border-ink/10 bg-white p-5">
                <p class="text-sm">Signature des contrats</p>
                <p class="mt-1 text-xs leading-relaxed text-ink/55">
                    Dessinez ici la signature qui apparaîtra, déjà apposée, sur le contrat que chaque
                    marchand signe avant d'ouvrir la banque. Elle est enregistrée telle que vous la tracez.
                </p>

                @error('signature')<p class="mt-2 rounded-xl bg-red-50 px-3 py-2 text-xs text-red-600">{{ $message }}</p>@enderror

                <div class="mt-4">
                    <x-signature-pad name="signature" :current="$signature" label="Tracez la signature" />
                </div>

                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    <label class="block">
                        <span class="text-xs text-ink/55">Nom du signataire</span>
                        <input name="contract_signatory" value="{{ old('contract_signatory', $signataire) }}" maxlength="120"
                               placeholder="Ex. Samuel Tchona"
                               class="mt-1 w-full rounded-xl border border-ink/15 bg-brand-50 px-3 py-2 text-sm outline-none focus:border-brand-500">
                    </label>
                    <label class="block">
                        <span class="text-xs text-ink/55">Fonction</span>
                        <input name="contract_signatory_role" value="{{ old('contract_signatory_role', $signataireRole) }}" maxlength="120"
                               placeholder="Ex. Directeur général"
                               class="mt-1 w-full rounded-xl border border-ink/15 bg-brand-50 px-3 py-2 text-sm outline-none focus:border-brand-500">
                    </label>
                </div>
            </div>
            <button class="rounded-full bg-ink px-5 py-2.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">Enregistrer</button>
        </form>
    </div>

    <style>
        .favicon-preview {
            background-color: #fff;
            background-image:
                linear-gradient(45deg, rgba(0,0,0,.06) 25%, transparent 25%),
                linear-gradient(-45deg, rgba(0,0,0,.06) 25%, transparent 25%),
                linear-gradient(45deg, transparent 75%, rgba(0,0,0,.06) 75%),
                linear-gradient(-45deg, transparent 75%, rgba(0,0,0,.06) 75%);
            background-size: 12px 12px;
            background-position: 0 0, 0 6px, 6px -6px, -6px 0;
        }
    </style>
</x-layouts.admin>
