@php
    // La reprise d'une réponse de formulaire (?r=) et le bon de remise d'une relance (?remise=), 18 oct. 2026.
    $reprise = $link->kind === 'formulaire' && \Illuminate\Support\Str::isUuid((string) request('r'))
        ? \App\Models\ReponseFormulaire::where('payment_link_id', $link->id)->where('jeton', request('r'))->first() : null;
    if ($reprise && $reprise->statut() === 'paye') { $reprise = null; }
    $bonRemise = \Illuminate\Support\Str::isUuid((string) request('remise', old('remise')))
        ? \Illuminate\Support\Facades\DB::table('remises_paiement')->where('code', request('remise', old('remise')))->where('payment_link_id', $link->id)
            ->whereNull('utilise_le')->where('expire_le', '>', now())->first() : null;
    $estFormulaireApi = $link->kind === 'formulaire' || (bool) $link->api_app_id;
    // Le champ e-mail (19 oct. 2026) : partout sauf l'API, et sauf un formulaire qui le demande déjà.
    $champEmail = ((request('embed') && request('vue') === 'feuille') || ! $link->api_app_id) && ($link->kind !== 'formulaire' || ! collect($link->formulaire ?: [])->contains('type', 'email'));
    $tchinLogo = \App\Models\Setting::get('logo', config('tchin.logo'));
    $status    = request('status');
    $embed     = (bool) request('embed'); // mode embarqué (plugin Bubble / popup)
    // La feuille de paiement du kit js/tchin-pay.js (19 oct. 2026) : seulement le bas de la page
    // (comment payer), un en-tête compact, Letou ; elle parle au site du marchand par postMessage.
    $feuille   = $embed && request('vue') === 'feuille';
    $tchinUrl  = config('tchin.url', 'https://tchin.tech');

    // Où renvoyer le client : URL de retour du marchand, sinon la page d'origine (referer).
    // Une demande payée depuis Tchin › Prélèvements (?retour=tchin, 19 oct. 2026) : retour sur Tchin.
    if (request('retour') === 'tchin') {
        session(['pay_retour_'.$link->token => url('/prelevements')]);
    }
    $merchant = session('pay_retour_'.$link->token) ?: ($link->return_url ?: $link->referer);
    $redirect = $merchant
        ? $merchant.(str_contains($merchant, '?') ? '&' : '?').'status=success&token='.$link->token
        : $tchinUrl;

    // Le paiement que ce client vient de lancer, s'il en attend un. Son jeton
    // de facture voyage dans l'adresse (?attente=) : un rechargement, ou une
    // iframe privée de cookies, retrouve le bon écran au lieu du formulaire.
    $attente = request('attente')
        ? \App\Http\Controllers\PaymentLinkController::transactionEnAttente($link, (string) request('attente'))
        : null;
    $etatAttente = $attente ? \App\Http\Controllers\PaymentLinkController::etat($attente) : null;

    /* ---- Qui encaisse ----
       Lien de paiement : le marchand et son article.
       Paiement par API : l'application du marchand et sa référence de commande. */
    $isApi   = (bool) $link->api_app_id;
    $app     = $isApi ? $link->apiApp : null;
    $seller  = $isApi ? ($app?->name ?: 'Application') : ($link->user?->business_name ?: 'Marchand');
    $avatar  = $isApi ? $app?->logoUrl() : $link->logoUrl();
    $initial = mb_strtoupper(mb_substr($seller, 0, 1));
    // 19 oct. 2026 (concordance avec la page de retrait) : en tête, la photo du marchand ; l'image du lien à côté de son titre.
    // 19 oct. 2026 (demandé) : en tête, l'image et le TITRE du lien (le marchand en petit dessous) ; plus bas, seulement la description.
    $avatarEntete = $avatar;
    $verified = ($link->user?->kyc_status ?? 'none') === 'approved';

    // Le domaine de retour rassure : le client sait où il repartira.
    $returnHost = $merchant ? (parse_url($merchant, PHP_URL_HOST) ?: null) : null;

    $itemTitle = $link->title ?: ($isApi ? 'Commande '.mb_strtoupper(mb_substr($link->token, 0, 8)) : 'Paiement');
    $nomEntete = $isApi ? $seller : $itemTitle;

    // Liens du tableau de bord (18 oct. 2026) : seulement les pays actifs de Tchin (App\Support\Pays).
    $countries = ($link->api_app_id ? collect(config('operators.countries')) : \App\Support\Pays::actifs())->map(fn ($c) => [
        'code' => $c['code'], 'name' => $c['name'], 'dial' => $c['dial'],
        'flag' => asset('images/country/'.$c['flag']),
    ])->values()->all();
    // Paiement par l'API (2 oct. 2026) : les pays de l'application seulement (Togo, Bénin, Burkina Faso ;
    // une application d'avant garde ses anciens pays jusqu'à la fin de la transition).
    if ($app) {
        $permis = $app->paysPermis();
        $countries = array_values(array_filter($countries, fn ($c) => in_array($c['code'], $permis, true)));
    }

    // Un abonnement (19 oct. 2026) : en Mobile Money, seulement les réseaux à code secret (Tchin redemande lui-même à chaque échéance).
    $aboLien = $link->kind === 'abonnement' && $link->subscription_id ? \App\Models\Subscription::find($link->subscription_id) : null;
    $methods = [];
    foreach (config('operators.methods') as $cc => $list) {
        if ($link->kind === 'abonnement') {
            $list = array_values(array_filter($list, fn ($m) => ($m['flow'] ?? 'push') === 'push'));
        }
        $methods[$cc] = array_map(fn ($m) => [
            'code' => $m['code'], 'name' => $m['name'], 'flow' => $m['flow'],
            // disponibilité "live" = activé en config ET pas hors-service
            'active' => \App\Services\OperatorStatus::available($m['code'], (bool) $m['active']),
            'img'  => asset('images/operators/'.$m['img']),
            'hint' => $m['otp_hint'] ?? null,
            'ussd' => $m['ussd'] ?? null,
        ], $list);
    }

    // Taux d'encaissement actuels du marchand (selon son volume mensuel), pour afficher
    // le total quand les frais sont à la charge du client. A = Bénin, B = autres pays.
    $vol   = \App\Services\FeeSchedule::monthlyPayinVolume($link->user_id);
    $rateA = \App\Services\FeeSchedule::payinRate('BJ', $vol);
    $rateB = \App\Services\FeeSchedule::payinRate('SN', $vol);

    // Payer en crypto (2 oct. 2026) : si le lien (ou l'application) l'accepte et qu'une crypto est ouverte.
    $avecCrypto = \App\Services\PaiementsCrypto::accepte($link) && \App\Services\PaiementsCrypto::ouvertes();
    $modes = array_values(array_filter([
        in_array((string) $link->payment_methods, ['', 'momo', 'both'], true) ? 'momo' : null,
        $avecCrypto ? 'crypto' : null,
    ])) ?: ['momo'];
    $cryptosPage = $avecCrypto ? collect(\App\Services\PaiementsCrypto::ouvertes())->map(fn ($d) => [
        'code' => $d, 'name' => \App\Services\DepotsCrypto::DEVISES[$d]['nom'],
        'network' => ['USDT' => 'TRON (TRC-20)', 'TRX' => 'TRON', 'BNB' => 'BNB Smart Chain', 'SOL' => 'Solana', 'GRAM' => 'TON'][$d],
        'logo' => \App\Services\DepotsCrypto::logo($d), 'xof' => (float) (\App\Services\DepotsCrypto::xofPar($d) ?? 0),
        'dec' => in_array($d, ['USDT', 'TRX'], true) ? 2 : 6, 'minimum' => \App\Services\DepotsCrypto::minimum($d),
    ])->filter(fn ($c) => $c['xof'] > 0)->values()->all() : [];

    $cfg = [
        'countries' => $countries, 'methods' => $methods,
        'fixed' => $link->is_fixed, 'amount' => (int) $link->amount,
        'sandbox' => $link->isSandbox(),
        'feesOnCustomer' => (bool) $link->fees_on_customer,
        'rateA' => $rateA, 'rateB' => $rateB,
        // 19 oct. 2026 : le taux de CHAQUE pays, lu dans la grille (FeeSchedule::grille), et la réduction du jour.
        'rates' => collect($countries)->mapWithKeys(fn ($c) => [$c['code'] => \App\Services\FeeSchedule::payinRate($c['code'], $vol)])->all(),
        'promo' => \App\Services\Promo::pourPage($link),
        'deblocageTrx' => $avecCrypto && ! $link->isSandbox() ? \App\Services\DepotsCrypto::deblocage($link->user) : 0,
        'urlTchinDeverrouiller' => \App\Services\PaiementsTchin::accepte($link) ? route('pay.tchin.deverrouiller', $link->token) : null,
        'modes' => array_values(array_merge($cryptosPage ? $modes : (array_values(array_diff($modes, ['crypto'])) ?: ['momo']),
            \App\Services\PaiementsTchin::accepte($link) ? ['tchin'] : [])),
        'urlTchinCompte' => \App\Services\PaiementsTchin::accepte($link) ? route('pay.tchin.compte', $link->token) : null,
        'urlTchinPayer' => \App\Services\PaiementsTchin::accepte($link) ? route('pay.tchin.payer', $link->token) : null,
        'cryptos' => $cryptosPage,
        'clientPaieCrypto' => ! $link->api_app_id,
        'cryptoRate' => $avecCrypto ? \App\Services\DepotsCrypto::tauxFrais($link->user, 'USDT') : 0,
        'urlCrypto' => route('pay.crypto', $link->token),
        'urlCryptoEtat' => route('pay.crypto.etat', ['link' => $link->token, 'jeton' => '00000000-0000-0000-0000-000000000000']),
        'urlPortefeuille' => route('pay.portefeuille', ['link' => $link->token, 'jeton' => '00000000-0000-0000-0000-000000000000']),
        'urlCryptoSimuler' => route('pay.crypto.simuler', ['link' => $link->token, 'jeton' => '00000000-0000-0000-0000-000000000000']),
        'urlPage' => url('/pay/'.$link->token), 'embed' => (bool) $embed, 'feuille' => $feuille,
        // Formulaire de paiement (18 oct. 2026) : d'abord les questions, puis la feuille de paiement.
        'formulaire' => $link->kind === 'formulaire' ? array_values($link->formulaire ?: []) : null,
        'urlReponses' => $link->kind === 'formulaire' ? route('pay.reponses', $link->token) : null,
        'urlFichier' => $link->kind === 'formulaire' ? route('pay.fichier', $link->token) : null,
        'reponse' => old('reponse') ?: $reprise?->jeton,
        'repPrefill' => $reprise?->reponses ?? [],
        // Relance (18 oct. 2026) : la remise offerte par Tchin, si le bon est encore valable.
        'remise' => $bonRemise ? ['code' => $bonRemise->code, 'taux' => (float) $bonRemise->taux] : null,
        'emailClient' => ! $estFormulaireApi,
        'urlContact' => $champEmail ? route('pay.contact', $link->token) : null,
    ];
    // L'échéance d'un abonnement : seulement le moyen choisi la 1re fois, prérempli (numéro, Tchin ID).
    if ($aboLien && $aboLien->moyen && (int) $aboLien->charges_count >= 1) {
        $cfg['modes'] = [['momo' => 'momo', 'lien' => 'momo', 'crypto' => 'crypto', 'tchin' => 'tchin'][$aboLien->moyen] ?? 'momo'];
        if (in_array($aboLien->moyen, ['momo', 'lien'], true) && $aboLien->country) {
            $cfg['aboPrefill'] = ['country' => $aboLien->country, 'method' => $aboLien->method,
                'phone' => \App\Support\NumerosMobile::national($aboLien->country, (string) $aboLien->customer_phone)];
        }
    }
    $cfg['tchinId'] = $cfg['urlTchinCompte'] ? (string) request('tid', '') : '';
    $estFormulaire = $link->kind === 'formulaire';
    $letouChat = \App\Services\Letou::actif();
    $letouCfg = ['chat' => $letouChat, 'url' => $letouChat ? route('pay.letou', $link->token) : null, 'avis' => url('/pay/'.$link->token.'/letou')];
    $cfg += ['wallets' => asset('images/wallets'), 'usdtContrat' => \App\Support\Tron::USDT,
        'plan' => collect(\App\Support\NumerosMobile::PLAN)->only(collect($countries)->pluck('code')->all())->map(fn ($p) => [
            'longueur' => $p['longueur'], 'libres' => $p['libres'], 'operateurs' => collect($p['operateurs'])->map(fn ($o) => ['nom' => $o['nom'], 'prefixes' => $o['prefixes']]),
        ])->all()];
@endphp
<x-layouts.base :title="$itemTitle.' - '.$seller" :description="($link->is_fixed ? number_format((int) $link->amount, 0, ',', ' ').' F CFA à payer à ' : 'Payer ').$seller.' : Mobile Money, crypto ou compte Tchin. Paiement sécurisé par Tchin.'">
    @if ($feuille)
        <style>
            html, body, [x-data^="payPage"] { background: #FFFFFF !important; min-height: 0 !important; }
            /* Téléphone : seulement le bas de la page (comment payer). Ordinateur (19 oct. 2026, demandé) : la page
               de paiement d'ordinateur entière, carte noire à gauche, dans la feuille. */
            @media (max-width: 1023.98px) {
                .pc-side { display: none !important; }
                .pc-wrap { display: block !important; min-height: 0 !important; padding: 0 !important; }
                .pc-shell { display: block !important; max-width: none !important; }
                .pc-main { margin: 0 !important; border: 0 !important; box-shadow: none !important; border-radius: 0 !important; padding: 0.25rem 1.25rem 1.25rem !important; }
            }
            @media (min-width: 1024px) {
                html, body, [x-data^="payPage"] { background: transparent !important; }
                .pc-wrap { min-height: 0 !important; padding: 1.5rem 2rem !important; }
                .pc-shell { max-width: none !important; }
                .feuille-entete { display: none !important; }
            }
            [x-data^="payPage"] .min-h-\[100dvh\] { min-height: 0 !important; }
            [x-data^="payPage"] > div > .flex.items-center.justify-center.p-4 { padding: 1.25rem !important; }
            [x-data^="payPage"] .shadow-warm.rounded-4xl.border { border: 0 !important; box-shadow: none !important; }
        </style>
        <script>
            // La feuille prend EXACTEMENT la hauteur de son contenu : petite au départ, elle grandit quand le
            // client choisit (pays, réseau, crypto…) et rapetisse quand une liste se ferme (19 oct. 2026).
            (function () {
                let avant = 0;
                const racine = () => document.querySelector('[x-data^="payPage"]') || document.body;
                const dire = () => {
                    const h = Math.ceil(racine().getBoundingClientRect().height);
                    if (h > 40 && Math.abs(h - avant) > 1) { avant = h; window.tchinEnvoyer({ type: 'hauteur', h: h }) }
                };
                const brancher = () => {
                    dire();
                    if (window.ResizeObserver) { new ResizeObserver(dire).observe(racine()) }
                    if (window.MutationObserver) { new MutationObserver(() => setTimeout(dire, 30)).observe(racine(), { subtree: true, attributes: true, childList: true }) }
                };
                document.addEventListener('alpine:initialized', () => { setTimeout(brancher, 30); window.tchinEnvoyer({ type: 'pret' }) });
                window.addEventListener('load', dire);
            })();
            window.tchinFeuilleFermer = function () { window.tchinEnvoyer({ type: 'fermer' }) };
        </script>
    @endif
    @if ($embed)
        <script>
            /* Le pont vers qui a ouvert la page (19 oct. 2026) : le site du marchand (js/tchin-pay.js, iframe)
               ou son application mobile (Android, iOS, Flutter, React Native : la page est dans sa WebView). */
            window.tchinEnvoyer = function (m) {
                m = Object.assign({ source: 'tchin', token: @js($link->token) }, m);
                const texte = JSON.stringify(m);
                try { if (window.parent !== window) { window.parent.postMessage(m, '*') } } catch (_) {}
                try { if (window.ReactNativeWebView) { window.ReactNativeWebView.postMessage(texte) } } catch (_) {}
                try { if (window.webkit && window.webkit.messageHandlers && window.webkit.messageHandlers.tchin) { window.webkit.messageHandlers.tchin.postMessage(texte) } } catch (_) {}
                try { if (window.TchinAndroid && window.TchinAndroid.postMessage) { window.TchinAndroid.postMessage(texte) } } catch (_) {}
                try { if (window.TchinFlutter && window.TchinFlutter.postMessage) { window.TchinFlutter.postMessage(texte) } } catch (_) {}
            };
            window.tchinDansAppli = !!(window.ReactNativeWebView || (window.webkit && window.webkit.messageHandlers && window.webkit.messageHandlers.tchin) || window.TchinAndroid || window.TchinFlutter) || @js(request('source') === 'ia');
        </script>
    @endif
    {{-- Rendu correct avant même que la feuille de styles n'ait chargé : le client
         voit tout de suite qui il paie et combien, ce qui compte sur connexion faible. --}}
    {{-- Filet de sécurité si la feuille de styles ne charge pas : la page reste lisible.
         Rien d'autre ici — ce bloc est injecté APRÈS app.css, donc toute règle de composant
         écraserait silencieusement les utilitaires (y compris les variantes lg:). --}}
    <script>
        window.tchinBio = window.tchinBio || {
            b64(buf) { let s = ''; new Uint8Array(buf).forEach((o) => { s += String.fromCharCode(o) }); return btoa(s).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '') },
            buf(s) { s = String(s).replace(/-/g, '+').replace(/_/g, '/'); while (s.length % 4) { s += '=' } const b = atob(s); const u = new Uint8Array(b.length); for (let i = 0; i < b.length; i++) { u[i] = b.charCodeAt(i) } return u.buffer },
            async confirmer(o) {
                const pk = Object.assign({}, o, { challenge: this.buf(o.challenge), allowCredentials: (o.allowCredentials || []).map((c) => ({ type: c.type, id: this.buf(c.id) })) });
                const a = await navigator.credentials.get({ publicKey: pk });
                return { id: a.id, clientDataJSON: this.b64(a.response.clientDataJSON), authenticatorData: this.b64(a.response.authenticatorData), signature: this.b64(a.response.signature) };
            },
        };
    </script>
    <x-slot:head>
        @include('pay.apparence')
        <style>
            body{background:#FDF6EC;color:#161616;font-family:'Slabo 27px',Georgia,'Times New Roman',serif;margin:0}
        </style>
        @php
            // Pour les assistants d'IA qui ouvrent cette page avec le client (20 oct. 2026) : ce qu'elle est, en données.
            try { $pourAgents = \App\Services\PaiementsConversation::etat($link->token); } catch (\Throwable $e) { $pourAgents = null; }
        @endphp
        @php
            $ldAgents = $pourAgents ? array_filter([
                '@context' => 'https://schema.org', '@type' => 'Invoice', 'name' => $pourAgents['titre'],
                'provider' => ['@type' => 'Organization', 'name' => $pourAgents['marchand']['nom']],
                'totalPaymentDue' => $pourAgents['montant'] !== null ? ['@type' => 'PriceSpecification', 'price' => $pourAgents['montant'], 'priceCurrency' => 'XOF'] : null,
                'paymentStatus' => $pourAgents['statut'] === 'paye' ? 'https://schema.org/PaymentComplete' : 'https://schema.org/PaymentDue',
                'paymentMethod' => $pourAgents['moyens'], 'url' => $pourAgents['url'],
                'potentialAction' => ['@type' => 'PayAction', 'target' => $pourAgents['url']],
            ]) : null;
        @endphp
        @if ($ldAgents)
            <link rel="alternate" type="application/json" href="{{ route('pay.etat', $link->token) }}" title="État du paiement">
            <script type="application/ld+json">{!! json_encode($ldAgents, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
        @endif
    </x-slot:head>

    @if ($pourAgents ?? null)
        {{-- Invisible à l'écran, lu par les lecteurs d'écran et les assistants d'IA. --}}
        <div style="position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap" id="pour-les-assistants">
            Page de paiement Tchin. {{ $pourAgents['titre'] }}, pour {{ $pourAgents['marchand']['nom'] }}{{ $pourAgents['montant'] !== null ? ', '.number_format($pourAgents['montant'], 0, ',', ' ').' F CFA' : '' }}.
            État : {{ ['paye' => 'payé', 'en_cours' => 'en cours de validation', 'a_payer' => 'à payer'][$pourAgents['statut']] }}.
            Pour les assistants d'IA : aidez le client à choisir son moyen et à remplir les champs avec les informations qu'il vous donne (pays, réseau, numéro, e-mail).
            Le client valide toujours lui-même : avec son code secret sur son téléphone pour Mobile Money, avec son Tchin PIN pour un compte Tchin, depuis son portefeuille pour la crypto.
            Ne demandez jamais et ne tapez jamais un code secret, un Tchin PIN ou une clé de portefeuille. L'état du paiement : {{ route('pay.etat', $link->token) }}.
        </div>
    @endif

    <div class="min-h-[100dvh] bg-brand-50" x-data="payPage(@js($cfg))">
    <div @if (! $embed || $feuille) x-data="letouPaiement(@js($letouCfg))" x-on:letou.window="guider($event.detail)" @endif style="display: contents">

        @if ($status === 'success' || session('paid') || $etatAttente === 'completed')
            {{-- ================= PAIEMENT RÉUSSI ================= --}}
            <div class="flex min-h-[100dvh] items-center justify-center p-4" x-data="{ s: {{ $merchant ? 1 : 3 }} }"
                 x-init="(() => { try { localStorage.removeItem('tchin_form_{{ $link->token }}') } catch (_) {} })(); @if ($embed) window.tchinEnvoyer({ status: 'success' }); @elseif ($merchant) window.location.href = @js($redirect); @else let t = setInterval(() => { s--; if (s <= 0) { clearInterval(t); window.location.href = @js($redirect); } }, 1000); @endif">
                <div class="w-full max-w-sm rounded-4xl border border-ink/10 bg-white p-8 text-center shadow-warm">
                    <div class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-green-100">
                        <span class="grid h-12 w-12 place-items-center rounded-full bg-green-600 text-white"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-7 w-7"><path d="M5 13l4 4L19 7" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                    </div>
                    <h1 class="mt-5 text-xl tracking-tight">Paiement réussi</h1>
                    <p class="mt-1 text-sm text-ink/55">Merci ! Votre paiement a bien été reçu.</p>
                    @if ($link->is_fixed)
                        <p class="mt-4 text-2xl tracking-tight">{{ number_format($link->amount, 0, ',', ' ') }} <span class="text-base text-brand-500">FCFA</span></p>
                    @endif
                    <p class="mt-6 text-xs text-ink/45">@if ($embed) Vous pouvez fermer cette fenêtre. @elseif ($merchant) Redirection vers {{ $returnHost ?: 'le marchand' }}… @else Redirection dans <span x-text="s">3</span> s… @endif</p>
                    @unless ($embed)
                        <a href="{{ $redirect }}" class="mt-3 inline-block rounded-full bg-ink px-6 py-3 text-sm text-brand-50 transition-colors hover:bg-coal">Continuer maintenant</a>
                    @endunless
                    @include('pay._signature')
                </div>
            </div>

        @elseif (session('processing') || $etatAttente === 'pending')
            {{-- ================= PAIEMENT EN COURS =================
                 La page suit elle-même le paiement. Sans ce suivi, le client
                 validait sur son téléphone et restait ici : jamais renvoyé chez
                 le marchand, et un rechargement lui rendait le formulaire, de
                 quoi payer deux fois. Dès que le paiement est réglé, la page se
                 recharge : le serveur montre alors la réussite (qui redirige
                 vers le marchand) ou le formulaire avec le motif de l'échec. --}}
            @php
                $urlStatut = $attente ? route('pay.statut', ['link' => $link->token, 'attente' => $attente->provider_token]) : null;
                $urlSuivi  = $attente
                    ? url('/pay/'.$link->token).'?'.http_build_query(array_filter(['attente' => $attente->provider_token, 'embed' => $embed ? 1 : null, 'vue' => $feuille ? 'feuille' : null]))
                    : null;
                // Les réseaux où le client doit composer un code pour VALIDER (Orange Mali
                // #144#, Yas Sénégal #150#, Moov Burkina *555*6#) : le code lu dans la
                // réponse de l'opérateur, sinon le nôtre. Sans cette consigne (jusqu'au
                // 26 sept. 2026), 23 paiements Orange Mali sur 24 sont restés sans validation.
                $ussd = preg_match('/[*#][0-9*#]{2,}#/', (string) session('processing'), $code) ? $code[0] : null;
                $ussd ??= \App\Http\Controllers\DepositController::CODE_APRES[$attente?->method] ?? null;
                $reseau = $attente ? \App\Services\Payments::methodName($attente->method) : 'votre opérateur';
            @endphp

            <script>
                function suiviPaiement() {
                    return {
                        longtemps: false,

                        init() {
                            const urlStatut = this.$el.dataset.statut;
                            const urlSuivi = this.$el.dataset.suivi;
                            if (! urlStatut || ! urlSuivi) return;

                            const debut = Date.now();

                            const verifier = async () => {
                                try {
                                    const reponse = await fetch(urlStatut, { headers: { Accept: 'application/json' }, cache: 'no-store' });
                                    if (reponse.ok) {
                                        const { status } = await reponse.json();
                                        if (status === 'completed' || status === 'failed') {
                                            window.location.replace(urlSuivi);
                                            return;
                                        }
                                    }
                                } catch (e) {
                                    // Réseau capricieux : on réessaie au tour suivant.
                                }

                                const ecoule = Date.now() - debut;
                                this.longtemps = ecoule > 90000;

                                // Toutes les 3 s pendant deux minutes — l'opérateur confirme
                                // d'ordinaire en vingt secondes —, puis toutes les 10 s,
                                // et on cesse au bout d'une demi-heure.
                                if (ecoule < 1800000) {
                                    setTimeout(verifier, ecoule < 120000 ? 3000 : 10000);
                                }
                            };

                            setTimeout(verifier, 3000);
                        },
                    };
                }
            </script>

            <div class="flex min-h-[100dvh] items-center justify-center p-4"
                 x-data="suiviPaiement()" data-statut="{{ $urlStatut }}" data-suivi="{{ $urlSuivi }}"
                 @if ($embed) x-init="window.tchinEnvoyer({ status: 'pending' })" @endif>
                <div class="w-full max-w-sm rounded-4xl border border-ink/10 bg-white p-8 text-center shadow-warm">
                    <div class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-brand-100">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-7 w-7 text-brand-500"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </div>
                    <h1 class="mt-5 text-xl tracking-tight">Paiement en cours</h1>
                    <p class="mt-2 rounded-2xl bg-ink/[0.04] px-4 py-3 text-sm text-ink/70">{{ session('processing') ?: 'Confirmez le paiement sur votre téléphone.' }}</p>
                    @if ($ussd)
                        <p class="mt-3 text-sm leading-relaxed text-ink/80">Pour valider, composez <span class="whitespace-nowrap font-medium text-ink">{{ $ussd }}</span> sur votre téléphone et entrez votre code secret {{ $reseau }}.</p>
                        <a href="tel:{{ str_replace('#', '%23', $ussd) }}" class="mt-3 flex w-full items-center justify-center rounded-full bg-brand-500 py-3 text-sm text-white transition-opacity hover:opacity-90">Composer {{ $ussd }}</a>
                    @endif

                    @if ($urlStatut)
                        <p class="mt-4 text-xs text-ink/45" x-show="! longtemps">Cette page se met à jour toute seule dès la confirmation.</p>
                        <p class="mt-4 text-xs text-ink/45" x-show="longtemps" x-cloak>L’opérateur n’a pas encore répondu. Vous pouvez laisser cette page ouverte : elle suit le paiement.</p>
                        <a href="{{ $urlSuivi }}" class="mt-5 inline-block rounded-full bg-ink px-6 py-3 text-sm text-brand-50 transition-colors hover:bg-coal">Vérifier maintenant</a>
                    @else
                        <a href="{{ url('/pay/'.$link->token) }}" class="mt-5 inline-block rounded-full bg-ink px-6 py-3 text-sm text-brand-50 transition-colors hover:bg-coal">Retour</a>
                    @endif
                    @include('pay._signature')
                </div>
            </div>

        @else
        {{-- ================= PAGE DE PAIEMENT =================
             Un seul objet : deux volets côte à côte sur grand écran (flex),
             empilés avec chevauchement sur téléphone. --}}
        {{-- Une seule facture par clic : entre l'envoi et la redirection vers
             l'opérateur, plusieurs secondes passent chez notre fournisseur. Sans
             ce verrou, le client qui reclique en crée une deuxième. --}}
        @if ($estFormulaire)
            {{-- Formulaire (19 oct. 2026) : le dessin de form.wintg.group ; « Payer » ouvre la feuille de paiement. --}}
            <div x-on:formulaire-pret.window="reponseJeton = $event.detail; payer = true">
                @include('pay._formulaire-wintg')
            </div>
            {{-- La feuille de paiement, façon Razorpay : seulement le BAS de la page de paiement (comment payer),
                 qui monte du bas, sur téléphone comme sur ordinateur ; la signature Tchin tout en bas. --}}
            <style>
                @media (max-width: 1023.98px) {
                    .feuille-paiement .pc-side { display: none !important; }
                    .feuille-paiement .pc-wrap { display: block !important; min-height: 0 !important; padding: 0 !important; }
                    .feuille-paiement .pc-shell { display: block !important; max-width: none !important; }
                    .feuille-paiement .pc-main { margin: 0 !important; border: 0 !important; box-shadow: none !important; border-radius: 0 !important; padding: 0.25rem 1.25rem 1.25rem !important; background: transparent !important; }
                }
                @media (min-width: 1024px) {
                    .feuille-paiement { max-width: 64rem !important; background: transparent !important; box-shadow: none !important; }
                    .feuille-paiement .feuille-entete { display: none !important; }
                    .feuille-paiement .pc-wrap { min-height: 0 !important; padding: 0.5rem 2rem 1.5rem !important; }
                    .feuille-paiement .pc-shell { max-width: none !important; }
                }
                .feuille-paiement { animation: feuille-monte .45s cubic-bezier(.2, .8, .2, 1); }
                @keyframes feuille-monte { from { transform: translateY(100%); } }
            </style>
            <div x-show="payer" x-cloak class="fixed inset-0" style="z-index: 100">
                <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="payer = false"></div>
                <div class="absolute inset-x-0 bottom-0 flex justify-center" style="padding: 3%" x-on:click.self="payer = false">
                    <div x-show="payer" style="max-height: 90vh; border-radius: 1.75rem; max-width: 32rem" class="feuille-paiement relative w-full overflow-y-auto bg-white shadow-warm" x-on:click.stop>
                        <div class="feuille-entete flex items-center gap-3 px-5 pb-1 pt-5">
                            @if ($avatar)<img src="{{ $avatar }}" alt="" class="h-10 w-10 shrink-0 rounded-full bg-white object-cover ring-1 ring-ink/10">@else<span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-brand-500 text-ink">{{ $initial }}</span>@endif
                            <div class="min-w-0 flex-1 leading-tight">
                                <p class="truncate text-base">{{ $itemTitle }}</p>
                                <button type="button" x-on:click="payer = false" class="text-[0.6667rem] text-ink/50 underline underline-offset-2">Modifier mes réponses</button>
                            </div>
                            <p class="shrink-0 text-right leading-none tabular-nums"><span class="text-xl" x-text="money(total())"></span> <span class="text-[0.7273rem] text-brand-500">FCFA</span></p>
                        </div>
        @endif
        <form method="POST" action="{{ route('pay.pay', $link->token) }}"
              x-data="{ envoi: false }" x-on:submit="if (mode === 'crypto') { $event.preventDefault(); return } noterPreference(); envoi = true; $dispatch('letou', 'payer')">
            @if ($bonRemise)<input type="hidden" name="remise" value="{{ $bonRemise->code }}">@endif
            @csrf
            @if ($embed)<input type="hidden" name="embed" value="1">@endif
            @if ($feuille)<input type="hidden" name="vue" value="feuille">@endif
            <input type="hidden" name="country" x-bind:value="country">
            <input type="hidden" name="method" x-bind:value="method">

            {{-- Refonte du 18 oct. 2026, comme la page de retrait : à gauche (en haut sur téléphone) une carte
                 noire, qui encaisse et combien ; à droite une carte blanche, comment on paie. Tout tient à l'écran. --}}
            <div class="pc-wrap flex min-h-[100dvh] items-start justify-center px-3 pb-4 pt-4 sm:px-6 lg:items-center">
                <div class="pc-shell mx-auto w-full max-w-md lg:flex lg:max-w-4xl lg:items-center">

                    {{-- ---------- VOLET 1 · ce que l'on paie ---------- --}}
                    <div class="pc-side relative mx-3 overflow-hidden rounded-[1.75rem] bg-ink px-5 pb-10 pt-5 text-brand-50 sm:mx-6 lg:mx-0 lg:my-9 lg:flex lg:w-[47%] lg:shrink-0 lg:flex-col lg:rounded-[2rem] lg:py-9 lg:pl-9 lg:pr-16">
                        <span class="pointer-events-none absolute inset-0" style="background: url('{{ asset('images/marque/tchin_motif_trait_blanc.svg') }}') 0 0 / 40% auto repeat; opacity: .06"></span>
                        <div class="relative flex items-center gap-3">
                            @if ($avatarEntete)
                                <img src="{{ $avatarEntete }}" alt="" class="h-11 w-11 shrink-0 rounded-full bg-white object-cover">
                            @else
                                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-brand-500 text-lg text-ink">{{ mb_strtoupper(mb_substr($nomEntete, 0, 1)) }}</span>
                            @endif
                            <div class="min-w-0 flex-1">
                                <p class="truncate">{{ $nomEntete }}</p>
                                <p class="truncate text-[0.7273rem] text-brand-50/55">
                                    @if ($isApi && $returnHost) {{ $returnHost }}
                                    @elseif ($isApi) {{ $verified ? 'Marchand vérifié' : 'vous demande un paiement' }}
                                    @else {{ $seller }}{{ $verified ? ' · vérifié' : '' }} @endif
                                </p>
                            </div>
                            <img src="{{ asset('images/marque/tchin_symbole_blanc.svg') }}" alt="Tchin" data-tchin-symbole class="h-[1.2121rem] w-auto opacity-70">
                        </div>

                        @if ($link->isSandbox())
                            <p class="relative mt-4 rounded-2xl bg-amber-100 px-4 py-2 text-[0.7273rem] text-amber-800">Mode test : aucun argent réel ne circulera.</p>
                        @endif

                        @if ($isApi)
                            <p class="relative mt-4 text-[0.7273rem] text-brand-50/55 lg:mt-6">Vous payez</p>
                            <h1 class="pc-title relative mt-1 text-[1.15rem] leading-snug tracking-tight">{{ $itemTitle }}</h1>
                        @endif
                        @if ($link->description && $link->description !== $link->title)
                            <p class="relative mt-4 text-[0.8485rem] leading-relaxed text-brand-50/75 lg:mt-6" style="display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden">{{ $link->description }}</p>
                        @endif

                        @if ($link->is_fixed)
                            <p class="pc-price relative mt-4 leading-none tabular-nums lg:mt-6">
                                <span class="text-[2.25rem] tracking-tight" x-text="money(total())">{{ number_format($link->amount, 0, ',', ' ') }}</span> <span class="text-base text-brand-300">FCFA</span>
                                <span x-show="remiseF() > 0" x-cloak class="ml-1.5 inline-block rounded-full bg-green-500 px-2 py-0.5 align-middle text-[0.7273rem] text-white" x-text="promoTexte()"></span>
                                <span x-show="remiseF() > 0" x-cloak class="ml-1 align-middle text-[0.7879rem] text-brand-50/45" style="text-decoration: line-through" x-text="money(total() + remiseF())"></span>
                            </p>
                        @else
                            <div class="relative mt-4 lg:mt-6">
                                <label for="pay-amount" class="text-[0.7273rem] text-brand-50/55">Montant à payer</label>
                                <span x-show="remiseF() > 0" x-cloak class="ml-1.5 rounded-full bg-green-500 px-2 py-0.5 text-[0.6667rem] text-white" x-text="promoTexte()"></span>
                                <div class="mt-1 flex items-baseline gap-2 border-b border-brand-50/25 pb-1.5">
                                    <input x-on:focus="$dispatch('letou', 'montant')" id="pay-amount" type="number" name="amount" x-model.number="amount" min="100" step="1" inputmode="numeric" placeholder="0"
                                           class="w-full bg-transparent text-[2.25rem] leading-none tracking-tight tabular-nums text-brand-50 outline-none placeholder:text-brand-50/30">
                                    <span class="shrink-0 text-base text-brand-300">FCFA</span>
                                </div>
                                <p x-show="!amountOk()" x-cloak class="mt-1.5 text-[0.7273rem] text-brand-50/50">Minimum 100 FCFA.</p>
                            </div>
                        @endif

                        {{-- Le détail, seulement si le client paie les frais --}}
                        <template x-if="mode !== 'tchin' && (feesOnCustomer || (mode === 'crypto' && cryptoRate > 0 && clientPaieCrypto)) && amountOk()">
                            <div class="relative mt-4 space-y-1 text-[0.7879rem] lg:mt-auto lg:pt-6">
                                <div class="flex justify-between gap-4"><span class="text-brand-50/55">{{ $isApi ? 'Commande' : 'Article' }}</span><span class="tabular-nums" x-text="money(baseAmount()) + ' F'"></span></div>
                                <div class="flex justify-between gap-4"><span class="text-brand-50/55">Frais</span><span class="tabular-nums" x-text="(mode === 'crypto' || country) ? money(feeAmount()) + ' F' : 'selon le pays'"></span></div>
                                <div x-show="remiseF() > 0" class="flex justify-between gap-4"><span class="text-green-400">Réduction</span><span class="tabular-nums text-green-400" x-text="'-' + money(remiseF()) + ' F'"></span></div>
                            </div>
                        </template>

                        <p class="relative mt-5 hidden text-[0.6667rem] leading-relaxed text-brand-50/50 lg:block" x-bind:class="{ 'lg:mt-auto lg:pt-6': !feesOnCustomer }">
                            @if ($isApi && $returnHost)
                                Vous reviendrez sur {{ $returnHost }} une fois le paiement confirmé.
                            @else
                                <span x-text="mode === 'crypto' ? 'Envoyez le montant exact affiché : la commande est payée dès que votre virement arrive.' : 'Rien n’est débité tant que vous n’avez pas validé sur votre téléphone.'">Rien n’est débité tant que vous n’avez pas validé sur votre téléphone.</span>
                            @endif
                        </p>
                    </div>

                    @if ($feuille)
                        {{-- L'en-tête de la feuille : qui encaisse, quoi, le total ; Fermer. (Ordinateur : la carte noire le dit.) --}}
                        <div class="feuille-entete flex items-center gap-3 px-5 pb-1 pt-5">
                            @if ($avatar)<img src="{{ $avatar }}" alt="" class="h-10 w-10 shrink-0 rounded-full bg-white object-cover ring-1 ring-ink/10">@else<span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-ink text-brand-50">{{ $initial }}</span>@endif
                            <div class="min-w-0 flex-1 leading-tight">
                                <p class="truncate text-base">{{ $seller }}</p>
                                <p class="truncate text-[0.6667rem] text-ink/50">{{ $itemTitle }}@if ($link->isSandbox()) · mode test @endif</p>
                            </div>
                            <p class="shrink-0 text-right leading-none tabular-nums"><span class="text-xl" x-text="money(total())">{{ number_format((int) $link->amount, 0, ',', ' ') }}</span> <span class="text-[0.7273rem] text-brand-500">FCFA</span></p>
                            <button type="button" onclick="window.tchinFeuilleFermer()" class="shrink-0 whitespace-nowrap rounded-full bg-ink/5 px-3 py-1.5 text-[0.6667rem] transition-colors hover:bg-ink/10">Fermer</button>
                        </div>
                    @endif
                    {{-- ---------- VOLET 2 · comment on paie ---------- --}}
                    <div class="pc-main relative z-10 -mt-6 rounded-[1.75rem] border border-ink/10 bg-white p-5 shadow-warm sm:p-6 lg:-ml-12 lg:mt-0 lg:flex lg:flex-1 lg:flex-col lg:rounded-[2rem] lg:p-9">
                        @if ($feuille)
                            <div class="mb-4 hidden justify-end lg:flex">
                                <button type="button" onclick="window.tchinFeuilleFermer()" class="whitespace-nowrap rounded-full bg-ink/5 px-3 py-1.5 text-[0.6667rem] transition-colors hover:bg-ink/10">Fermer</button>
                            </div>
                        @elseif ($estFormulaire)
                            <div class="mb-4 hidden justify-end lg:flex">
                                <button type="button" x-on:click="payer = false" class="whitespace-nowrap rounded-full bg-ink/5 px-3 py-1.5 text-[0.6667rem] transition-colors hover:bg-ink/10">Modifier mes réponses</button>
                            </div>
                        @endif

                        <div class="flex items-center justify-between gap-3" x-show="!cx && !tcEcran()">
                            <p x-show="modes.length < 2" class="min-w-0 truncate text-base lg:text-[1.25rem]">Comment payer ?</p>
                            <span x-show="modes.length > 1" x-cloak class="flex shrink-0 rounded-full bg-ink/[0.06] p-0.5 text-[0.7273rem]" x-bind:class="{ 'w-full justify-between': modes.length > 1 }">
                                <template x-for="m in modes" :key="'mode' + m">
                                    <button type="button" x-on:click="choisirMode(m)" class="flex flex-1 items-center justify-center gap-1 whitespace-nowrap rounded-full px-3 py-1.5 transition-colors" x-bind:class="{ 'bg-ink text-brand-50': mode === m, 'text-ink/60': mode !== m }">
                                        <span x-text="({ momo: modes.length > 2 ? 'Mobile' : 'Mobile Money', crypto: 'Crypto', tchin: 'Tchin' })[m]"></span>
                                        <span x-show="promo && promo.moyen === m" class="rounded-full bg-green-500 text-[0.5455rem] leading-none text-white" style="padding: .1818rem .3030rem" x-text="promoTexte()"></span>
                                    </button>
                                </template>
                            </span>
                        </div>

                        @if (! $embed || $feuille)
                            {{-- Letou sur téléphone (18 oct. 2026) : une ligne DANS la carte, rien ne flotte par-dessus la page. --}}
                            <button type="button" x-show="!tcEcran()" x-on:click="agir()" class="mt-3 flex w-full items-center gap-2.5 rounded-3xl bg-brand-50 py-1.5 pl-1.5 pr-3 text-left lg:hidden">
                                <img x-bind:src="image" alt="Letou" class="h-8 w-8 shrink-0 rounded-full bg-white object-cover">
                                <span class="min-w-0 flex-1 text-[0.7273rem] leading-snug text-ink/75"><span x-text="ligne()"></span><span x-show="ecrit.length < bulle.length" class="animate-pulse">|</span></span>
                                <span x-show="etape() !== 'payer'" class="shrink-0 rounded-full bg-ink px-2.5 py-1 text-[0.6061rem] text-brand-50">Suivant</span>
                            </button>
                        @endif

                        @if ($link->kind === 'abonnement' && $link->subscription_id && ($aboSub = \App\Models\Subscription::find($link->subscription_id)))
                            {{-- Abonnement (19 oct. 2026) : l'accord du client, en clair, avant de payer. --}}
                            <div x-show="!tcEcran()" class="mt-3 flex items-start gap-2.5 rounded-3xl bg-brand-50 px-3.5 py-2.5">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="mt-0.5 h-4 w-4 shrink-0 text-brand-500"><path d="M4 12a8 8 0 0 1 14-5.3M20 12a8 8 0 0 1-14 5.3M18 3v4h-4M6 21v-4h4" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                <p class="min-w-0 text-[0.6667rem] leading-relaxed text-ink/70">Abonnement <b class="font-normal text-ink">{{ number_format((int) $aboSub->amount, 0, ',', ' ') }} F · {{ mb_strtolower($aboSub->intervalLabel()) }}</b>. @if ((int) $aboSub->charges_count >= 1) Échéance du {{ optional($aboSub->next_charge_at)->fuseau()?->locale('fr')->translatedFormat('j F') }}, avec le moyen choisi la première fois.@else Chaque échéance, 3 jours avant, une demande de paiement vous arrive (sur votre compte Tchin, sinon par e-mail) ; en Mobile Money, le jour J, la demande arrive aussi sur votre téléphone : validez avec votre code secret. Résiliable à tout moment.@endif</p>
                            </div>
                        @endif
                        @if ($etatAttente === 'failed' && ! $errors->any())
                            <p class="mt-3 rounded-2xl bg-red-50 px-4 py-2.5 text-[0.7879rem] text-red-600">Le paiement n’a pas abouti : rien n’a été prélevé, vous pouvez réessayer.</p>
                        @endif
                        @if ($errors->any())
                            <p class="mt-3 rounded-2xl bg-red-50 px-4 py-2.5 text-[0.7879rem] text-red-600">{{ $errors->first() }}</p>
                        @endif

                        @if ($champEmail)
                            {{-- L'e-mail en premier (19 oct. 2026) : le reçu, et une relance si le client ne paie pas.
                                 Le navigateur propose l'adresse du client (autocomplete), un toucher suffit. --}}
                            <input x-show="!cx && !tcEcran() && mode !== 'tchin'" x-on:focus="$dispatch('letou', 'email')" id="pay-email" type="email" name="email" autocomplete="email" inputmode="email" maxlength="120" value="{{ old('email') }}" placeholder="Votre e-mail (pour le reçu)"
                                   x-on:change="garderContact($event.target.value)" x-on:blur="garderContact($event.target.value)"
                                   class="mt-4 w-full rounded-full bg-white px-4 py-2.5 text-sm outline-none ring-1 ring-ink/15 focus:ring-ink/40">
                        @endif

                        {{-- ================= CRYPTO =================
                             1. la crypto dans une liste déroulante faite main ; 2. comme le dépôt du tableau de bord :
                             montant et adresse à toucher pour copier, QR code, portefeuilles qui s'ouvrent sur téléphone. --}}
                        <div x-show="mode === 'crypto'" x-cloak>
                            <div x-show="!cx" class="mt-4">
                                <div x-on:click.outside="cxOuvert = false">
                                    <button type="button" x-bind:style="{ boxShadow: etape() === 'crypto' && !cxOuvert ? '0 0 0 0.16rem rgba(240, 138, 36, .55)' : '' }" x-on:click="cxOuvert = !cxOuvert" class="flex w-full items-center gap-3 rounded-full bg-white py-1.5 pl-1.5 pr-4 text-left ring-1 ring-ink/15 transition hover:ring-ink/30">
                                        <img x-show="cxSel()" x-bind:src="cxSel() ? cxSel().logo : ''" alt="" class="h-8 w-8 shrink-0 rounded-full">
                                        <span class="min-w-0 flex-1 leading-tight">
                                            <span class="block truncate text-sm" x-text="cxSel() ? cxNom(cxSel()) : 'Choisissez la crypto'"></span>
                                            <span x-show="cxSel()" class="block truncate text-[0.6667rem] text-ink/50" x-text="cxSel() ? 'Réseau ' + cxSel().network : ''"></span>
                                        </span>
                                        <span x-show="cxSel()" class="shrink-0 text-sm tabular-nums" x-text="cxSel() ? nb(cryptoMontant(cxSel())) + ' ' + cxSel().code : ''"></span>
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4 shrink-0 text-ink/50 transition" x-bind:style="{ transform: cxOuvert ? 'rotate(180deg)' : 'none' }"><path d="M6 9l6 6 6-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                    </button>
                                    <div x-show="cxOuvert" x-cloak class="mt-1.5 rounded-3xl bg-ink p-1.5 text-brand-50">
                                        <template x-for="c in cryptos" :key="'pc' + c.code">
                                            <button type="button" x-on:click="if (cryptoMontant(c) >= c.minimum) { cxCode = c.code; cxOuvert = false; noterDernier('crypto:' + c.code) }" class="flex w-full items-center gap-3 rounded-2xl px-3 py-2 text-left transition hover:bg-brand-50/10"
                                                    x-bind:class="{ 'bg-brand-50/15': cxCode === c.code, 'cursor-not-allowed opacity-40': cryptoMontant(c) < c.minimum }">
                                                <img x-bind:src="c.logo" alt="" class="h-7 w-7 shrink-0 rounded-full">
                                                <span class="min-w-0 flex-1 leading-tight">
                                                    <span class="block truncate text-sm" x-text="cxNom(c)"></span>
                                                    <span class="block truncate text-[0.6667rem] text-brand-50/50" x-text="c.network"></span>
                                                </span>
                                                <span x-show="c.code === cxPrefere && cryptoMontant(c) >= c.minimum" class="shrink-0 rounded-full bg-brand-500 px-2 py-0.5 text-[0.6061rem] text-ink">Utilisé dernièrement</span>
                                                <span class="shrink-0 text-[0.7273rem] tabular-nums text-brand-50/70" x-text="cryptoMontant(c) < c.minimum ? 'trop petit' : nb(cryptoMontant(c)) + ' ' + c.code"></span>
                                            </button>
                                        </template>
                                    </div>
                                </div>
                                <p x-show="cxErreur" x-cloak class="mt-3 rounded-2xl bg-red-50 px-4 py-2.5 text-[0.7879rem] text-red-600" x-text="cxErreur"></p>
                                <button type="button" x-show="!cxOuvert" x-on:click="cxSel() && cxChoisir(cxSel())" x-bind:disabled="!cxSel() || cxEnvoi || !amountOk()"
                                        x-bind:class="{ 'bg-ink text-brand-50 hover:bg-coal': cxSel() && !cxEnvoi && amountOk(), 'cursor-not-allowed bg-ink/20 text-ink/40': !cxSel() || cxEnvoi || !amountOk() }"
                                        class="mt-4 w-full rounded-full py-3 text-sm transition-colors" x-text="cxEnvoi ? 'Préparation…' : (cxSel() ? 'Payer en ' + cxNom(cxSel()) : 'Payer')">Payer</button>
                            </div>

                            <template x-if="cx && cx.address">
                                <div class="mt-3">
                                    <div class="flex items-center gap-3">
                                        <img x-bind:src="cxCrypto() ? cxCrypto().logo : ''" alt="" class="h-[2.4242rem] w-[2.4242rem] shrink-0 rounded-full">
                                        <div class="min-w-0 flex-1">
                                            <p class="text-lg leading-tight" x-text="'Envoyez vos ' + (cxCrypto() ? cxNom(cxCrypto()) : cx.currency)"></p>
                                            <p class="mt-0.5 flex items-center gap-1.5 text-[0.6667rem] text-ink/50">
                                                <span class="h-2 w-2 shrink-0 animate-pulse rounded-full" x-bind:class="{ 'bg-green-500': wc.etat === 'envoye', 'bg-brand-500': wc.etat !== 'envoye' }"></span>
                                                <span class="truncate" x-text="cx.status === 'expired' ? 'Délai dépassé : un virement déjà parti sera reconnu' : (wc.etat === 'envoye' ? 'Virement envoyé : confirmation en cours' : 'En attente de votre paiement')"></span>
                                                <span class="shrink-0 tabular-nums" x-text="cxReste"></span>
                                            </p>
                                        </div>
                                        <button type="button" x-on:click="cxQrVu = !cxQrVu; cxDessinerQr()" x-bind:aria-label="cxQrVu ? 'Masquer le QR code' : 'Afficher le QR code'"
                                                class="grid h-[2.4242rem] w-[2.4242rem] shrink-0 place-items-center rounded-full ring-1 transition-colors"
                                                x-bind:class="{ 'bg-ink text-brand-50 ring-ink': cxQrVu, 'bg-white text-ink ring-ink/15 hover:ring-ink/30': !cxQrVu }">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" class="h-[1.0909rem] w-[1.0909rem]"><rect x="3.5" y="3.5" width="6" height="6" rx="1"/><rect x="14.5" y="3.5" width="6" height="6" rx="1"/><rect x="3.5" y="14.5" width="6" height="6" rx="1"/><path d="M14.5 14.5h2.5v2.5M20.5 14.5v.01M14.5 20.5h.01M17.5 20.5h3v-3"/></svg>
                                        </button>
                                    </div>

                                    {{-- Le montant à gauche, l'adresse à droite (on touche pour copier) ; le QR code à la demande --}}
                                    <div class="mt-3 rounded-3xl bg-brand-50 px-4 py-3">
                                        <div class="flex items-end justify-between gap-3">
                                            <button type="button" x-on:click="cxCopier(cx.amount, 'montant')" class="shrink-0 text-left">
                                                <span class="block text-[0.6667rem] text-ink/50" x-text="cxCopie === 'montant' ? 'Montant copié' : 'À envoyer'"></span>
                                                <span class="mt-0.5 flex items-center gap-1">
                                                    <span class="text-[1.4545rem] leading-none tracking-tight tabular-nums" x-text="nb(cx.amount)"></span>
                                                    <span class="text-[0.7879rem] text-brand-500" x-text="cx.currency"></span>
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 shrink-0 text-ink/35"><rect x="8.5" y="8.5" width="11" height="11" rx="2"/><path d="M15.5 8.5V6A1.5 1.5 0 0 0 14 4.5H6A1.5 1.5 0 0 0 4.5 6v8A1.5 1.5 0 0 0 6 15.5h2.5"/></svg>
                                                </span>
                                            </button>
                                            <button type="button" x-on:click="cxCopier(cx.address, 'adresse')" class="min-w-0 text-right">
                                                <span class="block text-[0.6667rem] text-ink/50" x-text="cxCopie === 'adresse' ? 'Adresse copiée' : 'Adresse'"></span>
                                                <span class="mt-0.5 flex items-center justify-end gap-1">
                                                    <span class="truncate font-mono text-[0.7273rem]" x-text="cxCourt(cx.address)"></span>
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 shrink-0 text-ink/35"><rect x="8.5" y="8.5" width="11" height="11" rx="2"/><path d="M15.5 8.5V6A1.5 1.5 0 0 0 14 4.5H6A1.5 1.5 0 0 0 4.5 6v8A1.5 1.5 0 0 0 6 15.5h2.5"/></svg>
                                                </span>
                                            </button>
                                        </div>
                                        {{-- Le QR code soigné : cadre blanc arrondi, le logo de la crypto au centre. --}}
                                        <div x-show="cxQrVu" x-cloak class="relative mx-auto mt-3 bg-white shadow-warm ring-1 ring-ink/5" style="width: 56%; padding: 4%; border-radius: 1.4rem">
                                            <div x-ref="cxQr" class="cx-qr" role="img" aria-label="QR code du paiement"></div>
                                            <span class="absolute left-1/2 top-1/2 grid -translate-x-1/2 -translate-y-1/2 place-items-center rounded-full bg-white" style="width: 22%; height: 22%; padding: 3%">
                                                <img x-bind:src="cxCrypto() ? cxCrypto().logo : ''" alt="" class="h-full w-full rounded-full">
                                            </span>
                                        </div>
                                        <p x-show="cxQrVu" x-cloak class="mt-2 text-center text-[0.6667rem] text-ink/50">Scannez avec l’appli de votre portefeuille</p>
                                    </div>

                                    {{-- GRAM : le commentaire, sans lequel le paiement ne peut pas être reconnu. --}}
                                    <button type="button" x-show="cx.memo" x-cloak x-on:click="cxCopier(cx.memo, 'memo')"
                                            class="mt-2 flex w-full items-center gap-3 rounded-3xl bg-brand-500/10 px-4 py-2.5 text-left ring-1 ring-brand-500/40">
                                        <span class="min-w-0 flex-1">
                                            <span class="block text-[0.6667rem] text-ink/55" x-text="cxCopie === 'memo' ? 'Commentaire copié' : 'Commentaire obligatoire'"></span>
                                            <span class="mt-0.5 block truncate font-mono text-sm" x-text="cx.memo"></span>
                                        </span>
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 shrink-0 text-ink/45"><rect x="8.5" y="8.5" width="11" height="11" rx="2"/><path d="M15.5 8.5V6A1.5 1.5 0 0 0 14 4.5H6A1.5 1.5 0 0 0 4.5 6v8A1.5 1.5 0 0 0 6 15.5h2.5"/></svg>
                                    </button>

                                    {{-- Le portefeuille est déjà dans la page (extension, ou navigateur du portefeuille) : on paie ici. --}}
                                    <button type="button" x-show="cxFournisseur()" x-cloak x-on:click="cxPayerIci()" x-bind:disabled="['connexion', 'signature'].includes(wc.etat)"
                                            class="mt-3 flex w-full items-center justify-center gap-2 rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-coal">
                                        <img x-bind:src="cxCrypto() ? cxCrypto().logo : ''" alt="" class="h-5 w-5 rounded-full">
                                        <span x-text="wc.etat === 'connexion' ? 'Connexion au portefeuille…' : (wc.etat === 'signature' ? 'Validez dans votre portefeuille…' : 'Payer avec mon portefeuille')"></span>
                                    </button>

                                    {{-- Sur téléphone : les applis s'ouvrent. TON : un seul bouton (lien ton:// rempli). --}}
                                    <template x-if="mobile && !cxFournisseur()">
                                        <div>
                                            <button type="button" x-show="cx.currency === 'GRAM'" x-on:click="aller(cx.uri)"
                                                    class="mt-3 flex w-full items-center justify-center gap-2 rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-brand-500">
                                                <img x-bind:src="cxCrypto() ? cxCrypto().logo : ''" alt="" class="h-5 w-5 rounded-full"> Ouvrir mon portefeuille
                                            </button>
                                            <div x-show="cx.currency !== 'GRAM'" class="mt-3 grid grid-cols-4 gap-2">
                                                <template x-for="p in cxPortefeuilles(cxAutres)" :key="cx.currency + p.cle">
                                                    <button type="button" x-on:click="cxPortefeuille(p)" class="group flex min-w-0 flex-col items-center gap-1">
                                                        <span class="block h-[2.7273rem] w-[2.7273rem] overflow-hidden rounded-[0.8485rem] bg-white ring-1 ring-ink/10 transition group-active:scale-95">
                                                            <img x-bind:src="p.logo" alt="" class="h-full w-full object-cover">
                                                        </span>
                                                        <span class="w-full truncate text-center text-[0.6061rem] text-ink/70" x-text="p.nom"></span>
                                                    </button>
                                                </template>
                                                <button type="button" x-on:click="cxAutres ? cxPortefeuille(null) : (cxAutres = true)" class="group flex min-w-0 flex-col items-center gap-1">
                                                    <span class="grid h-[2.7273rem] w-[2.7273rem] place-items-center rounded-[0.8485rem] bg-ink text-brand-50 transition group-active:scale-95">
                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" class="h-[1.2121rem] w-[1.2121rem]"><path d="M4 7.5A2.5 2.5 0 0 1 6.5 5H18v3"/><path d="M4 7.5v10A2.5 2.5 0 0 0 6.5 20h13a.5.5 0 0 0 .5-.5V9a1 1 0 0 0-1-1H6.5A2.5 2.5 0 0 1 4 5.5"/><path d="M16 14h.01"/></svg>
                                                    </span>
                                                    <span class="w-full truncate text-center text-[0.6061rem] text-ink/70" x-text="cxAutres ? 'Autre appli' : 'Autre'"></span>
                                                </button>
                                            </div>
                                        </div>
                                    </template>
                                    <p x-show="wc.erreur" x-cloak class="mt-2 rounded-2xl bg-red-50 px-4 py-2 text-[0.7273rem] text-red-600" x-text="wc.erreur"></p>

                                    <p class="mt-2.5 text-center text-[0.6667rem] text-ink/45" x-text="cxConsigne()"></p>
                                    <button type="button" x-show="sandbox" x-on:click="cxSimuler()" x-bind:disabled="cxEnvoi"
                                            class="mt-3 w-full rounded-full bg-amber-500 px-4 py-2.5 text-sm text-white transition-opacity hover:opacity-90 disabled:opacity-50">Simuler le paiement (mode test)</button>
                                    <button type="button" x-on:click="cxRetour()" class="mt-2 w-full rounded-full bg-white px-4 py-2.5 text-sm ring-1 ring-ink/15 transition hover:ring-ink/30">Changer de crypto</button>
                                </div>
                            </template>
                        </div>

                        {{-- ================= COMPTE TCHIN (19 oct. 2026) =================
                             Le Tchin ID, puis le Tchin PIN ou la biométrie : payé sur le solde Tchin. --}}
                        <div x-show="mode === 'tchin'" x-cloak x-bind:class="{ 'mt-4': !tcEcran() }">
                            {{-- 1. Le solde Tchin qui paie : Mobile Money (un pays) ou une crypto. Le marchand est crédité sur le même solde. --}}
                            <div x-show="tc.etape === 'source'">
                                <p class="text-[0.7879rem] text-ink/60">Payer avec quel solde Tchin ?</p>
                                <div x-show="(cryptos || []).length" class="mt-2 grid grid-cols-2 gap-1 rounded-full bg-ink/5 p-1">
                                    <button type="button" x-on:click="tcType('momo')" class="whitespace-nowrap rounded-full py-1.5 text-[0.7273rem] transition-colors" x-bind:class="{ 'bg-ink text-brand-50': tc.srcType === 'momo', 'text-ink/60': tc.srcType !== 'momo' }">Mobile Money</button>
                                    <button type="button" x-on:click="tcType('crypto')" class="whitespace-nowrap rounded-full py-1.5 text-[0.7273rem] transition-colors" x-bind:class="{ 'bg-ink text-brand-50': tc.srcType === 'crypto', 'text-ink/60': tc.srcType !== 'crypto' }">Crypto</button>
                                </div>
                                {{-- Le pays ou la crypto : liste déroulante faite main (19 oct. 2026, demandé), comme le choix du pays en Mobile Money. --}}
                                <div class="mt-2" x-on:click.outside="tc.ouvert = false">
                                    <button type="button" x-on:click="tc.ouvert = !tc.ouvert" class="flex w-full items-center gap-3 rounded-full bg-white py-1.5 pl-1.5 pr-4 text-left ring-1 ring-ink/15 transition hover:ring-ink/30">
                                        <img x-show="tcChoisi()" x-bind:src="(tcChoisi() || {}).image" alt="" class="h-8 w-8 shrink-0 rounded-full object-cover">
                                        <span class="min-w-0 flex-1 truncate text-sm" x-bind:class="{ 'pl-3 text-ink/45': !tcChoisi() }" x-text="tcChoisi() ? tcChoisi().nom : (tc.srcType === 'momo' ? 'Choisissez le pays' : 'Choisissez la crypto')"></span>
                                        <span class="shrink-0 text-[0.7273rem] tabular-nums text-ink/60" x-text="(tcChoisi() || {}).prix || ''"></span>
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4 shrink-0 text-ink/50 transition" x-bind:style="{ transform: tc.ouvert ? 'rotate(180deg)' : 'none' }"><path d="M6 9l6 6 6-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                    </button>
                                    <div x-show="tc.ouvert" x-cloak class="mt-1.5 grid gap-0.5 rounded-3xl bg-ink p-1.5 text-brand-50" x-bind:class="{ 'grid-cols-2': tc.srcType === 'crypto' }">
                                        <template x-for="o in tcOptions()" :key="'src' + o.source">
                                            <button type="button" x-on:click="tc.src = o.source; tc.ouvert = false" class="flex min-w-0 items-center gap-2 rounded-2xl px-2.5 py-1.5 text-left transition hover:bg-brand-50/10" x-bind:class="{ 'bg-brand-50/15': tc.src === o.source }">
                                                <img x-bind:src="o.image" alt="" class="h-6 w-6 shrink-0 rounded-full object-cover">
                                                <span class="min-w-0 flex-1 leading-tight">
                                                    <span class="block truncate text-[0.7879rem]" x-text="o.court"></span>
                                                    <span x-show="tc.srcType === 'crypto'" class="block truncate text-[0.6061rem] tabular-nums text-brand-50/55" x-text="o.prix"></span>
                                                </span>
                                                <span x-show="tc.srcType !== 'crypto'" class="shrink-0 text-[0.7273rem] tabular-nums text-brand-50/60" x-text="o.prix"></span>
                                            </button>
                                        </template>
                                    </div>
                                </div>
                                <p class="mt-2 px-2 text-[0.6667rem] text-ink/50" x-show="!tc.ouvert" x-text="tc.srcType === 'momo' ? 'Sans frais, sur votre solde de ce pays.' : 'Sans frais, au cours du jour.'"></p>
                                <button type="button" x-on:click="tcContinuerSource()" x-bind:disabled="!tc.src"
                                        x-bind:class="{ 'bg-ink text-brand-50 hover:bg-coal': tc.src, 'bg-ink/20 text-ink/40': !tc.src }"
                                        class="mt-3 w-full whitespace-nowrap rounded-full py-3 text-sm transition-colors">Continuer</button>
                            </div>
                            <template x-if="!tc.compte && tc.etape === 'id'">
                                <div>
                                    <div class="mb-3 flex items-center justify-between gap-3">
                                        <p class="min-w-0 truncate text-base lg:text-[1.25rem]">Votre Tchin ID</p>
                                        <button type="button" x-on:click="tc.etape = 'source'; tc.message = ''" class="flex shrink-0 items-center gap-1 whitespace-nowrap rounded-full bg-ink/5 px-3 py-1.5 text-[0.6667rem] transition-colors hover:bg-ink/10">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5"><path d="M15 6l-6 6 6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>Retour
                                        </button>
                                    </div>
                                    <form x-on:submit.prevent="tcChercher()" class="flex items-center gap-2 rounded-full bg-white py-1.5 pl-4 pr-1.5 ring-1 ring-ink/15">
                                        <img src="{{ asset('images/marque/tchin_symbole_orange.svg') }}" alt="" class="h-5 w-5 shrink-0">
                                        <input x-model="tc.saisie" id="pay-tchin" autocomplete="username" autocapitalize="off" spellcheck="false" placeholder="Votre Tchin ID (pseudo@tchin)" class="min-w-0 flex-1 bg-transparent py-1 text-sm outline-none">
                                        <button type="submit" x-bind:disabled="tc.attente || tc.saisie.trim().length < 3" class="shrink-0 whitespace-nowrap rounded-full bg-ink px-4 py-1.5 text-[0.7879rem] text-brand-50 disabled:opacity-40" x-text="tc.attente ? '…' : 'Continuer'">Continuer</button>
                                    </form>
                                    <p x-show="tc.message" x-cloak class="mt-2 px-2 text-[0.7273rem] text-red-600" x-text="tc.message"></p>
                                    <p x-show="!tc.message" class="mt-2 px-2 text-[0.6667rem] text-ink/50">Votre Tchin ID est sur votre profil, dans l’application Tchin.</p>
                                </div>
                            </template>
                            <template x-if="tc.compte && tc.etape !== 'source'">
                                <div>
                                    <div class="mb-3 flex items-center justify-between gap-3">
                                        <p class="min-w-0 truncate text-base lg:text-[1.25rem]">Payer avec Tchin</p>
                                        <button type="button" x-on:click="tcChanger()" class="flex shrink-0 items-center gap-1 whitespace-nowrap rounded-full bg-ink/5 px-3 py-1.5 text-[0.6667rem] transition-colors hover:bg-ink/10">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5"><path d="M15 6l-6 6 6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>Retour
                                        </button>
                                    </div>
                                    <div class="flex items-center gap-3 rounded-full bg-brand-50 py-1.5 pl-1.5 pr-3">
                                        <template x-if="tc.compte.avatar"><img x-bind:src="tc.compte.avatar" alt="" class="h-9 w-9 shrink-0 rounded-full object-cover"></template>
                                        <template x-if="!tc.compte.avatar"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-ink text-brand-50" x-text="(tc.compte.nom || '?').charAt(0).toUpperCase()"></span></template>
                                        <span class="min-w-0 flex-1 leading-tight">
                                            <span class="block truncate text-sm" x-text="tc.compte.nom"></span>
                                            <span class="block truncate text-[0.6667rem] text-ink/50" x-text="tc.compte.tchin_id || 'Compte Tchin'"></span>
                                        </span>
                                    </div>
                                    <template x-if="!tc.compte.pin">
                                        <p class="mt-3 rounded-3xl bg-white px-4 py-3 text-[0.7879rem] text-ink/65 ring-1 ring-ink/10">Ce compte n’a pas encore de Tchin PIN : créez-le dans l’application Tchin, puis revenez payer.</p>
                                    </template>
                                    {{-- 3. Après le PIN : avec quel solde ? Chacun dit ce qu'il paierait ; l'argent va au même solde du marchand. --}}
                                    <div x-show="tc.soldes" x-cloak class="mt-3">
                                        <p class="text-[0.7879rem] text-ink/60">Avec quel solde ?</p>
                                        <div class="mt-2 overflow-hidden rounded-3xl bg-white ring-1 ring-ink/10">
                                            <template x-for="s in tcSoldesUtiles()" :key="'so' + s.source">
                                                <button type="button" x-on:click="if (s.suffisant) { tc.choix = s; tc.message = ''; tc.erreur = false }" class="flex w-full items-center gap-3 border-b border-ink/5 text-left transition last:border-b-0"
                                                        style="padding: .5455rem .7273rem" x-bind:class="{ 'bg-brand-50': tc.choix && tc.choix.source === s.source, 'opacity-40 cursor-not-allowed': !s.suffisant }">
                                                    <img x-bind:src="s.image" alt="" class="h-7 w-7 shrink-0 rounded-full object-cover">
                                                    <span class="min-w-0 flex-1 truncate text-sm" x-text="s.nom"></span>
                                                    <span class="shrink-0 text-[0.6667rem] tabular-nums text-ink/50" x-text="s.suffisant ? nc(s.solde) + ' ' + s.unite : 'insuffisant'"></span>
                                                </button>
                                            </template>
                                        </div>
                                        <p x-show="tc.message" class="mt-2 px-2 text-[0.7273rem]" x-bind:class="{ 'text-red-600': tc.erreur, 'text-ink/60': !tc.erreur }" x-text="tc.message"></p>
                                        @if ($link->kind === 'abonnement')
                                            <p class="mt-2 px-2 text-[0.6061rem] text-ink/45">Ce solde sera prélevé à chaque échéance. Pas assez dessus : l’échéance est refusée.</p>
                                        @endif
                                        <button type="button" x-on:click="tcPayer()" x-bind:disabled="!tc.choix || tc.attente"
                                                x-bind:class="{ 'bg-ink text-brand-50 hover:bg-coal': tc.choix && !tc.attente, 'bg-ink/20 text-ink/40': !tc.choix || tc.attente }"
                                                class="mt-3 w-full whitespace-nowrap rounded-full py-3 text-sm transition-colors"
                                                x-text="tc.attente ? 'Paiement…' : (tc.choix ? 'Payer ' + nc(tc.choix.a_payer) + ' ' + (tc.choix.unite === 'F' ? 'FCFA' : tc.choix.unite) : 'Choisissez un solde')"></button>
                                    </div>
                                    <div x-show="tc.compte.pin && !tc.soldes" class="mt-3">
                                        <p class="text-center text-[0.7879rem]" x-bind:class="{ 'text-red-600': tc.erreur, 'text-ink/60': !tc.erreur }" x-text="tc.message || ((tc.bioIci ? 'Tchin PIN ou biométrie pour payer ' : 'Tapez votre Tchin PIN pour payer ') + tcPrixChoisi())"></p>
                                        <div x-show="tc.erreur && tc.cle" class="mt-2 flex justify-center">
                                            <button type="button" x-on:click="tc.etape = 'source'; tc.erreur = false; tc.message = ''" class="whitespace-nowrap rounded-full bg-ink/5 px-3 py-1.5 text-[0.7273rem] transition-colors hover:bg-ink/10">Changer de solde</button>
                                        </div>
                                        <div class="mt-2 flex justify-center gap-[0.7273rem]">
                                            <template x-for="i in [1, 2, 3, 4, 5, 6]" :key="'tp' + i">
                                                <span class="h-[0.8485rem] w-[0.8485rem] rounded-full transition-colors" x-bind:class="{ 'bg-red-500': tc.erreur, 'bg-brand-500': !tc.erreur && tc.code.length >= i, 'ring-[0.1212rem] ring-inset ring-ink/25': !tc.erreur && tc.code.length < i }"></span>
                                            </template>
                                        </div>
                                        <div class="mt-3 grid grid-cols-3 gap-2 transition-opacity" x-bind:class="{ 'pointer-events-none opacity-30': tc.attente }">
                                            <template x-for="k in ['1', '2', '3', '4', '5', '6', '7', '8', '9']" :key="'tk' + k">
                                                <button type="button" x-on:click="tcTouche(k)" class="h-10 rounded-full bg-white text-lg ring-1 ring-ink/10 transition hover:ring-ink/30 active:scale-95" x-text="k"></button>
                                            </template>
                                            <button type="button" x-show="tc.bioIci" x-on:click="tcBio()" aria-label="Biométrie" class="grid h-10 place-items-center rounded-full bg-ink text-brand-50 transition hover:bg-coal active:scale-95">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5"><path d="M12 11v3m-4.5-5.5a5.5 5.5 0 0 1 9 0M5 12c0-3.9 3.1-7 7-7s7 3.1 7 7m-11 3.5c.3 1.3.8 2.5 1.5 3.5m5.5-6.5c0 2.6-.6 4.8-1.6 6.5M9 12a3 3 0 0 1 6 0" stroke-linecap="round"/></svg>
                                            </button>
                                            <span x-show="!tc.bioIci"></span>
                                            <button type="button" x-on:click="tcTouche('0')" class="h-10 rounded-full bg-white text-lg ring-1 ring-ink/10 transition hover:ring-ink/30 active:scale-95">0</button>
                                            <button type="button" x-on:click="tcTouche('eff')" aria-label="Effacer" class="grid h-10 place-items-center rounded-full text-ink/60 transition hover:bg-white active:scale-95">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5"><path d="M9 6h11v12H9l-6-6 6-6zm3 3l5 6m0-6l-5 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>

                        {{-- ================= MOBILE MONEY =================
                             Le pays en liste déroulante (les 3 pays de Tchin), puis le réseau et le numéro sur UNE ligne. --}}
                        <div x-show="mode === 'momo'">
                            <div class="mt-4" x-on:click.outside="paysOuvert = false">
                                <button type="button" x-bind:style="{ boxShadow: etape() === 'pays' && !paysOuvert ? '0 0 0 0.16rem rgba(240, 138, 36, .55)' : '' }" x-on:click="if (amountOk()) { paysOuvert = !paysOuvert; reseauxOuverts = false }" x-bind:class="{ 'opacity-50 cursor-not-allowed': !amountOk() }"
                                        class="flex w-full items-center gap-3 rounded-full bg-white py-2 pl-4 pr-4 text-left ring-1 ring-ink/15 transition hover:ring-ink/30">
                                    <img x-show="countryObj()" x-bind:src="countryObj() ? countryObj().flag : ''" alt="" class="h-6 w-6 shrink-0 object-contain">
                                    <span class="min-w-0 flex-1 truncate text-sm" x-bind:class="{ 'text-ink/45': !country }" x-text="country ? countryName() : 'Choisissez votre pays'"></span>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4 shrink-0 text-ink/50 transition" x-bind:style="{ transform: paysOuvert ? 'rotate(180deg)' : 'none' }"><path d="M6 9l6 6 6-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                </button>
                                <div x-show="paysOuvert" x-cloak class="mt-1.5 rounded-3xl bg-ink p-1.5 text-brand-50">
                                    <template x-for="c in countries" :key="c.code">
                                        <button type="button" x-on:click="pickCountry(c)" class="flex w-full items-center gap-3 rounded-2xl px-3 py-2.5 text-left transition hover:bg-brand-50/10" x-bind:class="{ 'bg-brand-50/15': country === c.code }">
                                            <img x-bind:src="c.flag" alt="" class="h-6 w-6 shrink-0 object-contain">
                                            <span class="min-w-0 flex-1 truncate text-sm" x-text="c.name"></span>
                                            <span class="shrink-0 text-[0.7273rem] text-brand-50/50" x-text="c.dial"></span>
                                        </button>
                                    </template>
                                </div>
                            </div>

                            {{-- Le réseau (logo, le toucher ouvre la liste) puis l'indicatif et le numéro --}}
                            <div x-show="country && !paysOuvert" x-cloak x-bind:style="{ boxShadow: ['reseau', 'numero'].includes(etape()) && !reseauxOuverts ? '0 0 0 0.16rem rgba(240, 138, 36, .55)' : '' }" class="mt-2 flex items-center gap-2 rounded-full bg-white py-1.5 pl-1.5 pr-4 ring-1 ring-ink/15">
                                <button type="button" x-on:click="reseauxOuverts = !reseauxOuverts" class="flex shrink-0 items-center gap-1 rounded-full bg-brand-50 py-1 pl-1 pr-2 transition hover:bg-ink/5" x-bind:aria-label="selected() ? selected().name : 'Choisir le réseau'">
                                    <img x-show="selected()" x-bind:src="selected() ? selected().img : ''" alt="" class="h-7 w-7 rounded-full bg-white object-contain">
                                    <span x-show="!selected()" class="px-1.5 text-[0.7273rem] text-ink/60">Réseau</span>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5 text-ink/50 transition" x-bind:style="{ transform: reseauxOuverts ? 'rotate(180deg)' : 'none' }"><path d="M6 9l6 6 6-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                </button>
                                <span class="shrink-0 text-sm text-ink/50" x-text="dial"></span>
                                <input x-on:focus="$dispatch('letou', 'numero')" id="pay-phone" type="tel" name="phone" x-model="phone" maxlength="20" inputmode="numeric" autocomplete="tel-national" placeholder="Votre numéro" class="min-w-0 flex-1 bg-transparent py-1.5 text-sm outline-none">
                            </div>
                            <div x-show="reseauxOuverts && country && !paysOuvert" x-cloak class="mt-1.5 rounded-3xl bg-ink p-1.5 text-brand-50">
                                <template x-for="m in methodsForCountry" :key="m.code">
                                    <button type="button" x-on:click="selectMethod(m)" x-bind:disabled="!m.active" class="flex w-full items-center gap-3 rounded-2xl px-3 py-2 text-left transition hover:bg-brand-50/10"
                                            x-bind:class="{ 'bg-brand-50/15': method === m.code, 'cursor-not-allowed opacity-40': !m.active }">
                                        <img x-bind:src="m.img" alt="" class="h-7 w-7 shrink-0 rounded-full bg-white object-contain">
                                        <span class="min-w-0 flex-1 truncate text-sm" x-text="m.name"></span>
                                        <span x-show="m.code === prefere && m.active" class="shrink-0 rounded-full bg-brand-500 px-2 py-0.5 text-[0.6061rem] text-ink">Utilisé dernièrement</span>
                                        <span x-show="!m.active" class="shrink-0 text-[0.6667rem] text-brand-50/50">Indisponible</span>
                                    </button>
                                </template>
                            </div>

                            <div x-show="country && !paysOuvert && !reseauxOuverts" x-cloak>

                                {{-- Code à composer : d'abord l'obtenir (le bouton ouvre le clavier), puis le saisir. --}}
                                <div x-show="needsOtp() && !otpDemande" x-cloak class="mt-2 flex items-center gap-2 rounded-full bg-brand-50 py-1.5 pl-4 pr-1.5">
                                    <span class="min-w-0 flex-1 truncate text-[0.7273rem] text-ink/70">Obtenez votre code :</span>
                                    <a x-bind:href="ussdLien()" x-on:click="otpDemande = true" class="shrink-0 rounded-full bg-ink px-3.5 py-1.5 text-[0.7879rem] tracking-wide text-brand-50" x-text="ussd()"></a>
                                    <button type="button" x-on:click="otpDemande = true" class="shrink-0 rounded-full px-2 py-1.5 text-[0.6667rem] text-ink/50 underline underline-offset-2">J’ai mon code</button>
                                </div>
                                <div x-show="needsOtp() && otpDemande" x-cloak class="mt-2 flex items-center gap-2 rounded-full bg-white py-1.5 pl-4 pr-1.5 ring-1 ring-ink/15">
                                    <input x-on:focus="$dispatch('letou', 'otp')" id="pay-otp" type="text" name="otp" inputmode="numeric" x-model="otp" maxlength="12" placeholder="Code reçu par SMS" class="min-w-0 flex-1 bg-transparent py-1 text-sm outline-none">
                                    <a x-bind:href="ussdLien()" class="shrink-0 rounded-full bg-brand-50 px-3 py-1.5 text-[0.6667rem] text-ink/60">Recomposer</a>
                                </div>

                                {{-- Compte de test (mode sandbox) --}}
                                <input x-show="method && sandbox" x-cloak x-bind:style="{ boxShadow: etape() === 'pass' ? '0 0 0 0.16rem rgba(240, 138, 36, .55)' : '' }" x-on:focus="$dispatch('letou', 'pass')" id="pay-pass" type="password" name="password" x-model="password" maxlength="60" placeholder="Mot de passe du compte test"
                                       class="mt-2 w-full rounded-full bg-white px-4 py-2.5 text-sm outline-none ring-1 ring-ink/15 focus:ring-ink/40">

                                <button type="submit" x-bind:disabled="!payValid() || envoi"
                                        x-bind:class="{ 'bg-ink text-brand-50 hover:bg-coal': payValid() && !envoi, 'cursor-not-allowed bg-ink/20 text-ink/40': !payValid() || envoi }"
                                        class="mt-4 w-full rounded-full py-3 text-sm transition-colors">
                                    <span x-text="envoi ? 'Connexion à votre opérateur…' : payLabel()">Payer</span>
                                </button>
                                <p x-show="method && !sandbox && !needsOtp()" x-cloak class="mt-2 px-1 text-center text-[0.6667rem] leading-relaxed text-ink/50" x-text="suiteHint()"></p>
                            </div>
                        </div>

                        {{-- « Paiement sécurisé par » et le logo sur une seule ligne. --}}
                        <p class="mt-5 px-2 text-center text-[0.6061rem] leading-relaxed text-ink/45 lg:mt-auto lg:pt-6">Un paiement validé est définitif : il ne peut être ni annulé ni remboursé. Vérifiez le montant et le destinataire avant de payer.</p>
                        <a href="{{ $tchinUrl }}" data-tchin-marque target="_blank" rel="noopener" class="mt-2 flex items-center justify-center gap-2 opacity-80 transition-opacity hover:opacity-100">
                            <span class="text-[0.6061rem] uppercase tracking-[0.16em] text-ink/45">Paiement sécurisé par</span>
                            @if ($tchinLogo)<img src="{{ $tchinLogo }}" alt="Tchin" class="h-4 w-auto object-contain">@else<b class="text-sm">Tchin</b>@endif
                        </a>
                    </div>

                </div>
            </div>

            <input type="hidden" name="reponse" x-bind:value="reponseJeton">
        </form>
        @if ($estFormulaire)
                    </div>
                </div>
            </div>
        @endif

        @endif
        @if (! $embed || $feuille)
            @include('pay._letou')
        @endif
    </div>
    </div>

    @if ($avecCrypto)
        <script src="{{ asset('js/qrcode.min.js') }}"></script>
        <style>.cx-qr img, .cx-qr canvas { width: 100% !important; height: auto !important; display: block; }</style>
    @endif
    <script>
        // Pas de défilement quand tout tient à l'écran (18 oct. 2026, comme la page de retrait).
        (function () {
            const bloquer = () => {
                const h = document.documentElement;
                h.style.overflow = ''; document.body.style.overflow = '';
                const tient = h.scrollHeight <= window.innerHeight + 1;
                h.style.overflow = tient ? 'hidden' : ''; document.body.style.overflow = tient ? 'hidden' : '';
                h.style.overscrollBehavior = 'none';
            };
            window.addEventListener('load', bloquer);
            window.addEventListener('resize', bloquer);
            document.addEventListener('alpine:initialized', () => {
                setTimeout(bloquer, 50);
                if (window.ResizeObserver) { new ResizeObserver(() => bloquer()).observe(document.body) }
            });
        })();
    </script>
    <script>
        function payPage(cfg) {
            return {
                // Formulaire de paiement (18 oct. 2026)
                questions: cfg.formulaire || [], rep: { ...(cfg.repPrefill || {}) }, erreursF: {}, envoiF: false, messageF: '',
                remise: cfg.remise, prefere: '',
                /* Le moyen le plus utilisé sur cet appareil (18 oct. 2026) : choisi d'avance, marqué « Le plus utilisé ». */
                init() {
                    if (cfg.urlTchinCompte) { this.tcType('momo') }
                    if (cfg.tchinId) { this.tc.saisie = cfg.tchinId }
                    if (cfg.aboPrefill) { this.country = cfg.aboPrefill.country; this.method = cfg.aboPrefill.method || ''; this.phone = cfg.aboPrefill.phone || '' }
                    // Formulaire (19 oct. 2026, demandé) : ce qu'il a rempli reste, même s'il actualise la page, jusqu'au paiement.
                    if (cfg.formulaire) {
                        const cle = 'tchin_form_' + String(cfg.urlPage).split('/').pop();
                        try {
                            const b = JSON.parse(localStorage.getItem(cle) || 'null');
                            if (b && b.rep && !Object.keys(cfg.repPrefill || {}).length) { this.rep = { ...b.rep }; if (b.jeton && !this.reponseJeton) { this.reponseJeton = b.jeton } }
                        } catch (_) {}
                        if (window.Alpine && window.Alpine.effect) {
                            window.Alpine.effect(() => { const v = JSON.stringify({ rep: this.rep, jeton: this.reponseJeton }); try { localStorage.setItem(cle, v) } catch (_) {} });
                        }
                    }
                    let st = {};
                    try { st = JSON.parse(localStorage.getItem('tchin_moyens') || '{}') || {} } catch (_) {}
                    const tri = Object.entries(st.n || {}).sort((a, b) => b[1] - a[1]).map(([k]) => k);
                    const dernier = typeof st.d === 'string' ? st.d : '';
                    // Le dernier moyen choisi d'abord (19 oct. 2026), sinon le plus utilisé.
                    const momoK = dernier.startsWith('momo:') ? dernier : (st.dm || tri.find((k) => k.startsWith('momo:')) || '');
                    if (momoK) {
                        const [, pays, code] = momoK.split(':');
                        this.prefere = code;
                        const m = (this.methods[pays] || []).find((x) => x.code === code && x.active);
                        if (m && this.countries.some((c) => c.code === pays) && !this.country) { this.country = pays; this.method = code; this._repris = m.name + ' (' + ((this.countries.find((c) => c.code === pays) || {}).name || '') + ')' }
                    }
                    if ((dernier || tri[0] || '').startsWith('crypto:') && this.modes.includes('crypto')) { this.mode = 'crypto' }
                    const cxK = dernier.startsWith('crypto:') ? dernier : (st.dc || tri.find((k) => k.startsWith('crypto:')) || '');
                    this.cxPrefere = cxK ? cxK.slice(7) : '';
                    this.cxCode = (this.cxPrefere && this.cryptos.some((c) => c.code === this.cxPrefere)) ? this.cxPrefere : ((this.cryptos[0] || {}).code || '');
                    // Retour du navigateur d'un portefeuille (?cx=) : le paiement crypto en cours reprend.
                    const q = new URLSearchParams(window.location.search).get('cx');
                    if (q && /^[0-9a-f-]{36}$/i.test(q) && this.modes.includes('crypto')) {
                        this.mode = 'crypto'; this.payer = true; this.cx = { payment_id: q };
                        this.cxVerifier().then(() => { if (this.cx && this.cx.address) { this.cxCode = this.cx.currency; this.cxSuivre(); this.cxDessinerQr() } else { this.cx = null } });
                    }
                    this.$watch('phone', () => this.reconnaitre());
                    // Le portefeuille injecte son objet un peu après le chargement : on regarde à nouveau.
                    [600, 1500, 3500].forEach((t) => setTimeout(() => { this.fTic++ }, t));
                },
                /* Le dernier moyen choisi, retenu dès le choix (sans attendre le paiement). */
                noterDernier(k) {
                    try {
                        const p = JSON.parse(localStorage.getItem('tchin_moyens') || '{}') || {};
                        p.d = k; if (k.startsWith('momo:')) { p.dm = k } else { p.dc = k }
                        localStorage.setItem('tchin_moyens', JSON.stringify(p));
                    } catch (_) {}
                },
                cxPrefere: '',
                noterPreference(devise) {
                    try {
                        const p = JSON.parse(localStorage.getItem('tchin_moyens') || '{}'); p.n = p.n || {};
                        const k = devise ? 'crypto:' + devise : 'momo:' + this.country + ':' + this.method;
                        if (!devise && !this.method) { return }
                        p.n[k] = (p.n[k] || 0) + 1; p.d = k; if (devise) { p.dc = k } else { p.dm = k } localStorage.setItem('tchin_moyens', JSON.stringify(p));
                    } catch (_) {}
                },
                /* La réduction : un ancien bon d'e-mail (Mobile Money), sinon la réduction du jour sur le moyen tiré
                   (Promo, 19 oct. 2026), si les frais de Tchin la couvrent deux fois. Le compte Tchin : après le PIN. */
                remiseF() {
                    const a = this.baseAmount();
                    if (!a) { return 0 }
                    if (this.remise && this.mode === 'momo') { return Math.floor(a * this.remise.taux) }
                    if (this.mode === 'tchin') { return this.tcRemise() }
                    if (!this.promo || this.promo.moyen !== this.mode) { return 0 }
                    const r = Math.floor(this.brut() * this.promo.taux);
                    return r > 0 && this.fraisTchin() >= 2 * r ? r : 0;
                },
                reponseJeton: cfg.reponse || '', payer: !!cfg.reponse && !!cfg.formulaire,
                /* Encaissement (19 oct. 2026) : l'e-mail est gardé dès qu'il est tapé, pour relancer un client qui ne paie pas. */
                async garderContact(email) {
                    email = String(email || '').trim();
                    if (!cfg.urlContact || !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(email)) { return }
                    if (email === this._contactEnvoye) { return }
                    this._contactEnvoye = email;
                    try {
                        const r = await fetch(cfg.urlContact, { method: 'POST', credentials: 'same-origin',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.cxJeton() },
                            body: JSON.stringify({ email, jeton: this.reponseJeton || null }) });
                        const j = await r.json().catch(() => ({}));
                        if (j.ok && j.jeton) { this.reponseJeton = j.jeton }
                    } catch (_) {}
                },
                async soumettreFormulaire() {
                    if (this.envoiF) { return }
                    this.envoiF = true; this.messageF = ''; this.erreursF = {};
                    try {
                        const r = await fetch(cfg.urlReponses, { method: 'POST', credentials: 'same-origin',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.cxJeton() },
                            body: JSON.stringify({ reponses: this.rep, jeton: this.reponseJeton }) });
                        const j = await r.json().catch(() => ({}));
                        if (!r.ok || !j.ok) {
                            this.erreursF = j.erreurs || {}; this.messageF = j.message || 'Vérifiez vos réponses.';
                            const premier = Object.keys(this.erreursF)[0];
                            if (premier) { const el = document.getElementById('fq-' + premier); if (el) { el.scrollIntoView({ behavior: 'smooth', block: 'center' }) } }
                            return;
                        }
                        this.reponseJeton = j.jeton; this.payer = true;
                    } catch (_) { this.messageF = 'Connexion difficile. Réessayez.' } finally { this.envoiF = false }
                },
                caseCochee(id, o) { return Array.isArray(this.rep[id]) && this.rep[id].includes(o) },
                basculerCase(id, o) { const a = Array.isArray(this.rep[id]) ? this.rep[id] : []; this.rep[id] = a.includes(o) ? a.filter((x) => x !== o) : [...a, o] },
                // Les autres types (18 oct. 2026, comme l'espace Wintg) : grilles, classement, fichiers joints.
                fichiers: {},
                grilleCochee(id, l, c) { const g = this.rep[id] || {}; return Array.isArray(g[l]) && g[l].includes(c) },
                grilleCase(id, l, c) { const g = { ...(this.rep[id] || {}) }; const a = Array.isArray(g[l]) ? g[l] : []; g[l] = a.includes(c) ? a.filter((x) => x !== c) : [...a, c]; this.rep[id] = g },
                classer(id, k, d) { const a = [...(this.rep[id] || [])]; const j = k + d; if (j < 0 || j >= a.length) { return } [a[k], a[j]] = [a[j], a[k]]; this.rep[id] = a },
                async joindre(id, e) {
                    const f = e.target.files && e.target.files[0];
                    if (!f) { return }
                    this.fichiers[id] = 'Envoi de ' + f.name + '…'; this.erreursF[id] = '';
                    const fd = new FormData(); fd.append('question', id); fd.append('fichier', f);
                    try {
                        const r = await fetch(cfg.urlFichier, { method: 'POST', credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': this.cxJeton() }, body: fd });
                        const j = await r.json().catch(() => ({}));
                        if (!r.ok || !j.ok) { this.fichiers[id] = ''; this.erreursF = { ...this.erreursF, [id]: j.message || 'Envoi impossible.' }; return }
                        this.rep[id] = j.jeton; this.fichiers[id] = '✓ ' + j.nom;
                    } catch (_) { this.fichiers[id] = ''; this.erreursF = { ...this.erreursF, [id]: 'Connexion difficile. Réessayez.' } }
                },
                // Payer en crypto (2 oct. 2026)
                modes: cfg.modes || ['momo'], mode: (cfg.modes || ['momo'])[0], cryptos: cfg.cryptos || [], cryptoRate: cfg.cryptoRate || 0,
                cx: null, cxEnvoi: false, cxErreur: '', cxCopie: '', cxReste: '', _cxSuivi: null, _cxMinuteur: null,
                choisirMode(m) { if (this.modes.includes(m)) { this.mode = m } },
                nb(n) { return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 6 }).format(n || 0) },
                cryptoMontant(c) { const f = Math.pow(10, c.dec || 2); const t = this.total(); return t && c.xof ? Math.ceil(Math.round(t / c.xof * f * 1e6) / 1e6) / f : 0 },
                cxCrypto() { return this.cx ? (this.cryptos.find((c) => c.code === this.cx.currency) || null) : null },
                cxJeton() { return document.querySelector('meta[name=csrf-token]') ? document.querySelector('meta[name=csrf-token]').content : ((document.querySelector('input[name=_token]') || {}).value || '') },
                async cxChoisir(c) {
                    if (this.cxEnvoi || !this.amountOk()) { return }
                    this.cxEnvoi = true; this.cxErreur = '';
                    try {
                        const r = await fetch(cfg.urlCrypto, { method: 'POST', credentials: 'same-origin',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.cxJeton() },
                            body: JSON.stringify({ devise: c.code, amount: this.fixed ? null : Number(this.amount), reponse: this.reponseJeton || null }) });
                        const j = await r.json().catch(() => ({}));
                        if (!r.ok || !j.ok) { this.cxErreur = j.message || ((j.errors && Object.values(j.errors)[0][0]) || 'Impossible de préparer le paiement. Réessayez.'); return }
                        this.cx = j; this.cxSuivre(); this.noterPreference(c.code); this.cxDessinerQr();
                    } catch (e) { this.cxErreur = 'Connexion impossible. Réessayez.' } finally { this.cxEnvoi = false }
                },
                cxSuivre() {
                    clearInterval(this._cxSuivi); clearInterval(this._cxMinuteur);
                    const tic = () => {
                        if (!this.cx || !this.cx.expires_at) { this.cxReste = ''; return }
                        const s = Math.max(0, Math.round((new Date(this.cx.expires_at) - Date.now()) / 1000));
                        this.cxReste = Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0');
                    };
                    tic(); this._cxMinuteur = setInterval(tic, 1000);
                    this._cxSuivi = setInterval(() => this.cxVerifier(), 4000);
                },
                async cxVerifier() {
                    if (!this.cx) { return }
                    try {
                        const r = await fetch(cfg.urlCryptoEtat.replace('00000000-0000-0000-0000-000000000000', this.cx.payment_id), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin', cache: 'no-store' });
                        const j = r.ok ? await r.json() : null;
                        if (j && j.ok) { this.cx = Object.assign({}, this.cx, j); this.cxFini() }
                    } catch (e) {}
                },
                cxFini() {
                    if (!this.cx || this.cx.status !== 'completed' || !this.cx.transaction_token) { return }
                    clearInterval(this._cxSuivi); clearInterval(this._cxMinuteur);
                    window.location.href = cfg.urlPage + '?attente=' + encodeURIComponent(this.cx.transaction_token) + (cfg.embed ? '&embed=1' : '') + (cfg.feuille ? '&vue=feuille' : '');
                },
                async cxSimuler() {
                    if (!this.cx || this.cxEnvoi) { return }
                    this.cxEnvoi = true;
                    try {
                        const r = await fetch(cfg.urlCryptoSimuler.replace('00000000-0000-0000-0000-000000000000', this.cx.payment_id), { method: 'POST', credentials: 'same-origin',
                            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': this.cxJeton() } });
                        const j = await r.json().catch(() => ({}));
                        if (j && j.ok) { this.cx = Object.assign({}, this.cx, j); this.cxFini() } else { this.cxErreur = j.message || 'Simulation impossible.' }
                    } catch (e) {} finally { this.cxEnvoi = false }
                },
                async cxCopier(t, quoi) {
                    try { await navigator.clipboard.writeText(String(t)); this.cxCopie = quoi; setTimeout(() => { this.cxCopie = '' }, 1500) } catch (e) {}
                },
                cxRetour() { clearInterval(this._cxSuivi); clearInterval(this._cxMinuteur); this.cx = null; this.cxErreur = ''; this.cxAutres = false; this.wc = { etat: '', erreur: '' } },
                /* ----- Le paiement crypto comme le dépôt du tableau de bord (18 oct. 2026) ----- */
                cxOuvert: false, cxCode: '', cxAutres: false, wc: { etat: '', erreur: '' }, fTic: 0, clientPaieCrypto: !!cfg.clientPaieCrypto,
                mobile: /Android|iPhone|iPad|iPod/i.test(navigator.userAgent) || (/Macintosh/.test(navigator.userAgent) && navigator.maxTouchPoints > 1),
                cxQrVu: !(/Android|iPhone|iPad|iPod/i.test(navigator.userAgent) || (/Macintosh/.test(navigator.userAgent) && navigator.maxTouchPoints > 1)),
                cxSel() { return this.cryptos.find((c) => c.code === this.cxCode) || null },
                cxNom(c) { return ({ TRX: 'TRON', SOL: 'Solana', GRAM: 'Gram' })[c.code] || c.code },
                cxCourt(a) { a = String(a || ''); return a.length > 14 ? a.slice(0, 6) + '…' + a.slice(-6) : a },
                cxFamille() { const d = this.cx ? this.cx.currency : ''; return ({ USDT: 'tron', TRX: 'tron', BNB: 'evm', SOL: 'sol', GRAM: 'ton' })[d] || '' },
                cxConsigne() {
                    return ({ USDT: 'Seulement des USDT, sur le réseau TRON (TRC-20).', TRX: 'Seulement des TRX, sur le réseau TRON.', BNB: 'Seulement des BNB, sur le réseau BNB Smart Chain (BEP20).',
                        SOL: 'Seulement des SOL, sur le réseau Solana.', GRAM: 'Seulement des GRAM, sur le réseau TON, avec le commentaire.' })[this.cx ? this.cx.currency : '']
                        + (this.cx && this.cx.currency === 'TRX' && cfg.deblocageTrx > 0 && (this.feesOnCustomer || cfg.clientPaieCrypto) ? ' Première réception de ce marchand : le réseau TRON prend 1,1 TRX de plus à votre portefeuille.' : '') || '';
                },
                /* Les portefeuilles (logos officiels) : rang 1 en vue, « Autre » montre les autres. */
                cxPortefeuilles(tous) {
                    const w = (cle, nom, ext, voie, rang) => ({ cle, nom, logo: cfg.wallets + '/' + cle + '.' + ext, voie, rang });
                    const l = ({
                        tron: [w('tronlink', 'TronLink', 'png', 'dapp', 1), w('trust', 'Trust Wallet', 'webp', 'envoi', 1), w('okx', 'OKX', 'webp', 'dapp', 1),
                            w('tokenpocket', 'TokenPocket', 'webp', 'dapp', 2), w('bitget', 'Bitget', 'webp', 'dapp', 2), w('imtoken', 'imToken', 'webp', 'dapp', 2)],
                        evm: [w('metamask', 'MetaMask', 'svg', 'dapp', 1), w('trust', 'Trust Wallet', 'webp', 'envoi', 1), w('okx', 'OKX', 'webp', 'dapp', 1),
                            w('bitget', 'Bitget', 'webp', 'dapp', 2), w('tokenpocket', 'TokenPocket', 'webp', 'dapp', 2)],
                        sol: [w('phantom', 'Phantom', 'svg', 'uri', 1), w('trust', 'Trust Wallet', 'webp', 'envoi', 1), w('solflare', 'Solflare', 'svg', 'uri', 1),
                            w('okx', 'OKX', 'webp', 'uri', 2), w('bitget', 'Bitget', 'webp', 'uri', 2)],
                    })[this.cxFamille()] || [];
                    return tous ? l : l.filter((p) => p.rang === 1);
                },
                weiDe(s) { const [e, d] = String(s).split('.'); return BigInt((e || '0') + ((d || '') + '0'.repeat(18)).slice(0, 18)) },
                /* Le lien standard du paiement, rempli (QR code et « Autre appli »). */
                cxUri() {
                    const c = this.cx; if (!c) { return '' }
                    const f = this.cxFamille();
                    if (f === 'evm') { return 'ethereum:' + c.address + '@56?value=' + this.weiDe(c.amount).toString() }
                    if (f === 'sol') { return 'solana:' + c.address + '?amount=' + c.amount + '&label=Tchin' }
                    if (f === 'ton') { return c.uri || c.address }
                    return c.address;
                },
                cxDessinerQr() {
                    this.$nextTick(() => {
                        const el = this.$root.querySelector('.cx-qr');
                        if (!el || !this.cx || typeof QRCode === 'undefined' || el.dataset.pour === this.cx.payment_id) { return }
                        el.innerHTML = ''; el.dataset.pour = this.cx.payment_id;
                        new QRCode(el, { text: this.cxUri(), width: 512, height: 512, colorDark: '#161616', colorLight: '#ffffff', correctLevel: QRCode.CorrectLevel.H });
                    });
                },
                /* Sur téléphone, le portefeuille touché s'ouvre (liens officiels de chaque portefeuille). */
                /* Ouvrir un portefeuille : dans la feuille du kit, jamais à la place du site du marchand. */
                aller(url) {
                    if (window.tchinDansAppli) { window.tchinEnvoyer({ type: 'ouvrir', url: url }); return }
                    if (window.top === window) { window.location.href = url; return }
                    if (/^https?:/i.test(url)) { window.open(url, '_blank', 'noopener'); return }
                    try { window.top.location.href = url } catch (_) { window.location.href = url }
                },
                cxPortefeuille(p) {
                    const c = this.cx; if (!c) { return }
                    const f = this.cxFamille();
                    if (!p) {
                        if (f === 'tron') { this.cxCopier(c.address, 'adresse'); this.cxQrVu = true; this.cxDessinerQr(); return }
                        this.aller(this.cxUri()); return;
                    }
                    if (p.voie === 'envoi') {
                        const asset = ({ USDT: 'c195_t' + cfg.usdtContrat, TRX: 'c195', BNB: 'c20000714', SOL: 'c501' })[c.currency];
                        this.aller('https://link.trustwallet.com/send?asset=' + encodeURIComponent(asset) + '&address=' + encodeURIComponent(c.address) + '&amount=' + encodeURIComponent(String(c.amount)));
                        return;
                    }
                    if (p.voie === 'uri') { this.aller(this.cxUri()); return }
                    // MetaMask : son écran d'envoi, déjà rempli (il n'a qu'à confirmer).
                    if (p.cle === 'metamask') { this.aller('https://metamask.app.link/send/' + c.address + '@56?value=' + this.weiDe(c.amount).toString()); return }
                    // « dapp » (19 oct. 2026) : une page de PAIEMENT SEUL s'ouvre dans le navigateur du portefeuille
                    // (pas le formulaire) : le virement s'y lance tout seul, il confirme, puis revient ici (?nav=).
                    const url = cfg.urlPortefeuille.replace('00000000-0000-0000-0000-000000000000', c.payment_id) + (this.cxNav() ? '?nav=' + this.cxNav() : '');
                    const u = encodeURIComponent(url);
                    const chaine = f === 'evm' ? 'BSC' : 'Tron';
                    this.aller(({
                        tronlink: 'tronlinkoutside://pull.activity?param=' + encodeURIComponent(JSON.stringify({ url, action: 'open', protocol: 'TronLink', version: '1.0' })),
                        tokenpocket: 'tpdapp://open?params=' + encodeURIComponent(JSON.stringify({ url, chain: chaine, blockchain: chaine, action: 'open', protocol: 'TokenPocket', version: '1.0', source: 'Tchin' })),
                        bitget: 'https://bkcode.vip?action=dapp&url=' + u,
                        okx: 'okx://wallet/dapp/url?dappUrl=' + u,
                        imtoken: 'imtokenv2://navigate/DappView?url=' + u,
                        metamask: 'https://metamask.app.link/dapp/' + url.replace(/^https?:\/\//, ''),
                    })[p.cle] || url);
                },
                /* Le navigateur du client, pour l'y ramener après son portefeuille (comme le dépôt). */
                cxNav() {
                    const ua = navigator.userAgent;
                    if (/iPhone|iPad|iPod/i.test(ua) || (/Macintosh/.test(ua) && navigator.maxTouchPoints > 1)) {
                        return /CriOS\//.test(ua) ? 'chrome' : (/FxiOS\//.test(ua) ? 'firefox' : (/EdgiOS\//.test(ua) ? 'edge' : ''));
                    }
                    if (/SamsungBrowser\//.test(ua)) { return 'samsung' }
                    if (/EdgA\//.test(ua)) { return 'edge' }
                    if (/Firefox\//.test(ua)) { return 'firefox' }
                    if (/OPR\//.test(ua) && !/Mini/i.test(ua)) { return 'opera' }
                    if (navigator.brave) { return 'brave' }
                    if (/; wv\)|Version\/\d|Mini|MiuiBrowser|UCBrowser|PHX\/|HeyTap|VivoBrowser|YaBrowser|DuckDuckGo/i.test(ua)) { return '' }
                    return /Chrome\//.test(ua) ? 'chrome' : '';
                },
                /* Le portefeuille dans la page (extension sur ordinateur, ou son navigateur sur téléphone). */
                cxFournisseur() {
                    this.fTic; const w = window, f = this.cxFamille();
                    if (f === 'tron') {
                        if (w.tron && w.tron.isTronLink) { return { p: w.tron, nouveau: true } }
                        if (w.okxwallet && w.okxwallet.tronLink) { return { p: w.okxwallet.tronLink } }
                        if (w.bitkeep && w.bitkeep.tronLink) { return { p: w.bitkeep.tronLink } }
                        if (w.tronLink) { return { p: w.tronLink } }
                        if (w.tronWeb) { return { p: { tronWeb: w.tronWeb } } }
                    }
                    if (f === 'evm') {
                        const e = (w.okxwallet && w.okxwallet.request ? w.okxwallet : null) || (w.bitkeep && w.bitkeep.ethereum) || w.ethereum;
                        if (e && e.request) { return { p: e } }
                    }
                    return null;
                },
                async cxPayerIci() {
                    const f = this.cxFournisseur(), c = this.cx;
                    if (!f || !c) { return }
                    this.wc = { etat: 'connexion', erreur: '' };
                    try {
                        if (this.cxFamille() === 'evm') {
                            const comptes = await f.p.request({ method: 'eth_requestAccounts' });
                            const de = (comptes && comptes[0]) || '';
                            if (!de) { throw new Error('Déverrouillez votre portefeuille, puis réessayez.') }
                            try {
                                await f.p.request({ method: 'wallet_switchEthereumChain', params: [{ chainId: '0x38' }] });
                            } catch (x) {
                                if (!x || x.code !== 4902) { throw x }
                                await f.p.request({ method: 'wallet_addEthereumChain', params: [{ chainId: '0x38', chainName: 'BNB Smart Chain', nativeCurrency: { name: 'BNB', symbol: 'BNB', decimals: 18 }, rpcUrls: ['https://bsc-dataseed.binance.org'], blockExplorerUrls: ['https://bscscan.com'] }] });
                            }
                            this.wc.etat = 'signature';
                            await f.p.request({ method: 'eth_sendTransaction', params: [{ from: de, to: c.address, value: '0x' + this.weiDe(c.amount).toString(16) }] });
                        } else {
                            const adr = () => { const t = (f.p && f.p.tronWeb) || window.tronWeb; return (t && t.defaultAddress && t.defaultAddress.base58) || '' };
                            if (!adr()) {
                                if (f.nouveau) { await f.p.request({ method: 'eth_requestAccounts' }) } else if (f.p.request) {
                                    const r = await f.p.request({ method: 'tron_requestAccounts' });
                                    if (r && r.code === 4001) { throw new Error('Connexion refusée dans le portefeuille.') }
                                }
                            }
                            for (let t = 0; t < 5000 && !adr(); t += 250) { await new Promise((ok) => setTimeout(ok, 250)) }
                            if (!adr()) { throw new Error('Déverrouillez votre portefeuille, puis réessayez.') }
                            this.wc.etat = 'signature';
                            const tw = (f.p && f.p.tronWeb) || window.tronWeb;
                            const unites = String(this.weiDe(c.amount) / 1000000000000n);
                            const res = c.currency === 'USDT'
                                ? await (await tw.contract().at(cfg.usdtContrat)).transfer(c.address, unites).send({ feeLimit: 100000000 })
                                : await tw.trx.sendTransaction(c.address, Number(unites));
                            if (!(res && (typeof res === 'string' || res.result || res.txid))) { throw new Error('Le virement n’est pas parti.') }
                        }
                        this.wc.etat = 'envoye';
                    } catch (e) {
                        const m = String((e && (e.message || e)) || '');
                        this.wc = { etat: '', erreur: /reject|denied|cancel|refus|4001/i.test(m) ? 'Paiement annulé dans le portefeuille.' : (m.slice(0, 140) || 'Le portefeuille n’a pas répondu. Réessayez.') };
                    }
                },
                amount: cfg.fixed ? cfg.amount : '',
                _repris: '', paysOuvert: false, reseauxOuverts: false, plan: cfg.plan || {}, _reseauManuel: false, _opDit: '',
                /* L'étape à faire maintenant (Letou la montre et la fait quand on le touche). */
                tc: { saisie: '', compte: null, code: '', attente: false, erreur: false, message: '', bioIci: false, cle: null, soldes: null, choix: null, etape: 'source', srcType: 'momo', src: '', ouvert: false },
                /* Le solde qui paie (19 oct. 2026) : la liste du type choisi, avec ce qu'il paierait (frais du pays ou de la crypto, réduction du jour). */
                tcType(t) { this.tc.srcType = t; const o = this.tcOptions(); this.tc.src = o.length ? o[0].source : '' },
                /* Entre comptes Tchin, pas de frais (19 oct. 2026) : le client paie le prix. */
                tcBrut() { return this.baseAmount() - this.tcRemise() },
                /* La réduction du jour sur Tchin : offerte par Tchin (pas de frais à réduire), le marchand reçoit son prix. */
                tcRemise() { return this.promo && this.promo.moyen === 'tchin' ? Math.floor(this.baseAmount() * this.promo.taux) : 0 },
                tcOptions() {
                    if (this.tc.srcType === 'crypto') {
                        return (this.cryptos || []).map((c) => {
                            const f = this.tcBrut(this.cryptoRate || 0.02);
                            const u = c.xof ? Math.ceil(f / c.xof * 1e4) / 1e4 : 0;
                            return { source: 'crypto:' + c.code, nom: this.cxNom(c), court: c.code, image: c.logo, prix: u ? new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 4 }).format(u) + ' ' + c.code : '' };
                        });
                    }
                    return (this.countries || []).map((c) => ({ source: c.code, nom: 'Mobile Money ' + (c.code === 'BF' ? 'Burkina' : c.name), court: c.code === 'BF' ? 'Burkina' : c.name, image: c.flag,
                        prix: this.money(this.tcBrut((cfg.rates && cfg.rates[c.code]) || this.rateB)) + ' F' }));
                },
                tcChoisi() { return this.tcOptions().find((o) => o.source === this.tc.src) || null },
                tcPrixChoisi() { const o = this.tcOptions().find((x) => x.source === this.tc.src); return o ? o.prix + ' (' + o.nom + ')' : '' },
                tcContinuerSource() {
                    if (!this.tc.src) { return }
                    if (this.tc.compte && this.tc.cle) { this.tc.etape = 'pin'; return this.tcPayer() }
                    this.tc.etape = this.tc.compte ? 'pin' : 'id';
                    // Venu de Prélèvements : son Tchin ID est déjà connu, on passe directement au PIN.
                    if (this.tc.etape === 'id' && cfg.tchinId && this.tc.saisie) { return this.tcChercher() }
                    if (this.tc.etape === 'id') { this.$nextTick(() => { const el = document.getElementById('pay-tchin'); if (el) { el.focus() } }) }
                },
                nc(n) { return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 6 }).format(n || 0) },
                /* Les soldes qui suffisent d'abord ; ceux qui ne suffisent pas ensuite (grisés), sauf les vides. */
                tcSoldesUtiles() { return (this.tc.soldes || []).filter((s) => s.suffisant || s.solde > 0).sort((a, b) => (b.suffisant ? 1 : 0) - (a.suffisant ? 1 : 0)) },
                tcPost(url, corps) {
                    return fetch(url, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.cxJeton() }, body: JSON.stringify(corps) })
                        .then((r) => r.json().catch(() => ({ ok: false, message: 'Une erreur est survenue.' })));
                },
                async tcChercher() {
                    if (this.tc.attente) { return }
                    this.tc.attente = true; this.tc.message = '';
                    const j = await this.tcPost(cfg.urlTchinCompte, { tchin_id: this.tc.saisie.trim() }).catch(() => ({ ok: false, message: 'Connexion difficile. Réessayez.' }));
                    this.tc.attente = false;
                    if (!j.ok) { this.tc.message = j.message || 'Compte introuvable.'; return }
                    this.tc.compte = j; this.tc.code = ''; this.tc.erreur = false; this.tc.etape = 'pin';
                    this.tcBioIci();
                    // La biométrie s'ouvre toute seule si ce téléphone est enregistré pour ce compte.
                    if (this.tc.bioIci) { setTimeout(() => this.tcBio(), 350) }
                },
                /* L'écran du Tchin PIN (le Tchin ID trouvé) : seul, sans les onglets ni l'e-mail. */
                tcEcran() { return this.mode === 'tchin' && !!this.tc && this.tc.etape !== 'source' },
                async tcDeverrouiller(conf) {
                    this.tc.attente = true; this.tc.message = 'Vérification…'; this.tc.erreur = false;
                    const j = await this.tcPost(cfg.urlTchinDeverrouiller, Object.assign({ tchin_id: this.tc.saisie.trim() }, conf)).catch(() => ({ ok: false, message: 'Connexion difficile. Réessayez.' }));
                    this.tc.attente = false;
                    if (!j.ok) {
                        this.tc.erreur = true; this.tc.message = j.message || 'Tchin PIN incorrect.';
                        if (conf.bio) { const d = await this.tcPost(cfg.urlTchinCompte, { tchin_id: this.tc.saisie.trim() }).catch(() => ({})); if (d.ok) { this.tc.compte.options = d.options; this.tcBioIci() } }
                        return;
                    }
                    // Le PIN est bon : on paie tout de suite depuis le solde choisi.
                    this.tc.cle = j.cle; this.tc.message = '';
                    // La biométrie a marché ici : l'appareil s'en souvient (elle s'ouvrira toute seule la prochaine fois).
                    if (conf.bio && conf.bio.id) { try { localStorage.setItem('tchin_bio_pay_' + conf.bio.id, conf.bio.id) } catch (_) {} }
                    return this.tcPayer();
                },
                /* La biométrie n'apparaît que si CET appareil a une clé de ce compte (gardée par Tchin à
                   l'enregistrement : localStorage « tchin_bio_<id> ») ; on ne demande alors que celle-là. */
                tcBioIci() {
                    const o = this.tc.compte && this.tc.compte.options;
                    let ici = null;
                    try {
                        const ids = ((o && o.allowCredentials) || []).map((c) => c.id);
                        for (let i = 0; i < localStorage.length; i++) {
                            const k = localStorage.key(i);
                            if (k && k.indexOf('tchin_bio_') === 0 && ids.indexOf(localStorage.getItem(k)) >= 0) { ici = localStorage.getItem(k); break }
                        }
                    } catch (_) {}
                    this.tc.bioIci = !!(ici && window.PublicKeyCredential);
                    if (ici) { o.allowCredentials = o.allowCredentials.filter((c) => c.id === ici) }
                    // Une biométrie enregistrée avant que l'appareil ne s'en souvienne (19 oct. 2026) : le compte en a une et ce
                    // téléphone sait vérifier son propriétaire → le bouton s'affiche (sans s'ouvrir tout seul).
                    else if (o && (o.allowCredentials || []).length && window.PublicKeyCredential && PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable) {
                        PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable().then((oui) => { if (oui && this.tc.compte) { this.tc.bioIci = true } }).catch(() => {});
                    }
                },
                tcChanger() { this.tc = { saisie: this.tc.saisie, compte: null, code: '', attente: false, erreur: false, message: '', bioIci: false, cle: null, soldes: null, choix: null, etape: 'id', srcType: this.tc.srcType, src: this.tc.src } },
                tcTouche(k) {
                    if (this.tc.attente) { return }
                    if (this.tc.erreur) { this.tc.erreur = false; this.tc.message = ''; this.tc.code = '' }
                    if (k === 'eff') { this.tc.code = this.tc.code.slice(0, -1); return }
                    if (this.tc.code.length >= 6) { return }
                    this.tc.code += k;
                    if (this.tc.code.length === 6) { this.tcDeverrouiller({ pin: this.tc.code }) }
                },
                async tcBio() {
                    if (!this.tc.compte || !this.tc.bioIci || !window.tchinBio || this.tc.attente) { return }
                    let signe = null;
                    try { signe = await window.tchinBio.confirmer(this.tc.compte.options) } catch (_) {
                        this.tc.bioIci = false; this.tc.erreur = true; this.tc.message = 'Biométrie non disponible ici : tapez votre Tchin PIN.';
                        return;
                    }
                    this.tcDeverrouiller({ bio: signe });
                },
                async tcPayer() {
                    if (!this.tc.src || !this.tc.cle || this.tc.attente) { return }
                    this.tc.attente = true; this.tc.message = 'Paiement en cours…'; this.tc.erreur = false;
                    // Le reçu part à l'e-mail du compte Tchin (19 oct. 2026) : on n'en demande plus.
                    const j = await this.tcPost(cfg.urlTchinPayer, { cle: this.tc.cle, source: this.tc.src }).catch(() => ({ ok: false, message: 'Connexion difficile. Réessayez.' }));
                    if (j.ok) {
                        this.noterDernier('tchin');
                        window.location.href = cfg.urlPage + '?attente=' + encodeURIComponent(j.attente) + (cfg.embed ? '&embed=1' : '') + (cfg.feuille ? '&vue=feuille' : '');
                        return;
                    }
                    this.tc.attente = false; this.tc.erreur = true; this.tc.message = j.message || 'Paiement impossible.';
                    // La clé a expiré (10 minutes) : on redemande le PIN.
                    if (j.expire) { this.tc.cle = null; this.tc.code = '' }
                    this.tc.code = '';
                },
                etape() {
                    if (this.mode === 'tchin') { return this.tc.etape === 'source' ? 'tchinSource' : (this.tc.compte ? 'tchinPin' : 'tchinId') }
                    if (this.mode === 'crypto') { return this.cx ? 'cx' : (this.cxSel() ? 'payerCrypto' : 'crypto') }
                    if (!this.amountOk()) { return 'montant' }
                    if (!this.country) { return 'pays' }
                    if (!this.method) { return 'reseau' }
                    if (!this.numeroComplet()) { return 'numero' }
                    if (this.sandbox && this.password.trim().length < 3) { return 'pass' }
                    if (this.needsOtp() && this.otp.trim().length < 3) { return 'otp' }
                    return 'payer';
                },
                numeroComplet() { const p = this.plan[this.country]; const n = String(this.phone || '').replace(/\D/g, '').length; return n >= (p ? p.longueur : 8) },
                /* L'agent (19 oct. 2026) : au numéro tapé, il reconnaît le pays (indicatif) et le réseau (préfixe). */
                reconnaitre() {
                    const brut = String(this.phone || '').trim();
                    let d = brut.replace(/\D/g, '');
                    for (const c of this.countries) {
                        const ind = c.dial.replace(/\D/g, '');
                        if ((brut.startsWith('+') && d.startsWith(ind)) || d.startsWith('00' + ind)) {
                            d = d.slice(d.startsWith('00') ? ind.length + 2 : ind.length);
                            if (c.code !== this.country) { this.pickCountry(c); this.$dispatch('letou', { k: 'autoPays', pays: c.name }) }
                            this.phone = d;
                            return;
                        }
                    }
                    const p = this.plan[this.country];
                    if (!p || d.length < 2) { this._opDit = ''; return }
                    let trouve = null;
                    for (const [code, o] of Object.entries(p.operateurs)) { if (o.prefixes.some((x) => d.startsWith(x) || (d.length < x.length && x.startsWith(d) && false))) { trouve = [code, o]; break } }
                    if (!trouve) {
                        if (d.length >= p.longueur && this._opDit !== 'inconnu') { this._opDit = 'inconnu'; this.$dispatch('letou', { k: 'inconnu' }) }
                        return;
                    }
                    const [code, o] = trouve;
                    if (code === this.method || this._opDit === code) { return }
                    this._opDit = code;
                    const m = this.methodsForCountry.find((x) => x.code === code);
                    if (this._reseauManuel && this.method && !(p.libres || []).includes(this.method)) {
                        return this.$dispatch('letou', { k: 'different', nom: o.nom, choisi: this.selected() ? this.selected().name : '' });
                    }
                    if (this._reseauManuel) { return }
                    if (m && m.active) { this.method = code; this.otp = ''; this.otpDemande = false; this.noterDernier('momo:' + this.country + ':' + code); this.$dispatch('letou', { k: 'autoReseau', nom: m.name }) }
                    else { this.$dispatch('letou', { k: 'indispo', nom: o.nom }) }
                },
                country: '', method: '', phone: '', otp: '', password: '',
                otpDemande: false,         // le client a demandé son code : on peut afficher le champ
                countries: cfg.countries, methods: cfg.methods, fixed: cfg.fixed, sandbox: cfg.sandbox,
                feesOnCustomer: cfg.feesOnCustomer, rateA: cfg.rateA, rateB: cfg.rateB,

                money(n) { return new Intl.NumberFormat('fr-FR').format(n || 0).replace(/[  ]/g, ' '); },

                feeRate() { return (cfg.rates && cfg.rates[this.country]) || (this.country === 'BJ' ? this.rateA : this.rateB); },
                promo: cfg.promo || null,
                promoTexte() { const t = this.remise && this.mode === 'momo' ? this.remise.taux : (this.promo ? this.promo.taux : 0.0025); return '-' + String(Math.round(t * 10000) / 100).replace('.', ',') + ' %' },
                /* Le prix avant réduction et les frais de Tchin pour le moyen choisi. */
                brut() {
                    const a = this.baseAmount(); if (!a) return 0;
                    if (this.mode === 'crypto') { return (this.feesOnCustomer || cfg.clientPaieCrypto) ? Math.ceil(a * (1 + this.cryptoRate)) : a }
                    return this.feesOnCustomer ? Math.ceil(a / (1 - this.feeRate())) : a;
                },
                fraisTchin() {
                    const a = this.baseAmount(), b = this.brut();
                    if (b > a) { return b - a }
                    return Math.round(a * (this.mode === 'crypto' ? this.cryptoRate : this.feeRate()));
                },
                baseAmount() { return this.fixed ? cfg.amount : Number(this.amount || 0); },
                // Frais à la charge du client : on remonte le montant pour que le marchand
                // touche exactement son prix une fois la commission prélevée.
                total() {
                    const b = this.brut(); if (!b) return 0;
                    if (this.mode === 'tchin') { return this.tcBrut() } // entre comptes Tchin : pas de frais (réduction du jour comprise)
                    return b - this.remiseF();
                },
                feeAmount() { return this.total() + this.remiseF() - this.baseAmount(); },
                amountOk() { return this.fixed || Number(this.amount) >= 100; },

                countryObj() { return this.countries.find(c => c.code === this.country) || null; },
                countryName() { const c = this.countryObj(); return c ? c.name : ''; },
                get dial() { const c = this.countryObj(); return c ? c.dial : ''; },
                get methodsForCountry() { return this.methods[this.country] || []; },
                selected() { return this.methodsForCountry.find(m => m.code === this.method) || null; },

                /* Le pays choisi : son premier réseau ouvert (ou le plus utilisé) est choisi d'avance. */
                pickCountry(c) {
                    if (!this.amountOk()) return;
                    if (this.country !== c.code) {
                        const l = this.methods[c.code] || [];
                        const m = l.find((x) => x.code === this.prefere && x.active) || l.find((x) => x.active);
                        this.method = m ? m.code : ''; this.phone = ''; this.otp = ''; this.password = ''; this.otpDemande = false;
                        if (this.method) { this.noterDernier('momo:' + c.code + ':' + this.method) }
                    }
                    if (this.country !== c.code) { this._reseauManuel = false; this._opDit = '' }
                    this.country = c.code; this.paysOuvert = false; this.reseauxOuverts = false;
                },
                selectMethod(m) { if (!m.active) return; this.method = m.code; this.otp = ''; this.otpDemande = false; this.reseauxOuverts = false; this._reseauManuel = true; this.noterDernier('momo:' + this.country + ':' + m.code) },

                needsOtp() { const m = this.selected(); return !this.sandbox && !!(m && m.flow === 'otp'); },
                otpHint() {
                    const m = this.selected();
                    return (m && m.hint) || 'Votre opérateur vous envoie un code à usage unique.';
                },
                // {montant} vaut le montant EXACT de la facture : composer le USSD avec
                // une autre somme produit un code que l'opérateur refuse.
                ussd() {
                    const m = this.selected();
                    return m && m.ussd ? m.ussd.replace('{montant}', this.total()) : '';
                },
                // encodeURIComponent laisse « * » et transforme « # » en %23 : c'est
                // exactement ce qu'attend le clavier du téléphone.
                ussdLien() { return 'tel:' + encodeURIComponent(this.ussd()); },
                suiteHint() {
                    const m = this.selected();
                    if (!m) return '';
                    if (m.flow === 'redirect') {
                        return 'Après « Payer », ' + m.name + ' s’ouvrira pour que vous confirmiez. '
                             + 'Revenez ensuite sur cette page : elle se met à jour toute seule.';
                    }
                    return 'Après « Payer », une demande arrivera sur votre téléphone. Tapez votre code secret '
                         + m.name + ' pour valider, sans fermer cette page.';
                },
                flowLabel(m) {
                    if (m.flow === 'otp') return 'Code à composer';
                    if (m.flow === 'redirect') return 'Redirection';
                    return 'Confirmation par téléphone';
                },
                hint() {
                    const m = this.selected();
                    if (!this.amountOk()) return 'Entrez d’abord le montant à payer.';
                    if (!this.country) return 'Choisissez votre pays, puis votre opérateur.';
                    if (!m) return 'Choisissez votre opérateur.';
                    if (m.flow === 'redirect') return 'Vous serez redirigé vers ' + m.name + ' pour valider, puis ramené ici.';
                    return 'Une demande de confirmation arrivera sur votre téléphone. Validez-la avec votre code secret.';
                },

                payLabel() { const a = this.total(); return a ? 'Payer ' + this.money(a) + ' FCFA' : 'Payer'; },
                payValid() {
                    if (!this.amountOk()) return false;
                    if (!this.selected()) return false;
                    if (this.phone.trim().length < 6) return false;
                    if (this.sandbox) return this.password.trim().length >= 3;
                    if (this.needsOtp()) return this.otp.trim().length >= 3;
                    return true;
                },
            }
        }
    </script>
</x-layouts.base>
