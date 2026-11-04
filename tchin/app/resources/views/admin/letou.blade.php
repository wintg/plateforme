<x-layouts.admin title="Letou">
    <div class="mx-auto max-w-3xl pb-24" x-data="{ ajout: false, ouverte: null }">
        <x-adm.head title="Letou"
                    :sub="'L’assistant des marchands : ses ressources d’étude et ses réglages'"
                    icon="M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zm-3 8h.01M15 11h.01M8.5 15a4.5 4.5 0 0 0 7 0" />

        <div class="mt-6 grid grid-cols-3 gap-3">
            @foreach ([['Discussions', $stats['discussions']], ['Messages', $stats['messages']], ['Marchands', $stats['marchands']]] as [$l, $n])
                <div class="rounded-[1.5rem] border border-ink/10 bg-white p-4">
                    <p class="text-xs text-ink/50">{{ $l }}</p>
                    <p class="mt-1 text-xl">{{ number_format($n, 0, ',', ' ') }}</p>
                </div>
            @endforeach
        </div>

        @unless ($pret)
            <div class="mt-4 rounded-[1.5rem] border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                La clé OpenAI n’est pas réglée (Liens de paiement › Letou) : Letou ne peut pas répondre.
            </div>
        @endunless

        {{-- ---------- Ressources d'étude ---------- --}}
        <div class="mt-6 rounded-[1.5rem] border border-ink/10 bg-white p-5">
            <div class="flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-sm">Ressources d’étude</p>
                    <p class="mt-0.5 text-xs text-ink/50">Letou s’en inspire pour répondre (les plus proches de la question). Les ressources « apprises » viennent des discussions, sans donnée personnelle.</p>
                </div>
                <button type="button" x-on:click="ajout = !ajout" class="shrink-0 rounded-full bg-ink px-4 py-2 text-sm text-brand-50 transition-colors hover:bg-brand-500">Ajouter</button>
            </div>

            <form x-show="ajout" x-cloak method="POST" action="{{ route('admin.letou.ajouter') }}" enctype="multipart/form-data" class="mt-4 space-y-3 rounded-2xl bg-brand-50/60 p-4">
                @csrf
                <input name="titre" required maxlength="160" placeholder="Titre (ex. Gérer sa trésorerie de boutique)" value="{{ old('titre') }}"
                       class="w-full rounded-full border border-ink/15 bg-white px-4 py-2.5 text-sm outline-none focus:border-ink/40">
                <textarea name="contenu" rows="6" placeholder="Le contenu (ou joignez un fichier : PDF, Word, Excel, PowerPoint, texte)"
                          class="w-full rounded-2xl border border-ink/15 bg-white px-4 py-3 text-sm outline-none focus:border-ink/40">{{ old('contenu') }}</textarea>
                <input type="file" name="fichier" accept=".pdf,.doc,.docx,.xls,.xlsx,.csv,.txt,.md,.ppt,.pptx,.odt,.ods,.odp,.rtf,.json" class="block w-full text-sm">
                <button class="rounded-full bg-ink px-5 py-2.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">Enregistrer la ressource</button>
            </form>

            <form method="GET" class="mt-4 flex flex-wrap items-center gap-2">
                <input name="q" value="{{ $q }}" placeholder="Chercher" class="min-w-0 flex-1 rounded-full border border-ink/15 bg-white px-4 py-2 text-sm outline-none focus:border-ink/40">
                @foreach ([null => 'Toutes', 'admin' => 'Données ('.$compte['admin'].')', 'appris' => 'Apprises ('.$compte['appris'].')'] as $k => $l)
                    <a href="{{ route('admin.letou', array_filter(['q' => $q, 'origine' => $k])) }}"
                       class="rounded-full px-3 py-2 text-xs {{ $origine === ($k ?: null) ? 'bg-ink text-brand-50' : 'bg-ink/5 text-ink/70' }}">{{ $l }}</a>
                @endforeach
            </form>

            <div class="mt-4 divide-y divide-ink/5">
                @forelse ($ressources as $r)
                    <div class="py-3">
                        <button type="button" x-on:click="ouverte = ouverte === {{ $r->id }} ? null : {{ $r->id }}" class="flex w-full items-center gap-3 text-left">
                            <span class="shrink-0 rounded-full px-2 py-0.5 text-[0.65rem] {{ $r->origine === 'appris' ? 'bg-brand-300 text-ink' : 'bg-ink/5 text-ink/60' }}">{{ $r->origine === 'appris' ? 'Apprise' : 'Donnée' }}</span>
                            <span class="min-w-0 flex-1 truncate text-sm {{ $r->actif ? '' : 'text-ink/40 line-through' }}">{{ $r->titre }}</span>
                            <span class="shrink-0 text-xs text-ink/40">{{ $r->created_at?->fuseau()->format('d/m H:i') }}</span>
                        </button>
                        <form x-show="ouverte === {{ $r->id }}" x-cloak method="POST" action="{{ route('admin.letou.modifier', $r) }}" class="mt-3 space-y-2">
                            @csrf
                            <input name="titre" value="{{ $r->titre }}" maxlength="160" class="w-full rounded-full border border-ink/15 px-4 py-2 text-sm outline-none focus:border-ink/40">
                            <textarea name="contenu" rows="8" class="w-full rounded-2xl border border-ink/15 px-4 py-3 text-sm outline-none focus:border-ink/40">{{ $r->contenu }}</textarea>
                            <div class="flex flex-wrap items-center gap-3">
                                <label class="flex items-center gap-2 text-sm"><input type="hidden" name="actif" value="0"><input type="checkbox" name="actif" value="1" @checked($r->actif)> Active</label>
                                <button class="rounded-full bg-ink px-4 py-2 text-sm text-brand-50 hover:bg-brand-500">Enregistrer</button>
                                <button formaction="{{ route('admin.letou.supprimer', $r) }}" class="rounded-full bg-red-50 px-4 py-2 text-sm text-red-700 hover:bg-red-100">Supprimer</button>
                            </div>
                        </form>
                    </div>
                @empty
                    <p class="py-6 text-center text-sm text-ink/45">Aucune ressource pour le moment.</p>
                @endforelse
            </div>
            <div class="mt-3">{{ $ressources->links() }}</div>
        </div>

        {{-- ---------- Réglages ---------- --}}
        <form method="POST" action="{{ route('admin.letou.reglages') }}" class="mt-4 rounded-[1.5rem] border border-ink/10 bg-white p-5">
            @csrf
            <p class="text-sm">Réglages</p>
            <p class="mt-0.5 text-xs text-ink/50">Jamais montrés au marchand : pour lui, c’est Letou. Laissez vide pour la valeur par défaut.</p>
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                @foreach ([['chat', 'Modèle de la discussion', 'gpt-5.4-mini'], ['live', 'Modèle du mode live', 'gpt-realtime'], ['transcription', 'Modèle de la dictée', 'gpt-4o-mini-transcribe']] as [$k, $l, $p])
                    <label class="block">
                        <span class="text-xs text-ink/55">{{ $l }}</span>
                        <input name="{{ $k }}" value="{{ $reglages[$k] }}" placeholder="{{ $p }}" class="mt-1 w-full rounded-full border border-ink/15 px-4 py-2 text-sm outline-none focus:border-ink/40">
                    </label>
                @endforeach
                <div class="block" x-data="{ v: @js($reglages['voix']), ouvert: false }" x-on:click.outside="ouvert = false">
                    <span class="text-xs text-ink/55">Voix du mode live</span>
                    <input type="hidden" name="voix" x-bind:value="v">
                    <button type="button" x-on:click="ouvert = !ouvert" class="mt-1 flex w-full items-center justify-between rounded-full border border-ink/15 px-4 py-2 text-sm"><span x-text="v"></span><span class="text-ink/40">▾</span></button>
                    <div x-show="ouvert" x-cloak class="mt-1 grid grid-cols-3 gap-1 rounded-2xl bg-ink p-1.5 text-brand-50">
                        @foreach (['marin', 'cedar', 'coral', 'sage', 'shimmer', 'alloy', 'ash', 'ballad', 'echo', 'verse'] as $v)
                            <button type="button" x-on:click="v = '{{ $v }}'; ouvert = false" class="rounded-xl px-2 py-1.5 text-xs hover:bg-brand-50/10" x-bind:class="{ 'bg-brand-50/15': v === '{{ $v }}' }">{{ $v }}</button>
                        @endforeach
                    </div>
                </div>
            </div>
            <button class="mt-4 rounded-full bg-ink px-5 py-2.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">Enregistrer</button>
        </form>

        {{-- La voix ElevenLabs (3 nov. 2026) : la clé est collée ici par l'administrateur, gardée chiffrée, jamais réaffichée. --}}
        <form method="POST" action="{{ route('admin.letou.eleven') }}" class="mt-4 rounded-[1.5rem] border border-ink/10 bg-white p-5">
            @csrf
            <p class="text-sm">Voix ElevenLabs</p>
            <p class="mt-0.5 text-xs text-ink/50">La voix clonée de Letou pour le live et la lecture des réponses. La clé reste chiffrée et ne se réaffiche jamais : laissez le champ vide pour la garder.</p>
            <div class="mt-4 grid gap-3 sm:grid-cols-3">
                <label class="block sm:col-span-3">
                    <span class="text-xs text-ink/55">Clé API {{ $eleven['cle'] ? '(enregistrée)' : '(pas encore)' }}</span>
                    <input type="password" name="cle" autocomplete="off" placeholder="{{ $eleven['cle'] ? '•••••••• (vide = garder la clé actuelle)' : 'Collez la clé ElevenLabs' }}" class="mt-1 w-full rounded-full border border-ink/15 px-4 py-2 text-sm outline-none focus:border-ink/40">
                </label>
                <label class="block sm:col-span-2">
                    <span class="text-xs text-ink/55">ID de la voix clonée</span>
                    <input name="voix" value="{{ $eleven['voix'] }}" placeholder="ex. 21m00Tcm4TlvDq8ikWAM" class="mt-1 w-full rounded-full border border-ink/15 px-4 py-2 text-sm outline-none focus:border-ink/40">
                </label>
                <label class="block">
                    <span class="text-xs text-ink/55">Modèle</span>
                    <input name="modele" value="{{ $eleven['modele'] }}" placeholder="eleven_v3" class="mt-1 w-full rounded-full border border-ink/15 px-4 py-2 text-sm outline-none focus:border-ink/40">
                </label>
            </div>
            <div class="mt-4 flex flex-wrap items-center gap-3">
                <button class="rounded-full bg-ink px-5 py-2.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">Enregistrer la voix</button>
                @if ($eleven['cle'])
                    <label class="flex items-center gap-2 text-xs text-ink/55"><input type="checkbox" name="retirer" value="1"> Retirer la clé</label>
                @endif
            </div>
        </form>

        {{-- L'assistance Telegram (4 nov. 2026) : le jeton du bot est collé ici, gardé chiffré, jamais réaffiché ; enregistrer branche le webhook. --}}
        <form method="POST" action="{{ route('admin.letou.telegram') }}" class="mt-4 rounded-[1.5rem] border border-ink/10 bg-white p-5">
            @csrf
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0 flex-1">
                    <p class="text-sm">Assistant Telegram</p>
                    <p class="mt-0.5 text-xs text-ink/50">Letou sur Telegram pour tout le monde : les questions sur Tchin sans compte, puis le même Letou que sur tchin.tech une fois le compte connecté (e-mail + code), avec les mêmes règles (suspendu, identité non vérifiée, Tchin PIN). Le jeton reste chiffré et ne se réaffiche jamais.</p>
                </div>
                @if ($telegram['pret'])
                    <a href="https://t.me/{{ $telegram['nom'] }}" target="_blank" rel="noopener" class="shrink-0 rounded-full border border-ink/15 px-3 py-1 text-xs">{{ '@'.$telegram['nom'] }}</a>
                @endif
            </div>
            @if ($telegram['pret'])
                <div class="mt-4 flex gap-3 text-center">
                    <div class="flex-1 rounded-2xl bg-ink/5 px-3 py-2"><p class="text-lg">{{ $telegram['discussions'] }}</p><p class="text-[0.7rem] text-ink/50">discussions</p></div>
                    <div class="flex-1 rounded-2xl bg-ink/5 px-3 py-2"><p class="text-lg">{{ $telegram['relies'] }}</p><p class="text-[0.7rem] text-ink/50">comptes connectés</p></div>
                    <div class="flex-1 rounded-2xl bg-ink/5 px-3 py-2"><p class="text-lg">{{ $telegram['aujourdhui'] }}</p><p class="text-[0.7rem] text-ink/50">actives aujourd’hui</p></div>
                </div>
            @endif
            <label class="mt-4 block">
                <span class="text-xs text-ink/55">Jeton du bot {{ $telegram['pret'] ? '(enregistré)' : '(pas encore)' }}</span>
                <input type="password" name="jeton" autocomplete="off" placeholder="{{ $telegram['pret'] ? '•••••••• (vide = garder le jeton actuel)' : 'Collez le jeton donné par @BotFather' }}" class="mt-1 w-full rounded-full border border-ink/15 px-4 py-2 text-sm outline-none focus:border-ink/40">
            </label>
            <div class="mt-4 flex flex-wrap items-center gap-3">
                <button class="rounded-full bg-ink px-5 py-2.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">{{ $telegram['pret'] ? 'Enregistrer et rebrancher' : 'Enregistrer et brancher' }}</button>
                @if ($telegram['pret'])
                    <label class="flex items-center gap-2 text-xs text-ink/55"><input type="checkbox" name="retirer" value="1"> Arrêter l’assistant</label>
                @endif
            </div>
        </form>
    </div>
</x-layouts.admin>
