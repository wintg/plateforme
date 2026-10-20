@php
    use App\Models\Envoi;

    $fmt = fn ($n) => number_format((int) $n, 0, ',', ' ').' FCFA';
    $tons = [
        Envoi::EN_ATTENTE   => 'muted', Envoi::PAYE      => 'amber',
        Envoi::VERSE        => 'amber', Envoi::TERMINE   => 'green',
        Envoi::ECHOUE       => 'muted', Envoi::REMBOURSE => 'green',
        Envoi::A_REMBOURSER => 'red',
    ];

    /* La chronologie se lit d'un coup d'œil : ce qui est fait, ce qui manque.
       Un jalon sans date n'a pas eu lieu — et c'est souvent là qu'est le problème. */
    $jalons = [
        ['Demande créée',       $envoi->created_at, 'Le visiteur a rempli le formulaire.'],
        ['Paiement encaissé',   $envoi->paid_at,    'L’expéditeur a validé sur son téléphone.'],
        ['Versement lancé',     $envoi->sent_at,    'L’ordre est parti vers le réseau du destinataire.'],
    ];
@endphp
<x-layouts.admin :title="'Envoi '.$envoi->reference">
    <x-adm.head :title="$envoi->reference" sub="Envoi d’argent public" icon="M4 12h16m0 0-5-5m5 5-5 5">
        <x-slot:actions>
            <a href="{{ route('admin.envois') }}" class="rounded-full border border-ink/15 bg-white px-4 py-2.5 text-sm transition-colors hover:border-brand-500">
                Retour à la liste
            </a>
            <a href="{{ route('envoi.suivi', $envoi->reference) }}" target="_blank" rel="noopener"
               class="inline-flex items-center gap-2 rounded-full bg-ink px-4 py-2.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">
                Page vue par le client
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5"><path d="M7 17 17 7M9 7h8v8" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </a>
        </x-slot:actions>
    </x-adm.head>

    @if (session('ok'))
        <div class="mb-5 rounded-2xl border border-green-200 bg-green-50 px-5 py-3.5 text-sm text-green-800">{{ session('ok') }}</div>
    @endif
    @if ($errors->any())
        <div class="mb-5 rounded-2xl border border-red-200 bg-red-50 px-5 py-3.5 text-sm text-red-700">
            @foreach ($errors->all() as $e)<p class="m-0">{{ $e }}</p>@endforeach
        </div>
    @endif

    @if ($envoi->status === Envoi::A_REMBOURSER)
        <div class="mb-5 rounded-[1.5rem] border border-red-200 bg-red-50 px-6 py-5">
            <p class="text-sm text-red-700"><strong>Encaissé sans avoir pu verser.</strong> L’argent est chez nous et le destinataire n’a rien reçu.</p>
            @if ($envoi->motif)
                <p class="mt-2 whitespace-pre-line text-xs leading-relaxed text-red-700/80">{{ $envoi->motif }}</p>
            @endif
            @if ($envoi->next_retry_at)
                <p class="mt-3 text-xs text-red-700/80">
                    Relance automatique n°{{ $envoi->retries + 1 }} prévue le
                    <strong>{{ $envoi->next_retry_at->format('d/m/Y à H:i') }}</strong> — inutile d’attendre devant l’écran.
                </p>
            @else
                <p class="mt-3 text-xs text-red-700/80">
                    Plus de relance automatique prévue{{ $envoi->retries ? ' après '.$envoi->retries.' tentative'.($envoi->retries > 1 ? 's' : '') : '' }}.
                </p>
            @endif

            <div class="mt-4 flex flex-wrap items-center gap-2">
                <form method="POST" action="{{ route('admin.envois.relancer', $envoi) }}">
                    @csrf
                    <button class="rounded-full bg-ink px-5 py-2.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">Réessayer le versement</button>
                </form>

                {{-- Rend vraiment l'argent : retour du net vers le pays de départ
                     si besoin, puis versement du montant complet à l'expéditeur. --}}
                <form method="POST" action="{{ route('admin.envois.rembourser', $envoi) }}"
                      onsubmit="return confirm('Rendre {{ number_format($envoi->amount, 0, ',', ' ') }} FCFA au {{ $envoi->from_phone }} ? L’argent part réellement.')">
                    @csrf
                    <button class="rounded-full border border-red-300 bg-white px-5 py-2.5 text-sm text-red-600 transition-colors hover:bg-red-600 hover:text-white">
                        Rembourser l’expéditeur ({{ number_format($envoi->amount, 0, ',', ' ') }} F)
                    </button>
                </form>
            </div>

            {{-- Dernier recours : l'argent a été rendu autrement. Ne déplace rien. --}}
            <form method="POST" action="{{ route('admin.envois.marquer', $envoi) }}"
                  onsubmit="return confirm('Classer {{ $envoi->reference }} sans rien envoyer ? À n’utiliser que si l’argent a déjà été rendu autrement.')"
                  class="mt-3 flex flex-wrap items-center gap-2 border-t border-red-200 pt-3">
                @csrf
                <span class="text-xs text-red-700/70">Déjà rendu hors plateforme ?</span>
                <input type="text" name="note" placeholder="Comment (espèces, virement…)"
                       class="rounded-full border border-ink/15 bg-white px-4 py-2 text-xs focus:border-brand-500 focus:outline-none">
                <button class="rounded-full border border-ink/15 bg-white px-4 py-2 text-xs transition-colors hover:border-brand-500">Classer sans envoyer</button>
            </form>
        </div>
    @endif

    <div class="grid gap-4 lg:grid-cols-[1.3fr,1fr]">

        {{-- ===== LE TRAJET ET LES MONTANTS ===== --}}
        <div class="space-y-4">
            <x-adm.card title="Le trajet">
                <div class="grid gap-px bg-ink/10 sm:grid-cols-2">
                    <div class="bg-white px-5 py-5">
                        <p class="text-xs uppercase tracking-[0.14em] text-ink/40">De</p>
                        <p class="mt-1.5 text-base">{{ $nomMoyenDe }}</p>
                        <p class="text-sm text-ink/50">{{ $nomPaysDe }}</p>
                        <p class="mt-2 text-sm tracking-wide">{{ $envoi->from_phone }}</p>
                    </div>
                    <div class="bg-white px-5 py-5">
                        <p class="text-xs uppercase tracking-[0.14em] text-ink/40">Vers</p>
                        <p class="mt-1.5 text-base">{{ $nomMoyenVers }}</p>
                        <p class="text-sm text-ink/50">{{ $nomPaysVers }}</p>
                        <p class="mt-2 text-sm tracking-wide">{{ $envoi->to_phone }}</p>
                    </div>
                </div>
            </x-adm.card>

            <x-adm.card title="Les montants">
                <div class="px-5 py-4 text-sm sm:px-6">
                    <div class="flex items-center justify-between py-1.5">
                        <span class="text-ink/50">Débité de l’expéditeur</span>
                        <span>{{ $fmt($envoi->amount) }}</span>
                    </div>
                    <div class="flex items-center justify-between py-1.5">
                        <span class="text-ink/50">Frais Tchin</span>
                        <span class="text-brand-500">{{ $fmt($envoi->fee) }}</span>
                    </div>
                    <div class="mt-1.5 flex items-center justify-between border-t border-ink/10 pt-3">
                        <span>Versé au destinataire</span>
                        <span>{{ $fmt($envoi->net) }}</span>
                    </div>
                </div>
            </x-adm.card>

            <x-adm.card title="Références du fournisseur" sub="À citer en cas de réclamation chez PayDunya">
                <div class="divide-y divide-ink/10 text-sm">
                    @foreach ([
                        ['Encaissement', $envoi->payin_token],
                        ['Transfert entre nos comptes', $envoi->transfer_token, 'Vide si les deux pays sont identiques : le transfert est alors inutile.'],
                        ['Décaissement', $envoi->payout_token],
                        ['Adresse IP du visiteur', $envoi->ip],
                    ] as $ligne)
                        <div class="flex flex-wrap items-baseline justify-between gap-2 px-5 py-3 sm:px-6">
                            <span class="text-ink/50">{{ $ligne[0] }}</span>
                            <span class="font-mono text-xs {{ $ligne[1] ? '' : 'text-ink/30' }}">{{ $ligne[1] ?: '—' }}</span>
                            @if (! $ligne[1] && ! empty($ligne[2]))
                                <span class="w-full text-xs text-ink/40">{{ $ligne[2] }}</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </x-adm.card>
        </div>

        {{-- ===== ÉTAT ET CHRONOLOGIE ===== --}}
        <div class="space-y-4">
            <x-adm.card title="État">
                <div class="px-5 py-5 sm:px-6">
                    <x-adm.badge :tone="$tons[$envoi->status] ?? 'muted'">{{ $envoi->libelle() }}</x-adm.badge>
                    @if ($envoi->motif && $envoi->status !== Envoi::A_REMBOURSER)
                        <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-ink/55">{{ $envoi->motif }}</p>
                    @endif
                    @if ($envoi->paid_at && $envoi->sent_at)
                        <p class="mt-3 text-xs text-ink/45">
                            Versement lancé {{ max(0, $envoi->paid_at->diffInSeconds($envoi->sent_at)) }} s après l’encaissement.
                        </p>
                    @endif
                </div>
            </x-adm.card>

            <x-adm.card title="Chronologie">
                <div class="px-5 py-5 sm:px-6">
                    @foreach ($jalons as $i => [$titre, $date, $detail])
                        <div class="flex gap-3.5 {{ $i < count($jalons) - 1 ? 'pb-5' : '' }}">
                            <div class="flex flex-col items-center">
                                <span class="mt-1 grid h-4 w-4 shrink-0 place-items-center rounded-full {{ $date ? 'bg-brand-500' : 'border border-ink/20 bg-white' }}">
                                    @if ($date)
                                        <svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="3.5" class="h-2.5 w-2.5"><path d="m5 13 4 4L19 7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                    @endif
                                </span>
                                @if ($i < count($jalons) - 1)
                                    <span class="mt-1 w-px flex-1 {{ $date ? 'bg-brand-500/30' : 'bg-ink/10' }}"></span>
                                @endif
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm {{ $date ? '' : 'text-ink/40' }}">{{ $titre }}</p>
                                <p class="text-xs {{ $date ? 'text-ink/50' : 'text-ink/30' }}">
                                    {{ $date ? $date->format('d/m/Y à H:i:s') : 'n’a pas eu lieu' }}
                                </p>
                                <p class="mt-0.5 text-xs leading-relaxed text-ink/40">{{ $detail }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-adm.card>
        </div>
    </div>
</x-layouts.admin>
