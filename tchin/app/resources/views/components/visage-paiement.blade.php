{{-- Paramètres › Sécurité : « Enregistrer mes informations faciales », pour le paiement par
     visage (17 oct. 2026). La ligne, la caméra (une photo claire de face, 20 oct. 2026) et la feuille du visage enregistré. Logique : js/visage.js ; serveur :
     VisageController, App\Services\EnrolementVisage. --}}
@php
    $u = auth()->user();
    $cfgVisage = [
        'kyc'       => ($u->kyc_status ?? 'none') === 'approved',
        'kycLien'   => route('profil', ['onglet' => 'kyc']),
        'envoi'     => route('parametres.visage'),
        'etat'      => route('parametres.visage.etat'),
        'supprimer' => route('parametres.visage.supprimer'),
        'depart'    => \App\Http\Controllers\VisageController::etatDe($u->id),
        'activer'   => route('parametres.visage.activer'),
        'paiement'  => (bool) ($u->paiement_visage ?? true),
    ];
    $traitV = 'fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"';
    $iconeVisage = '<path d="M4 8V6a2 2 0 0 1 2-2h2M16 4h2a2 2 0 0 1 2 2v2M20 16v2a2 2 0 0 1-2 2h-2M8 20H6a2 2 0 0 1-2-2v-2"/><path d="M9 10v.5M15 10v.5M12 10v3.2l-1 .8M9.5 16.2a3.6 3.6 0 0 0 5 0"/>';
@endphp
<script src="{{ asset('js/visage.js') }}?v={{ @filemtime(base_path('../public_html/js/visage.js')) }}"></script>
<div x-data="visagePaiement(@js($cfgVisage))">
    <button type="button" x-on:click="clic()" class="flex w-full items-center gap-3 px-4 py-3 text-left transition-colors hover:bg-brand-50/70 lg:gap-4 lg:px-6 lg:py-5">
        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-brand-50 text-ink lg:h-11 lg:w-11">
            <svg viewBox="0 0 24 24" {!! $traitV !!} class="h-[1.0909rem] w-[1.0909rem] lg:h-5 lg:w-5">{!! $iconeVisage !!}</svg>
        </span>
        <span class="min-w-0 flex-1">
            <span class="block truncate text-[0.8485rem] lg:text-base" x-text="statut === 'actif' ? 'Mes informations faciales' : 'Enregistrer mes informations faciales'">Enregistrer mes informations faciales</span>
            <span class="block truncate text-xs text-ink/45 lg:text-sm" x-text="sousTitre()">Pour payer avec votre visage</span>
        </span>
        <span x-show="statut === 'actif'" x-cloak class="shrink-0 text-xs text-green-700 lg:text-sm">Enregistré</span>
        <span x-show="!kyc" @if ($cfgVisage['kyc']) x-cloak @endif class="shrink-0 text-xs text-ink/40 lg:text-sm">Après le KYC</span>
    </button>

    {{-- Accepter ou non d'être débité par son visage (20 oct. 2026), une fois le visage enregistré. --}}
    <div x-show="statut === 'actif'" x-cloak class="flex items-center gap-3 border-t px-4 py-3 lg:gap-4 lg:px-6 lg:py-5" style="border-color: rgba(22, 22, 22, .07)">
        {{-- Le même dessin que les autres interrupteurs de Paramètres (Notifications, Biométrie) : pastille, texte, interrupteur à l'encre. --}}
        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-brand-50 text-ink lg:h-11 lg:w-11">
            <svg viewBox="0 0 24 24" {!! $traitV !!} class="h-[1.0909rem] w-[1.0909rem] lg:h-5 lg:w-5"><rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18M7 15h3"/></svg>
        </span>
        <span class="min-w-0 flex-1">
            <span class="block truncate text-sm lg:text-base">Paiement par visage</span>
            <span class="block truncate text-xs text-ink/45 lg:text-sm" x-text="paiement ? 'Activé, confirmé par votre Tchin PIN' : 'Désactivé'"></span>
        </span>
        <button type="button" role="switch" x-on:click="basculer()" x-bind:aria-checked="paiement ? 'true' : 'false'" x-bind:disabled="attente"
                x-bind:class="{ 'bg-ink': paiement, 'bg-ink/15': !paiement }"
                class="relative h-6 w-11 shrink-0 rounded-full bg-ink/15 transition-colors disabled:opacity-50" aria-label="Paiement par visage">
            <span x-bind:class="{ 'translate-x-5': paiement, 'translate-x-0': !paiement }"
                  class="absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow-soft transition-transform"></span>
        </button>
    </div>

    {{-- ===== La caméra : plein écran, l'ovale, une photo claire de face ===== --}}
    <div x-show="camera" x-cloak class="fixed inset-0 z-[130] flex flex-col bg-ink">
        <div class="relative flex-1 overflow-hidden">
            <video x-ref="video" playsinline muted autoplay class="absolute inset-0 h-full w-full -scale-x-100 object-cover"></video>
            <div class="absolute inset-0 flex items-center justify-center p-8">
                <div x-ref="ovale" class="aspect-[3/4] w-[68%] max-w-xs rounded-[50%] border-[0.1818rem] transition-colors duration-200"
                     x-bind:class="{ 'border-green-400': bon, 'border-white/90': !bon }"
                     style="box-shadow: 0 0 0 100vmax rgba(14,14,14,.62)"></div>
            </div>
            <p class="absolute inset-x-6 text-center text-[0.9091rem] text-white" style="top: max(1.5rem, env(safe-area-inset-top))">Informations faciales</p>
            <p class="absolute inset-x-6 bottom-6 text-center text-[0.9091rem] text-white" x-text="aide"></p>
            {{-- L'analyse, une fois la photo prise. --}}
            <div x-show="analyse" x-cloak class="absolute inset-0 grid place-items-center bg-ink/90">
                <div class="text-center text-brand-50">
                    <span class="mx-auto block h-8 w-8 animate-spin rounded-full border-2 border-white/20 border-t-brand-500"></span>
                    <p class="mt-4 text-sm">Analyse de votre visage…</p>
                    <p class="mt-1 text-xs text-brand-50/55">Quelques secondes.</p>
                </div>
            </div>
        </div>
        <div class="flex items-center justify-center p-5" style="padding-bottom: max(2rem, env(safe-area-inset-bottom))">
            <button type="button" x-show="!analyse" x-on:click="fermerCamera()" class="rounded-full px-5 py-3 text-sm text-white/70 hover:text-white">Annuler</button>
        </div>
    </div>

    {{-- ===== La feuille du visage enregistré : l'image et le titre à gauche, le texte à gauche ===== --}}
    <div x-show="feuille" x-cloak class="fixed inset-0 z-[110]" x-on:keydown.escape.window="feuille = false">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="feuille = false" x-show="feuille" x-transition.opacity></div>
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-show="feuille" x-transition>
            <div class="mx-auto w-full max-w-sm rounded-4xl border border-ink/10 bg-brand-50 p-6 shadow-warm" x-on:click.stop>
                <div class="flex items-center gap-3.5">
                    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-ink text-brand-50">
                        <svg viewBox="0 0 24 24" {!! $traitV !!} class="h-6 w-6">{!! $iconeVisage !!}</svg>
                    </span>
                    <h2 class="min-w-0 truncate text-lg">Visage enregistré</h2>
                </div>
                <p class="mt-4 text-sm leading-relaxed text-ink/60" x-text="'Enregistré le ' + (depuis || '…') + '. Il servira au paiement par visage, sur votre compte seulement.'"></p>
                <p class="mt-2 text-xs leading-relaxed text-ink/45">Seule une empreinte chiffrée de votre visage est gardée, jamais vos photos.</p>
                <div class="mt-5 grid grid-cols-2 gap-2">
                    <button type="button" x-on:click="feuille = false; commencer()" class="whitespace-nowrap rounded-full bg-white py-2.5 text-[0.7879rem] ring-1 ring-ink/10 transition-colors hover:bg-ink hover:text-brand-50">Refaire</button>
                    <button type="button" x-on:click="supprimer()" x-bind:disabled="attente" class="whitespace-nowrap rounded-full bg-white py-2.5 text-[0.7879rem] text-red-600 ring-1 ring-ink/10 transition-colors hover:bg-red-600 hover:text-white disabled:opacity-50">Supprimer</button>
                </div>
                <button type="button" x-on:click="feuille = false" class="mt-2 w-full rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-brand-500">Fermer</button>
            </div>
        </div>
    </div>
</div>
