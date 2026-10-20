<x-layouts.admin title="Paramètres">
    <div class="mx-auto max-w-2xl pb-24" x-data="{ mode: @js($mode) }">
            <x-adm.head title="Paramètres de paiement" :sub="'Clés, mode et réglages du prestataire'" icon="M10.3 3.3h3.4l.5 2.3 2 .8 2-1.2 2.4 2.4-1.2 2 .8 2 2.3.5v3.4l-2.3.5-.8 2 1.2 2-2.4 2.4-2-1.2-2 .8-.5 2.3h-3.4l-.5-2.3-2-.8-2 1.2L3.3 17l1.2-2-.8-2L1.4 12.5V9.1l2.3-.5.8-2-1.2-2L5.7 2.2l2 1.2 2-.8z" />

        {{-- URL IPN --}}
        <div class="mt-6 rounded-[1.5rem] border border-ink/10 bg-white p-5" x-data="{ copied: false }">
            <p class="text-xs font-medium uppercase tracking-wide text-ink/50">URL de notification (IPN / Callback)</p>
            <p class="mt-1.5 text-xs text-ink/50">À coller dans le tableau de bord de votre prestataire de paiement (notification / callback).</p>
            <div class="mt-3 flex gap-2">
                <input readonly value="{{ $ipn_url }}"
                       class="w-full rounded-xl border border-ink/15 bg-brand-50 px-4 py-2.5 text-sm">
                <button type="button"
                        x-on:click="navigator.clipboard.writeText(@js($ipn_url)); copied = true; setTimeout(() => copied = false, 1500)"
                        class="shrink-0 rounded-full bg-ink px-5 py-2.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">
                    <span x-show="!copied">Copier</span><span x-show="copied" x-cloak>Copié ✓</span>
                </button>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.settings.update') }}" class="mt-4 space-y-4">
            @csrf

            {{-- BLOC 1 — Mode actif --}}
            <div class="rounded-[1.5rem] border border-ink/10 bg-white p-5">
                <p class="text-xs font-medium uppercase tracking-wide text-ink/50">Mode actif</p>
                <p class="mt-1.5 text-xs text-ink/50">Détermine quel jeu de clés (Public / Private / Token) et quels endpoints sont utilisés.</p>
                <div class="mt-3 flex gap-2">
                    <label class="flex-1">
                        <input type="radio" name="paydunya_mode" value="test" x-model="mode" class="peer sr-only" {{ $mode === 'test' ? 'checked' : '' }}>
                        <span class="block cursor-pointer rounded-xl border border-ink/15 px-4 py-3 text-center text-sm peer-checked:border-ink peer-checked:bg-ink peer-checked:text-brand-50">Test (sandbox)</span>
                    </label>
                    <label class="flex-1">
                        <input type="radio" name="paydunya_mode" value="live" x-model="mode" class="peer sr-only" {{ $mode === 'live' ? 'checked' : '' }}>
                        <span class="block cursor-pointer rounded-xl border border-ink/15 px-4 py-3 text-center text-sm peer-checked:border-ink peer-checked:bg-ink peer-checked:text-brand-50">Live (production)</span>
                    </label>
                </div>
            </div>

            {{-- BLOC 2 — Clés d'API --}}
            <div class="space-y-4">
                <p class="px-1 text-xs font-medium uppercase tracking-wide text-ink/50">Clés d'API</p>

                {{-- Master Key (commune) --}}
                <div class="rounded-[1.5rem] border border-ink/10 bg-white p-5">
                    <label class="flex items-center justify-between text-sm">
                        <span class="font-medium">Master Key <span class="text-ink/45">(commune sandbox &amp; live)</span></span>
                        @if ($status['master'])
                            <span class="rounded-full bg-green-100 px-2.5 py-0.5 text-[11px] text-green-700">configurée ✓</span>
                        @else
                            <span class="rounded-full bg-ink/10 px-2.5 py-0.5 text-[11px] text-ink/50">non configurée</span>
                        @endif
                    </label>
                    <input type="password" name="master" autocomplete="off"
                           placeholder="{{ $status['master'] ? '•••••••• (laisser vide pour garder)' : 'Coller la Master Key' }}"
                           class="mt-3 w-full rounded-xl border border-ink/15 bg-white px-4 py-2.5 text-sm outline-none focus:border-brand-500">
                </div>

                {{-- Clés sandbox --}}
                <div class="rounded-[1.5rem] border border-ink/10 bg-white p-5 transition-opacity duration-300"
                     :class="mode === 'test' ? 'opacity-100' : 'opacity-50'">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-medium">Sandbox (test)</p>
                        <span x-show="mode === 'test'" x-cloak
                              class="rounded-full bg-brand-100 px-2.5 py-0.5 text-[11px] text-ink/70">utilisé actuellement</span>
                    </div>
                    @foreach (['public' => 'Public Key', 'private' => 'Private Key', 'token' => 'Token'] as $k => $label)
                        <div class="mt-3">
                            <label class="flex items-center justify-between text-xs text-ink/60">
                                <span>{{ $label }}</span>
                                @if ($status["test_$k"])
                                    <span class="rounded-full bg-green-100 px-2 py-0.5 text-[11px] text-green-700">configurée ✓</span>
                                @else
                                    <span class="rounded-full bg-ink/10 px-2 py-0.5 text-[11px] text-ink/50">non configurée</span>
                                @endif
                            </label>
                            <input type="password" name="test_{{ $k }}" autocomplete="off"
                                   placeholder="{{ $status["test_$k"] ? '•••••••• (laisser vide pour garder)' : 'Coller la clé' }}"
                                   class="mt-1 w-full rounded-xl border border-ink/15 bg-white px-4 py-2.5 text-sm outline-none focus:border-brand-500">
                        </div>
                    @endforeach
                </div>

                {{-- Clés live --}}
                <div class="rounded-[1.5rem] border border-ink/10 bg-white p-5 transition-opacity duration-300"
                     :class="mode === 'live' ? 'opacity-100' : 'opacity-50'">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-medium">Production (live)</p>
                        <span x-show="mode === 'live'" x-cloak
                              class="rounded-full bg-brand-100 px-2.5 py-0.5 text-[11px] text-ink/70">utilisé actuellement</span>
                    </div>
                    @foreach (['public' => 'Public Key', 'private' => 'Private Key', 'token' => 'Token'] as $k => $label)
                        <div class="mt-3">
                            <label class="flex items-center justify-between text-xs text-ink/60">
                                <span>{{ $label }}</span>
                                @if ($status["live_$k"])
                                    <span class="rounded-full bg-green-100 px-2 py-0.5 text-[11px] text-green-700">configurée ✓</span>
                                @else
                                    <span class="rounded-full bg-ink/10 px-2 py-0.5 text-[11px] text-ink/50">non configurée</span>
                                @endif
                            </label>
                            <input type="password" name="live_{{ $k }}" autocomplete="off"
                                   placeholder="{{ $status["live_$k"] ? '•••••••• (laisser vide pour garder)' : 'Coller la clé' }}"
                                   class="mt-1 w-full rounded-xl border border-ink/15 bg-white px-4 py-2.5 text-sm outline-none focus:border-brand-500">
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- BLOC 3 — Telegram (notifications KYC) --}}
            <div class="space-y-4">
                <p class="px-1 text-xs font-medium uppercase tracking-wide text-ink/50">Telegram</p>
                <div class="rounded-[1.5rem] border border-ink/10 bg-white p-5">
                    <p class="text-sm font-medium">Notifications KYC</p>
                    <p class="mt-1.5 text-xs text-ink/50">Les soumissions de vérification d'identité sont envoyées à votre groupe Telegram privé.</p>
                    <div class="mt-3">
                        <label class="flex items-center justify-between text-xs text-ink/60">
                            <span>Token du bot</span>
                            @if ($tg_token_set)
                                <span class="rounded-full bg-green-100 px-2 py-0.5 text-[11px] text-green-700">configuré ✓</span>
                            @else
                                <span class="rounded-full bg-ink/10 px-2 py-0.5 text-[11px] text-ink/50">non configuré</span>
                            @endif
                        </label>
                        <input type="password" name="telegram_bot_token" autocomplete="off"
                               placeholder="{{ $tg_token_set ? '•••••••• (laisser vide pour garder)' : '123456:ABC-DEF...' }}"
                               class="mt-1 w-full rounded-xl border border-ink/15 bg-white px-4 py-2.5 text-sm outline-none focus:border-brand-500">
                    </div>
                    <div class="mt-3">
                        <label class="text-xs text-ink/60">ID du groupe / chat</label>
                        <input name="telegram_chat_id" value="{{ $tg_chat }}" placeholder="-1001234567890"
                               class="mt-1 w-full rounded-xl border border-ink/15 bg-white px-4 py-2.5 text-sm outline-none focus:border-brand-500">
                    </div>
                </div>
            </div>

            {{-- Barre d'action sticky --}}
            <div class="sticky bottom-0 -mx-1 mt-6 border-t border-ink/10 bg-brand-50/90 px-1 py-3 backdrop-blur-sm">
                <div class="flex items-center justify-end gap-3">
                    <p class="mr-auto text-xs text-ink/45">Laissez un champ vide pour conserver la valeur actuelle.</p>
                    <button type="submit" class="rounded-full bg-ink px-5 py-2.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">Enregistrer</button>
                </div>
            </div>
        </form>

        {{-- Portefeuille TRON principal (TronLink) : sa clé permet au serveur de signer
             seul les retraits en TRON. Formulaire à part : jamais mêlé aux autres clés. --}}
        <div class="mt-4 rounded-[1.5rem] border border-ink/10 bg-white p-5">
            <div class="flex items-center justify-between gap-3">
                <p class="text-sm font-medium">Portefeuille TRON principal (TronLink)</p>
                @if ($tron['cle'])
                    <span class="rounded-full bg-green-100 px-2 py-0.5 text-[11px] text-green-700">clé enregistrée ✓</span>
                @else
                    <span class="rounded-full bg-ink/10 px-2 py-0.5 text-[11px] text-ink/50">clé absente — retraits TRON fermés</span>
                @endif
            </div>
            <form method="POST" action="{{ route('admin.settings.adresse', ['reseau' => 'tron']) }}" class="mt-2 flex gap-2">
                @csrf
            <input type="text" name="adresse" value="{{ $tron['adresse'] ?? '' }}" autocomplete="off" autocapitalize="off" spellcheck="false" required
                       placeholder="Adresse du portefeuille principal"
                       class="w-full rounded-xl border border-ink/15 bg-white px-4 py-2.5 font-mono text-xs outline-none focus:border-brand-500">
            <button class="shrink-0 rounded-full bg-white px-5 py-2.5 text-sm ring-1 ring-ink/15 transition-colors hover:bg-ink hover:text-brand-50">Adresse</button>
            </form>
            @error('adresse_tron')<p class="mt-2 text-xs text-red-600">{{ $message }}</p>@enderror
            <p class="mt-2 text-xs leading-relaxed text-ink/50">Les dépôts des clients arrivent ici, et les retraits en TRON en partent, signés automatiquement par le serveur. Dans TronLink : ouvrez ce portefeuille → Gestion du portefeuille → Exporter la clé privée. La clé est vérifiée (elle doit ouvrir exactement cette adresse), chiffrée, et ne s’affiche plus jamais. Ne l’envoyez à personne.</p>
            @error('cle_tron')<p class="mt-2 text-xs text-red-600">{{ $message }}</p>@enderror
            <form method="POST" action="{{ route('admin.settings.cle_tron') }}" class="mt-3 flex gap-2">
                @csrf
                <input type="password" name="cle_tron" autocomplete="off" autocapitalize="off" spellcheck="false" required
                       placeholder="{{ $tron['cle'] ? '•••••••• (nouvelle clé pour remplacer)' : 'Clé privée (64 caractères)' }}"
                       class="w-full rounded-xl border border-ink/15 bg-white px-4 py-2.5 text-sm outline-none focus:border-brand-500">
                <button class="shrink-0 rounded-full bg-ink px-5 py-2.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">Enregistrer</button>
            </form>
            @if ($tron['cle'])
                <form method="POST" action="{{ route('admin.settings.cle_tron.retirer') }}" class="mt-2 text-right"
                      onsubmit="return confirm('Retirer la clé ? Les retraits en TRON seront fermés.')">
                    @csrf
                    <button class="text-xs text-red-600 hover:underline">Retirer la clé</button>
                </form>
            @endif
        </div>

        {{-- Portefeuilles principaux (2 oct. 2026) : BNB dans MetaMask, Solana dans Phantom (MetaMask
             n'exporte pas la clé Solana) : leurs clés
             permettent au serveur de signer seul les retraits BNB et SOL. Formulaires à part. --}}
        @foreach ([['bsc', 'BNB (MetaMask)', $bsc, 'Dans MetaMask : ce compte → ⋮ → Détails du compte → Clés privées → la clé des réseaux EVM (64 caractères). ⚠️ Elle ouvre ce compte sur TOUS les réseaux EVM (Ethereum, BNB Chain, WINTG…) : un compte MetaMask réservé à Tchin est le plus sûr.', 'Clé privée EVM (64 caractères)'],
                   ['sol', 'Solana (Phantom)', $sol, 'Dans Phantom : ⚙️ Paramètres → Gérer les comptes → ce compte → Afficher la clé privée (une longue suite de lettres et de chiffres). Un compte Phantom réservé à Tchin est le plus sûr.', 'Clé privée Solana (Phantom)'],
                   ['ton', 'TON (Tonkeeper)', $ton, 'Les dépôts TON arrivent directement ici, avec le commentaire de chaque client. Dans Tonkeeper : ⚙️ Réglages → Recovery Phrase (12 ou 24 mots). Un portefeuille réservé à Tchin est le plus sûr.', 'Phrase de 12 ou 24 mots, ou clé privée']] as [$r, $nom, $info, $aide, $ph])
            <div class="mt-4 rounded-[1.5rem] border border-ink/10 bg-white p-5">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-sm font-medium">Portefeuille {{ $nom }} principal</p>
                    @if ($info['cle'])
                        <span class="rounded-full bg-green-100 px-2 py-0.5 text-[11px] text-green-700">clé enregistrée ✓</span>
                    @else
                        <span class="rounded-full bg-ink/10 px-2 py-0.5 text-[11px] text-ink/50">clé absente — retraits {{ ['bsc' => 'BNB', 'sol' => 'SOL', 'ton' => 'TON'][$r] }} fermés</span>
                    @endif
                </div>
                <form method="POST" action="{{ route('admin.settings.adresse', ['reseau' => $r]) }}" class="mt-2 flex gap-2">
                    @csrf
                    <input type="text" name="adresse" value="{{ $info['adresse'] ?? '' }}" autocomplete="off" autocapitalize="off" spellcheck="false" required
                           placeholder="Adresse du portefeuille principal"
                           class="w-full rounded-xl border border-ink/15 bg-white px-4 py-2.5 font-mono text-xs outline-none focus:border-brand-500">
                    <button class="shrink-0 rounded-full bg-white px-5 py-2.5 text-sm ring-1 ring-ink/15 transition-colors hover:bg-ink hover:text-brand-50">Adresse</button>
                </form>
                @error('adresse_'.$r)<p class="mt-2 text-xs text-red-600">{{ $message }}</p>@enderror
                <p class="mt-2 text-xs leading-relaxed text-ink/50">Les dépôts des clients y sont renvoyés, et les retraits en {{ ['bsc' => 'BNB', 'sol' => 'SOL', 'ton' => 'TON'][$r] }} en partent, signés automatiquement par le serveur. {{ $aide }} La clé est vérifiée (elle doit ouvrir exactement cette adresse), chiffrée, et ne s’affiche plus jamais. Ne l’envoyez à personne.</p>
                @error('cle_'.$r)<p class="mt-2 text-xs text-red-600">{{ $message }}</p>@enderror
                <form method="POST" action="{{ route('admin.settings.cle_chaine', ['reseau' => $r]) }}" class="mt-3 flex gap-2">
                    @csrf
                    <input type="password" name="cle" autocomplete="off" autocapitalize="off" spellcheck="false" required
                           placeholder="{{ $info['cle'] ? '•••••••• (nouvelle clé pour remplacer)' : $ph }}"
                           class="w-full rounded-xl border border-ink/15 bg-white px-4 py-2.5 text-sm outline-none focus:border-brand-500">
                    <button class="shrink-0 rounded-full bg-ink px-5 py-2.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">Enregistrer</button>
                </form>
                @if ($info['cle'])
                    <form method="POST" action="{{ route('admin.settings.cle_chaine.retirer', ['reseau' => $r]) }}" class="mt-2 text-right"
                          onsubmit="return confirm('Retirer la clé ? Les retraits en {{ ['bsc' => 'BNB', 'sol' => 'SOL', 'ton' => 'TON'][$r] }} seront fermés.')">
                        @csrf
                        <button class="text-xs text-red-600 hover:underline">Retirer la clé</button>
                    </form>
                @endif
            </div>
        @endforeach
    </div>
</x-layouts.admin>
