@php
    /*
     * Les paramètres. Chaque réglage s'enregistre à l'instant (ParametresController,
     * en arrière-plan) ; les réglages détaillés s'ouvrent dans une feuille, sans
     * trait ni croix en haut, avec un seul bouton pour fermer.
     */
    $u = auth()->user();
    $sceau = \App\Support\Badges::sceau($u);
    // La ligne dit la même chose que le sceau. Vérifiée et à jour : elle n'ouvre
    // plus rien. Sinon elle mène au profil, où se fait la vérification.
    $verifie = $sceau['type'] !== 'non_verifie';
    $aCompleter = ($u->kyc_status ?? 'none') === 'approved' && ! $u->profileComplete();
    [$etat, $etatCouleur] = $aCompleter ? ['À compléter', 'text-red-600'] : ([
        'approved' => ['Vérifiée', 'text-green-700'],
        'pending'  => ['En attente', 'text-amber-700'],
        'rejected' => ['Refusée', 'text-red-600'],
    ][$u->kyc_status ?? 'none'] ?? ['À faire', 'text-red-600']);

    $types = \App\Support\Preferences::TYPES;
    $choisis = \App\Support\Preferences::choisis($u->notif_types);
    $fuseau = \App\Support\Fuseau::de($u);
    // Tous les fuseaux du monde, par décalage : la roue les fait défiler.
    $zones = \App\Support\Fuseau::tous();
    $indiceFuseau = (int) collect($zones)->search(fn ($z) => $z['tz'] === $fuseau);

    $reseaux = \App\Support\Reseaux::actifs();
    // [couleur, nom affiché, action] — les mêmes que la page Contact.
    $habillage = [
        'whatsapp_url'     => ['#25D366', 'Chaîne WhatsApp', 'Rejoindre la chaîne'],
        'social_telegram'  => ['#229ED9', 'Telegram',        'Rejoindre le canal'],
        'social_instagram' => ['#E4405F', 'Instagram',       'Nous suivre'],
        'social_facebook'  => ['#1877F2', 'Facebook',        'Suivre la page'],
        'social_youtube'   => ['#FF0000', 'YouTube',         'S’abonner'],
    ];
    $habit = fn ($r) => $habillage[$r['cle']] ?? ['#161616', $r['nom'], 'Nous suivre'];

    $ligne = 'flex w-full items-center gap-3 px-4 py-3 lg:gap-4 lg:px-6 lg:py-5 text-left transition-colors hover:bg-brand-50/70';
    $pastille = 'grid h-9 w-9 lg:h-11 lg:w-11 shrink-0 place-items-center rounded-full bg-brand-50 text-ink';
    $fleche = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4 shrink-0 text-ink/30"><path d="M9 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>';
    $trait = 'fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"';

    // Les feuilles : le fond, puis la carte qui monte du bas (au centre sur ordinateur).
    $fond = 'absolute inset-0 bg-ink/50 backdrop-blur-sm';
    $cadre = 'absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4';
    $carte = 'mx-auto max-h-[88vh] w-full max-w-sm overflow-y-auto rounded-4xl border border-ink/10 bg-brand-50 p-6 shadow-warm';
    $fermer = 'mt-6 w-full rounded-full bg-ink py-3.5 text-sm text-brand-50 transition-colors hover:bg-brand-500';
@endphp

<x-layouts.app title="Paramètres">
<div class="mx-auto w-full max-w-lg pb-4 lg:max-w-none"
     x-data="{
         feuille: null,
         notifOn: @js((bool) $u->notif_actives),
         // Les notifications push sur CET appareil : actif, inactif, bloque, impossible.
         appareil: 'inconnu',
         init() {
             if (window.tchinPush) { window.tchinPush.etat().then((e) => { this.appareil = e }) } else { this.appareil = 'impossible' }
             this.majBio();
             // La fenêtre du PIN et de la biométrie a fini : la page se met à jour.
             window.addEventListener('tchin-securite-fait', (e) => { if (e.detail && e.detail.pin) { this.pin = true } this.majBio() });
         },
         types: @js($choisis),
         total: {{ count($types) }},
         releve: @js((bool) $u->releve_mensuel),
         fuseau: @js($fuseau),
         zones: @js($zones),
         // La roue : ce qu'elle montre (toutes les zones, ou celles de la recherche),
         // la zone retenue (par son nom, pas par sa place : la liste change quand on
         // cherche) et sa place dans la liste montrée.
         resultats: @js($zones),
         choix: @js($fuseau),
         indice: {{ $indiceFuseau }},
         filtre: '',
         // L'heure qui tourne dans la feuille, et le fuseau de cet appareil.
         maintenant: Date.now(), horloge: null,
         appareilTz: (() => { try { return Intl.DateTimeFormat().resolvedOptions().timeZone } catch (_) { return null } })(),
         erreur: '',
         etape: 1, adresse: '', code: '', message: '', attente: false,
         // La sécurité : le Tchin PIN existe-t-il ? La biométrie de CET appareil
         // (possible : null tant qu'on ne sait pas). Le travail se fait dans la
         // fenêtre du layout (components/premiere-visite).
         pin: @js(\App\Support\TchinPin::defini($u)),
         bio: false, bioPossible: null, bioAttente: false,
         async majBio() {
             this.bioPossible = window.tchinBio ? await window.tchinBio.possible() : false;
             this.bio = !!(window.tchinBio && window.tchinBio.cle({{ $u->id }}));
         },
         bioTexte() {
             if (this.bioPossible === null) { return '…' }
             if (!this.bioPossible) { return 'Pas disponible sur cet appareil' }
             return this.bio ? 'Activée sur cet appareil' : 'Désactivée sur cet appareil';
         },
         securite(action) { window.dispatchEvent(new CustomEvent('tchin-securite', { detail: { action: action } })) },
         async basculerBio() {
             if (this.bioAttente) { return }
             // Activer : la fenêtre explique, puis l'appareil demande l'empreinte ou le visage.
             if (!this.bio) { this.securite('bio'); return }
             this.bioAttente = true;
             try {
                 await this.poster('{{ route('securite.biometrie.retirer') }}', { id: window.tchinBio.cle({{ $u->id }}) });
                 window.tchinBio.oublier({{ $u->id }});
                 this.bio = false;
                 window.toast('Biométrie désactivée sur cet appareil', 'ok');
             } catch (e) { window.toast(e.message, 'erreur') }
             this.bioAttente = false;
         },

         async poster(url, donnees) {
             const r = await fetch(url, {
                 method: 'POST',
                 headers: {
                     'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest',
                     'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                 },
                 body: JSON.stringify(donnees),
             });
             let j = {};
             try { j = await r.json() } catch (_) {}
             if (!r.ok || j.ok === false) { throw new Error(j.message || 'Une erreur est survenue. Réessayez.') }
             return j;
         },
         sauverNotifs() {
             this.erreur = '';
             this.poster('{{ route('parametres.notifications') }}', { actives: this.notifOn, types: this.types })
                 .catch((e) => window.toast(e.message, 'erreur'));
         },
         basculerNotifs() {
             this.notifOn = !this.notifOn;
             // La permission du navigateur se demande dans le geste même (Safari l'exige).
             const push = window.tchinPush ? (this.notifOn ? window.tchinPush.activer() : window.tchinPush.couper()) : Promise.resolve();
             this.poster('{{ route('parametres.notifications') }}', { actives: this.notifOn, types: this.types })
                 .then(() => window.toast(this.notifOn ? 'Notifications activées' : 'Notifications coupées', 'ok'))
                 .catch((e) => { this.notifOn = !this.notifOn; window.toast(e.message, 'erreur') });
             push.then(() => { this.appareil = this.notifOn ? 'actif' : 'inactif' })
                 .catch((e) => { window.toast(e.message, 'info'); if (window.tchinPush) { window.tchinPush.etat().then((x) => { this.appareil = x }) } });
         },
         activerAppareil() {
             window.tchinPush.activer()
                 .then(() => { this.appareil = 'actif'; window.toast('Notifications activées sur cet appareil', 'ok') })
                 .catch((e) => { window.toast(e.message, 'info'); window.tchinPush.etat().then((x) => { this.appareil = x }) });
         },
         essayerAppareil() {
             window.tchinPush.essai().then((j) => window.toast(j.message, 'ok')).catch((e) => window.toast(e.message, 'erreur'));
         },
         choisir(t) {
             this.types = this.types.includes(t) ? this.types.filter((x) => x !== t) : [...this.types, t];
             this.sauverNotifs();
         },
         resume() {
             if (!this.notifOn) { return 'Coupées' }
             const n = this.types.length;
             return n === this.total ? 'Toutes activées' : (n === 0 ? 'Aucune choisie' : n + ' sur ' + this.total);
         },
         basculerReleve() {
             this.erreur = '';
             this.releve = !this.releve;
             this.poster('{{ route('parametres.releve') }}', { actif: this.releve })
                 .then(() => window.toast(this.releve ? 'Relevé mensuel activé' : 'Relevé mensuel coupé', 'ok'))
                 .catch((e) => { this.releve = !this.releve; window.toast(e.message, 'erreur') });
         },
         /* La roue du fuseau : elle s'ouvre sur le fuseau actuel ; on la fait
            glisser (ou on cherche une ville, un pays), la ligne du milieu est
            celle retenue. Sur ordinateur : la molette, un clic, ou les flèches
            du clavier et Entrée depuis le champ de recherche. */
         ouvrirFuseau() {
             this.feuille = 'fuseau';
             this.filtre = ''; this.resultats = this.zones; this.choix = this.fuseau;
             this.indice = Math.max(0, this.zones.findIndex((z) => z.tz === this.fuseau));
             this.maintenant = Date.now();
             clearInterval(this.horloge);
             this.horloge = setInterval(() => { this.maintenant = Date.now() }, 15000);
             this.$nextTick(() => {
                 this.aller(this.indice, false);
                 if (window.matchMedia('(min-width: 1024px)').matches && this.$refs.cherche) { this.$refs.cherche.focus() }
             });
         },
         /* La hauteur EXACTE d'une ligne : elle est en rem, donc rarement un nombre
            entier de pixels. L'arrondir (offsetHeight) décalait la roue d'une ligne
            toutes les trois cents : la bande montrait une ville, on en retenait une autre. */
         pas() { const b = this.$refs.roue && this.$refs.roue.querySelector('button'); return (b && b.getBoundingClientRect().height) || 44 },
         aller(i, doux) { this.$refs.roue.scrollTo({ top: i * this.pas(), behavior: doux ? 'smooth' : 'auto' }) },
         /* La roue s'est arrêtée : la ligne sous la bande est la zone retenue. */
         caler() {
             if (!this.resultats.length) { return }
             this.indice = Math.min(this.resultats.length - 1, Math.max(0, Math.round(this.$refs.roue.scrollTop / this.pas())));
             this.choix = this.resultats[this.indice].tz;
         },
         viser(i) {
             if (i < 0 || i >= this.resultats.length) { return }
             this.indice = i; this.choix = this.resultats[i].tz;
             this.aller(i, true);
         },
         norm(s) { return String(s || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim() },
         /* La recherche : la roue ne montre plus que les zones qui répondent. La zone
            retenue le reste si elle en fait partie, sinon c'est la première. */
         filtrer() {
             const q = this.norm(this.filtre);
             this.resultats = q ? this.zones.filter((z) => z.cle.includes(q)) : this.zones;
             let i = this.resultats.findIndex((z) => z.tz === this.choix);
             if (i < 0 && this.resultats.length) { i = 0; this.choix = this.resultats[0].tz }
             this.indice = Math.max(0, i);
             this.$nextTick(() => this.aller(this.indice, false));
         },
         zone(tz) { return this.zones.find((z) => z.tz === tz) || null },
         lieu(tz) { const z = this.zone(tz); return z ? z.ville + (z.pays || z.region ? ' (' + (z.pays || z.region) + ')' : '') : tz },
         /* L'heure qu'il est dans une zone, maintenant (relue toutes les 15 s). */
         heure(tz) {
             this.maintenant;
             try { return new Intl.DateTimeFormat('fr-FR', { timeZone: tz, hour: '2-digit', minute: '2-digit' }).format(new Date()) } catch (_) { return '' }
         },
         /* Le fuseau de cet appareil, en un toucher (s'il n'est pas déjà retenu). */
         appareilPropose() { return !!(this.appareilTz && this.appareilTz !== this.choix && this.zone(this.appareilTz)) },
         prendreAppareil() {
             this.filtre = ''; this.resultats = this.zones; this.choix = this.appareilTz;
             this.indice = Math.max(0, this.zones.findIndex((z) => z.tz === this.choix));
             this.$nextTick(() => this.aller(this.indice, true));
         },
         validerFuseau() {
             const tz = this.choix;
             if (!tz || !this.zone(tz)) { window.toast('Choisissez un fuseau dans la liste.', 'erreur'); return }
             if (tz === this.fuseau) { this.fermer(); return }
             this.erreur = '';
             this.poster('{{ route('parametres.fuseau') }}', { fuseau: tz })
                 .then(() => { try { sessionStorage.setItem('tchin_toast', 'Fuseau horaire enregistré') } catch (_) {} window.top.location.reload() })
                 .catch((e) => window.toast(e.message, 'erreur'));
         },
         async demanderCode() {
             this.message = ''; this.attente = true;
             try {
                 const j = await this.poster('{{ route('parametres.suppression.code') }}', {});
                 this.adresse = j.adresse; this.etape = 2;
             } catch (e) { this.message = e.message }
             this.attente = false;
         },
         async confirmer() {
             this.message = '';
             if (!/^[0-9]{6}$/.test(this.code)) { this.message = 'Le code fait 6 chiffres.'; return }
             this.attente = true;
             try {
                 const j = await this.poster('{{ route('parametres.suppression') }}', { code: this.code });
                 window.top.location = j.suite;
             } catch (e) { this.message = e.message; this.attente = false }
         },
         fermer() { this.feuille = null; this.etape = 1; this.code = ''; this.message = ''; clearInterval(this.horloge) },
     }">

    <h1 class="text-center text-lg lg:text-2xl">Paramètres</h1>


    {{-- Sur ordinateur, deux colonnes : à gauche le compte, les préférences et
         la sécurité ; à droite Tchin et la sortie. Sur téléphone, une seule
         colonne, dans le même ordre. --}}
    <div class="mt-4 lg:mt-6 lg:grid lg:grid-cols-2 lg:items-start lg:gap-6">
    <div>
    {{-- ===== LE COMPTE ===== --}}
    <div class="divide-y divide-ink/[0.07] overflow-hidden rounded-[1.5rem] border border-ink/10 bg-white">
        @if ($verifie)
            <div class="flex w-full items-center gap-3 px-4 py-3 lg:gap-4 lg:px-6 lg:py-5">
                <span class="{{ $pastille }}"><x-badge :type="$sceau['type']" class="h-5 w-5 lg:h-6 lg:w-6" /></span>
                <span class="min-w-0 flex-1 truncate text-sm lg:text-base">Vérification d'identité</span>
                <span class="shrink-0 text-xs text-green-700 lg:text-sm">{{ $sceau['type'] === 'partenaire' ? 'Partenaire' : 'Vérifiée' }}</span>
            </div>
        @else
            {{-- Pas encore vérifié : la vérification se fait depuis le profil (onglet KYC). --}}
            <a href="{{ route('profil', ['onglet' => 'kyc']) }}" class="{{ $ligne }}">
                <span class="{{ $pastille }}"><x-badge :type="$sceau['type']" class="h-5 w-5 lg:h-6 lg:w-6" /></span>
                <span class="min-w-0 flex-1 truncate text-sm lg:text-base">Vérification d'identité</span>
                <span class="shrink-0 text-xs lg:text-sm {{ $etatCouleur }}">{{ $etat }}</span>
                {!! $fleche !!}
            </a>
        @endif
    </div>

    {{-- ===== LES PRÉFÉRENCES ===== --}}
    <div class="mt-3 lg:mt-6 divide-y divide-ink/[0.07] overflow-hidden rounded-[1.5rem] border border-ink/10 bg-white">
        {{-- Notifications : l'interrupteur à droite, le détail dans une feuille. --}}
        <div class="flex items-center gap-3 px-4 py-3 lg:gap-4 lg:px-6 lg:py-5">
            <button type="button" x-on:click="feuille = 'notifs'" class="flex min-w-0 flex-1 items-center gap-3 text-left lg:gap-4">
                <span class="{{ $pastille }}"><x-fin name="notification" class="h-[1.0909rem] w-[1.0909rem] lg:h-5 lg:w-5" /></span>
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-sm lg:text-base">Notifications</span>
                    <span class="block truncate text-xs text-ink/45 lg:text-sm" x-text="resume()">{{ $u->notif_actives ? 'Toutes activées' : 'Coupées' }}</span>
                </span>
                {!! $fleche !!}
            </button>
            <button type="button" role="switch" aria-label="Activer les notifications" x-on:click="basculerNotifs()"
                    x-bind:aria-checked="notifOn.toString()"
                    x-bind:class="{ 'bg-ink': notifOn, 'bg-ink/15': !notifOn }"
                    @class(['relative h-6 w-11 shrink-0 rounded-full transition-colors', 'bg-ink' => $u->notif_actives, 'bg-ink/15' => ! $u->notif_actives])>
                <span x-bind:class="{ 'translate-x-5': notifOn, 'translate-x-0': !notifOn }"
                      @class(['absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow-soft transition-transform', 'translate-x-5' => $u->notif_actives])></span>
            </button>
        </div>

        {{-- Relevé mensuel : un interrupteur, rien d'autre. --}}
        <div class="flex items-center gap-3 px-4 py-3 lg:gap-4 lg:px-6 lg:py-5">
            <span class="{{ $pastille }}">
                <svg viewBox="0 0 24 24" {!! $trait !!} class="h-[1.0909rem] w-[1.0909rem] lg:h-5 lg:w-5"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3.5 7 8.5 6 8.5-6"/></svg>
            </span>
            <span class="min-w-0 flex-1">
                <span class="block truncate text-sm lg:text-base">Relevé mensuel par e-mail</span>
                <span class="block truncate text-xs text-ink/45 lg:text-sm">Le résumé du mois, chaque 1<sup>er</sup></span>
            </span>
            <button type="button" role="switch" aria-label="Recevoir le relevé mensuel" x-on:click="basculerReleve()"
                    x-bind:aria-checked="releve.toString()"
                    x-bind:class="{ 'bg-ink': releve, 'bg-ink/15': !releve }"
                    @class(['relative h-6 w-11 shrink-0 rounded-full transition-colors', 'bg-ink' => $u->releve_mensuel, 'bg-ink/15' => ! $u->releve_mensuel])>
                <span x-bind:class="{ 'translate-x-5': releve, 'translate-x-0': !releve }"
                      @class(['absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow-soft transition-transform', 'translate-x-5' => $u->releve_mensuel])></span>
            </button>
        </div>

        {{-- Fuseau horaire : il règle toutes les dates du site. --}}
        <button type="button" x-on:click="ouvrirFuseau()" class="{{ $ligne }}">
            <span class="{{ $pastille }}">
                <svg viewBox="0 0 24 24" {!! $trait !!} class="h-[1.0909rem] w-[1.0909rem] lg:h-5 lg:w-5"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
            </span>
            <span class="min-w-0 flex-1">
                <span class="block truncate text-sm lg:text-base">Fuseau horaire</span>
                <span class="block truncate text-xs text-ink/45 lg:text-sm">{{ \App\Support\Fuseau::decalage($fuseau) }} · {{ \App\Support\Fuseau::lieu($fuseau) }}</span>
            </span>
            {!! $fleche !!}
        </button>
    </div>

    {{-- ===== LA SÉCURITÉ (28 sept. 2026) =====
         Le Tchin PIN (le créer, ou le changer en tapant d'abord l'actuel) et la
         biométrie de CET appareil (un interrupteur). Proposés une seule fois à la
         première visite ; ensuite, c'est ici. La fenêtre qui fait le travail est
         celle du layout (components/premiere-visite, événement « tchin-securite »). --}}
    <div class="mt-3 lg:mt-6 divide-y divide-ink/[0.07] overflow-hidden rounded-[1.5rem] border border-ink/10 bg-white">
        <button type="button" x-on:click="securite('pin')" class="{{ $ligne }}">
            <span class="{{ $pastille }}"><x-fin name="payment-security-11435468" class="h-[1.0909rem] w-[1.0909rem] lg:h-5 lg:w-5" /></span>
            <span class="min-w-0 flex-1">
                <span class="block truncate text-sm lg:text-base">Tchin PIN</span>
                <span class="block truncate text-xs text-ink/45 lg:text-sm" x-text="pin ? 'Changer votre code à 6 chiffres' : 'Il confirme vos envois'">{{ \App\Support\TchinPin::defini($u) ? 'Changer votre code à 6 chiffres' : 'Il confirme vos envois' }}</span>
            </span>
            <span x-show="!pin" @if (\App\Support\TchinPin::defini($u)) x-cloak @endif class="shrink-0 text-xs text-red-600 lg:text-sm">À créer</span>
            {!! $fleche !!}
        </button>

        <div class="flex items-center gap-3 px-4 py-3 lg:gap-4 lg:px-6 lg:py-5">
            <span class="{{ $pastille }}"><x-fin name="secure-payment-11435466" class="h-[1.0909rem] w-[1.0909rem] lg:h-5 lg:w-5" /></span>
            <span class="min-w-0 flex-1">
                <span class="block truncate text-sm lg:text-base">Biométrie</span>
                <span class="block truncate text-xs text-ink/45 lg:text-sm" x-text="bioTexte()">…</span>
            </span>
            <button type="button" role="switch" aria-label="Biométrie sur cet appareil" x-show="bioPossible" x-cloak
                    x-on:click="basculerBio()" x-bind:disabled="bioAttente" x-bind:aria-checked="bio.toString()"
                    x-bind:class="{ 'bg-ink': bio, 'bg-ink/15': !bio }"
                    class="relative h-6 w-11 shrink-0 rounded-full bg-ink/15 transition-colors disabled:opacity-50">
                <span x-bind:class="{ 'translate-x-5': bio, 'translate-x-0': !bio }"
                      class="absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow-soft transition-transform"></span>
            </button>
        </div>

        {{-- Le visage, pour le paiement par visage (17 oct. 2026) : après la vérification d'identité. --}}
        <x-visage-paiement />
    </div>

    </div>

    {{-- Colonne droite (ordinateur) : Tchin, puis sortir. --}}
    <div class="mt-3 lg:mt-0">
    {{-- ===== TCHIN ===== --}}
    <div class="divide-y divide-ink/[0.07] overflow-hidden rounded-[1.5rem] border border-ink/10 bg-white">
        <button type="button" x-on:click="feuille = 'reseaux'" class="{{ $ligne }}">
            <span class="{{ $pastille }}">
                <svg viewBox="0 0 24 24" {!! $trait !!} class="h-[1.0909rem] w-[1.0909rem] lg:h-5 lg:w-5"><circle cx="18" cy="5" r="2.5"/><circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="19" r="2.5"/><path d="m8.2 13.3 7.6 4.4M15.8 6.3l-7.6 4.4"/></svg>
            </span>
            <span class="min-w-0 flex-1 truncate text-sm lg:text-base">Réseaux sociaux</span>
            {!! $fleche !!}
        </button>

        <a href="{{ route('contact') }}" class="{{ $ligne }}">
            <span class="{{ $pastille }}">
                <svg viewBox="0 0 24 24" {!! $trait !!} class="h-[1.0909rem] w-[1.0909rem] lg:h-5 lg:w-5"><path d="M20 12a8 8 0 0 1-11.6 7.1L4 20l1-4.1A8 8 0 1 1 20 12Z"/></svg>
            </span>
            <span class="min-w-0 flex-1 truncate text-sm lg:text-base">Aide et contact</span>
            {!! $fleche !!}
        </a>

        <a href="{{ route('legal') }}" class="{{ $ligne }}">
            <span class="{{ $pastille }}">
                <svg viewBox="0 0 24 24" {!! $trait !!} class="h-[1.0909rem] w-[1.0909rem] lg:h-5 lg:w-5"><path d="M7 3.5h7l4 4V19a1.5 1.5 0 0 1-1.5 1.5h-9A1.5 1.5 0 0 1 6 19V5a1.5 1.5 0 0 1 1-1.5Z"/><path d="M13.5 3.5V8H18M9 12.5h6M9 16h4"/></svg>
            </span>
            <span class="min-w-0 flex-1 truncate text-sm lg:text-base">Mentions légales</span>
            {!! $fleche !!}
        </a>
    </div>

    {{-- ===== SORTIR ===== --}}
    <div class="mt-3 lg:mt-6 divide-y divide-ink/[0.07] overflow-hidden rounded-[1.5rem] border border-ink/10 bg-white">
        {{-- Dans l'écran de droite aussi, c'est tout le site qui se déconnecte (_top). --}}
        <form method="POST" action="{{ route('logout') }}" target="_top">
            @csrf
            <button type="submit" class="{{ $ligne }} text-sm text-red-600 lg:text-base">
                <span class="grid h-9 w-9 lg:h-11 lg:w-11 shrink-0 place-items-center rounded-full bg-red-50"><x-fin name="logout" class="h-[1.0909rem] w-[1.0909rem] lg:h-5 lg:w-5" /></span>
                Se déconnecter
            </button>
        </form>

        <button type="button" x-on:click="feuille = 'suppression'" class="{{ $ligne }} text-sm text-red-600 lg:text-base">
            <span class="grid h-9 w-9 lg:h-11 lg:w-11 shrink-0 place-items-center rounded-full bg-red-50">
                <svg viewBox="0 0 24 24" {!! $trait !!} class="h-[1.0909rem] w-[1.0909rem] lg:h-5 lg:w-5"><path d="M4 7h16M10 11v6M14 11v6M5.5 7l1 12a2 2 0 0 0 2 2h7a2 2 0 0 0 2-2l1-12M9 7V4.5A1.5 1.5 0 0 1 10.5 3h3A1.5 1.5 0 0 1 15 4.5V7"/></svg>
            </span>
            Supprimer mon compte
        </button>
    </div>
    </div>
    </div>

    {{-- =============================== LES FEUILLES =============================== --}}

    {{-- Notifications : les types en pilules, trois par ligne ; toucher, c'est choisir. --}}
    <div x-show="feuille === 'notifs'" x-cloak class="fixed inset-0 z-[100]">
        <div class="{{ $fond }}" x-on:click="fermer()"></div>
        <div class="{{ $cadre }}" x-on:click="fermer()">
            <div class="{{ $carte }}" x-on:click.stop>
                <div class="flex items-center gap-3.5">
                    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-white text-ink ring-1 ring-ink/10"><x-fin name="notification" class="h-6 w-6" /></span>
                    <h2 class="min-w-0 text-lg leading-snug">Notifications</h2>
                </div>
                <p class="mt-4 text-sm leading-relaxed text-ink/60">Choisissez ce que Tchin vous envoie : dans l'application, en notification sur cet appareil et par e-mail.</p>

                <div class="mt-4 grid grid-cols-3 gap-2">
                    @foreach ($types as $cle => $nom)
                        {{-- L'état en OBJET : une x-bind:class en chaîne n'enlève jamais les
                             classes écrites en dur, et la pastille restait figée sur son état
                             du chargement jusqu'au rechargement (corrigé le 28 sept. 2026). --}}
                        <button type="button" x-on:click="choisir('{{ $cle }}')"
                                x-bind:aria-pressed="types.includes('{{ $cle }}').toString()"
                                x-bind:class="{ 'border-ink bg-ink text-brand-50': types.includes('{{ $cle }}'), 'border-ink/15 bg-white text-ink/70 hover:border-ink/40': !types.includes('{{ $cle }}') }"
                                @class([
                                    'grid h-11 place-items-center whitespace-nowrap rounded-full border px-2 text-center text-[0.7273rem] transition-colors',
                                    'border-ink bg-ink text-brand-50' => in_array($cle, $choisis, true),
                                    'border-ink/15 bg-white text-ink/70' => ! in_array($cle, $choisis, true),
                                ])>{{ $nom }}</button>
                    @endforeach
                </div>

                <p x-show="!notifOn" x-cloak class="mt-4 rounded-2xl bg-white px-4 py-3 text-xs leading-relaxed text-ink/55">
                    Les notifications sont coupées : rallumez l'interrupteur pour recevoir celles que vous avez choisies.
                </p>

                {{-- Cet appareil : les notifications push du navigateur (un abonnement par appareil). --}}
                <div class="mt-4 flex items-center justify-between gap-3 rounded-2xl bg-white px-4 py-3">
                    <div class="min-w-0">
                        <p class="text-sm">Sur cet appareil</p>
                        <p class="text-xs leading-snug text-ink/50" x-text="({ actif: 'Notifications activées', inactif: 'Pas encore activées', bloque: 'Bloquées dans les réglages du navigateur', impossible: 'Ce navigateur ne les reçoit pas', inconnu: '…' })[appareil]">…</p>
                    </div>
                    <button type="button" x-show="notifOn && appareil === 'inactif'" x-cloak x-on:click="activerAppareil()"
                            class="shrink-0 rounded-full bg-ink px-4 py-2 text-[0.7879rem] text-brand-50 transition-colors hover:bg-brand-500">Activer</button>
                    <button type="button" x-show="appareil === 'actif'" x-cloak x-on:click="essayerAppareil()"
                            class="shrink-0 rounded-full border border-ink/15 bg-white px-4 py-2 text-[0.7879rem] transition-colors hover:border-ink/40">Essayer</button>
                </div>

                <button type="button" x-on:click="fermer()" class="{{ $fermer }}">Fermer</button>
            </div>
        </div>
    </div>

    {{-- Fuseau horaire : une roue, comme celle d'un cadenas à code. On la fait
         glisser jusqu'au bon fuseau — la ligne du milieu —, on valide, et la
         page se recharge à la bonne heure. Tous les fuseaux du monde y sont. --}}
    <div x-show="feuille === 'fuseau'" x-cloak class="fixed inset-0 z-[100]">
        <div class="{{ $fond }}" x-on:click="fermer()"></div>
        <div class="{{ $cadre }}" x-on:click="fermer()">
            <div class="{{ $carte }}" x-on:click.stop>
                <div class="flex items-center gap-3.5">
                    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-white text-ink ring-1 ring-ink/10">
                        <svg viewBox="0 0 24 24" {!! $trait !!} class="h-6 w-6"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                    </span>
                    <h2 class="min-w-0 text-lg leading-snug">Fuseau horaire</h2>
                </div>
                <p class="mt-4 text-sm leading-relaxed text-ink/60">Cherchez votre ville ou faites glisser la roue : les dates du site s'afficheront à cette heure-là.</p>

                {{-- La recherche : une ville, un pays (« Lomé », « Togo », « Paris »). --}}
                <label class="mt-4 flex h-[2.9091rem] items-center gap-2.5 rounded-full border border-ink/15 bg-white px-4 focus-within:border-ink/40">
                    <svg viewBox="0 0 24 24" {!! $trait !!} class="h-[1.0909rem] w-[1.0909rem] shrink-0 text-ink/45"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                    <input type="search" x-ref="cherche" x-model="filtre" x-on:input="filtrer()" placeholder="Ville ou pays"
                           x-on:keydown.arrow-down.prevent="viser(indice + 1)" x-on:keydown.arrow-up.prevent="viser(indice - 1)"
                           x-on:keydown.enter.prevent="validerFuseau()" autocomplete="off" enterkeyhint="done"
                           class="h-full min-w-0 flex-1 bg-transparent text-sm outline-none placeholder:text-ink/35">
                </label>

                {{-- Le fuseau de cet appareil, en un toucher. --}}
                <button type="button" x-show="appareilPropose()" x-cloak x-on:click="prendreAppareil()"
                        class="mt-2 inline-flex max-w-full items-center gap-1.5 rounded-full bg-ink/[0.05] px-3 py-1.5 text-[0.7273rem] text-ink/70 transition-colors hover:bg-ink/10">
                    <svg viewBox="0 0 24 24" {!! $trait !!} class="h-[0.8485rem] w-[0.8485rem] shrink-0"><rect x="6" y="2.5" width="12" height="19" rx="2.5"/><path d="M10.5 18.5h3"/></svg>
                    <span class="truncate" x-text="'Celui de cet appareil : ' + lieu(appareilTz)"></span>
                </button>

                <div class="relative mt-3 h-[13.3333rem] overflow-hidden rounded-[1.25rem] border border-ink/10 bg-white">
                    {{-- La ligne retenue, au milieu. --}}
                    <div class="pointer-events-none absolute inset-x-2 top-[5.3333rem] h-[2.6667rem] rounded-xl bg-brand-50 ring-1 ring-ink/10"></div>

                    <div x-ref="roue" x-on:scroll.debounce.60ms="caler()"
                         class="relative h-full snap-y snap-mandatory overflow-y-auto overscroll-contain py-[5.3333rem]">
                        <template x-for="(z, i) in resultats" :key="z.tz">
                            <button type="button" x-on:click="viser(i)"
                                    x-bind:class="{ 'opacity-100': i === indice, 'opacity-50': Math.abs(i - indice) === 1, 'opacity-20': Math.abs(i - indice) > 1 }"
                                    class="flex h-[2.6667rem] w-full snap-center items-center gap-3 px-5 text-left transition-opacity">
                                <span class="w-[4.2424rem] shrink-0 text-xs text-ink/60" x-text="z.gmt"></span>
                                <span class="min-w-0 flex-1 truncate text-sm lg:text-base" x-text="z.ville"></span>
                                <span class="min-w-0 max-w-[40%] shrink-0 truncate text-right text-[0.6667rem] text-ink/45" x-text="z.pays || z.region"></span>
                            </button>
                        </template>
                    </div>

                    {{-- Rien ne répond à la recherche. --}}
                    <p x-show="!resultats.length" x-cloak class="absolute inset-0 grid place-items-center px-6 text-center text-sm text-ink/50">
                        Aucune ville ne correspond.
                    </p>
                </div>

                {{-- L'heure qu'il est dans la zone retenue : on voit ce qu'on choisit. --}}
                <p class="mt-3 text-center text-[0.8485rem] text-ink/60" x-show="resultats.length">
                    Il est <span class="text-ink" x-text="heure(choix)"></span> à <span class="text-ink" x-text="lieu(choix)"></span>.
                </p>

                <button type="button" x-on:click="validerFuseau()" x-bind:disabled="!resultats.length" class="{{ $fermer }} disabled:opacity-40">Choisir ce fuseau</button>
            </div>
        </div>
    </div>

    {{-- Réseaux sociaux : ceux que l'administration a renseignés (Réglages, Réseaux). --}}
    <div x-show="feuille === 'reseaux'" x-cloak class="fixed inset-0 z-[100]">
        <div class="{{ $fond }}" x-on:click="fermer()"></div>
        <div class="{{ $cadre }}" x-on:click="fermer()">
            <div class="{{ $carte }}" x-on:click.stop>
                <div class="flex items-center gap-3.5">
                    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-white text-ink ring-1 ring-ink/10">
                        <svg viewBox="0 0 24 24" {!! $trait !!} class="h-6 w-6"><circle cx="18" cy="5" r="2.5"/><circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="19" r="2.5"/><path d="m8.2 13.3 7.6 4.4M15.8 6.3l-7.6 4.4"/></svg>
                    </span>
                    <h2 class="min-w-0 text-lg leading-snug">Nos réseaux</h2>
                </div>

                @if ($reseaux->isEmpty())
                    <p class="mt-4 text-sm leading-relaxed text-ink/60">Nos réseaux arrivent bientôt ici.</p>
                @else
                    <p class="mt-4 text-sm leading-relaxed text-ink/60">Les nouveautés, les pannes et les astuces, au plus vite.</p>
                    {{-- Les réseaux sur une seule ligne : leurs pastilles rondes, rien d'autre. --}}
                    <div class="mt-5 flex flex-wrap items-center justify-center gap-3">
                        @foreach ($reseaux as $r)
                            @php [$couleur, $nom] = $habit($r); @endphp
                            <a href="{{ $r['url'] }}" target="_blank" rel="noopener" aria-label="{{ $nom }}" title="{{ $nom }}"
                               class="grid h-12 w-12 shrink-0 place-items-center rounded-full text-white transition-transform hover:scale-105"
                               style="background: {{ $couleur }}">
                                <svg viewBox="0 0 24 24" fill="currentColor" class="h-6 w-6" aria-hidden="true"><path d="{{ $r['path'] }}"/></svg>
                            </a>
                        @endforeach
                    </div>
                @endif

                <button type="button" x-on:click="fermer()" class="{{ $fermer }}">Fermer</button>
            </div>
        </div>
    </div>

    {{-- Supprimer mon compte : un code par e-mail, puis la fermeture. --}}
    <div x-show="feuille === 'suppression'" x-cloak class="fixed inset-0 z-[100]">
        <div class="{{ $fond }}" x-on:click="fermer()"></div>
        <div class="{{ $cadre }}" x-on:click="fermer()">
            <div class="{{ $carte }}" x-on:click.stop>
                <div class="flex items-center gap-3.5">
                    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-red-50 text-red-600">
                        <svg viewBox="0 0 24 24" {!! $trait !!} class="h-6 w-6"><path d="M4 7h16M10 11v6M14 11v6M5.5 7l1 12a2 2 0 0 0 2 2h7a2 2 0 0 0 2-2l1-12M9 7V4.5A1.5 1.5 0 0 1 10.5 3h3A1.5 1.5 0 0 1 15 4.5V7"/></svg>
                    </span>
                    <h2 class="min-w-0 text-lg leading-snug">Supprimer mon compte</h2>
                </div>

                {{-- Étape 1 : ce qui va se passer. --}}
                <div x-show="etape === 1">
                    <p class="mt-4 text-sm leading-relaxed text-ink/60">
                        Votre compte sera fermé : vous ne pourrez plus vous y connecter, et vos liens de paiement comme vos clés API cesseront de fonctionner.
                    </p>
                    <p class="mt-3 rounded-2xl bg-white px-4 py-3 text-xs leading-relaxed text-ink/55">
                        Seul le compte est supprimé. Vos vérifications d'identité, vos transactions et vos contrats restent conservés {{ \App\Services\SuppressionCompte::CONSERVATION_ANS }} ans, puis sont effacés.
                    </p>

                    @if ($empechement)
                        <p class="mt-3 rounded-2xl bg-red-50 px-4 py-3 text-xs leading-relaxed text-red-600">{{ $empechement }}</p>
                        <button type="button" x-on:click="fermer()" class="{{ $fermer }}">Fermer</button>
                    @else
                        <p x-show="message" x-cloak x-text="message" class="mt-3 text-center text-xs text-red-600"></p>
                        <button type="button" x-on:click="demanderCode()" x-bind:disabled="attente"
                                class="mt-6 w-full rounded-full bg-red-600 py-3.5 text-sm text-white transition-colors hover:bg-red-700 disabled:opacity-60">
                            <span x-text="attente ? 'Envoi du code…' : 'Recevoir le code par e-mail'">Recevoir le code par e-mail</span>
                        </button>
                        <button type="button" x-on:click="fermer()" class="mt-1 w-full py-2.5 text-sm text-ink/50 transition-colors hover:text-ink">Annuler</button>
                    @endif
                </div>

                {{-- Étape 2 : le code reçu. --}}
                <div x-show="etape === 2" x-cloak>
                    <p class="mt-4 text-sm leading-relaxed text-ink/60">Saisissez le code envoyé à <span class="text-ink" x-text="adresse"></span>.</p>
                    <input type="text" x-model="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="••••••"
                           x-on:keydown.enter="confirmer()"
                           class="mt-4 w-full rounded-2xl border border-ink/15 bg-white px-4 py-3.5 text-center text-xl tracking-[0.5em] outline-none focus:border-red-500">
                    <p x-show="message" x-cloak x-text="message" class="mt-3 text-center text-xs text-red-600"></p>
                    <button type="button" x-on:click="confirmer()" x-bind:disabled="attente"
                            class="mt-6 w-full rounded-full bg-red-600 py-3.5 text-sm text-white transition-colors hover:bg-red-700 disabled:opacity-60">
                        <span x-text="attente ? 'Suppression…' : 'Supprimer définitivement'">Supprimer définitivement</span>
                    </button>
                    <button type="button" x-on:click="fermer()" class="mt-1 w-full py-2.5 text-sm text-ink/50 transition-colors hover:text-ink">Annuler</button>
                </div>
            </div>
        </div>
    </div>

</div>
</x-layouts.app>
