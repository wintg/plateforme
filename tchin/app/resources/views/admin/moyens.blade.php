@php
    $sensDuType = fn ($t) => \App\Models\PaymentMethod::sens($t);
    $couleur = [
        'mobile_money' => 'bg-brand-300 text-ink',
        'card'         => 'bg-ink text-brand-50',
        'crypto'       => 'bg-green-600 text-white',
        'bank'         => 'bg-blue-600 text-white',
    ];
@endphp

<x-layouts.admin title="Moyens de paiement">
    <div class="mx-auto max-w-4xl pb-24">
        <x-adm.head title="Moyens de paiement"
                    :sub="'Par pays et par sens — ce que le site propose vraiment'"
                    icon="M3 8h18v10H3zM3 8l3-3h12l3 3M8 13h3" />

        {{-- ============ Les types ============ --}}
        <div class="mt-6 rounded-[1.5rem] border border-ink/10 bg-white p-5">
            <p class="text-xs font-medium uppercase tracking-wide text-ink/50">Types ouverts au public</p>
            <p class="mt-1.5 text-xs text-ink/50">
                Un type fermé n’apparaît nulle part sur le site, même si des moyens y sont allumés.
                Le Mobile Money n’a pas d’interrupteur : c’est le socle.
            </p>

            <div class="mt-3 space-y-2">
                @foreach ($types as $cle => $libelle)
                    <div class="flex items-center gap-3 rounded-2xl border border-ink/10 px-4 py-3">
                        <span class="rounded-full px-2.5 py-1 text-[11px] {{ $couleur[$cle] }}">{{ $libelle }}</span>

                        <span class="ml-auto text-xs text-ink/45">
                            @php $s = $sensDuType($cle); @endphp
                            {{ $s['payin'] ? 'encaisse' : '—' }} · {{ $s['payout'] ? 'verse' : 'ne verse pas' }}
                        </span>

                        @if ($cle === 'mobile_money')
                            <span class="rounded-full bg-green-100 px-3 py-1 text-[11px] text-green-700">Toujours ouvert</span>
                        @else
                            <form method="POST" action="{{ route('admin.methods.type') }}">
                                @csrf
                                <input type="hidden" name="type" value="{{ $cle }}">
                                <input type="hidden" name="actif" value="{{ $actifs[$cle] ? 0 : 1 }}">
                                <button class="rounded-full px-3 py-1 text-[11px] transition-colors {{ $actifs[$cle] ? 'bg-green-100 text-green-700 hover:bg-red-100 hover:text-red-700' : 'bg-ink/[.06] text-ink/50 hover:bg-green-100 hover:text-green-700' }}">
                                    {{ $actifs[$cle] ? 'Ouvert' : 'Fermé' }}
                                </button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        {{-- ============ Compte Tchin ============ --}}
        <div class="mt-4 rounded-[1.5rem] border border-ink/10 bg-white p-5">
            <p class="text-xs font-medium uppercase tracking-wide text-ink/50">Compte Tchin</p>
            <p class="mt-1.5 text-xs text-ink/50">
                Publiés sur la page Tarifs, comme les tarifs de chaque moyen ci-dessous.
                <b>La facturation ne les utilise pas encore</b> : elle garde son barème actuel jusqu’à ce qu’on les y branche.
            </p>

            <form method="POST" action="{{ route('admin.methods.transfers') }}" class="mt-3 grid gap-3 sm:grid-cols-2 xl:grid-cols-4 xl:items-end">
                @csrf
                <label class="block">
                    <span class="text-xs text-ink/55">Paiement reçu d’un compte Tchin (%)</span>
                    <input type="number" name="compte_tchin" value="{{ old('compte_tchin', $transferts['compte']) }}" min="0" max="100" step="0.01" required
                           class="mt-1 w-full rounded-xl border border-ink/15 bg-brand-50 px-3 py-2 text-sm outline-none focus:border-brand-500">
                </label>
                <label class="block">
                    <span class="text-xs text-ink/55">Entre comptes Tchin (%)</span>
                    <input type="number" name="transfert_comptes" value="{{ old('transfert_comptes', $transferts['comptes']) }}" min="0" max="100" step="0.01" required
                           class="mt-1 w-full rounded-xl border border-ink/15 bg-brand-50 px-3 py-2 text-sm outline-none focus:border-brand-500">
                </label>
                <label class="block">
                    <span class="text-xs text-ink/55">Entre les soldes d’un même compte (%)</span>
                    <input type="number" name="transfert_soldes" value="{{ old('transfert_soldes', $transferts['soldes']) }}" min="0" max="100" step="0.01" required
                           class="mt-1 w-full rounded-xl border border-ink/15 bg-brand-50 px-3 py-2 text-sm outline-none focus:border-brand-500">
                </label>
                <button class="rounded-full bg-ink px-5 py-2.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">Enregistrer</button>
            </form>
            @error('compte_tchin')<p class="mt-2 rounded-xl bg-red-50 px-3 py-2 text-xs text-red-600">{{ $message }}</p>@enderror
            @error('transfert_comptes')<p class="mt-2 rounded-xl bg-red-50 px-3 py-2 text-xs text-red-600">{{ $message }}</p>@enderror
            @error('transfert_soldes')<p class="mt-2 rounded-xl bg-red-50 px-3 py-2 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>

        {{-- ============ Ajouter ============ --}}
        <div class="mt-4 rounded-[1.5rem] border border-ink/10 bg-white p-5"
             x-data="{ type: 'crypto' }">
            <p class="text-xs font-medium uppercase tracking-wide text-ink/50">Ajouter un moyen</p>
            <p class="mt-1.5 text-xs text-ink/50">Ajouté éteint : on le remplit d’abord, on l’allume ensuite.</p>

            <form method="POST" action="{{ route('admin.methods.store') }}" enctype="multipart/form-data" class="mt-3 grid gap-3 sm:grid-cols-2">
                @csrf

                <label class="block">
                    <span class="text-xs text-ink/55">Pays</span>
                    <select name="country" class="mt-1 w-full rounded-xl border border-ink/15 bg-brand-50 px-3 py-2 text-sm outline-none focus:border-brand-500">
                        @foreach ($pays as $p)
                            <option value="{{ $p['code'] }}">{{ $p['name'] }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="block">
                    <span class="text-xs text-ink/55">Type</span>
                    <select name="type" x-model="type" class="mt-1 w-full rounded-xl border border-ink/15 bg-brand-50 px-3 py-2 text-sm outline-none focus:border-brand-500">
                        @foreach ($types as $cle => $libelle)
                            <option value="{{ $cle }}">{{ $libelle }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="block">
                    <span class="text-xs text-ink/55">Nom affiché</span>
                    <input name="name" value="{{ old('name') }}" maxlength="80" required placeholder="Ex. USDT, Visa, Ecobank"
                           class="mt-1 w-full rounded-xl border border-ink/15 bg-brand-50 px-3 py-2 text-sm outline-none focus:border-brand-500">
                </label>

                <label class="block">
                    <span class="text-xs text-ink/55">Code technique</span>
                    <input name="code" value="{{ old('code') }}" maxlength="60" required placeholder="usdt-trc20"
                           class="mt-1 w-full rounded-xl border border-ink/15 bg-brand-50 px-3 py-2 text-sm outline-none focus:border-brand-500">
                    @error('code')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>

                {{-- Mobile Money seulement : comment le client valide. --}}
                <label class="block" x-show="type === 'mobile_money'" x-cloak>
                    <span class="text-xs text-ink/55">Validation par le client</span>
                    <select name="flow" class="mt-1 w-full rounded-xl border border-ink/15 bg-brand-50 px-3 py-2 text-sm outline-none focus:border-brand-500">
                        <option value="push">Confirmation sur le téléphone</option>
                        <option value="otp">Code à composer</option>
                        <option value="redirect">Redirection</option>
                    </select>
                </label>

                <label class="block" x-show="type === 'crypto'" x-cloak>
                    <span class="text-xs text-ink/55">Réseau</span>
                    <input name="reseau" maxlength="60" placeholder="TRC20, ERC20, BEP20…"
                           class="mt-1 w-full rounded-xl border border-ink/15 bg-brand-50 px-3 py-2 text-sm outline-none focus:border-brand-500">
                </label>

                <label class="block" x-show="type === 'bank'" x-cloak>
                    <span class="text-xs text-ink/55">Banque</span>
                    <input name="banque" maxlength="80" placeholder="Ecobank, UBA, Coris…"
                           class="mt-1 w-full rounded-xl border border-ink/15 bg-brand-50 px-3 py-2 text-sm outline-none focus:border-brand-500">
                </label>

                {{-- Un tarif par sens permis : une carte n'a pas de décaissement,
                     un virement pas d'encaissement. --}}
                <label class="block" x-show="type !== 'bank'">
                    <span class="text-xs text-ink/55">Tarif d’encaissement (%)</span>
                    <input type="number" name="payin_fee" value="{{ old('payin_fee') }}" min="0" max="100" step="0.01" placeholder="4"
                           class="mt-1 w-full rounded-xl border border-ink/15 bg-brand-50 px-3 py-2 text-sm outline-none focus:border-brand-500">
                </label>

                <label class="block" x-show="type !== 'card'">
                    <span class="text-xs text-ink/55">Tarif de décaissement (%)</span>
                    <input type="number" name="payout_fee" value="{{ old('payout_fee') }}" min="0" max="100" step="0.01" placeholder="3.4"
                           class="mt-1 w-full rounded-xl border border-ink/15 bg-brand-50 px-3 py-2 text-sm outline-none focus:border-brand-500">
                </label>

                <label class="block sm:col-span-2">
                    <span class="text-xs text-ink/55">Logo (facultatif)</span>
                    <input type="file" name="logo" accept="image/png,image/jpeg,image/webp,image/gif"
                           class="mt-1 w-full rounded-xl border border-dashed border-ink/20 bg-brand-50 px-3 py-2 text-sm file:mr-3 file:rounded-full file:border-0 file:bg-ink file:px-3 file:py-1 file:text-xs file:text-brand-50">
                </label>

                <div class="sm:col-span-2">
                    <p class="text-xs text-ink/45" x-show="type === 'card'" x-cloak>Une carte encaisse, mais ne verse jamais : aucun réseau de carte ne reverse vers un porteur.</p>
                    <p class="text-xs text-ink/45" x-show="type === 'bank'" x-cloak>Un virement bancaire sert à sortir l’argent, pas à en recevoir.</p>
                    <button class="mt-2 rounded-full bg-ink px-5 py-2.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">Ajouter</button>
                </div>
            </form>
        </div>

        {{-- ============ Par pays ============ --}}
        @foreach ($pays as $code => $p)
            @php $liste = $methodes[$code] ?? collect(); @endphp
            <div class="mt-4 overflow-hidden rounded-[1.5rem] border border-ink/10 bg-white">
                <div class="flex items-center gap-2.5 border-b border-ink/10 bg-brand-50 px-5 py-3">
                    <img src="{{ asset('images/country/'.$p['flag']) }}" alt="" class="h-5 w-7 rounded object-cover">
                    <p class="text-sm">{{ $p['name'] }}</p>
                    <span class="ml-auto text-xs text-ink/40">{{ $liste->count() }} moyen{{ $liste->count() > 1 ? 's' : '' }}</span>
                </div>

                @if ($liste->isEmpty())
                    <p class="px-5 py-4 text-sm text-ink/45">Aucun moyen pour ce pays.</p>
                @else
                    <div class="divide-y divide-ink/[.07]">
                        @foreach ($liste as $m)
                            @php $s = $sensDuType($m->type); @endphp
                            <div class="flex flex-wrap items-center gap-2 px-5 py-3" x-data="{ tarifs: false }">
                                @if ($m->img)
                                    <img src="{{ \App\Support\Logo::url($m->img) }}" alt="" class="h-7 w-7 shrink-0 rounded-full bg-brand-50 object-cover">
                                @else
                                    <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-ink/[.06] text-[11px] text-ink/40">{{ mb_substr($m->name, 0, 1) }}</span>
                                @endif

                                <span class="min-w-0">
                                    <span class="block truncate text-sm">{{ $m->name }}</span>
                                    <code class="text-[11px] text-ink/45">{{ $m->code }}</code>
                                </span>

                                <span class="shrink-0 rounded-full px-2 py-0.5 text-[10px] {{ $couleur[$m->type] }}">{{ $types[$m->type] }}</span>

                                <span class="shrink-0 text-[11px] text-ink/55">
                                    @if ($s['payin'])Enc. {{ \App\Support\Tarifs::pourcent($m->payin_fee) ?? '—' }}@endif
                                    @if ($s['payin'] && $s['payout']) · @endif
                                    @if ($s['payout'])Déc. {{ \App\Support\Tarifs::pourcent($m->payout_fee) ?? '—' }}@endif
                                </span>

                                <button type="button" x-on:click="tarifs = ! tarifs"
                                        class="shrink-0 rounded-full border border-ink/15 px-2.5 py-1 text-[11px] transition-colors hover:border-ink/40">Tarifs</button>

                                <span class="ml-auto flex shrink-0 items-center gap-1.5">
                                    @foreach ([['active', 'Affiché'], ['payin', 'Encaisse'], ['payout', 'Verse']] as [$champ, $libelle])
                                        @php $permis = $champ === 'active' || $s[$champ]; @endphp
                                        @if ($permis)
                                            <form method="POST" action="{{ route('admin.methods.toggle', $m) }}">
                                                @csrf
                                                <input type="hidden" name="champ" value="{{ $champ }}">
                                                <button class="rounded-full px-2.5 py-1 text-[11px] transition-colors {{ $m->{$champ} ? 'bg-green-100 text-green-700 hover:bg-red-100 hover:text-red-700' : 'bg-ink/[.06] text-ink/40 hover:bg-green-100 hover:text-green-700' }}">{{ $libelle }}</button>
                                            </form>
                                        @else
                                            <span class="rounded-full px-2.5 py-1 text-[11px] text-ink/20" title="Ce type ne permet pas ce sens">{{ $libelle }}</span>
                                        @endif
                                    @endforeach

                                    <form method="POST" action="{{ route('admin.methods.destroy', $m) }}"
                                          onsubmit="return confirm('Retirer {{ $m->name }} de {{ $p['name'] }} ?')">
                                        @csrf
                                        <button class="rounded-full px-2 py-1 text-[11px] text-ink/30 transition-colors hover:bg-red-50 hover:text-red-700">×</button>
                                    </form>
                                </span>

                                {{-- C'est ici qu'une promotion se fait : un moyen, un pays, un chiffre. --}}
                                <form method="POST" action="{{ route('admin.methods.fees', $m) }}" x-show="tarifs" x-cloak
                                      class="flex basis-full flex-wrap items-end gap-3 rounded-2xl bg-brand-50 p-3">
                                    @csrf
                                    @if ($s['payin'])
                                        <label class="block">
                                            <span class="text-[11px] text-ink/55">Encaissement (%)</span>
                                            <input type="number" name="payin_fee" value="{{ $m->payin_fee }}" min="0" max="100" step="0.01"
                                                   class="mt-1 block w-28 rounded-xl border border-ink/15 bg-white px-3 py-1.5 text-sm outline-none focus:border-brand-500">
                                        </label>
                                    @endif
                                    @if ($s['payout'])
                                        <label class="block">
                                            <span class="text-[11px] text-ink/55">Décaissement (%)</span>
                                            <input type="number" name="payout_fee" value="{{ $m->payout_fee }}" min="0" max="100" step="0.01"
                                                   class="mt-1 block w-28 rounded-xl border border-ink/15 bg-white px-3 py-1.5 text-sm outline-none focus:border-brand-500">
                                        </label>
                                    @endif
                                    <button class="rounded-full bg-ink px-4 py-2 text-xs text-brand-50 transition-colors hover:bg-brand-500">Enregistrer</button>
                                    <span class="text-[11px] text-ink/45">Vide = pas de tarif publié.</span>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @endforeach

        <p class="mt-6 px-1 text-xs leading-relaxed text-ink/45">
            « Affiché » retire le moyen partout d’un coup. « Encaisse » et « Verse » sont deux droits
            distincts : un réseau peut prendre de l’argent sans pouvoir en rendre. Ces droits passent
            avant la sonde — fermer un sens ici le ferme, quoi que réponde le fournisseur ; l’ouvrir ne
            force rien, un canal en panne reste en panne.
        </p>
    </div>
</x-layouts.admin>
