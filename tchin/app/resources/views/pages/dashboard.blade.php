@php
    $user = auth()->user();
    $kycStatus = $user->kyc_status ?? 'none';
    $verified = $kycStatus === 'approved';
    $balances = $user->countryBalances()->pluck('balance', 'country');
    // Les pays où Tchin travaille, plus un ancien pays tant qu'il y reste de
    // l'argent (App\Support\Pays::pour, 28 sept. 2026).
    $countries = \App\Support\Pays::pour($user)->map(fn ($c) => [
        'code'    => $c['code'],
        'name'    => $c['name'],
        'flag'    => $c['flag'],
        'balance' => (int) ($balances[$c['code']] ?? 0),
    ])->all();
    $txBadge = [
        'completed' => ['Réussi', 'text-green-600'],
        'pending'   => ['En attente', 'text-amber-600'],
        'failed'    => ['Échoué', 'text-red-500'],
        'cancelled' => ['Annulé', 'text-ink/40'],
    ];

    // L'accueil sur téléphone, d'après les croquis du 25 sept. 2026 : la barre
    // devise · pays · QR code, puis une seule carte, celle du pays choisi.
    // Les soldes restent en francs CFA ; la page les montre dans la devise du
    // marchand, au taux du moment (App\Services\Taux).
    $taux = \App\Services\Taux::depuisXof();
    $cryptoActif = (bool) \App\Models\Setting::get('type_actif:crypto');
    // La réduction du jour sur la recharge (19 oct. 2026) : « argent » ou « crypto », tiré pour ce compte.
    $promoDepot = \App\Services\Promo::moyenCompte($user);
    // Les demandes de paiement des abonnements (19 oct. 2026, demandé) : un bouton à côté du cashback, badge rouge.
    $demandesDash = $verified ? \App\Http\Controllers\PrelevementController::cartes($user)->where('proche', true)->values() : collect();
    $promoTexte = '-'.rtrim(rtrim(number_format(\App\Services\Promo::taux() * 100, 2, ',', ''), '0'), ',').' %';
    // Le solde crypto : les TRON déposés restent des TRON (users.solde_trx, crédité
    // par App\Services\DepotsCrypto). Seul le TRON est accepté.
    $trx = $cryptoActif ? round((float) $user->solde_trx, 6) : null;
    $xofParTrx = $cryptoActif ? \App\Services\Taux::xofParTrx() : null;
    $barre = [
        'devise'   => \App\Support\Devises::de($user),
        'devises'  => \App\Support\Devises::LISTE,
        'taux'     => $taux['taux'],
        'pays'     => collect($countries)->map(fn ($c) => [
            'code' => $c['code'], 'name' => $c['name'],
            // Le nom court, dans l'onglet du solde (« Burkina » tient, « Burkina Faso » non).
            'court' => ['BF' => 'Burkina', 'CI' => 'Côte d’Iv.'][$c['code']] ?? $c['name'],
            'flag' => asset('images/country/'.$c['flag']), 'solde' => (int) $c['balance'],
        ])->values(),
        // Le pays affiché d'abord : celui du compte, sinon le premier.
        'depart'   => max(0, collect($countries)->search(fn ($c) => $c['code'] === $user->country) ?: 0),
        'crypto'   => $cryptoActif,
        'trx'      => $trx,
        // Les soldes crypto (28 sept. 2026) : USDT (TRC-20), TRON, BNB, Solana — chacun
        // dans sa monnaie, avec son cours en francs CFA (App\Support\Cryptos).
        // Les soldes crypto : USDT (TRC-20), TRON, BNB, Solana, TON (17 oct. 2026) - chacun dans sa monnaie.
        'cryptos'  => $cryptoActif ? \App\Support\Cryptos::pour($user) : [],
        'tchinId'  => ($user->username && $verified) ? $user->username.\App\Support\NomUtilisateur::DOMAINE : null,
        'route'    => route('parametres.devise'),
        'icone'    => asset('images/marque/tchin_qr_rond.svg'),
    ];
    // Le dépôt en TRON (fenêtre Dépôt, choix « Crypto ») : frais AJOUTÉS au montant
    // (encaissement crypto des moyens de paiement), minimum, cours en direct.
    $cryptoDepot = [
        'actif'     => $cryptoActif && \App\Services\DepotsCrypto::portefeuille() !== null,
        'minimum'   => \App\Services\DepotsCrypto::minimum('TRX'),
        // Frais Tchin : le taux (2 %), sans minimum (29 sept. 2026). Déblocage : 1,1 TRX pris
        // par le réseau au premier virement vers l'adresse fixe du client (0 ensuite).
        'fraisMinimum' => \App\Services\DepotsCrypto::fraisMinimum($user),
        'deblocage' => $cryptoActif ? \App\Services\DepotsCrypto::deblocage($user) : 0,
        'frais'     => \App\Services\DepotsCrypto::tauxDepot($user),
        'xofParTrx' => $xofParTrx,
        'devise'    => $barre['devise'],
        'symbole'   => \App\Support\Devises::LISTE[$barre['devise']]['symbole'] ?? 'CFA',
        'taux'      => $taux['taux'],
        'route'     => route('crypto.depot'),
        'routeTaux' => route('crypto.taux'),
        'logo'      => asset('images/moyens/tron-seul.svg'),
        // Les cryptos qu'on peut déposer sur l'adresse TRON du client (29 sept. 2026) :
        // l'USDT (TRC-20) d'abord, la plus utilisée, puis le TRON. Chacune : ses frais
        // (lus en base, payment_methods), son minimum, son cours, son code Trust Wallet ;
        // seulement si sa ligne est allumée dans /wintg/moyens (filtrées plus bas).
        'cryptos'   => [
            ['code' => 'USDT', 'nom' => 'USDT', 'reseau' => 'TRC-20', 'titre' => 'Combien d’USDT ?', 'envoyez' => 'Envoyez vos USDT',
             'logo' => \App\Services\DepotsCrypto::logo('USDT') ?? asset('images/cryptos/usdt.svg'), 'sous' => 'TRC-20',
             'minimum' => \App\Services\DepotsCrypto::minimum('USDT'), 'frais' => \App\Services\DepotsCrypto::tauxDepot($user, 'USDT'),
             'fraisMinimum' => \App\Services\DepotsCrypto::fraisMinimum($user, 'USDT'), 'xof' => \App\Services\CryptoRate::xofPerUsdt(),
             'famille' => 'tron', 'trust' => 'c195_t'.\App\Support\Tron::USDT, 'consigne' => 'Seulement des USDT, sur le réseau TRON (TRC-20).',
             // Ce que le réseau prend à SON portefeuille (énergie), quel que soit le montant.
             'reseauTrx' => \App\Services\DepotsCrypto::reseauUsdt($user)],
            ['code' => 'TRX', 'nom' => 'TRON', 'reseau' => 'TRON', 'titre' => 'Combien de TRON ?', 'envoyez' => 'Envoyez vos TRON',
             'logo' => \App\Services\DepotsCrypto::logo('TRX') ?? asset('images/cryptos/trx.svg'), 'sous' => 'TRX',
             'minimum' => \App\Services\DepotsCrypto::minimum('TRX'), 'frais' => \App\Services\DepotsCrypto::tauxDepot($user),
             'fraisMinimum' => \App\Services\DepotsCrypto::fraisMinimum($user), 'xof' => $xofParTrx,
             'famille' => 'tron', 'trust' => 'c195', 'consigne' => 'Seulement des TRX, sur le réseau TRON.'],
        ],
        'icone'     => asset('images/tchin.png'),
        // WalletConnect, protocole seul (notre design) : chargé seulement à
        // l'écran « Envoyez vos TRON ».
        // WalletConnect retiré (17 oct. 2026) : plus de service extérieur, notre QR code du lien
        // de paiement (BNB, SOL : montant rempli) ou de l'adresse (TRON, USDT) le remplace.
        'wcProjet'  => '',
        'wcScript'  => asset('js/walletconnect.min.js').'?v='.(@filemtime(base_path('../public_html/js/walletconnect.min.js')) ?: '1'),
        // Les portefeuilles (logos officiels dans /images/wallets). Rang 1 : en vue
        // (TronLink, Trust Wallet, OKX) ; rang 2 : derrière « Autre ». « dapp »
        // ouvre la page de paiement dans LEUR navigateur ; « envoi » = l'écran
        // d'envoi de Trust Wallet, déjà rempli (son lien officiel).
        'portefeuilles' => [
            ['cle' => 'tronlink', 'nom' => 'TronLink', 'logo' => asset('images/wallets/tronlink.png'), 'voie' => 'dapp', 'rang' => 1],
            ['cle' => 'trust', 'nom' => 'Trust Wallet', 'logo' => asset('images/wallets/trust.webp'), 'voie' => 'envoi', 'rang' => 1],
            ['cle' => 'okx', 'nom' => 'OKX', 'logo' => asset('images/wallets/okx.webp'), 'voie' => 'dapp', 'rang' => 1],
            ['cle' => 'tokenpocket', 'nom' => 'TokenPocket', 'logo' => asset('images/wallets/tokenpocket.webp'), 'voie' => 'dapp', 'rang' => 2],
            ['cle' => 'bitget', 'nom' => 'Bitget', 'logo' => asset('images/wallets/bitget.webp'), 'voie' => 'dapp', 'rang' => 2],
            ['cle' => 'imtoken', 'nom' => 'imToken', 'logo' => asset('images/wallets/imtoken.webp'), 'voie' => 'dapp', 'rang' => 2],
        ],
    ];
    $cryptoDepot['cryptos'] = array_values(array_filter($cryptoDepot['cryptos'], fn ($c) => \App\Services\DepotsCrypto::ouvert($c['code'])));
    // BNB (BNB Chain) et SOL (Solana), 29 sept. 2026 : dès que le portefeuille principal du
    // réseau est réglé (et leur ligne allumée dans les moyens de paiement). Leurs portefeuilles : « dapp » ouvre la page de paiement dans LEUR
    // navigateur (elle paie et ramène sur Tchin) ; « envoi » = l'écran d'envoi de Trust
    // Wallet, rempli ; « pay » = Solana Pay (le portefeuille demande la transaction à Tchin).
    // Logos officiels (MetaMask, Phantom, Solflare : téléchargés avec l'accord de l'utilisateur).
    if (\App\Services\DepotsChaines::ouvert('BNB')) {
        $cryptoDepot['cryptos'][] = ['code' => 'BNB', 'nom' => 'BNB', 'reseau' => 'BNB Chain', 'titre' => 'Combien de BNB ?', 'envoyez' => 'Envoyez vos BNB',
            'logo' => \App\Services\DepotsCrypto::logo('BNB') ?? asset('images/cryptos/bnb.svg'), 'sous' => 'BNB Chain', 'famille' => 'evm',
            'minimum' => \App\Services\DepotsCrypto::minimum('BNB'), 'frais' => \App\Services\DepotsCrypto::tauxDepot($user, 'BNB'),
            'fraisMinimum' => \App\Services\DepotsCrypto::fraisMinimum($user, 'BNB'), 'xof' => \App\Services\DepotsCrypto::xofPar('BNB'),
            'trust' => 'c20000714', 'consigne' => 'Seulement des BNB, sur le réseau BNB Smart Chain (BEP20).',
            'portefeuilles' => [
                ['cle' => 'metamask', 'nom' => 'MetaMask', 'logo' => asset('images/wallets/metamask.svg'), 'voie' => 'dapp', 'rang' => 1],
                // Trust Wallet : son écran d'envoi, rempli (29 sept. 2026 : dans son navigateur,
                // il refusait le virement de notre page ; l'écran d'envoi a marché).
                ['cle' => 'trust', 'nom' => 'Trust Wallet', 'logo' => asset('images/wallets/trust.webp'), 'voie' => 'envoi', 'rang' => 1],
                ['cle' => 'okx', 'nom' => 'OKX', 'logo' => asset('images/wallets/okx.webp'), 'voie' => 'dapp', 'rang' => 1],
                ['cle' => 'bitget', 'nom' => 'Bitget', 'logo' => asset('images/wallets/bitget.webp'), 'voie' => 'dapp', 'rang' => 2],
                ['cle' => 'tokenpocket', 'nom' => 'TokenPocket', 'logo' => asset('images/wallets/tokenpocket.webp'), 'voie' => 'dapp', 'rang' => 2],
            ]];
    }
    if (\App\Services\DepotsChaines::ouvert('SOL')) {
        $cryptoDepot['cryptos'][] = ['code' => 'SOL', 'nom' => 'Solana', 'reseau' => 'Solana', 'titre' => 'Combien de SOL ?', 'envoyez' => 'Envoyez vos SOL',
            'logo' => \App\Services\DepotsCrypto::logo('SOL') ?? asset('images/cryptos/sol.svg'), 'sous' => 'SOL', 'famille' => 'sol',
            'minimum' => \App\Services\DepotsCrypto::minimum('SOL'), 'frais' => \App\Services\DepotsCrypto::tauxDepot($user, 'SOL'),
            'fraisMinimum' => \App\Services\DepotsCrypto::fraisMinimum($user, 'SOL'), 'xof' => \App\Services\DepotsCrypto::xofPar('SOL'),
            'trust' => 'c501', 'consigne' => 'Seulement des SOL, sur le réseau Solana.',
            'portefeuilles' => [
                ['cle' => 'phantom', 'nom' => 'Phantom', 'logo' => asset('images/wallets/phantom.svg'), 'voie' => 'dapp', 'rang' => 1],
                ['cle' => 'trust', 'nom' => 'Trust Wallet', 'logo' => asset('images/wallets/trust.webp'), 'voie' => 'envoi', 'rang' => 1],
                ['cle' => 'solflare', 'nom' => 'Solflare', 'logo' => asset('images/wallets/solflare.svg'), 'voie' => 'pay', 'rang' => 1],
                ['cle' => 'okx', 'nom' => 'OKX', 'logo' => asset('images/wallets/okx.webp'), 'voie' => 'pay', 'rang' => 2],
                ['cle' => 'bitget', 'nom' => 'Bitget', 'logo' => asset('images/wallets/bitget.webp'), 'voie' => 'pay', 'rang' => 2],
            ]];
    }
    // TON (17 oct. 2026) : l'adresse du principal et le commentaire du client (App\Services\DepotsTon) ;
    // le lien ton://transfer ouvre son portefeuille (Tonkeeper, Telegram…) tout rempli.
    if (\App\Services\DepotsTon::ouvert()) {
        // Gram (GRAM), l'ancien Toncoin (renommé le 15 juin 2026), sur le réseau TON.
        $cryptoDepot['cryptos'][] = ['code' => 'GRAM', 'nom' => 'Gram', 'reseau' => 'TON', 'titre' => 'Combien de GRAM ?', 'envoyez' => 'Envoyez vos GRAM',
            'logo' => \App\Services\DepotsCrypto::logo('GRAM') ?? asset('images/cryptos/gram.svg'), 'sous' => 'Réseau TON', 'famille' => 'ton',
            'minimum' => \App\Services\DepotsCrypto::minimum('GRAM'), 'frais' => \App\Services\DepotsCrypto::tauxDepot($user, 'GRAM'),
            'fraisMinimum' => \App\Services\DepotsCrypto::fraisMinimum($user, 'GRAM'), 'xof' => \App\Services\DepotsCrypto::xofPar('GRAM'),
            'consigne' => 'Seulement des GRAM, sur le réseau TON, avec votre commentaire.', 'portefeuilles' => []];
    }
    $logoTchin = \App\Models\Setting::get('logo', config('tchin.logo'));
    // « Toutes les actions » (liste de l'utilisateur, 25 sept. 2026) :
    // [nom, icône du pack (x-fin), action]. Tout s'affiche comme disponible
    // (demandé) ; ce qui n'est pas encore construit le dit au toucher. Le
    // multi-envoi est réservé aux comptes Business (dossier d'identité
    // approuvé en type « business »).
    $business = $verified && \App\Models\KycSubmission::where('user_id', $user->id)
        ->where('status', 'approved')->latest('id')->value('role') === 'business';
    $menu = [
        // 4e : son nom pour l'écran de droite (ordinateur : le menu y est envoyé, sans Alpine).
        ['Déplacer',             'ui-deplacer',             'openTransfer()',   'deplacer'],
        ['Transfert',            'ui-envoyer',              'kOuvrir()',        'transfert'],
        // La carte cadeau (29 sept. 2026) : ses Tchin gagnés sur chaque dépôt.
        ['Cashback',             'money-in-11435454',       'ouvrirCashback()', 'cashback'],
        // « Paiement automatique » en un mot, sur une ligne (demandé).
        ['Prélèvement',          'transaction-11435499',    'ouvrirPrelevements()', 'prelevements'],
    ];
    if ($business) {
        $menu[] = ['Multi-envoi', 'crowdfunding-11435399', 'openMulti()', 'multi'];
    }
    // Les 3 dernières transactions (téléphone), avec leur lien de paiement et
    // leur application API pour les images ; le logo de l'opérateur vient du
    // code du moyen de paiement (→ images/operators).
    // Pas les gains de parrainage (et leur retrait) ni l'épargne : l'utilisateur
    // veut les revoir (25 sept. 2026).
    $txRecentes = $user->transactions()->with(['paymentLink:id,title,logo,kind', 'apiApp:id,name,logo'])
        ->where(fn ($q) => $q->whereNull('type')->orWhereNotIn('type', ['referral_transfer', 'referral_payout', 'savings_in', 'savings_out']))
        ->latest()->take(6)->get();
    $logosOperateurs = collect(config('operators.methods'))->flatten(1)->pluck('img', 'code');
    $drapeaux = collect(config('operators.countries'))->mapWithKeys(fn ($c) => [$c['code'] => asset('images/country/'.$c['flag'])]);
    $nomsPays = collect(config('operators.countries'))->pluck('name', 'code');
    // Les réseaux sociaux (administration « Réseaux sociaux »), proposés à la
    // première visite de l'accueil (demandé le 25 sept. 2026). Mêmes couleurs et
    // mêmes mots que la page Contact et les Paramètres.
    $reseaux = \App\Support\Reseaux::actifs();
    $habillageReseaux = [
        'whatsapp_url'     => ['#25D366', 'WhatsApp'],
        'social_telegram'  => ['#229ED9', 'Telegram'],
        'social_instagram' => ['#E4405F', 'Instagram'],
        'social_facebook'  => ['#1877F2', 'Facebook'],
        'social_youtube'   => ['#FF0000', 'YouTube'],
    ];
    $barre['reseauxCle'] = $reseaux->isNotEmpty() ? 'tchin_reseaux_vu_'.$user->id : null;
    // Les onglets de la barre (28 sept. 2026) : chaque pays, puis « Crypto » quand la crypto
    // est ouverte. Le même ordre que $barre['pays'] (l'index de l'un vaut pour l'autre).
    $portefeuilles = collect($barre['pays'])->map(fn ($p) => ['name' => $p['name'], 'court' => $p['court'], 'flag' => $p['flag']])->all();
    if ($barre['cryptos']) {
        $portefeuilles[] = ['name' => 'Crypto', 'court' => 'Crypto', 'flag' => null];
    }
    // Quatre onglets au plus (3 pays + Crypto) : celui qu'on regarde s'élargit et dit son nom.
    // Au-delà (un ancien pays où il reste de l'argent), les drapeaux seuls, à parts égales :
    // le nom est écrit dans la carte.
    $ongletsNommes = count($portefeuilles) <= 4;
    $ongletActif = $ongletsNommes ? 'grow-[3] bg-brand-50 text-ink' : 'grow bg-brand-50 text-ink';
    // Les bannières des partenaires (admin : /wintg/bannieres), sous la carte.
    $bannieres = \App\Models\Banniere::actives()->get();
    // Toutes les actions : trois carrés et un « + ». Les demandes de paiement
    // en attente : les factures du pack (x-fin invoice-11435427), demandé.
    $toutIcone = '<rect x="3.5" y="3.5" width="7" height="7" rx="2"/><rect x="13.5" y="3.5" width="7" height="7" rx="2"/><rect x="3.5" y="13.5" width="7" height="7" rx="2"/><path d="M17 13.5v7M13.5 17h7"/>';
    // Tant que l'identité n'est pas vérifiée (demandé le 25 sept. 2026) : QR code,
    // dépôt, retrait, demandes de paiement et toutes les actions sauf Transfert
    // portent un cadenas ; les toucher mène à la vérification (28 sept. 2026).
    $bloque = ! $verified;
    $cadenas = '<rect x="5" y="10.5" width="14" height="9.5" rx="2"/><path d="M8 10.5V8a4 4 0 0 1 8 0v2.5"/>';
    $kycLien = route('profil', ['onglet' => 'kyc']);
    // Toucher ce qui est fermé mène à la vérification (28 sept. 2026, demandé), avec un
    // mot à l'arrivée (le toast mis de côté, lu par la page suivante).
    // (Dans une fonction : Alpine refuse une instruction « try » posée telle quelle.)
    $kycClic = "(() => { try { sessionStorage.setItem('tchin_toast', ".\Illuminate\Support\Js::from(json_encode([
        'texte' => $kycStatus === 'pending'
            ? 'Votre vérification est en cours : tout s’ouvre dès qu’elle est validée.'
            : 'Vérifiez votre identité pour ouvrir cette fonction.',
        'genre' => 'info',
    ], JSON_UNESCAPED_UNICODE)).") } catch (_) {} })()";
    // La pastille « cadenas » posée en bas à droite d'un élément bloqué (demandé) :
    // l'icône de l'élément reste affichée normalement.
    $pastilleCadenas = fn (string $ring, string $place, bool $petite = false) => '<span aria-hidden="true" class="pointer-events-none absolute '.$place.' z-[3] grid '
        .($petite ? 'h-[0.8485rem] w-[0.8485rem]' : 'h-[1.0909rem] w-[1.0909rem]').' place-items-center rounded-full bg-brand-500 text-ink ring-2 '.$ring.'">'
        .'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" class="'
        .($petite ? 'h-[0.5455rem] w-[0.5455rem]' : 'h-[0.6667rem] w-[0.6667rem]').'">'.$cadenas.'</svg></span>';
    // Sur une ligne (les cadenas disent déjà ce qui est fermé).
    $kycTexte = match ($kycStatus) {
        'pending'  => 'Vérification en cours',
        'rejected' => 'Vérification refusée : réessayer',
        default    => 'Vérifier mon identité',
    };
    $qrIcone = '<rect x="4" y="4" width="6" height="6" rx="1"/><rect x="14" y="4" width="6" height="6" rx="1"/><rect x="4" y="14" width="6" height="6" rx="1"/><path d="M14 14h2v2h-2zM18 14h2M14 18h2M18 18h2v2M18 16v2"/>';

    // Détail d'une transaction (pour la bottomsheet)
    $money = fn ($n) => number_format((int) $n, 0, ',', ' ').' FCFA';
    // Le nom de l'opérateur : certains retraits n'ont gardé que le code du
    // moyen de paiement (« orange-money-burkina ») ; on affiche alors son nom.
    $nomsOperateurs = collect(config('operators.methods'))->flatten(1)->pluck('name', 'code');
    $nomOperateur = fn ($tx) => ($tx->method_name && $tx->method_name !== $tx->method)
        ? $tx->method_name : ($nomsOperateurs[$tx->method] ?? ($tx->method_name ?: '—'));
    // Sens de l'opération : ce qui entre sur le solde vs ce qui en sort.
    $incoming = ['payment', 'payin', 'deposit', 'transfer_in', 'referral_transfer', 'savings_out'];
    $txData = fn ($tx) => [
        'method'  => $nomOperateur($tx),
        'amount'  => $money($tx->amount),
        'fee'     => $money($tx->fee),
        'net'     => $money($tx->net),
        'hasFee'  => (int) $tx->fee > 0,
        'dir'     => in_array($tx->type ?? 'payment', $incoming, true) ? 'in' : 'out',
        'country' => $tx->country ?: '—',
        'status'  => $tx->status,
        'type'    => match ($tx->type ?? 'payment') { 'payout' => 'Retrait', 'transfer' => 'Déplacement', 'transfer_out' => 'Envoi', 'transfer_in' => 'Reçu', 'deposit' => 'Recharge', 'referral_transfer' => 'Gains de parrainage', 'referral_payout' => 'Retrait de gains', 'savings_in' => 'Dépôt sur l’épargne', 'savings_out' => 'Retrait de l’épargne', default => 'Paiement' },
        'date'    => $tx->created_at->fuseau()->format('d/m/Y à H:i'),
        'name'    => $tx->customer_name ?: '—',
        'email'   => $tx->customer_email ?: '—',
        'phone'   => $tx->customer_phone ?: '—',
        'token'   => $tx->provider_token ?: '—',
        'env'     => $tx->env === 'sandbox' ? 'Test' : 'Live',
    ];
    // Pays + soldes + indicatifs pour les bottomsheets transfert / retrait
    $dialMap = collect(config('operators.countries'))->pluck('dial', 'code');
    $xafCountries = config('tchin.xaf_countries', ['CM']);
    $transferCountries = collect($countries)->map(fn ($c) => [
        'code' => $c['code'], 'name' => $c['name'],
        'flag' => asset('images/country/'.$c['flag']),
        'balance' => $c['balance'],
        'dial' => $dialMap[$c['code']] ?? '',
        // Zone monétaire : xaf (Cameroun/CEMAC) ou xof (UEMOA). Pas de transfert/retrait inter-zone.
        'zone' => in_array($c['code'], $xafCountries, true) ? 'xaf' : 'xof',
    ])->values()->all();
    // Moyens de retrait par pays (opérateurs actifs)
    $retraitMethods = [];
    foreach (config('operators.methods') as $cc => $list) {
        $retraitMethods[$cc] = collect($list)->where('active', true)->map(fn ($m) => [
            'code' => $m['code'], 'name' => $m['name'], 'img' => asset('images/operators/'.$m['img']),
            'flow' => $m['flow'] ?? 'push',
            'hint' => $m['otp_hint'] ?? null,
            // Un retrait est un versement, une recharge est un encaissement :
            // deux canaux distincts chez le fournisseur, qui tombent séparément.
            'versement'    => \App\Services\OperatorStatus::availableForPayout($m['code']),
            'encaissement' => \App\Services\OperatorStatus::available($m['code'], true),
        ])->values()->all();
    }
    /* La recharge Mobile Money (26 sept. 2026) : pays → réseau → numéro + montant.
       Par pays, les réseaux actifs qui ENCAISSENT (payment_methods.payin), avec
       leur taux en base (payin_fee) : les frais s'ajoutent au montant rechargé.
       Un pays sans réseau reste affiché, mais grisé. Togo, Bénin, Mali d'abord. */
    $encaissent = \App\Models\PaymentMethod::where('type', 'mobile_money')->where('active', true)->where('payin', true)
        ->get()->keyBy(fn ($m) => $m->country.'|'.$m->code);
    // Le retrait en TRON (fenêtre Retrait, choix « Crypto ») : les frais sont PRIS
    // DANS le montant (App\Services\RetraitsCrypto) : 1 % (en base) + le réseau
    // + 5 % ; une adresse jamais activée : son activation + 5 % en plus.
    // Les 4 cryptos (2 oct. 2026) : USDT (TRC-20), TRX, BNB, SOL — retraits automatiques, 1 %
    // (en base) + le vrai coût du réseau + 5 % : fixe pour le TRX, DEVIS selon l'adresse pour
    // les autres (App\Services\RetraitsChaines). Ouvertes : clé du portefeuille + ligne allumée.
    $cryptosRetrait = [];
    // GRAM (17 oct. 2026) : réseau TON, depuis le portefeuille principal, avec un commentaire facultatif.
    foreach (['USDT', 'TRX', 'BNB', 'SOL', 'GRAM'] as $code) {
        $chaine = $code !== 'TRX';
        $actif = $cryptoActif && ($chaine ? \App\Services\RetraitsChaines::ouvert($code) : \App\Services\RetraitsCrypto::actif());
        $famille = ['USDT' => 'tron', 'TRX' => 'tron', 'BNB' => 'evm', 'SOL' => 'sol', 'GRAM' => 'ton'][$code];
        $cryptosRetrait[] = [
            'code'         => $code,
            'nom'          => ['USDT' => 'USDT', 'TRX' => 'TRON', 'BNB' => 'BNB', 'SOL' => 'Solana', 'GRAM' => 'Gram'][$code],
            'sous'         => ['USDT' => 'TRC-20', 'TRX' => 'TRX', 'BNB' => 'BNB Chain', 'SOL' => 'SOL', 'GRAM' => 'Réseau TON'][$code],
            // Le réseau qui prend les frais (l'USDT TRC-20 se paie en énergie TRON).
            'reseauCourt'  => ['USDT' => 'TRON', 'TRX' => 'TRON', 'BNB' => 'BNB Chain', 'SOL' => 'Solana', 'GRAM' => 'TON'][$code],
            'reseau'       => ['USDT' => 'TRON (TRC-20)', 'TRX' => 'TRON', 'BNB' => 'BNB Smart Chain (BEP20)', 'SOL' => 'Solana', 'GRAM' => 'TON'][$code],
            'famille'      => $famille,
            'logo'         => \App\Services\DepotsCrypto::logo($code) ?? asset('images/cryptos/'.strtolower($code).'.svg'),
            'actif'        => $actif,
            'solde'        => $cryptoActif ? \App\Support\Cryptos::solde($user, $code) : 0,
            'minimum'      => $chaine ? \App\Services\RetraitsChaines::DEVISES[$code]['minimum'] : \App\Services\RetraitsCrypto::MINIMUM,
            'recuMinimum'  => $chaine ? \App\Services\RetraitsChaines::DEVISES[$code]['recu_minimum'] : \App\Services\RetraitsCrypto::RECU_MINIMUM,
            'frais'        => $chaine ? \App\Services\RetraitsChaines::tauxFrais($user, $code) : \App\Services\RetraitsCrypto::tauxFrais($user),
            'fraisMinimum' => $chaine ? 0 : \App\Services\RetraitsCrypto::fraisMinimum($user),
            // Le réseau : fixe pour le TRX (0,2814), sinon le devis de l'adresse (null ici).
            'reseauFixe'   => $chaine ? null : \App\Services\RetraitsCrypto::reseau(),
            'activation'   => $chaine ? 0 : \App\Services\RetraitsCrypto::activation(),
            'placeholder'  => ['tron' => 'T…', 'evm' => '0x…', 'sol' => 'Adresse Solana', 'ton' => 'UQ… ou EQ…'][$famille],
            'explorateur'  => ['tron' => 'Tronscan', 'evm' => 'BscScan', 'sol' => 'Solscan', 'ton' => 'Tonviewer'][$famille],
            'xof'          => \App\Services\DepotsCrypto::xofPar($code),
            'recentes'     => $cryptoActif ? ($chaine ? \App\Services\RetraitsChaines::adressesRecentes($user->id, $code) : \App\Services\RetraitsCrypto::adressesRecentes($user->id)) : [],
        ];
    }
    $cryptoRetrait = [
        'actif'        => collect($cryptosRetrait)->contains('actif', true),
        'cryptos'      => $cryptosRetrait,
        'solde'        => $trx ?? 0,
        'minimum'      => \App\Services\RetraitsCrypto::MINIMUM,
        'recuMinimum'  => \App\Services\RetraitsCrypto::RECU_MINIMUM,
        'frais'        => \App\Services\RetraitsCrypto::tauxFrais($user),
        'fraisMinimum' => \App\Services\RetraitsCrypto::fraisMinimum($user),
        'reseau'       => \App\Services\RetraitsCrypto::reseau(),
        'activation'   => \App\Services\RetraitsCrypto::activation(),
        'recentes'     => $cryptoActif ? \App\Services\RetraitsCrypto::adressesRecentes($user->id) : [],
        'route'        => route('crypto.retrait'),
        'routeDefi'    => route('crypto.retrait.defi'),
        'routeAdresse' => route('crypto.retrait.adresse'),
        'routeEtat'    => route('crypto.retrait.etat', ['jeton' => '00000000-0000-0000-0000-000000000000']),
    ];
    // Le retrait Mobile Money (26 sept. 2026) : le solde → le pays où recevoir (même
    // zone) → le numéro (le réseau est reconnu) et le montant. Frais PRIS DANS le
    // montant : taux du réseau en base (payout_fee) ou frais personnalisés.
    $versent = \App\Models\PaymentMethod::where('type', 'mobile_money')->where('active', true)->where('payout', true)
        ->get()->keyBy(fn ($m) => $m->country.'|'.$m->code);
    $fraisPersoRetrait = \App\Models\FraisMarchand::taux($user->id, 'retrait_mobile_money');
    $argentRetrait = [
        'pays' => collect($transferCountries)->map(fn ($c) => [
            'code' => $c['code'], 'name' => $c['name'], 'flag' => $c['flag'], 'dial' => $c['dial'], 'zone' => $c['zone'],
            'solde' => (int) $c['balance'],
            // On ne verse que dans un pays où Tchin travaille : l'argent d'un ancien
            // pays part vers un pays actif de la même zone.
            'moyens' => collect(\App\Support\Pays::actif($c['code']) ? config('operators.methods.'.$c['code'], []) : [])->where('active', true)
                ->filter(fn ($m) => isset($versent[$c['code'].'|'.$m['code']]))
                ->map(fn ($m) => [
                    'code' => $m['code'], 'name' => $m['name'], 'img' => asset('images/operators/'.$m['img']),
                    'frais' => $fraisPersoRetrait ?? round((float) ($versent[$c['code'].'|'.$m['code']]->payout_fee ?? 3.5) / 100, 5),
                    'dispo' => \App\Services\OperatorStatus::availableForPayout($m['code']),
                    'min'   => \App\Services\RetraitsArgent::minimumNet($m['code']),
                ])->values()->all(),
        ])->values()->all(),
        'min'       => \App\Services\RetraitsArgent::MINIMUM,
        'max'       => \App\Services\RetraitsArgent::MAXIMUM,
        'netMin'    => \App\Services\RetraitsArgent::NET_MINIMUM,
        // Vers un autre pays : le transfert entre soldes (réglage de l'admin, en %).
        'transfert' => \App\Support\Tarifs::transfertSoldes(),
        'route'     => route('retrait.argent'),
        'routeDefi' => route('retrait.argent.defi'),
        'routeEtat' => route('retrait.argent.etat', ['jeton' => '00000000-0000-0000-0000-000000000000']),
        'numeros'   => \App\Support\NumerosMobile::PLAN,
    ];
    // Le Tchin PIN (ou la biométrie) avant chaque retrait (30 sept. 2026) : s'il n'en a pas
    // encore, la fenêtre le lui fait créer, puis le retrait continue.
    $pinRetrait = [
        'defini' => \App\Support\TchinPin::defini($user),
        'creer'  => route('securite.pin'),
        'uid'    => $user->id,
    ];
    // Le multi-envoi (27 sept. 2026, comptes Business) : réseaux, frais et plans de
    // numérotation du retrait (wr / xr) ; ici seulement ses routes.
    $multiEnvoi = [
        'route'     => route('envoi.multiple'),
        'routeEtat' => route('envoi.multiple.etat', ['jeton' => '00000000-0000-0000-0000-000000000000']),
        'routeDevis' => route('envoi.multiple.devis'),
        'routeDefi'  => route('envoi.multiple.defi'),
        // Les transferts entre soldes qui couvrent un envoi : le tarif de l'admin (en %).
        'transfert' => \App\Support\Tarifs::transfertSoldes(),
        'max'       => \App\Services\EnvoisMultiples::MAX_LIGNES,
        'pays'      => \App\Support\Pays::actif($user->country) ? $user->country : 'TG',
    ];
    $fraisPersoMm = \App\Models\FraisMarchand::taux($user->id, 'depot_mobile_money');
    $argentDepot = [
        // On ne recharge que depuis un pays où Tchin travaille.
        'pays' => collect($transferCountries)->filter(fn ($c) => \App\Support\Pays::actif($c['code']))
            ->sortBy(fn ($c) => array_search($c['code'], ['TG', 'BJ', 'ML']) === false ? 9 : array_search($c['code'], ['TG', 'BJ', 'ML']))
            ->map(fn ($c) => [
                'code' => $c['code'], 'name' => $c['name'], 'flag' => $c['flag'], 'dial' => $c['dial'], 'zone' => $c['zone'],
                'moyens' => collect(config('operators.methods.'.$c['code'], []))->where('active', true)
                    ->filter(fn ($m) => isset($encaissent[$c['code'].'|'.$m['code']]))
                    ->map(fn ($m) => [
                        'code' => $m['code'], 'name' => $m['name'], 'img' => asset('images/operators/'.$m['img']),
                        'flow' => $m['flow'] ?? 'push', 'hint' => $m['otp_hint'] ?? null, 'ussd' => $m['ussd'] ?? null,
                        // Ses frais personnalisés s'il en a (administration), sinon le taux du réseau.
                        'frais' => $fraisPersoMm ?? round((float) $encaissent[$c['code'].'|'.$m['code']]->payin_fee / 100, 4),
                        'dispo' => \App\Services\OperatorStatus::available($m['code'], true),
                    ])->values()->all(),
            ])->values()->all(),
        'min'       => \App\Http\Controllers\DepositController::MINIMUM,
        'max'       => \App\Http\Controllers\DepositController::MAXIMUM,
        'devise'    => $barre['devise'],
        'taux'      => $taux['taux'],
        'route'     => route('depot'),
        'routeEtat' => route('depot.etat', ['token' => '__T__']),
        'routeConfirmer' => route('depot.confirmer', ['token' => '__T__']),
        // Depuis un autre pays : les frais de transfert entre ses soldes (réglage, en %).
        'transfert' => \App\Support\Tarifs::transfertSoldes(),
        // Pour dire tout de suite si le numéro est bien un numéro du réseau choisi.
        'numeros'   => \App\Support\NumerosMobile::PLAN,
    ];
    // Le transfert Mobile Money → Mobile Money (27 sept. 2026, App\Services\Transferts) : par
    // pays UEMOA, TOUS les réseaux actifs, avec ce qu'ils savent faire (payer / recevoir) et
    // leurs frais (encaissement du réseau qui paie + versement du réseau qui reçoit) ;
    // l'historique du marchand. Pas le Cameroun (autre monnaie).
    $paysTransfert = \App\Services\Transferts::pays();
    $transfertArgent = [
        'pays' => collect($transferCountries)->filter(fn ($c) => in_array($c['code'], $paysTransfert, true))
            ->sortBy(fn ($c) => array_search($c['code'], ['TG', 'BJ', 'CI', 'SN', 'BF', 'ML']))
            ->map(fn ($c) => [
                'code' => $c['code'], 'name' => $c['name'], 'flag' => $c['flag'], 'dial' => $c['dial'],
                'moyens' => collect(config('operators.methods.'.$c['code'], []))->where('active', true)
                    ->map(fn ($m) => [
                        'code' => $m['code'], 'name' => $m['name'], 'img' => asset('images/operators/'.$m['img']),
                        'flow' => $m['flow'] ?? 'push', 'hint' => $m['otp_hint'] ?? null,
                        'paie'   => isset($encaissent[$c['code'].'|'.$m['code']]) && $m['code'] !== 'wizall-senegal'
                                    && \App\Services\OperatorStatus::available($m['code'], true),
                        'recoit' => isset($versent[$c['code'].'|'.$m['code']]) && \App\Services\OperatorStatus::availableForPayout($m['code']),
                        'tauxDe'   => $fraisPersoMm ?? round((float) optional($encaissent[$c['code'].'|'.$m['code']] ?? null)->payin_fee / 100, 5),
                        'tauxVers' => $fraisPersoRetrait ?? round((float) optional($versent[$c['code'].'|'.$m['code']] ?? null)->payout_fee / 100, 5),
                        'min' => \App\Services\RetraitsArgent::minimumNet($m['code']),
                    ])->values()->all(),
            ])->values()->all(),
        'min'        => \App\Services\Transferts::MINIMUM,
        'max'        => \App\Services\Transferts::MAXIMUM,
        'maxJour'    => \App\Services\Transferts::MAX_JOUR,
        'fait'       => \App\Services\Transferts::faitAujourdhui($user),
        'paysCompte' => $user->country,
        'route'      => route('transfert.argent'),
        'routeEtat'  => route('transfert.argent.etat', ['jeton' => '00000000-0000-0000-0000-000000000000']),
        'routeHistorique' => route('transfert.argent.historique'),
        'numeros'    => \App\Support\NumerosMobile::PLAN,
        'historique' => \App\Services\Transferts::historique($user, 20),
        'recents'    => \App\Services\Transferts::recents($user),
        'routeMaintenant' => route('transfert.argent.maintenant', ['jeton' => '00000000-0000-0000-0000-000000000000']),
        'routeAnnuler'    => route('transfert.argent.annuler', ['jeton' => '00000000-0000-0000-0000-000000000000']),
    ];
    // Taux de frais de recharge (dépôt) par pays = grille d'encaissement au volume mensuel actuel du marchand.
    $payinVolume  = \App\Services\FeeSchedule::monthlyPayinVolume($user->id);
    $depositRates = [];
    foreach (collect(config('operators.countries'))->pluck('code') as $cc) {
        $depositRates[$cc] = \App\Services\FeeSchedule::payinRate($cc, $payinVolume);
    }
@endphp

<x-layouts.app title="Tableau de bord">
    <style>.no-scrollbar::-webkit-scrollbar{display:none}.no-scrollbar{-ms-overflow-style:none;scrollbar-width:none}</style>

    {{-- Retour depuis un paiement externe (Wave, Orange Money, Djamo). --}}
    @if (request('status') === 'success')
        <div class="mb-4 rounded-2xl border border-brand-300 bg-brand-100 px-4 py-3 text-sm">
            Paiement validé. Votre solde est crédité dès que l'opérateur nous confirme l'opération — cela prend quelques instants.
        </div>
    @elseif (request('status') === 'cancel')
        <div class="mb-4 rounded-2xl border border-ink/15 bg-white px-4 py-3 text-sm">
            Recharge annulée. Aucun montant n'a été débité.
        </div>
    @endif
    {{-- L'écran de droite (ordinateur large) ouvert pour le dépôt ou le retrait : sur la couche
         transparente posée sur l'écran (components/colonne-ecran, data-dessus), seulement la
         fenêtre, qui monte du bas par-dessus ce que l'écran affiche (2 oct. 2026). --}}
    <script>try { const q = new URLSearchParams(window.location.search); if (document.documentElement.classList.contains('ecran') && (q.get('depot') === '1' || q.get('retrait') === '1' || q.get('feuille') === '1')) { document.documentElement.classList.add('feuille-seule') } } catch (_) {}</script>
    <style>
        html.feuille-seule, html.feuille-seule body { background: transparent !important; }
        html.feuille-seule body > .motif { background: transparent !important; }
        html.feuille-seule [data-dash] > :not([data-feuille]) { display: none !important; }
        html.feuille-seule main[data-principal] { padding: 0 !important; }
        @keyframes rp-secoue { 0%, 100% { transform: translateX(0) } 20%, 60% { transform: translateX(-6%) } 40%, 80% { transform: translateX(6%) } }
        .rp-secoue { animation: rp-secoue .35s ease-in-out; }
    </style>
    {{-- La santé des réseaux en direct : relue toutes les 30 s, les réseaux en panne se grisent partout. --}}
    <x-reseaux-direct />
    <div data-dash class="mx-auto max-w-md lg:max-w-6xl" x-on:tchin-reseaux.window="reseauxAppliquer($event.detail)" x-on:tchin-action.window="ecranAction($event.detail)" x-data="dashActions({ countries: @js($transferCountries), methods: @js($retraitMethods), depositRates: @js($depositRates), feeTransfer: {{ \App\Support\Tarifs::transfertSoldes() / 100 }}, feeWithdraw: {{ \App\Models\FraisMarchand::taux($user->id, 'retrait_mobile_money') ?? config('tchin.withdraw_fee', 0.035) }}, feeUserSend: {{ config('tchin.user_transfer_fee', 0) }}, minWithdraw: {{ (int) config('tchin.withdraw_min_amount', 500) }}, minSend: {{ (int) config('tchin.user_send_min', 100) }}, minMove: {{ (int) config('tchin.transfer_min', 500) }}, csrf: '{{ csrf_token() }}', demandes: @js($demandesDash), promoDepot: @js($promoDepot), promoTaux: {{ \App\Services\Promo::taux() }}, crypto: @js($cryptoDepot), argent: @js($argentDepot), retraitCrypto: @js($cryptoRetrait), retraitArgent: @js($argentRetrait), pinRetrait: @js($pinRetrait), multi: @js($multiEnvoi), transfertArgent: @js($transfertArgent) })">
        {{-- ===== L'ACCUEIL (croquis du 25 sept. 2026 ; le 28 sept. : les soldes en onglets,
             la crypto, et le bureau en deux colonnes) =====
             Téléphone : la barre devise · soldes · QR code ; puis UNE carte, le solde choisi,
             dans la devise choisie, à masquer d'un geste, avec Dépôt · menu · Retrait et les
             demandes de paiement ; les bannières ; les dernières transactions.
             Ordinateur : la même chose, en deux colonnes (demandé : « qui se rapproche du
             mobile mais adapté au PC ») — à gauche la barre, la carte et les bannières ; à
             droite les transactions (les tuiles des soldes et les liens de paiement ont été
             retirés le même jour, demandé). Tout en rem. --}}
        <div x-data="accueilMobile(@js($barre))" x-on:keydown.escape.window="feuille = null" x-on:tchin-feuille-action.window="actionFeuille($event.detail)"
             class="lg:grid lg:grid-cols-[minmax(0,1.2fr)_minmax(0,1fr)] lg:items-start lg:gap-x-8">
            <div class="min-w-0">

                {{-- La barre --}}
                <div>
                    {{-- Trois formes à l'encre reliées par un col, creusé par deux disques
                         couleur de page (comme la banque et Letou dans la barre du bas).
                         À 375 px : hauteur 44, écart 8, col de 22 au plus étroit. --}}
                    <div class="relative flex h-11 items-center gap-[0.4848rem] overflow-hidden">
                        <span class="pointer-events-none absolute left-[2.9091rem] top-1/2 h-[1.8182rem] w-[3.1515rem] -translate-x-1/2 -translate-y-1/2 bg-ink" aria-hidden="true"></span>
                        <span class="motif pointer-events-none absolute left-[2.9091rem] top-[calc(50%-1.5289rem)] z-[1] h-[1.7245rem] w-[1.7245rem] -translate-x-1/2 -translate-y-1/2 rounded-full" aria-hidden="true"></span>
                        <span class="motif pointer-events-none absolute left-[2.9091rem] top-[calc(50%+1.5289rem)] z-[1] h-[1.7245rem] w-[1.7245rem] -translate-x-1/2 -translate-y-1/2 rounded-full" aria-hidden="true"></span>
                        <span class="pointer-events-none absolute right-[2.9091rem] top-1/2 h-[1.8182rem] w-[3.1515rem] -translate-y-1/2 translate-x-1/2 bg-ink" aria-hidden="true"></span>
                        <span class="motif pointer-events-none absolute right-[2.9091rem] top-[calc(50%-1.5289rem)] z-[1] h-[1.7245rem] w-[1.7245rem] -translate-y-1/2 translate-x-1/2 rounded-full" aria-hidden="true"></span>
                        <span class="motif pointer-events-none absolute right-[2.9091rem] top-[calc(50%+1.5289rem)] z-[1] h-[1.7245rem] w-[1.7245rem] -translate-y-1/2 translate-x-1/2 rounded-full" aria-hidden="true"></span>

                        <button type="button" x-on:click="ouvrirFeuille('devise')" aria-label="Choisir la devise"
                                class="relative z-[2] grid h-11 w-11 shrink-0 place-items-center rounded-full bg-ink text-brand-50 transition-colors hover:text-brand-300">
                            <span x-text="symbole()" x-bind:class="symbole().length > 1 ? 'text-[0.6667rem] tracking-wide' : 'text-lg'">{{ $barre['devises'][$barre['devise']]['symbole'] }}</span>
                        </button>

                        {{-- Les soldes en onglets (28 sept. 2026 : « vu que c'est juste 3 pays, trouve
                             une meilleure façon » ; avant : les flèches ‹ › et le glisser). Tous visibles,
                             un toucher suffit : celui qu'on regarde s'élargit, crème, avec son nom ; les
                             autres gardent leur drapeau. « Crypto » à la fin (USDT, TRX, BNB, SOL). --}}
                        <div class="relative z-[2] flex h-11 min-w-0 flex-1 items-stretch gap-[0.1818rem] rounded-full bg-ink p-[0.2424rem]"
                             role="tablist" aria-label="Vos soldes">
                            @foreach ($portefeuilles as $i => $p)
                                <button type="button" role="tab" x-on:click="choisir({{ $i }})" aria-label="{{ $p['name'] }}" title="{{ $p['name'] }}"
                                        x-bind:aria-selected="(index === {{ $i }}).toString()"
                                        x-bind:class="{ '{{ $ongletActif }}': index === {{ $i }}, 'grow text-brand-50 hover:bg-white/10': index !== {{ $i }} }"
                                        @class([
                                            'flex min-w-0 basis-0 items-center justify-center gap-[0.3636rem] overflow-hidden rounded-full px-[0.3636rem] transition-[flex-grow,background-color,color] duration-300 ease-out',
                                            $ongletActif => $i === $barre['depart'],
                                            'grow text-brand-50 hover:bg-white/10' => $i !== $barre['depart'],
                                        ])>
                                    @if ($p['flag'])
                                        <img src="{{ $p['flag'] }}" alt="" class="h-[1.0909rem] w-[1.5273rem] shrink-0 rounded-[0.1818rem] object-cover">
                                    @else
                                        <x-fin name="bitcoin-11435400" class="h-[1.2121rem] w-[1.2121rem] shrink-0" />
                                    @endif
                                    @if ($ongletsNommes)
                                        <span x-show="index === {{ $i }}" @if ($i !== $barre['depart']) x-cloak @endif class="min-w-0 truncate text-[0.7879rem]">{{ $p['court'] }}</span>
                                    @endif
                                </button>
                            @endforeach
                        </div>

                        @if ($bloque)
                            <a href="{{ $kycLien }}" x-on:click="{{ $kycClic }}" aria-label="QR code : vérifiez votre identité pour l’ouvrir"
                                  class="relative z-[2] grid h-11 w-11 shrink-0 place-items-center rounded-full bg-ink text-brand-50">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5">{!! $qrIcone !!}</svg>
                                {!! $pastilleCadenas('ring-ink', 'bottom-[0.0606rem] right-[0.0606rem]') !!}
                            </a>
                        @else
                        <button type="button" x-on:click="ouvrirQr()" aria-label="Mon QR code"
                                class="relative z-[2] grid h-11 w-11 shrink-0 place-items-center rounded-full bg-ink text-brand-50 transition-colors hover:text-brand-300">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5">{!! $qrIcone !!}</svg>
                        </button>
                        @endif
                    </div>

                </div>

                {{-- ===== LA CARTE : le solde de l'onglet choisi (un pays, ou la crypto) ===== --}}
                <div class="mt-2 rounded-[2rem] bg-ink p-5 text-brand-50 shadow-card">
                    {{-- Le solde regardé à gauche (plus de pastille TRX à droite : la crypto a son
                         onglet) ; le solde seul sur la ligne suivante, le chiffre en grand et la
                         devise en petit. --}}
                    <div class="flex h-8 items-center justify-between gap-3">
                        <p x-show="!estCrypto()" class="flex min-w-0 items-center gap-1.5 text-[0.7273rem] text-brand-50/55">
                            <img x-bind:src="drapeau()" src="{{ $barre['pays'][$barre['depart']]['flag'] }}" alt="" class="h-3.5 w-5 shrink-0 rounded-sm object-cover">
                            <span class="truncate">Solde · <span x-text="nomActif()">{{ $barre['pays'][$barre['depart']]['name'] }}</span></span>
                        </p>
                        @if ($barre['cryptos'])
                            {{-- L'onglet Crypto : une crypto à la fois, la carte garde la taille d'un pays.
                                 Le choix, en haut de la carte : une pastille par crypto, son logo ET son
                                 nom, pour celle qu'on regarde ; les autres, leur logo seul (17 oct. 2026 : cinq cryptos avec TON). Avant :
                                 28 sept. 2026) ; celle qu'on regarde est crème, comme les onglets. --}}
                            <div x-show="estCrypto()" x-cloak class="flex min-w-0 flex-1 items-center gap-[0.3636rem]" role="tablist" aria-label="Vos cryptos">
                                @foreach ($barre['cryptos'] as $k => $c)
                                    <button type="button" role="tab" x-on:click="cryptoIndex = {{ $k }}" aria-label="{{ $c['nom'] }}"
                                            x-bind:aria-selected="(cryptoIndex === {{ $k }}).toString()"
                                            x-bind:class="{ 'bg-brand-50 text-ink': cryptoIndex === {{ $k }}, 'bg-white/10 text-brand-50 hover:bg-white/20': cryptoIndex !== {{ $k }} }"
                                            @class(['flex h-8 shrink-0 items-center gap-[0.2424rem] rounded-full p-[0.2424rem] transition-all',
                                                    'bg-brand-50 text-ink' => $k === 0, 'bg-white/10 text-brand-50 hover:bg-white/20' => $k !== 0])>
                                        <img src="{{ $c['logo'] }}" alt="" class="h-[1.4545rem] w-[1.4545rem] shrink-0 rounded-full object-cover">
                                        <span x-show="cryptoIndex === {{ $k }}" @if ($k !== 0) x-cloak @endif class="whitespace-nowrap text-[0.6667rem]" style="padding-right: .303rem">{{ $c['code'] }}</span>
                                    </button>
                                @endforeach
                            </div>
                        @endif
                        {{-- Le cashback, en haut à droite de la carte (17 oct. 2026), et le TPE collé à lui. --}}
                        <div class="flex shrink-0 items-center gap-1.5">
                        @if ($bloque)
                            <a href="{{ $kycLien }}" x-on:click="{{ $kycClic }}" aria-label="Cashback : vérifiez votre identité pour l’ouvrir"
                               class="relative grid h-8 w-8 shrink-0 place-items-center rounded-full bg-white/10 text-brand-50 ring-1 ring-white/15">
                                <x-fin name="money-in-11435454" class="h-[1.0909rem] w-[1.0909rem]" />
                                {!! $pastilleCadenas('ring-ink', '-bottom-[0.1212rem] -right-[0.1212rem]') !!}
                            </a>
                        @else
                            {{-- Les cartes à gratter en attente : une pastille rouge avec leur nombre (17 oct. 2026). --}}
                            @php $cartesAGratter = \App\Models\Cashback::where('user_id', $user->id)->whereNull('gratte_le')->count(); @endphp
                            <button type="button" x-on:click="ouvrirCashback()" aria-label="Cashback{{ $cartesAGratter ? ' : '.$cartesAGratter.' carte'.($cartesAGratter > 1 ? 's' : '').' à gratter' : '' }}" title="Cashback"
                                    class="relative grid h-8 w-8 shrink-0 place-items-center rounded-full bg-white/10 text-brand-50 ring-1 ring-white/15 transition-colors hover:bg-white/20">
                                <x-fin name="money-in-11435454" class="h-[1.0909rem] w-[1.0909rem]" />
                                @if ($cartesAGratter)
                                    <span class="absolute -right-1 -top-1 grid h-[1.0909rem] min-w-[1.0909rem] place-items-center rounded-full bg-red-600 text-[0.5455rem] leading-none text-white ring-2 ring-ink" style="padding: 0 .2424rem">{{ $cartesAGratter > 9 ? '9+' : $cartesAGratter }}</span>
                                @endif
                            </button>
                            {{-- Le TPE (20 oct. 2026, comptes Business) : encaisser par visage. --}}
                            @if ($business)
                                <button type="button" x-on:click="ouvrirTpe()" aria-label="Encaisser par visage" title="TPE : paiement par visage"
                                        class="relative grid h-8 w-8 shrink-0 place-items-center rounded-full bg-white/10 text-brand-50 ring-1 ring-white/15 transition-colors hover:bg-white/20">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-[1.0909rem] w-[1.0909rem]"><path d="M4 8V6a2 2 0 0 1 2-2h2M16 4h2a2 2 0 0 1 2 2v2M20 16v2a2 2 0 0 1-2 2h-2M8 20H6a2 2 0 0 1-2-2v-2"/><circle cx="9.5" cy="10" r=".7" fill="currentColor"/><circle cx="14.5" cy="10" r=".7" fill="currentColor"/><path d="M9.5 15c1.4 1.2 3.6 1.2 5 0"/></svg>
                                </button>
                            @endif
                        @endif
                        </div>
                    </div>
                    <div class="mt-3 flex items-center gap-2">
                        <p class="min-w-0 truncate leading-none tracking-tight">
                            <span class="text-[2.25rem]" x-text="masque ? '••••••' : grand().n"></span>
                            <span x-show="!masque" class="text-base text-brand-300" x-text="grand().u"></span>
                        </p>
                        <button type="button" x-on:click="basculerMasque()" x-bind:aria-label="masque ? 'Afficher le solde' : 'Masquer le solde'"
                                class="grid h-8 w-8 shrink-0 place-items-center rounded-full text-brand-50/60 transition-colors hover:bg-white/10 hover:text-brand-50">
                            <svg x-show="!masque" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5"><path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg x-show="masque" x-cloak viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5"><path d="M10.6 5.6A10 10 0 0 1 12 5.5c6 0 9.5 6.5 9.5 6.5a17 17 0 0 1-2.8 3.6M6.6 6.6C3.9 8.4 2.5 12 2.5 12S6 18.5 12 18.5c1.9 0 3.5-.6 4.9-1.5M9.9 9.9a3 3 0 0 0 4.2 4.2M3 3l18 18"/></svg>
                        </button>
                    </div>
                    {{-- Toujours à sa place (invisible quand il n'y a rien à dire) : la carte d'un pays
                         et celle d'une crypto ont la même hauteur, rien ne saute en changeant d'onglet. --}}
                    <p x-bind:class="{ invisible: !voirApprox() }" class="invisible mt-1.5 h-[1.0909rem] truncate text-[0.7273rem] leading-[1.0909rem] text-brand-50/50" x-text="voirApprox() ? approx() : ''"></p>
                    @if ($bloque)
                        {{-- Tant que l'identité n'est pas vérifiée : le chemin vers la vérification. --}}
                        <a href="{{ $kycLien }}" class="mt-4 flex items-center gap-2.5 rounded-full bg-brand-500 py-[0.3636rem] pl-[0.3636rem] pr-3.5 text-ink transition-colors hover:bg-brand-300">
                            <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-ink text-brand-50"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4">{!! $cadenas !!}</svg></span>
                            <span class="min-w-0 flex-1 truncate text-sm">{{ $kycTexte }}</span>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 shrink-0"><path d="m9.5 6 6 6-6 6"/></svg>
                        </a>
                    @endif


                    {{-- Dépôt · menu · Retrait, collés (col creusé couleur de carte), puis
                         le rond des demandes de paiement en attente. --}}
                    <div class="mt-5 flex items-center gap-2">
                        <div class="relative flex h-11 min-w-0 flex-1 items-center gap-[0.4848rem] overflow-hidden">
                            <span class="pointer-events-none absolute left-[calc(50%-1.6174rem)] top-1/2 h-[1.8182rem] w-[3.1515rem] -translate-x-1/2 -translate-y-1/2 bg-brand-50" aria-hidden="true"></span>
                            <span class="pointer-events-none absolute left-[calc(50%-1.6174rem)] top-[calc(50%-1.5289rem)] z-[1] h-[1.7245rem] w-[1.7245rem] -translate-x-1/2 -translate-y-1/2 rounded-full bg-ink" aria-hidden="true"></span>
                            <span class="pointer-events-none absolute left-[calc(50%-1.6174rem)] top-[calc(50%+1.5289rem)] z-[1] h-[1.7245rem] w-[1.7245rem] -translate-x-1/2 -translate-y-1/2 rounded-full bg-ink" aria-hidden="true"></span>
                            <span class="pointer-events-none absolute left-[calc(50%+1.6174rem)] top-1/2 h-[1.8182rem] w-[3.1515rem] -translate-x-1/2 -translate-y-1/2 bg-brand-50" aria-hidden="true"></span>
                            <span class="pointer-events-none absolute left-[calc(50%+1.6174rem)] top-[calc(50%-1.5289rem)] z-[1] h-[1.7245rem] w-[1.7245rem] -translate-x-1/2 -translate-y-1/2 rounded-full bg-ink" aria-hidden="true"></span>
                            <span class="pointer-events-none absolute left-[calc(50%+1.6174rem)] top-[calc(50%+1.5289rem)] z-[1] h-[1.7245rem] w-[1.7245rem] -translate-x-1/2 -translate-y-1/2 rounded-full bg-ink" aria-hidden="true"></span>

                            @if ($bloque)
                                <a href="{{ $kycLien }}" x-on:click="{{ $kycClic }}" class="relative z-[2] flex h-11 min-w-0 flex-1 items-center justify-center gap-2.5 rounded-full bg-brand-50 text-sm text-ink transition-colors hover:bg-white">
                                    <span class="relative inline-flex shrink-0"><x-fin name="ui-depot" class="h-4 w-4" />{!! $pastilleCadenas('ring-brand-50', '-bottom-[0.3636rem] -right-[0.3636rem]', true) !!}</span> Dépôt
                                </a>
                            @else
                            <button type="button" x-on:click="openDepot()" x-on:mouseenter="couchePreparer(true)"
                                    class="relative z-[2] flex h-11 min-w-0 flex-1 items-center justify-center gap-1.5 rounded-full bg-brand-50 text-sm text-ink transition-colors hover:bg-white">
                                <x-fin name="ui-depot" class="h-4 w-4 shrink-0" /> Dépôt
                            </button>
                            @endif
                            {{-- Toutes les actions : un vrai bouton dans le rond (disque orange,
                                 comme Letou dans la barre du bas), et l'icône connue des
                                 applis : trois carrés et un « + ». --}}
                            {{-- Au centre : Déplacer, directement (17 oct. 2026 : plus de « Toutes les actions »). --}}
                            @if ($bloque)
                                <a href="{{ $kycLien }}" x-on:click="{{ $kycClic }}" aria-label="Déplacer : vérifiez votre identité pour l’ouvrir"
                                   class="group relative z-[2] grid h-11 w-11 shrink-0 place-items-center rounded-full bg-brand-50">
                                    <span class="relative grid h-[2.1818rem] w-[2.1818rem] place-items-center rounded-full bg-brand-500 text-white shadow-soft">
                                        <x-fin name="ui-deplacer" class="h-[1.1515rem] w-[1.1515rem]" />
                                        {!! $pastilleCadenas('ring-brand-50', '-bottom-[0.1212rem] -right-[0.1212rem]') !!}
                                    </span>
                                </a>
                            @else
                            <button type="button" x-on:click="openTransfer()" aria-label="Déplacer entre vos soldes" title="Déplacer"
                                    class="group relative z-[2] grid h-11 w-11 shrink-0 place-items-center rounded-full bg-brand-50">
                                <span class="grid h-[2.1818rem] w-[2.1818rem] place-items-center rounded-full bg-brand-500 text-white shadow-soft transition-transform group-hover:scale-105 group-active:scale-95">
                                    <x-fin name="ui-deplacer" class="h-[1.1515rem] w-[1.1515rem]" />
                                </span>
                            </button>
                            @endif
                            @if ($bloque)
                                <a href="{{ $kycLien }}" x-on:click="{{ $kycClic }}" class="relative z-[2] flex h-11 min-w-0 flex-1 items-center justify-center gap-2.5 rounded-full bg-brand-50 text-sm text-ink transition-colors hover:bg-white">
                                    <span class="relative inline-flex shrink-0"><x-fin name="ui-retrait" class="h-4 w-4" />{!! $pastilleCadenas('ring-brand-50', '-bottom-[0.3636rem] -right-[0.3636rem]', true) !!}</span> Retrait
                                </a>
                            @else
                            <button type="button" x-on:click="openRetrait()" x-on:mouseenter="couchePreparer(true)"
                                    class="relative z-[2] flex h-11 min-w-0 flex-1 items-center justify-center gap-1.5 rounded-full bg-brand-50 text-sm text-ink transition-colors hover:bg-white">
                                <x-fin name="ui-retrait" class="h-4 w-4 shrink-0" /> Retrait
                            </button>
                            @endif
                        </div>
                        @if ($bloque)
                            <a href="{{ $kycLien }}" x-on:click="{{ $kycClic }}" aria-label="Demandes de paiement : vérifiez votre identité pour les ouvrir"
                                  class="relative grid h-11 w-11 shrink-0 place-items-center rounded-full bg-white/10 text-brand-50 ring-1 ring-white/15 transition-colors hover:bg-white/20">
                                <x-fin name="invoice-11435427" class="h-[1.3333rem] w-[1.3333rem]" />
                                {!! $pastilleCadenas('ring-ink', '-bottom-[0.1212rem] -right-[0.1212rem]') !!}
                            </a>
                        @else
                        <button type="button" x-on:click="ouvrirDemandes()" aria-label="Demandes de paiement en attente"
                                class="relative grid h-11 w-11 shrink-0 place-items-center rounded-full bg-white/10 text-brand-50 ring-1 ring-white/15 transition-colors hover:bg-white/20">
                            <x-fin name="invoice-11435427" class="h-[1.3333rem] w-[1.3333rem]" />
                            {{-- Les demandes de paiement des abonnements (19 oct. 2026) : une pastille rouge avec leur nombre, comme le cashback. --}}
                            <span x-show="demandes.length" x-cloak class="absolute -right-1 -top-1 grid h-[1.0909rem] min-w-[1.0909rem] place-items-center rounded-full bg-red-600 text-[0.5455rem] leading-none text-white ring-2 ring-ink" style="padding: 0 .2424rem" x-text="demandes.length > 9 ? '9+' : demandes.length"></span>
                        </button>
                        @endif
                    </div>
                </div>

                {{-- Les bannières des partenaires (admin : /wintg/bannieres) : 1600 × 400 (4:1 ; 3:1 prenait trop de place),
                     une à une, toutes les 5 secondes, en fondu (l'ancienne s'efface,
                     la nouvelle apparaît ; demandé, sans points dessous). Glisser du
                     doigt passe aussi à la suivante. Toutes chargées d'emblée. --}}
                @if ($bannieres->isNotEmpty())
                    <div class="mt-4" x-data="bannieres({{ $bannieres->count() }})">
                        <div class="relative touch-pan-y select-none overflow-hidden rounded-[1.25rem]" style="aspect-ratio: 4 / 1"
                             x-on:pointerdown="debut($event)" x-on:pointerup="fin($event)" x-on:pointercancel="x0 = null; lancer()">
                            @foreach ($bannieres as $b)
                                <div class="absolute inset-0 transition-opacity duration-700 ease-in-out"
                                     style="{{ $loop->first ? 'opacity: 1; z-index: 1' : 'opacity: 0; pointer-events: none' }}"
                                     x-bind:style="{ opacity: i === {{ $loop->index }} ? 1 : 0, zIndex: i === {{ $loop->index }} ? 1 : 0, pointerEvents: i === {{ $loop->index }} ? 'auto' : 'none' }">
                                    @if ($b->lien)
                                        <a href="{{ $b->lien }}" @if ($b->externe()) target="_blank" rel="noopener sponsored" @endif
                                           x-on:click="if (glisse) { $event.preventDefault() }" draggable="false" class="block h-full w-full">
                                            <img src="{{ $b->url() }}" alt="{{ $b->titre }}" draggable="false" class="h-full w-full object-cover">
                                        </a>
                                    @else
                                        <img src="{{ $b->url() }}" alt="{{ $b->titre }}" draggable="false" class="h-full w-full object-cover">
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

            </div>

            {{-- La colonne de droite sur ordinateur (dessous sur téléphone). --}}
            <div class="min-w-0">
                {{-- ===== LES DERNIÈRES TRANSACTIONS (3 sur téléphone, 6 sur ordinateur) =====
                     Sur le fond de la page, sans carte ni filtres (demandé le 25 sept.
                     2026). Chaque type a son image (voir $affiche plus bas) : le logo
                     du moyen de paiement avec, en bas à droite, la pastille du canal
                     (Tchin, image du lien, image de l'application) ; deux drapeaux
                     l'un sur l'autre pour un déplacement entre pays ; la photo de
                     l'autre utilisateur pour un envoi entre comptes. Puis le titre,
                     la date et l'heure (fuseau du marchand), le montant dans la
                     devise choisie (masqué avec le solde) et le statut. --}}
                {{-- Toucher une transaction : son détail monte du bas. Sur ordinateur large, dans
                     l'écran de droite (28 sept. 2026, demandé) : la carte, déjà remplie, y est
                     envoyée (components/feuille-ecran) ; sinon, au-dessus de la page. --}}
                <div class="mt-6 lg:mt-0" x-on:keydown.escape.window="detail = null"
                     x-data="{
                         detail: null,
                         ouvrirDetail(k) {
                             const carte = this.$root.querySelector('[data-detail=&quot;' + k + '&quot;]');
                             if (carte && window.tchinEcran && window.tchinEcran.actif()) {
                                 const c = carte.cloneNode(true);
                                 [c, ...c.querySelectorAll('*')].forEach((e) => [...e.attributes].forEach((a) => { if (/^(x-|:|@)/.test(a.name)) { e.removeAttribute(a.name) } }));
                                 c.querySelectorAll('[data-detail-fermer]').forEach((b) => b.setAttribute('data-fermer', ''));
                                 if (window.tchinEcran.relayer('tchin-feuille-html', { html: c.outerHTML })) { return }
                             }
                             this.detail = k;
                         },
                     }">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-[1.0909rem] leading-none">Transactions</h2>
                        <a href="{{ route('transactions') }}" class="flex items-center gap-0.5 rounded-full bg-ink/5 py-1.5 pl-3 pr-2 text-[0.7273rem] text-ink/60 transition-colors hover:bg-ink hover:text-brand-50">
                            Tout voir
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5"><path d="m9.5 6 6 6-6 6"/></svg>
                        </a>
                    </div>

                    @php
                        $details = [];
                        // Entre deux transactions (idée 3 choisie) : un fil fin qui part après
                        // l'image, et sous les images une petite chaîne verticale qui relie
                        // chaque transaction à la suivante (maillon ovale + barre, répétés).
                        $chaine = rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="6" height="11" viewBox="0 0 6 11"><rect x=".75" y=".75" width="4.5" height="6" rx="2.25" fill="none" stroke="#161616" stroke-opacity=".3" stroke-width="1.1"/><path d="M3 6.2V11" stroke="#161616" stroke-opacity=".3" stroke-width="1.1"/></svg>');
                    @endphp
                    <div class="mt-2">
                        @forelse ($txRecentes as $tx)
                            @php
                                $d = $txData($tx);
                                $type = $tx->type ?? 'payment';
                                // Un déplacement entre vos pays n'est ni une entrée ni une sortie : pas de signe.
                                $sortie = $d['dir'] !== 'in' && $type !== 'transfer';
                                [$lbl, $cls] = $txBadge[$tx->status] ?? ['—', 'text-ink/40'];
                                $rate = in_array($tx->status, ['failed', 'cancelled'], true);
                                $tchin = asset('images/marque/tchin_qr_rond.svg');
                                $initiale = fn ($t) => \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr((string) $t ?: '?', 0, 1));
                                $logoOp = isset($logosOperateurs[$tx->method]) ? asset('images/operators/'.$logosOperateurs[$tx->method]) : null;
                                $tronLogo = asset('images/moyens/tron-seul.svg');
                                /* $affiche : [image principale, initiale si pas d'image, pastille,
                                   initiale de pastille, deuxième image (paire), icône du pack].
                                   — paiement (encaissement) : logo de l'opérateur ; pastille = image
                                     du lien, ou de l'application API, sinon Tchin ;
                                   — dépôt, retrait : logo de l'opérateur + pastille Tchin (ou
                                     l'application si le retrait vient de l'API) ;
                                   — déplacement entre pays : les deux drapeaux, tels quels (sans rond) ;
                                   — envoi / réception entre comptes : photo de l'autre + pastille Tchin ;
                                   — ajustement : le logo Tchin.
                                   (Parrainage et épargne ne sont pas dans la liste.) */
                                $affiche = ['image' => $logoOp, 'initiale' => null, 'pastille' => $tchin, 'pInitiale' => null, 'paire' => null, 'icone' => null];
                                $titre = match ($type) {
                                    'deposit' => 'Dépôt', 'payout' => 'Retrait', 'adjustment' => 'Ajustement Tchin', default => $d['type'],
                                };
                                if ($tx->paymentLink) {
                                    $titre = $tx->paymentLink->title;
                                    $affiche['pastille'] = $tx->paymentLink->logoUrl();
                                    $affiche['pInitiale'] = $affiche['pastille'] ? null : $initiale($tx->paymentLink->title);
                                } elseif ($tx->apiApp) {
                                    // Un retrait lancé par l'API reste « Retrait » ; la pastille dit quelle application.
                                    $titre = $type === 'payout' ? 'Retrait' : $tx->apiApp->name;
                                    $affiche['pastille'] = $tx->apiApp->logoUrl();
                                    $affiche['pInitiale'] = $affiche['pastille'] ? null : $initiale($tx->apiApp->name);
                                }
                                if ($tx->method === 'kyc-api') {
                                    $affiche = ['image' => $tchin, 'initiale' => null, 'pastille' => $tx->apiApp?->logoUrl(), 'pInitiale' => $tx->apiApp && ! $tx->apiApp->logoUrl() ? $initiale($tx->apiApp->name) : null, 'paire' => null, 'icone' => null];
                                    $titre = $tx->method_name ?: 'Vérification d’identité';
                                } elseif ($type === 'transfer') {
                                    // « transfer-tg » : le pays d'arrivée ; `country` : le pays de départ.
                                    $vers = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::after((string) $tx->method, 'transfer-'));
                                    $affiche = ['image' => $drapeaux[$tx->country] ?? null, 'initiale' => $tx->country, 'pastille' => null, 'pInitiale' => null, 'paire' => $drapeaux[$vers] ?? null, 'icone' => null];
                                    $titre = ($nomsPays[$tx->country] ?? $tx->country).' → '.($nomsPays[$vers] ?? $vers);
                                    $libNet = 'Arrivé à destination';
                                } elseif (in_array($type, ['transfer_in', 'transfer_out'], true)) {
                                    $autre = $tx->customer_email ? \App\Models\User::where('email', $tx->customer_email)->first() : null;
                                    $affiche['image'] = $autre?->avatarUrl();
                                    $affiche['initiale'] = $affiche['image'] ? null : $initiale($tx->customer_name ?: $tx->customer_email);
                                    $affiche['pastille'] = $tchin;
                                    $titre = $tx->method_name ?: $d['type'];
                                } elseif ($tx->method === 'crypto-tron') {
                                    // Dépôt en TRON : le logo Tchin, et la pastille TRON en bas à droite.
                                    $affiche = ['image' => $tchin, 'initiale' => null, 'pastille' => $tronLogo, 'pInitiale' => null, 'paire' => null, 'icone' => null];
                                } elseif ($tx->method === 'crypto-usdt') {
                                    // Dépôt d'USDT (TRC-20) : le logo Tchin, et la pastille USDT.
                                    $affiche = ['image' => $tchin, 'initiale' => null, 'pastille' => asset('images/cryptos/usdt.svg'), 'pInitiale' => null, 'paire' => null, 'icone' => null];
                                } elseif (! $affiche['image']) {
                                    // Sans moyen de paiement (ajustement…) : le logo Tchin seul.
                                    $affiche = ['image' => $tchin, 'initiale' => null, 'pastille' => null, 'pInitiale' => null, 'paire' => null, 'icone' => null];
                                }
                                if ($tx->paymentLink?->kind === 'shopify') {
                                    // Une commande Shopify (4 nov. 2026) : son titre et le logo Shopify en pastille.
                                    $titre = $tx->paymentLink->title;
                                    $affiche['pastille'] = asset('images/integrations/shopify.jpg');
                                    $affiche['pInitiale'] = null;
                                }
                                $jour = $tx->created_at->fuseau();
                                $quand = ($jour->isToday() ? 'Aujourd’hui' : ($jour->isYesterday() ? 'Hier' : $jour->locale('fr')->translatedFormat('j M'))).' · '.$jour->format('H:i');
                                $libNet ??= $d['dir'] === 'in' ? 'Crédité sur votre solde' : 'Reçu par le destinataire';
                            @endphp
                            @unless ($loop->first)
                                {{-- Toucher le fil coupe la chaîne (demandé) : les deux maillons se
                                     détachent et basculent chacun de son côté, le fil s'ouvre au
                                     milieu ; un nouveau toucher les relie. Pour le plaisir des yeux. --}}
                                <div @class(['relative h-px', 'max-lg:hidden' => $loop->index >= 3]) x-data="{ coupe: false }">
                                    <button type="button" x-on:click.stop="coupe = !coupe; if (coupe && navigator.vibrate) { navigator.vibrate(12) }"
                                            x-bind:aria-label="coupe ? 'Relier la chaîne' : 'Couper la chaîne'"
                                            class="absolute inset-x-0 -bottom-[0.6061rem] -top-[0.6061rem] z-10 cursor-pointer"></button>
                                    {{-- Le maillon du haut (accroché à l'image du dessus) et celui du bas. --}}
                                    <span class="pointer-events-none absolute -top-[0.6061rem] bottom-0 left-[1.375rem] w-[0.3636rem] -translate-x-1/2 transition-transform duration-500 [transition-timing-function:cubic-bezier(.3,1.7,.5,1)]"
                                          style="background-image: url('data:image/svg+xml,{{ $chaine }}'); background-repeat: repeat-y; background-size: 100% auto; background-position: center top; transform-origin: 50% 0"
                                          x-bind:style="{ transform: coupe ? 'translateX(-60%) rotate(32deg)' : 'translateX(-50%)' }"></span>
                                    <span class="pointer-events-none absolute -bottom-[0.6061rem] top-0 left-[1.375rem] w-[0.3636rem] -translate-x-1/2 transition-transform duration-500 [transition-timing-function:cubic-bezier(.3,1.7,.5,1)]"
                                          style="background-image: url('data:image/svg+xml,{{ $chaine }}'); background-repeat: repeat-y; background-size: 100% auto; background-position: center bottom; transform-origin: 50% 100%"
                                          x-bind:style="{ transform: coupe ? 'translateX(-40%) rotate(32deg)' : 'translateX(-50%)' }"></span>
                                    {{-- Le fil fin, après l'image, en deux moitiés qui s'écartent. --}}
                                    <span class="pointer-events-none absolute inset-y-0 left-[3.5rem] right-0 flex">
                                        <span class="h-full w-1/2 origin-left bg-ink/10 transition-transform duration-500" x-bind:class="coupe && 'scale-x-[0.94]'"></span>
                                        <span class="h-full w-1/2 origin-right bg-ink/10 transition-transform duration-500" x-bind:class="coupe && 'scale-x-[0.94]'"></span>
                                    </span>
                                </div>
                            @endunless
                            <button type="button" x-on:click="ouvrirDetail({{ $loop->index }})" @class(['flex w-full items-center gap-3 py-[0.6061rem] text-left', 'max-lg:hidden' => $loop->index >= 3])>
                                @php ob_start(); @endphp
                                @if ($type === 'transfer')
                                    {{-- Déplacement : les deux drapeaux tels quels (sans rond, ils n'ont pas
                                         de fond), sur une ligne, séparés par l'icône d'échange du pack. --}}
                                    {{-- Même place que le rond des autres lignes (h-11 w-11), pas plus, pas moins. --}}
                                    <span class="flex h-11 w-11 shrink-0 items-center justify-between">
                                        <img src="{{ $affiche['image'] }}" alt="{{ $nomsPays[$tx->country] ?? $tx->country }}" class="h-[0.9697rem] w-[0.9697rem] object-contain">
                                        <x-fin name="transaction-11435498" class="h-[0.7273rem] w-[0.7273rem] text-ink/45" />
                                        <img src="{{ $affiche['paire'] }}" alt="" class="h-[0.9697rem] w-[0.9697rem] object-contain">
                                    </span>
                                @else
                                <span class="relative h-11 w-11 shrink-0">
                                    @if ($affiche['icone'])
                                        <span class="grid h-11 w-11 place-items-center rounded-full bg-ink text-brand-50"><x-fin :name="$affiche['icone']" class="h-5 w-5" /></span>
                                    @elseif ($affiche['image'])
                                        <img src="{{ $affiche['image'] }}" alt="" class="h-11 w-11 rounded-full bg-white ring-1 ring-ink/10 {{ $affiche['image'] === $tchin ? 'object-contain p-1.5' : 'object-cover' }}">
                                    @else
                                        <span class="grid h-11 w-11 place-items-center rounded-full bg-ink text-sm text-brand-50">{{ $affiche['initiale'] }}</span>
                                    @endif
                                    @if ($affiche['pastille'] || $affiche['pInitiale'])
                                        <span class="absolute -bottom-[0.1212rem] -right-[0.1212rem] grid h-[1.2121rem] w-[1.2121rem] place-items-center overflow-hidden rounded-full bg-white ring-2 ring-brand-50">
                                            @if ($affiche['pastille'])
                                                <img src="{{ $affiche['pastille'] }}" alt="" class="h-full w-full {{ in_array($affiche['pastille'], [$tchin, $tronLogo], true) ? 'object-contain p-[0.1212rem]' : 'object-cover' }}">
                                            @else
                                                <span class="grid h-full w-full place-items-center bg-brand-500 text-[0.5455rem] text-ink">{{ $affiche['pInitiale'] }}</span>
                                            @endif
                                        </span>
                                    @endif
                                </span>
                                @endif
                                @php $avatar = ob_get_clean(); @endphp
                                {!! $avatar !!}
                                <span class="min-w-0 flex-1">
                                    <span class="flex items-center gap-1.5">
                                        <span class="truncate text-sm">{{ $titre }}</span>
                                        @if ($tx->env === 'sandbox')
                                            <span class="shrink-0 rounded-full bg-amber-100 px-1.5 py-px text-[0.6061rem] text-amber-700">Test</span>
                                        @endif
                                    </span>
                                    <span class="mt-0.5 block truncate text-[0.7273rem] text-ink/50">{{ $quand }}</span>
                                </span>
                                <span class="shrink-0 text-right">
                                    <span class="block whitespace-nowrap text-sm {{ $rate ? 'text-ink/35' : 'text-ink' }}"
                                          x-text="masque ? '••••' : '{{ $sortie ? '−' : '' }}' + montant({{ (int) $tx->amount }})"></span>
                                    <span class="mt-0.5 block text-[0.6667rem] {{ $cls }}">{{ $lbl }}</span>
                                </span>
                            </button>
                            @php
                                $details[] = ['avatar' => $avatar, 'titre' => $titre, 'test' => $tx->env === 'sandbox', 'quand' => $quand,
                                    'signe' => $sortie ? '−' : '', 'montant' => (int) $tx->amount, 'frais' => (int) $tx->fee, 'net' => (int) $tx->net,
                                    'libNet' => $libNet, 'lbl' => $lbl, 'cls' => $cls, 'rate' => $rate];
                                unset($libNet);
                            @endphp
                        @empty
                            <p class="py-6 text-center text-sm text-ink/50">Aucune transaction pour le moment.</p>
                        @endforelse
                    </div>

                    {{-- Le détail d'une transaction : petit (demandé) — l'image et le titre à
                         gauche, le montant et le statut à droite, puis le détail des frais.
                         Rien d'autre. Montants dans la devise choisie, masqués avec le solde. --}}
                    @foreach ($details as $k => $dt)
                        <div x-show="detail === {{ $k }}" x-cloak class="fixed inset-0 z-[100]">
                            <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="detail = null"></div>
                            <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="detail = null">
                                <div x-on:click.stop data-detail="{{ $k }}" class="mx-auto w-full max-w-sm rounded-4xl border border-ink/10 bg-brand-50 p-5 shadow-warm">
                                    <div class="flex items-center gap-3">
                                        {!! $dt['avatar'] !!}
                                        <div class="min-w-0 flex-1">
                                            <p class="flex items-center gap-1.5">
                                                <span class="truncate text-base leading-tight">{{ $dt['titre'] }}</span>
                                                @if ($dt['test'])
                                                    <span class="shrink-0 rounded-full bg-amber-100 px-1.5 py-px text-[0.6061rem] text-amber-700">Test</span>
                                                @endif
                                            </p>
                                            <p class="mt-0.5 text-[0.7273rem] text-ink/50">{{ $dt['quand'] }}</p>
                                        </div>
                                        <div class="shrink-0 text-right">
                                            <p class="whitespace-nowrap text-base {{ $dt['rate'] ? 'text-ink/35' : 'text-ink' }}"
                                               x-text="masque ? '••••' : '{{ $dt['signe'] }}' + montant({{ $dt['montant'] }})"></p>
                                            <p class="mt-0.5 text-[0.6667rem] {{ $dt['cls'] }}">{{ $dt['lbl'] }}</p>
                                        </div>
                                    </div>
                                    <div class="mt-4 space-y-2 rounded-3xl bg-white px-4 py-3.5 text-sm">
                                        <div class="flex items-center justify-between gap-3">
                                            <span class="text-ink/55">Montant</span>
                                            <span x-text="masque ? '••••' : montant({{ $dt['montant'] }})"></span>
                                        </div>
                                        <div class="flex items-center justify-between gap-3">
                                            <span class="text-ink/55">Frais</span>
                                            @php $fraisJs = $dt['frais'] > 0 ? "masque ? '••••' : '− ' + montant(".$dt['frais'].")" : "'Aucun'"; @endphp
                                            <span x-text="{{ $fraisJs }}"></span>
                                        </div>
                                        <div class="flex items-center justify-between gap-3 border-t border-ink/10 pt-2">
                                            <span>{{ $dt['libNet'] }}</span>
                                            <span class="text-brand-500" x-text="masque ? '••••' : montant({{ $dt['net'] }})"></span>
                                        </div>
                                    </div>
                                    <button type="button" x-on:click="detail = null" data-detail-fermer class="mt-4 w-full rounded-full bg-ink py-3.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">Fermer</button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

            </div>

                {{-- ===== LES FEUILLES =====
                     Ni trait ni croix en haut ; un seul bouton pour fermer. --}}
                <div x-show="feuille" x-cloak class="fixed inset-0 z-[100]">
                    <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="feuille = null"></div>
                    <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="feuille = null">
                        <div x-on:click.stop data-feuille-carte x-bind:class="feuille === 'qr' ? 'bg-brand-300' : 'bg-brand-50'"
                             class="mx-auto max-h-[92vh] w-full max-w-sm overflow-y-auto rounded-4xl border border-ink/10 p-6 shadow-warm">

                            {{-- La devise : des pilules, 3 par ligne, le nom seulement --}}
                            <div x-show="feuille === 'devise'">
                                <div class="flex items-center gap-3.5">
                                    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-white text-ink ring-1 ring-ink/10" x-bind:class="symbole().length > 1 ? 'text-[0.7879rem]' : 'text-lg'" x-text="symbole()"></span>
                                    <h2 class="min-w-0 text-lg leading-snug">Votre devise</h2>
                                </div>
                                <div class="mt-5 grid grid-cols-3 gap-2">
                                    <template x-for="(d, code) in devises" :key="code">
                                        <button type="button" x-on:click="choisirDevise(code)" data-action="devise" x-bind:data-valeur="code" data-fermer
                                                x-bind:class="devise === code ? 'border-ink bg-ink text-brand-50' : 'border-ink/15 bg-white text-ink/70 hover:border-ink/40'"
                                                class="grid h-11 place-items-center whitespace-nowrap rounded-full border px-1 text-center text-[0.7273rem] transition-colors" x-text="d.court"></button>
                                    </template>
                                </div>
                                <button type="button" x-on:click="feuille = null" data-fermer class="mt-6 w-full rounded-full bg-ink py-3.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">Fermer</button>
                            </div>

                            {{-- Le QR code : une main tient un téléphone, le code à l'écran ;
                                 dessous, le Tchin ID à copier. --}}
                            <div x-show="feuille === 'qr'">
                                @if ($barre['tchinId'])
                                    <div class="relative mx-auto w-full" style="aspect-ratio: 300 / 326">
                                        <svg viewBox="0 0 300 326" class="absolute inset-0 h-full w-full" aria-hidden="true">
                                            {{-- Des courbes de niveau, à peine visibles --}}
                                            <g fill="none" stroke="#fff" stroke-opacity=".28" stroke-width="2">
                                                <path d="M-10 40C50 10 90 70 150 45S250 5 310 30"/>
                                                <path d="M-10 90C40 60 110 120 170 90S260 60 310 80"/>
                                                <path d="M-10 250C60 220 100 280 160 255S260 225 310 245"/>
                                                <path d="M-10 300C50 275 120 320 180 300S270 280 310 295"/>
                                            </g>
                                            {{-- Le téléphone --}}
                                            <rect x="72" y="14" width="176" height="340" rx="28" fill="#fff" stroke="#161616" stroke-width="6"/>
                                            <line x1="136" y1="34" x2="184" y2="34" stroke="#161616" stroke-width="7" stroke-linecap="round"/>
                                            {{-- Les coins de visée autour du code --}}
                                            <g fill="none" stroke="#B9B2A6" stroke-width="4" stroke-linecap="square">
                                                <path d="M86 64V50h14M234 64V50h-14M86 184v14h14M234 184v14h-14"/>
                                            </g>
                                            {{-- « Scannez-moi » --}}
                                            <path d="M152 214l8-8 8 8Z" fill="#161616"/>
                                            <rect x="108" y="214" width="104" height="24" rx="6" fill="#161616"/>
                                            <text x="160" y="230.5" text-anchor="middle" font-size="11" letter-spacing="1" fill="#fff" font-family="Slabo 13px, ui-serif, Georgia, serif">SCANNEZ-MOI</text>
                                            <image href="{{ $logoTchin ?: $barre['icone'] }}" x="112" y="248" width="96" height="32" preserveAspectRatio="xMidYMid meet"/>
                                            {{-- Les doigts à gauche, le pouce à droite, devant le téléphone --}}
                                            <g fill="#fff" stroke="#161616" stroke-width="5.5">
                                                <circle cx="70" cy="236" r="22"/>
                                                <circle cx="67" cy="276" r="23"/>
                                                <circle cx="69" cy="318" r="24"/>
                                                <rect x="222" y="206" width="62" height="160" rx="31"/>
                                            </g>
                                            <line x1="0" y1="323" x2="300" y2="323" stroke="#161616" stroke-width="6"/>
                                        </svg>
                                        {{-- Le code, à l'écran du téléphone (x 94→226, y 58→190 sur 300 × 326) --}}
                                        <div x-ref="qr" class="absolute left-[31.333%] top-[17.791%] aspect-square w-[44%]" role="img" aria-label="QR code du Tchin ID"></div>
                                    </div>

                                    <button type="button" x-on:click="copierId()" data-copier="{{ $barre['tchinId'] }}" data-copier-message="Tchin ID copié"
                                            class="mt-4 flex w-full items-center justify-center gap-2 rounded-full bg-white py-3 text-sm text-ink transition-colors hover:bg-brand-50">
                                        <span class="text-[0.6667rem] text-ink/45">Tchin ID</span>
                                        <span class="truncate">{{ $barre['tchinId'] }}</span>
                                        <svg x-show="!copie" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 shrink-0 text-ink/50"><rect x="8.5" y="8.5" width="11" height="11" rx="2"/><path d="M15.5 8.5V6A1.5 1.5 0 0 0 14 4.5H6A1.5 1.5 0 0 0 4.5 6v8A1.5 1.5 0 0 0 6 15.5h2.5"/></svg>
                                        <svg x-show="copie" x-cloak viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" class="h-4 w-4 shrink-0 text-green-600"><path d="M5 12l4.5 4.5L19 7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                    </button>
                                    <button type="button" x-on:click="feuille = null" data-fermer class="mt-2 w-full rounded-full bg-ink py-3.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">Fermer</button>
                                @else
                                    <div class="flex items-center gap-3.5">
                                        <span class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-white text-ink ring-1 ring-ink/10">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" class="h-6 w-6">{!! $qrIcone !!}</svg>
                                        </span>
                                        <h2 class="min-w-0 text-lg leading-snug">Mon QR code</h2>
                                    </div>
                                    <p class="mt-4 text-sm leading-relaxed text-ink/70">Votre QR code porte votre Tchin ID : il s'obtient une fois votre identité vérifiée{{ $user->username ? '' : ' et votre nom d’utilisateur choisi' }}.</p>
                                    <a href="{{ route('profil', ['onglet' => $verified ? 'profil' : 'kyc']) }}" class="mt-6 block w-full rounded-full bg-ink py-3.5 text-center text-sm text-brand-50 transition-colors hover:bg-brand-500">{{ $verified ? 'Choisir mon nom d’utilisateur' : 'Vérifier mon identité' }}</a>
                                    <button type="button" x-on:click="feuille = null" data-fermer class="mt-2 w-full rounded-full py-3.5 text-sm text-ink/70 transition-colors hover:text-ink">Fermer</button>
                                @endif
                            </div>

                            {{-- Toutes les actions : des pilules, deux par ligne (icône du pack
                                 dans un rond, le nom ; une pilule seule en fin de liste prend
                                 toute la ligne). Tout paraît disponible ; ce qui n'est pas
                                 encore construit le dit au toucher. --}}
                            <div x-show="feuille === 'menu'">
                                <div class="flex items-center gap-3.5">
                                    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-brand-500 text-white">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-6 w-6">{!! $toutIcone !!}</svg>
                                    </span>
                                    <h2 class="min-w-0 text-lg leading-snug">Toutes les actions</h2>
                                </div>
                                <div class="mt-5 grid grid-cols-2 gap-2">
                                    @foreach ($menu as [$nom, $icone, $action, $quoi])
                                        @if ($bloque && $nom !== 'Transfert')
                                            <a href="{{ $kycLien }}" x-on:click="{{ $kycClic }}"
                                                  class="flex h-[3.3939rem] min-w-0 items-center gap-[0.4848rem] rounded-full bg-white pl-[0.3636rem] pr-[0.7273rem] text-left ring-1 ring-ink/10 transition hover:ring-ink/30 active:scale-[0.98] {{ $loop->last && count($menu) % 2 === 1 ? 'col-span-2' : '' }}">
                                                <span class="relative grid h-[2.6667rem] w-[2.6667rem] shrink-0 place-items-center rounded-full bg-ink text-brand-50">
                                                    <x-fin :name="$icone" class="h-[1.2121rem] w-[1.2121rem]" />
                                                    {!! $pastilleCadenas('ring-white', '-bottom-[0.1212rem] -right-[0.1212rem]') !!}
                                                </span>
                                                <span class="min-w-0 flex-1 text-[0.7879rem] leading-tight">{{ $nom }}</span>
                                            </a>
                                            @continue
                                        @endif
                                        <button type="button" data-fermer data-action="{{ $quoi ? 'menu' : 'bientot' }}" data-valeur="{{ $quoi ?: $nom }}"
                                                x-on:click="{{ $action ? 'feuille = null; '.$action : 'window.toast('.\Illuminate\Support\Js::from($nom.' arrive très bientôt sur Tchin.').', \'info\')' }}"
                                                class="flex h-[3.3939rem] min-w-0 items-center gap-[0.4848rem] rounded-full bg-white pl-[0.3636rem] pr-[0.7273rem] text-left ring-1 ring-ink/10 transition hover:ring-ink/30 active:scale-[0.98] {{ $loop->last && count($menu) % 2 === 1 ? 'col-span-2' : '' }}">
                                            <span class="grid h-[2.6667rem] w-[2.6667rem] shrink-0 place-items-center rounded-full bg-ink text-brand-50">
                                                <x-fin :name="$icone" class="h-[1.2121rem] w-[1.2121rem]" />
                                            </span>
                                            <span class="min-w-0 flex-1 text-[0.7879rem] leading-tight">{{ $nom }}</span>
                                        </button>
                                    @endforeach
                                </div>
                                <button type="button" x-on:click="feuille = null" class="mt-6 w-full rounded-full bg-ink py-3.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">Fermer</button>
                            </div>

                            {{-- Suivez Tchin : s'ouvre toute seule à la première visite de l'accueil
                                 (une fois par compte et par appareil). Les réseaux en pilules,
                                 deux par ligne, chacun à sa couleur. --}}
                            <div x-show="feuille === 'reseaux'">
                                <div class="flex items-center gap-3.5">
                                    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-white p-2 ring-1 ring-ink/10">
                                        <img src="{{ $barre['icone'] }}" alt="" class="h-full w-full object-contain">
                                    </span>
                                    <h2 class="min-w-0 text-lg leading-snug">Suivez Tchin</h2>
                                </div>
                                <p class="mt-4 text-sm leading-relaxed text-ink/60">Les nouveautés, les pannes et les astuces, au plus vite.</p>
                                <div class="mt-5 grid grid-cols-2 gap-2">
                                    @foreach ($reseaux as $r)
                                        @php [$couleurR, $nomR] = $habillageReseaux[$r['cle']] ?? ['#161616', $r['nom']]; @endphp
                                        <a href="{{ $r['url'] }}" target="_blank" rel="noopener"
                                           class="flex h-[3.3939rem] min-w-0 items-center gap-[0.4848rem] rounded-full bg-white pl-[0.3636rem] pr-[0.7273rem] ring-1 ring-ink/10 transition hover:ring-ink/30 active:scale-[0.98] {{ $loop->last && $reseaux->count() % 2 === 1 ? 'col-span-2' : '' }}">
                                            <span class="grid h-[2.6667rem] w-[2.6667rem] shrink-0 place-items-center rounded-full text-white" style="background: {{ $couleurR }}">
                                                <svg viewBox="0 0 24 24" fill="currentColor" class="h-[1.2121rem] w-[1.2121rem]" aria-hidden="true"><path d="{{ $r['path'] }}"/></svg>
                                            </span>
                                            <span class="min-w-0 flex-1 truncate text-[0.7879rem]">{{ $nomR }}</span>
                                        </a>
                                    @endforeach
                                </div>
                                <button type="button" x-on:click="feuille = null" class="mt-6 w-full rounded-full bg-ink py-3.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">Fermer</button>
                            </div>

                            {{-- Les demandes de paiement en attente (la fonction arrive : la liste est vide) --}}
                            <div x-show="feuille === 'demandes'">
                                <div class="flex items-center gap-3.5">
                                    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-white text-ink ring-1 ring-ink/10">
                                        <x-fin name="invoice-11435427" class="h-6 w-6" />
                                    </span>
                                    <h2 class="min-w-0 text-lg leading-snug">Demandes de paiement</h2>
                                </div>
                                <p class="mt-4 text-sm leading-relaxed text-ink/60">Aucune demande en attente. Quand quelqu'un vous demandera de l'argent, sa demande s'affichera ici.</p>
                                <button type="button" x-on:click="feuille = null" class="mt-6 w-full rounded-full bg-ink py-3.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">Fermer</button>
                            </div>
                        </div>
                    </div>
                </div>
        </div>

        {{-- ============ DÉPLACER entre ses soldes (27 sept. 2026) ============
             Un seul écran : la barre [DE]=(⇄)=[VERS] reliée par le col de l'accueil
             (toucher une pilule ouvre le menu déroulant des soldes), puis le montant
             et ce qui arrive. Même zone monétaire ; frais de l'admin (0 %). Le serveur (Deplacements) crédite
             tout de suite, puis PayDunya suit avec la règle du jeton. --}}
        <div x-show="vOpen" x-cloak data-feuille class="fixed inset-0 z-[100]">
            <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="vFermer()"></div>
            <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="vFermer()">
                <div class="mx-auto flex min-h-[60dvh] max-h-[90dvh] w-full max-w-sm flex-col overflow-y-auto rounded-4xl border border-ink/10 bg-brand-50 p-5 shadow-warm" x-on:click.stop="vMenu = null">
                    @if (! $verified)
                        <x-kyc-gate :status="$kycStatus" action="déplacer de l'argent entre vos soldes" />
                    @else
                    {{-- Le formulaire (variante C choisie le 27 sept. 2026) : en haut la barre
                         de l'accueil, [DE]=(⇄)=[VERS] reliés par le col (comme Dépôt · menu ·
                         Retrait, couleurs inversées) — toucher une pilule ouvre le menu
                         déroulant des soldes (demandé le 27 sept. : pas de toucher pour passer
                         au suivant), le rond orange inverse ; dessous un seul champ montant,
                         puis ce qui arrive. --}}
                    {{-- Le Tchin PIN (ou la biométrie) avant de déplacer (2 oct. 2026) --}}
                    <x-clavier-pin quand="rp.ouvert && rp.sorte === 'deplacer'" icone="ui-deplacer" />
                    <div x-show="!vFait && !(rp.ouvert && rp.sorte === 'deplacer')" class="flex flex-1 flex-col">
                        <div class="flex items-center gap-3">
                            <span class="grid h-[2.4242rem] w-[2.4242rem] shrink-0 place-items-center rounded-full bg-ink text-brand-50"><x-fin name="ui-deplacer" class="h-[1.2121rem] w-[1.2121rem]" /></span>
                            <div class="min-w-0">
                                <h2 class="text-lg leading-tight">Déplacer</h2>
                                <p class="mt-0.5 truncate text-[0.6667rem] text-ink/50" x-text="'Entre vos soldes · ' + (feeTransfer ? 'frais ' + pct(feeTransfer) + ' %' : 'sans frais')"></p>
                            </div>
                        </div>

                        <div class="relative mt-4" x-on:keydown.escape.window="vMenu = null">
                        <div class="relative flex h-11 items-center gap-[0.4848rem] overflow-hidden">
                            <span class="pointer-events-none absolute left-[calc(50%-1.6174rem)] top-1/2 h-[1.8182rem] w-[3.1515rem] -translate-x-1/2 -translate-y-1/2 bg-ink" aria-hidden="true"></span>
                            <span class="pointer-events-none absolute left-[calc(50%-1.6174rem)] top-[calc(50%-1.5289rem)] z-[1] h-[1.7245rem] w-[1.7245rem] -translate-x-1/2 -translate-y-1/2 rounded-full bg-brand-50" aria-hidden="true"></span>
                            <span class="pointer-events-none absolute left-[calc(50%-1.6174rem)] top-[calc(50%+1.5289rem)] z-[1] h-[1.7245rem] w-[1.7245rem] -translate-x-1/2 -translate-y-1/2 rounded-full bg-brand-50" aria-hidden="true"></span>
                            <span class="pointer-events-none absolute left-[calc(50%+1.6174rem)] top-1/2 h-[1.8182rem] w-[3.1515rem] -translate-x-1/2 -translate-y-1/2 bg-ink" aria-hidden="true"></span>
                            <span class="pointer-events-none absolute left-[calc(50%+1.6174rem)] top-[calc(50%-1.5289rem)] z-[1] h-[1.7245rem] w-[1.7245rem] -translate-x-1/2 -translate-y-1/2 rounded-full bg-brand-50" aria-hidden="true"></span>
                            <span class="pointer-events-none absolute left-[calc(50%+1.6174rem)] top-[calc(50%+1.5289rem)] z-[1] h-[1.7245rem] w-[1.7245rem] -translate-x-1/2 -translate-y-1/2 rounded-full bg-brand-50" aria-hidden="true"></span>
                            <button type="button" x-on:click.stop="vMenu = vMenu === 'de' ? null : 'de'" aria-haspopup="listbox" x-bind:aria-expanded="vMenu === 'de'"
                                    aria-label="Choisir le solde de départ"
                                    class="relative z-[2] flex h-11 min-w-0 flex-1 select-none items-center justify-center gap-[0.2424rem] rounded-full bg-ink px-[0.3636rem] text-brand-50 transition active:scale-[0.97]"
                                    x-bind:class="vMenu === 'de' && 'text-brand-300'">
                                <img x-bind:src="vPays(vDe) ? vPays(vDe).flag : ''" alt="" class="h-[1rem] w-[1.3939rem] shrink-0 rounded object-cover">
                                <span class="truncate text-[0.6970rem]" x-text="vPays(vDe) ? vPays(vDe).name : '—'"></span>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" class="h-[0.6061rem] w-[0.6061rem] shrink-0 opacity-60 transition-transform duration-150" x-bind:class="vMenu === 'de' && 'rotate-180'"><path d="m6 9 6 6 6-6"/></svg>
                            </button>
                            <button type="button" x-on:click="vInverser()" aria-label="Inverser les soldes"
                                    class="group relative z-[2] grid h-11 w-11 shrink-0 place-items-center rounded-full bg-ink">
                                <span class="grid h-[2.1818rem] w-[2.1818rem] place-items-center rounded-full bg-brand-500 text-white shadow-soft transition-transform group-hover:scale-105 group-active:scale-90">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-[1.0909rem] w-[1.0909rem]"><path d="M4 8h15M19 8l-3.5-3.5M19 8l-3.5 3.5M20 16H5M5 16l3.5-3.5M5 16l3.5 3.5"/></svg>
                                </span>
                            </button>
                            <button type="button" x-on:click.stop="vMenu = vMenu === 'vers' ? null : 'vers'" aria-haspopup="listbox" x-bind:aria-expanded="vMenu === 'vers'"
                                    aria-label="Choisir le solde d'arrivée"
                                    class="relative z-[2] flex h-11 min-w-0 flex-1 select-none items-center justify-center gap-[0.2424rem] rounded-full bg-ink px-[0.3636rem] text-brand-50 transition active:scale-[0.97]"
                                    x-bind:class="vMenu === 'vers' && 'text-brand-300'">
                                <img x-bind:src="vPays(vVers) ? vPays(vVers).flag : ''" alt="" class="h-[1rem] w-[1.3939rem] shrink-0 rounded object-cover">
                                <span class="truncate text-[0.6970rem]" x-text="vPays(vVers) ? vPays(vVers).name : '—'"></span>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" class="h-[0.6061rem] w-[0.6061rem] shrink-0 opacity-60 transition-transform duration-150" x-bind:class="vMenu === 'vers' && 'rotate-180'"><path d="m6 9 6 6 6-6"/></svg>
                            </button>
                        </div>
                        {{-- Le menu déroulant : un panneau à l'encre sous la barre, pointé vers la
                             pilule touchée ; une ligne par pays (drapeau, nom, solde, coche).
                             Un toucher ailleurs dans la fenêtre le ferme (la fenêtre arrête les
                             clics : click.outside ne les verrait pas).
                             Grisé : rien à déplacer (départ sous le minimum). Le Cameroun, seul
                             dans sa monnaie, n'y figure pas. Choisir le pays de l'autre côté
                             échange les deux. --}}
                        <div x-show="vMenu" x-cloak x-on:click.stop
                             x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 -translate-y-1 scale-[0.98]" x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                             x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0 -translate-y-1"
                             class="absolute inset-x-0 top-[calc(100%+0.6061rem)] z-30 origin-top rounded-[1.5rem] bg-ink p-[0.3636rem] text-brand-50 shadow-warm">
                            <span class="absolute -top-[0.3030rem] h-[0.7273rem] w-[0.7273rem] rotate-45 rounded-[0.1212rem] bg-ink" aria-hidden="true"
                                  x-bind:class="vMenu === 'vers' ? 'right-[calc(25%-0.3636rem)]' : 'left-[calc(25%-0.3636rem)]'"></span>
                            <p class="relative px-3 pb-1 pt-1.5 text-[0.6061rem] uppercase tracking-wide text-brand-50/45" x-text="vMenu === 'vers' ? 'Vers quel solde ?' : 'Depuis quel solde ?'"></p>
                            <div class="relative max-h-[18rem] overflow-y-auto" role="listbox">
                                <template x-for="c in vPaysMenu()" :key="'vm' + c.code">
                                    <button type="button" role="option" x-bind:aria-selected="vChoisi(vMenu, c)" x-on:click="vChoisir(vMenu, c)" x-bind:disabled="!vPossible(vMenu, c)"
                                            class="flex w-full items-center gap-2.5 rounded-full px-3 py-[0.5455rem] text-left transition-colors"
                                            x-bind:class="!vPossible(vMenu, c) ? 'cursor-not-allowed opacity-35' : (vChoisi(vMenu, c) ? 'bg-white/10' : 'hover:bg-white/5 active:bg-white/10')">
                                        <img x-bind:src="c.flag" alt="" class="h-[1rem] w-[1.3939rem] shrink-0 rounded object-cover">
                                        <span class="min-w-0 flex-1 truncate text-[0.7273rem]" x-text="c.name"></span>
                                        <span class="shrink-0 text-[0.6667rem] text-brand-50/55" x-text="money(c.balance)"></span>
                                        <span class="grid h-[1.0909rem] w-[1.0909rem] shrink-0 place-items-center rounded-full"
                                              x-bind:class="vChoisi(vMenu, c) ? 'bg-brand-500 text-white' : 'ring-1 ring-white/20'">
                                            <svg x-show="vChoisi(vMenu, c)" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" class="h-[0.6061rem] w-[0.6061rem]"><path d="M5 12l4.5 4.5L19 7"/></svg>
                                        </span>
                                    </button>
                                </template>
                            </div>
                        </div>
                        </div>
                        {{-- Le solde sous chaque pilule --}}
                        <div class="mt-1 grid grid-cols-[minmax(0,1fr)_2.75rem_minmax(0,1fr)] gap-[0.4848rem] text-center text-[0.6061rem] text-ink/50">
                            <span class="truncate" x-text="money(vSolde(vDe))"></span>
                            <span></span>
                            <span class="truncate" x-text="money(vSolde(vVers))"></span>
                        </div>

                        {{-- Le montant --}}
                        <div class="mt-3 rounded-2xl bg-white px-4 pb-2.5 pt-2 ring-1 transition-colors" x-bind:class="vMontantRouge() ? 'ring-red-400' : 'ring-ink/10'">
                            <div class="flex items-center justify-between gap-2 text-[0.6667rem] text-ink/50">
                                <span>Montant</span>
                                <button type="button" x-on:click="vMax()" class="rounded-full bg-ink px-2.5 py-0.5 text-[0.6061rem] uppercase tracking-wide text-brand-50 transition-colors hover:bg-coal active:scale-95">Max</button>
                            </div>
                            <div class="mt-1 flex items-baseline gap-2">
                                <input type="text" inputmode="numeric" x-model="vMontant" x-on:input="vMontant = vNombre() ? vChiffre(vNombre()) : ''" x-on:blur="vTouche = true" placeholder="0" autocomplete="off" aria-label="Montant à déplacer"
                                       class="w-full min-w-0 flex-1 bg-transparent text-[1.6970rem] tracking-tight outline-none" x-bind:class="vMontantRouge() && 'text-red-500'">
                                <span class="shrink-0 text-sm text-ink/45">FCFA</span>
                            </div>
                            <p x-show="aConversion(vNombre())" class="text-[0.6667rem] text-ink/45" x-text="'≈ ' + aConversion(vNombre())"></p>
                        </div>

                        <div class="mt-3 space-y-1 px-1 text-[0.7273rem]">
                            <div class="flex justify-between gap-2">
                                <span class="truncate text-ink/55" x-text="'Arrive sur ' + (vPays(vVers) ? vPays(vVers).name : '')"></span>
                                <span class="shrink-0 text-right"><span x-text="money(vNet())"></span><span x-show="aConversion(vNet())" class="text-ink/45" x-text="' ≈ ' + aConversion(vNet())"></span></span>
                            </div>
                            <div class="flex justify-between gap-2">
                                <span class="text-ink/55" x-text="'Frais' + (feeTransfer ? ' (' + pct(feeTransfer) + ' %)' : '')"></span>
                                <span class="text-ink/70" x-text="vFrais() ? '− ' + money(vFrais()) : 'Offert'"></span>
                            </div>
                        </div>
                        <div class="mt-auto grid grid-cols-2 gap-2 pt-4">
                            <button type="button" x-on:click="vFermer()" class="rounded-full bg-white px-4 py-3 text-sm ring-1 ring-ink/15 transition hover:ring-ink/30">Fermer</button>
                            <button type="button" x-on:click="rConfirmer('deplacer')" x-bind:disabled="!vPret() || vEnvoi"
                                    x-bind:class="vPret() && !vEnvoi ? 'bg-ink text-brand-50 hover:bg-coal' : 'cursor-not-allowed bg-ink/25 text-white/80'"
                                    class="rounded-full px-4 py-3 text-sm transition-colors" x-text="vEnvoi ? 'Un instant…' : 'Déplacer'"></button>
                        </div>
                    </div>

                    {{-- C'est fait --}}
                    <template x-if="vFait && !(rp.ouvert && rp.sorte === 'deplacer')">
                        <div>
                            <div class="flex items-center gap-3">
                                <span class="grid h-[2.4242rem] w-[2.4242rem] shrink-0 place-items-center rounded-full bg-green-100 text-green-600"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" class="h-5 w-5"><path d="M5 12l4.5 4.5L19 7" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                                <div class="min-w-0">
                                    <h2 class="text-lg leading-tight">Déplacé</h2>
                                    <p class="mt-0.5 truncate text-[0.6667rem] text-ink/50" x-text="(vPays(vFait.de) ? vPays(vFait.de).name : vFait.de) + ' → ' + (vPays(vFait.vers) ? vPays(vFait.vers).name : vFait.vers)"></p>
                                </div>
                            </div>
                            <div class="mt-4 space-y-1.5 rounded-2xl bg-white px-4 py-3 text-sm ring-1 ring-ink/10">
                                <div class="flex justify-between gap-3"><span class="text-ink/55" x-text="'Arrivé sur ' + (vPays(vFait.vers) ? vPays(vFait.vers).name : '')"></span><span class="text-green-700" x-text="money(vFait.net)"></span></div>
                                <div class="flex justify-between gap-3"><span class="text-ink/55">Frais</span><span x-text="vFait.frais ? money(vFait.frais) : 'Offert'"></span></div>
                            </div>
                            <p class="mt-3 flex items-center gap-2 text-xs text-ink/45"><span class="h-3 w-3 animate-spin rounded-full border-2 border-ink/15 border-t-ink/50"></span>Actualisation de la page…</p>
                        </div>
                    </template>
                    @endif
                </div>
            </div>
        </div>

{{-- ============ TRANSFERT Mobile Money → Mobile Money (27 sept. 2026) ============
             Comme la page publique /envoi, dans l'espace connecté : historique,
             plafonds plus hauts (200 à 1 000 000 F, 10 000 000 F par jour), frais =
             réseau qui paie + réseau qui reçoit (App\Services\Transferts).
             Refaite le 27 sept. : 67 % de l'écran (en-tête et boutons fixes, le
             milieu défile au besoin) ; deux cartes façon swap, chacune la barre
             irrégulière [Pays ▾]=(réseau) ; au milieu ⇅, avec à gauche les numéros
             qui ont déjà payé et à droite ceux qui ont déjà reçu ; « Quand ? » pour
             programmer. Les menus sont posés AU-DESSUS de la fenêtre (rien n'est
             coupé), sous ou au-dessus du bouton touché selon la place. --}}
        <style>
            /* Le suivi du transfert : l'argent voyage le long de la chaîne. */
            @keyframes kChaineV { from { background-position-y: 0 } to { background-position-y: 0.6667rem } }
            @keyframes kOnde { 0% { transform: scale(1); opacity: .5 } 100% { transform: scale(1.8); opacity: 0 } }
            .k-chaine-v { background-repeat: repeat-y; background-size: 100% 0.6667rem }
            .k-chaine-v.k-anime { animation: kChaineV .55s linear infinite }
            .k-onde { animation: kOnde 1.4s ease-out infinite }
            @media (prefers-reduced-motion: reduce) { .k-chaine-v.k-anime, .k-onde { animation: none } }
        </style>
        @php
            $chaineTransfert = rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="6" height="11" viewBox="0 0 6 11"><rect x=".75" y=".75" width="4.5" height="6" rx="2.25" fill="none" stroke="#161616" stroke-opacity=".3" stroke-width="1.1"/><path d="M3 6.2V11" stroke="#161616" stroke-opacity=".3" stroke-width="1.1"/></svg>');
            // Les maillons entre les étapes : orange quand l'argent passe (et ils défilent à l'étape en cours).
            $maillonV = fn ($c, $o) => rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="6" height="11" viewBox="0 0 6 11"><rect x=".75" y=".75" width="4.5" height="6" rx="2.25" fill="none" stroke="'.$c.'" stroke-opacity="'.$o.'" stroke-width="1.1"/><path d="M3 6.2V11" stroke="'.$c.'" stroke-opacity="'.$o.'" stroke-width="1.1"/></svg>');
            $chaineVOrange = $maillonV('#E17A21', '1');
            $chaineVVerte = $maillonV('#16a34a', '.9');
        @endphp
        <div x-show="kOpen" x-cloak data-feuille class="fixed inset-0 z-[100]">
            <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="kFermer()"></div>
            <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="kFermer()">
                <div x-ref="kFeuille" class="relative mx-auto flex h-[67dvh] w-full max-w-sm flex-col overflow-hidden rounded-4xl border border-ink/10 bg-brand-50 shadow-warm" x-on:click.stop="kMenu = null">
                    @if (! $verified)
                        <div class="overflow-y-auto p-5"><x-kyc-gate :status="$kycStatus" action="transférer de l'argent" /></div>
                    @else
                    {{-- 1. Le formulaire --}}
                    <div x-show="kVue === 'form'" class="flex min-h-0 flex-1 flex-col">
                        <div class="flex shrink-0 items-center gap-3 px-4 pb-2.5 pt-4">
                            <span class="grid h-[2.1818rem] w-[2.1818rem] shrink-0 place-items-center rounded-full bg-ink text-brand-50"><x-fin name="ui-envoyer" class="h-[1.0909rem] w-[1.0909rem]" /></span>
                            <div class="min-w-0 flex-1 leading-tight">
                                <h2 class="text-base">Transfert</h2>
                                <p class="truncate text-[0.6061rem] text-ink/50">D’un Mobile Money à un autre</p>
                            </div>
                            <button type="button" x-on:click="kVue = 'historique'; kMenu = null; kHistoriqueLire()" aria-label="Historique des transferts"
                                    class="relative grid h-[2.1818rem] w-[2.1818rem] shrink-0 place-items-center rounded-full bg-white ring-1 ring-ink/10 transition hover:ring-ink/30">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l3 2"/></svg>
                                <span x-show="kEnCours()" class="absolute -right-0.5 -top-0.5 h-2.5 w-2.5 animate-pulse rounded-full bg-brand-500 ring-2 ring-brand-50"></span>
                            </button>
                        </div>
                        <div class="no-scrollbar min-h-0 flex-1 overflow-y-auto px-4" x-on:scroll="kMenu = null">
                            <div class="rounded-[1.5rem] bg-white p-[0.6061rem] ring-1 transition-colors" x-bind:class="kMontantRouge() ? 'ring-red-400' : 'ring-ink/10'">
                                <div class="relative flex h-11 items-center gap-[0.4848rem] overflow-hidden">
                                    <span class="pointer-events-none absolute right-[2.9091rem] top-1/2 h-[1.8182rem] w-[3.1515rem] -translate-y-1/2 translate-x-1/2 bg-ink" aria-hidden="true"></span>
                                    <span class="pointer-events-none absolute right-[2.9091rem] top-[calc(50%-1.5289rem)] z-[1] h-[1.7245rem] w-[1.7245rem] -translate-y-1/2 translate-x-1/2 rounded-full bg-white" aria-hidden="true"></span>
                                    <span class="pointer-events-none absolute right-[2.9091rem] top-[calc(50%+1.5289rem)] z-[1] h-[1.7245rem] w-[1.7245rem] -translate-y-1/2 translate-x-1/2 rounded-full bg-white" aria-hidden="true"></span>
                                    <button type="button" x-on:click.stop="kMenuOuvrir('de-pays', $event)" aria-haspopup="listbox" x-bind:aria-expanded="kMenu === 'de-pays'" aria-label="Choisir le pays"
                                            class="relative z-[2] flex h-11 min-w-0 flex-1 select-none items-center justify-center gap-[0.3636rem] rounded-full bg-ink px-3 text-brand-50 transition active:scale-[0.98]"
                                            x-bind:class="kMenu === 'de-pays' && 'text-brand-300'">
                                        <img x-bind:src="kPays('de') ? kPays('de').flag : ''" alt="" class="h-[1rem] w-[1.3939rem] shrink-0 rounded object-cover">
                                        <span class="truncate text-[0.7273rem]" x-text="kPays('de') ? kPays('de').name : 'Pays'"></span>
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" class="h-[0.6061rem] w-[0.6061rem] shrink-0 opacity-60 transition-transform duration-150" x-bind:class="kMenu === 'de-pays' && 'rotate-180'"><path d="m6 9 6 6 6-6"/></svg>
                                    </button>
                                    {{-- Le réseau : un disque blanc (le logo) dans le rond d'encre, relié à la pilule --}}
                                    <button type="button" x-on:click.stop="kMenuOuvrir('de-reseau', $event)" aria-haspopup="listbox" x-bind:aria-expanded="kMenu === 'de-reseau'"
                                            x-bind:aria-label="kMoyen('de') ? 'Réseau : ' + kMoyen('de').name : 'Choisir le réseau'"
                                            class="group relative z-[2] grid h-11 w-11 shrink-0 place-items-center rounded-full bg-ink">
                                        <span class="grid h-[2.1818rem] w-[2.1818rem] place-items-center overflow-hidden rounded-full bg-white transition-transform group-active:scale-90"
                                              x-bind:class="kMenu === 'de-reseau' && 'ring-2 ring-brand-500'">
                                            <img x-show="kMoyen('de')" x-bind:src="kMoyen('de') ? kMoyen('de').img : ''" alt="" class="h-full w-full object-cover">
                                            <svg x-show="!kMoyen('de')" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 text-ink/60"><path d="M12 5v14M5 12h14"/></svg>
                                        </span>
                                    </button>
                                </div>
                                <div class="mt-2 flex items-center gap-2">
                                    <div class="flex h-10 min-w-0 flex-1 items-center gap-1.5 rounded-full bg-brand-50 px-3 ring-1 transition-colors" x-bind:class="kTelRouge('de') ? 'ring-red-400' : 'ring-transparent'">
                                        <span class="shrink-0 text-[0.6667rem] text-ink/45" x-text="kPays('de') ? kPays('de').dial : ''"></span>
                                        <input type="tel" inputmode="tel" x-model="k.deTel" x-on:input="kTelSaisi('de')" autocomplete="off"
                                               placeholder="Numéro qui paie" aria-label="Numéro qui paie"
                                               class="w-full min-w-0 bg-transparent text-[0.7273rem] outline-none placeholder:text-ink/35" x-bind:class="kTelRouge('de') && 'text-red-500'">
                                        <svg x-show="kTelEtat('de') === 'ok'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" class="h-3 w-3 shrink-0 text-green-600"><path d="M5 12l4.5 4.5L19 7"/></svg>
                                    </div>
                                    <label class="block w-[6.9697rem] shrink-0 text-right leading-none">
                                        <span class="block text-[0.5455rem] uppercase tracking-wide text-ink/45">Vous payez</span>
                                        <span class="mt-0.5 flex items-baseline justify-end gap-1">
                                            <input type="text" inputmode="numeric" x-model="k.montant" x-on:input="k.montant = kNombre() ? kChiffre(kNombre()) : ''" x-on:blur="k.touche = true" placeholder="0" autocomplete="off" aria-label="Montant payé"
                                                   class="w-full min-w-0 bg-transparent text-right text-[1.2727rem] tracking-tight outline-none placeholder:text-ink/25" x-bind:class="kMontantRouge() && 'text-red-500'">
                                            <span class="shrink-0 text-[0.6061rem] text-ink/45">F</span>
                                        </span>
                                    </label>
                                </div>
                                <div x-show="kMoyen('de') && kMoyen('de').flow === 'otp'" x-cloak class="mt-2">
                                    <input type="text" inputmode="numeric" x-model="k.otp" placeholder="Code de validation" autocomplete="one-time-code"
                                           class="w-full rounded-full bg-brand-50 px-3 py-2 text-[0.7273rem] outline-none ring-1 ring-transparent focus:ring-brand-500">
                                    <p class="mt-1 px-2 text-[0.5455rem] leading-snug text-ink/45" x-text="kMoyen('de') ? (kMoyen('de').hint || '') : ''"></p>
                                </div>
                            </div>
                            {{-- Au milieu : ⇅, avec les numéros déjà utilisés de chaque côté --}}
                            <div class="relative flex h-11 items-center justify-between">
                                <button type="button" x-show="kr.recents.de.length" x-on:click.stop="kMenuOuvrir('de-recents', $event)"
                                        aria-label="Numéros qui ont déjà payé"
                                        class="flex h-[2.0606rem] min-w-0 max-w-[7.8788rem] items-center gap-1.5 rounded-full bg-white pl-1 pr-2.5 ring-1 ring-ink/10 transition hover:ring-ink/30 active:scale-95"
                                        x-bind:class="kMenu === 'de-recents' && 'ring-brand-500'">
                                    <img x-bind:src="kImg(kr.recents.de[0] && kr.recents.de[0].pays, kr.recents.de[0] && kr.recents.de[0].methode)" alt="" class="h-[1.5758rem] w-[1.5758rem] shrink-0 rounded-full bg-white object-cover ring-1 ring-ink/10">
                                    <span class="min-w-0 leading-none">
                                        <span class="block text-[0.5455rem] uppercase tracking-wide text-ink/45">Récents</span>
                                        <span class="block truncate text-[0.6667rem]" x-text="kr.recents.de[0] ? kTel(kr.recents.de[0].tel) : ''"></span>
                                    </span>
                                </button>
                                <span x-show="!kr.recents.de.length"></span>
                                <button type="button" x-on:click="kInverser()" aria-label="Inverser"
                                        class="group absolute left-1/2 top-1/2 z-10 grid h-[2.6667rem] w-[2.6667rem] -translate-x-1/2 -translate-y-1/2 place-items-center rounded-full bg-brand-500 text-white shadow-soft ring-[0.3030rem] ring-brand-50 transition-transform duration-300 active:scale-90"
                                        x-bind:style="'transform: translate(-50%, -50%) rotate(' + (kTour * 180) + 'deg)'">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="h-[1.1515rem] w-[1.1515rem]"><path d="M8 4v15M8 19l-3.5-3.5M8 19l3.5-3.5M16 20V5M16 5l-3.5 3.5M16 5l3.5 3.5"/></svg>
                                </button>
                                <button type="button" x-show="kr.recents.vers.length" x-on:click.stop="kMenuOuvrir('vers-recents', $event)"
                                        aria-label="Numéros qui ont déjà reçu"
                                        class="flex h-[2.0606rem] min-w-0 max-w-[7.8788rem] items-center gap-1.5 rounded-full bg-white pl-1 pr-2.5 ring-1 ring-ink/10 transition hover:ring-ink/30 active:scale-95"
                                        x-bind:class="kMenu === 'vers-recents' && 'ring-brand-500'">
                                    <img x-bind:src="kImg(kr.recents.vers[0] && kr.recents.vers[0].pays, kr.recents.vers[0] && kr.recents.vers[0].methode)" alt="" class="h-[1.5758rem] w-[1.5758rem] shrink-0 rounded-full bg-white object-cover ring-1 ring-ink/10">
                                    <span class="min-w-0 leading-none">
                                        <span class="block text-[0.5455rem] uppercase tracking-wide text-ink/45">Récents</span>
                                        <span class="block truncate text-[0.6667rem]" x-text="kr.recents.vers[0] ? kTel(kr.recents.vers[0].tel) : ''"></span>
                                    </span>
                                </button>
                            </div>
                            <div class="rounded-[1.5rem] bg-white p-[0.6061rem] ring-1 transition-colors ring-ink/10">
                                <div class="relative flex h-11 items-center gap-[0.4848rem] overflow-hidden">
                                    <span class="pointer-events-none absolute right-[2.9091rem] top-1/2 h-[1.8182rem] w-[3.1515rem] -translate-y-1/2 translate-x-1/2 bg-ink" aria-hidden="true"></span>
                                    <span class="pointer-events-none absolute right-[2.9091rem] top-[calc(50%-1.5289rem)] z-[1] h-[1.7245rem] w-[1.7245rem] -translate-y-1/2 translate-x-1/2 rounded-full bg-white" aria-hidden="true"></span>
                                    <span class="pointer-events-none absolute right-[2.9091rem] top-[calc(50%+1.5289rem)] z-[1] h-[1.7245rem] w-[1.7245rem] -translate-y-1/2 translate-x-1/2 rounded-full bg-white" aria-hidden="true"></span>
                                    <button type="button" x-on:click.stop="kMenuOuvrir('vers-pays', $event)" aria-haspopup="listbox" x-bind:aria-expanded="kMenu === 'vers-pays'" aria-label="Choisir le pays"
                                            class="relative z-[2] flex h-11 min-w-0 flex-1 select-none items-center justify-center gap-[0.3636rem] rounded-full bg-ink px-3 text-brand-50 transition active:scale-[0.98]"
                                            x-bind:class="kMenu === 'vers-pays' && 'text-brand-300'">
                                        <img x-bind:src="kPays('vers') ? kPays('vers').flag : ''" alt="" class="h-[1rem] w-[1.3939rem] shrink-0 rounded object-cover">
                                        <span class="truncate text-[0.7273rem]" x-text="kPays('vers') ? kPays('vers').name : 'Pays'"></span>
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" class="h-[0.6061rem] w-[0.6061rem] shrink-0 opacity-60 transition-transform duration-150" x-bind:class="kMenu === 'vers-pays' && 'rotate-180'"><path d="m6 9 6 6 6-6"/></svg>
                                    </button>
                                    {{-- Le réseau : un disque blanc (le logo) dans le rond d'encre, relié à la pilule --}}
                                    <button type="button" x-on:click.stop="kMenuOuvrir('vers-reseau', $event)" aria-haspopup="listbox" x-bind:aria-expanded="kMenu === 'vers-reseau'"
                                            x-bind:aria-label="kMoyen('vers') ? 'Réseau : ' + kMoyen('vers').name : 'Choisir le réseau'"
                                            class="group relative z-[2] grid h-11 w-11 shrink-0 place-items-center rounded-full bg-ink">
                                        <span class="grid h-[2.1818rem] w-[2.1818rem] place-items-center overflow-hidden rounded-full bg-white transition-transform group-active:scale-90"
                                              x-bind:class="kMenu === 'vers-reseau' && 'ring-2 ring-brand-500'">
                                            <img x-show="kMoyen('vers')" x-bind:src="kMoyen('vers') ? kMoyen('vers').img : ''" alt="" class="h-full w-full object-cover">
                                            <svg x-show="!kMoyen('vers')" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 text-ink/60"><path d="M12 5v14M5 12h14"/></svg>
                                        </span>
                                    </button>
                                </div>
                                <div class="mt-2 flex items-center gap-2">
                                    <div class="flex h-10 min-w-0 flex-1 items-center gap-1.5 rounded-full bg-brand-50 px-3 ring-1 transition-colors" x-bind:class="kTelRouge('vers') ? 'ring-red-400' : 'ring-transparent'">
                                        <span class="shrink-0 text-[0.6667rem] text-ink/45" x-text="kPays('vers') ? kPays('vers').dial : ''"></span>
                                        <input type="tel" inputmode="tel" x-model="k.versTel" x-on:input="kTelSaisi('vers')" autocomplete="off"
                                               placeholder="Numéro qui reçoit" aria-label="Numéro qui reçoit"
                                               class="w-full min-w-0 bg-transparent text-[0.7273rem] outline-none placeholder:text-ink/35" x-bind:class="kTelRouge('vers') && 'text-red-500'">
                                        <svg x-show="kTelEtat('vers') === 'ok'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" class="h-3 w-3 shrink-0 text-green-600"><path d="M5 12l4.5 4.5L19 7"/></svg>
                                    </div>
                                    <div class="w-[6.9697rem] shrink-0 text-right leading-none">
                                        <span class="block text-[0.5455rem] uppercase tracking-wide text-ink/45">Il reçoit</span>
                                        <span class="mt-0.5 flex items-baseline justify-end gap-1">
                                            <span class="truncate text-[1.2727rem] tracking-tight" x-bind:class="kNet() > 0 ? 'text-ink' : 'text-ink/25'" x-text="kChiffre(Math.max(0, kNet()))"></span>
                                            <span class="shrink-0 text-[0.6061rem] text-ink/45">F</span>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            {{-- Les frais, et quand envoyer --}}
                            <div class="mt-2.5 flex items-center justify-between gap-2 px-1 pb-1">
                                <p class="min-w-0 truncate text-[0.6061rem] text-ink/50" x-text="kLigneFrais()"></p>
                                <button type="button" x-on:click.stop="kMenuOuvrir('quand', $event)"
                                        class="flex h-[1.8182rem] shrink-0 items-center gap-1.5 rounded-full px-2.5 text-[0.6667rem] ring-1 transition active:scale-95"
                                        x-bind:class="k.prevu ? 'bg-ink text-brand-50 ring-ink' : 'bg-white ring-ink/10 hover:ring-ink/30'">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5"><circle cx="12" cy="13" r="8"/><path d="M12 9v4l2.5 1.5M9 2h6"/></svg>
                                    <span x-text="k.prevu ? kQuand(k.prevu) : 'Maintenant'"></span>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" class="h-[0.5455rem] w-[0.5455rem] opacity-60"><path d="m6 9 6 6 6-6"/></svg>
                                </button>
                            </div>
                        </div>
                        <div class="grid shrink-0 grid-cols-2 gap-2 px-4 pb-4 pt-2.5">
                            <button type="button" x-on:click="kFermer()" class="rounded-full bg-white px-4 py-3 text-sm ring-1 ring-ink/15 transition hover:ring-ink/30">Fermer</button>
                            <button type="button" x-on:click="kEnvoyer()" x-bind:disabled="!kPret() || kEnvoi"
                                    x-bind:class="kPret() && !kEnvoi ? 'bg-ink text-brand-50 hover:bg-coal' : 'cursor-not-allowed bg-ink/25 text-white/80'"
                                    class="truncate rounded-full px-4 py-3 text-sm transition-colors" x-text="kEnvoi ? 'Un instant…' : (kNombre() ? 'Payer ' + kChiffre(kNombre()) + ' F' : 'Payer')"></button>
                        </div>
                    </div>

                    {{-- 2. Le suivi : paiement → conversion → envoi --}}
                    <div x-show="kVue === 'suivi' && kT" x-cloak class="flex min-h-0 flex-1 flex-col">
                        <template x-if="kT">
                            <div class="flex min-h-0 flex-1 flex-col">
                                <div class="flex shrink-0 items-center gap-3 px-4 pb-2.5 pt-4">
                                    <span class="relative shrink-0">
                                        <span class="grid h-[2.1818rem] w-[2.1818rem] place-items-center rounded-full"
                                              x-bind:class="{ 'bg-green-100 text-green-600': kT.statut === 'reussi', 'bg-red-50 text-red-600': kT.statut === 'echoue', 'bg-amber-50 text-amber-600': kT.statut === 'rendu', 'bg-ink text-brand-50': ['paiement', 'envoi', 'programme'].includes(kT.statut) }">
                                            <svg x-show="kT.statut === 'reussi'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" class="h-5 w-5"><path d="M5 12l4.5 4.5L19 7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                            <svg x-show="kT.statut === 'echoue'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" class="h-5 w-5"><path d="M7 7l10 10M17 7L7 17" stroke-linecap="round"/></svg>
                                            <svg x-show="kT.statut === 'rendu'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5"><path d="M9 14 4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 0 1 0 11H11"/></svg>
                                            <svg x-show="kT.statut === 'programme'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-[1.0909rem] w-[1.0909rem]"><circle cx="12" cy="13" r="8"/><path d="M12 9v4l2.5 1.5M9 2h6"/></svg>
                                            <span x-show="kT.statut === 'paiement' || kT.statut === 'envoi'" class="grid place-items-center"><x-fin name="ui-envoyer" class="h-[1.0909rem] w-[1.0909rem]" /></span>
                                        </span>
                                        <span x-show="kT.statut === 'paiement' || kT.statut === 'envoi'" class="absolute -bottom-0.5 -right-0.5 h-3 w-3 animate-pulse rounded-full bg-brand-500 ring-2 ring-brand-50"></span>
                                    </span>
                                    <div class="min-w-0 leading-tight">
                                        <h2 class="text-base" x-text="{ paiement: 'Transfert en cours', envoi: 'Transfert en cours', programme: 'Transfert programmé', reussi: 'Transfert réussi', echoue: 'Paiement non abouti', rendu: kT.annule ? 'Transfert annulé' : 'Envoi non abouti' }[kT.statut]"></h2>
                                        <p class="truncate text-[0.6061rem] text-ink/50" x-text="money(kT.montant) + ' · ' + kNomMoyen(kT.de_pays, kT.de_methode) + ' → ' + kNomMoyen(kT.vers_pays, kT.vers_methode)"></p>
                                    </div>
                                </div>
                                <div class="no-scrollbar min-h-0 flex-1 overflow-y-auto px-4 pt-1">
                                    <template x-for="(e, i) in kEtapes()" :key="'ke' + e.cle">
                                        <div>
                                            <div x-show="i > 0" class="k-chaine-v ml-[1.0606rem] h-[1.6970rem] w-[0.3636rem] -translate-x-1/2"
                                                 x-bind:class="['en_cours', 'operateur'].includes(e.etat) && 'k-anime'"
                                                 x-bind:style="{ backgroundImage: 'url(\'data:image/svg+xml,' + (kT.statut === 'reussi' ? '{{ $chaineVVerte }}' : (['en_cours', 'operateur', 'fait'].includes(e.etat) ? '{{ $chaineVOrange }}' : '{{ $chaineTransfert }}')) + '\')' }"></div>
                                            <div class="flex items-center gap-2.5" x-bind:class="e.etat === 'attente' && 'opacity-50'">
                                                <span class="relative shrink-0">
                                                <span x-show="['en_cours', 'operateur'].includes(e.etat)" class="k-onde absolute inset-0 rounded-full bg-brand-500/40"></span>
                                                <span class="relative grid h-[2.1212rem] w-[2.1212rem] place-items-center rounded-full text-[0.6667rem]"
                                                      x-bind:class="{ 'bg-ink/10 text-ink/50': e.etat === 'attente', 'bg-white ring-2 ring-brand-500': e.etat === 'en_cours', 'bg-green-100 text-green-600': e.etat === 'fait', 'bg-red-50 text-red-600': e.etat === 'echoue', 'bg-amber-50 text-amber-600': ['operateur', 'rendu', 'programme'].includes(e.etat) }">
                                                    <span x-show="e.etat === 'attente'" x-text="i + 1"></span>
                                                    <span x-show="e.etat === 'en_cours'" class="h-3.5 w-3.5 animate-spin rounded-full border-2 border-ink/15 border-t-brand-500"></span>
                                                    <svg x-show="e.etat === 'fait'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" class="h-3.5 w-3.5"><path d="M5 12l4.5 4.5L19 7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                                    <svg x-show="e.etat === 'echoue'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" class="h-3.5 w-3.5"><path d="M7 7l10 10M17 7L7 17" stroke-linecap="round"/></svg>
                                                    <svg x-show="e.etat === 'operateur' || e.etat === 'programme'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-3.5 w-3.5"><circle cx="12" cy="12" r="8"/><path d="M12 8v4l2.5 1.5" stroke-linecap="round"/></svg>
                                                    <svg x-show="e.etat === 'rendu'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5"><path d="M9 14 4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 0 1 0 11H11"/></svg>
                                                </span>
                                                </span>
                                                <div class="min-w-0 flex-1 leading-tight">
                                                    <p class="text-[0.7273rem]" x-text="e.titre"></p>
                                                    <p class="text-[0.6061rem]" x-bind:class="e.etat === 'echoue' ? 'text-red-600' : 'text-ink/45'" x-text="e.texte"></p>
                                                </div>
                                                <img x-show="e.img" x-bind:src="e.img" alt="" class="h-[1.8182rem] w-[1.8182rem] shrink-0 rounded-full bg-white object-cover ring-1 ring-ink/10">
                                            </div>
                                        </div>
                                    </template>
                                    <div x-show="kT.statut === 'paiement' && kT.action" class="mt-3 space-y-2">
                                        <p class="rounded-2xl bg-white px-4 py-2.5 text-[0.6667rem] leading-relaxed text-ink/80 ring-1 ring-ink/10" x-text="kConsigne()"></p>
                                        <div x-show="kT.action && kT.action.liens && (kT.action.liens.orange_money || kT.action.liens.maxit)" class="grid grid-cols-2 gap-2">
                                            <a x-show="kT.action && kT.action.liens && kT.action.liens.orange_money" x-bind:href="kT.action && kT.action.liens ? kT.action.liens.orange_money : '#'" target="_blank" rel="noopener"
                                               class="rounded-full bg-ink py-2.5 text-center text-sm text-brand-50 transition-colors hover:bg-coal">Orange Money</a>
                                            <a x-show="kT.action && kT.action.liens && kT.action.liens.maxit" x-bind:href="kT.action && kT.action.liens ? kT.action.liens.maxit : '#'" target="_blank" rel="noopener"
                                               class="rounded-full bg-white py-2.5 text-center text-sm ring-1 ring-ink/15 transition hover:ring-ink/30">Max it</a>
                                        </div>
                                        <a x-show="kT.action && kT.action.url && !(kT.action.liens && (kT.action.liens.orange_money || kT.action.liens.maxit))" x-bind:href="kT.action ? kT.action.url : '#'" target="_blank" rel="noopener"
                                           class="block w-full rounded-full bg-ink py-2.5 text-center text-sm text-brand-50 transition-colors hover:bg-coal" x-text="'Ouvrir ' + kNomMoyen(kT.de_pays, kT.de_methode)"></a>
                                        <a x-show="kT.action && kT.action.ussd && !kT.action.url" x-bind:href="aTelLien(kT.action ? kT.action.ussd : '')"
                                           class="block w-full rounded-full bg-ink py-2.5 text-center text-sm text-brand-50 transition-colors hover:bg-coal" x-text="'Composer ' + (kT.action ? kT.action.ussd : '')"></a>
                                    </div>
                                    <p x-show="kT.statut === 'echoue' && kT.rapide" class="mt-3 rounded-2xl bg-white px-4 py-2.5 text-[0.6667rem] leading-relaxed text-ink/70 ring-1 ring-ink/10"
                                       x-text="kNomMoyen(kT.de_pays, kT.de_methode) + ' a refusé tout de suite, avant de vous demander votre code secret : rien n’a été prélevé. Vérifiez que le compte ' + kNomMoyen(kT.de_pays, kT.de_methode) + ' de ce numéro est actif, qu’il contient au moins ' + money(kT.montant) + ' et qu’aucune autre opération n’attend sur le téléphone, puis réessayez — ou payez avec un autre numéro.'"></p>
                                    <div x-show="['reussi', 'rendu', 'programme'].includes(kT.statut)" class="mt-3 space-y-1 rounded-2xl bg-white px-4 py-2.5 text-[0.6667rem] ring-1 ring-ink/10">
                                        <div class="flex justify-between gap-3"><span class="text-ink/55">Payé</span><span x-text="money(kT.montant)"></span></div>
                                        <div class="flex justify-between gap-3"><span class="text-ink/55" x-text="kT.statut === 'rendu' ? 'Frais du paiement (seuls gardés)' : 'Frais'"></span><span x-text="'− ' + money(kT.statut === 'rendu' && kT.rendu ? kT.montant - kT.rendu.montant : kT.frais)"></span></div>
                                        <div x-show="kT.statut !== 'rendu'" class="flex justify-between gap-3"><span class="text-ink/55" x-text="kT.statut === 'programme' ? 'Il recevra' : 'Reçu'"></span><span class="text-green-700" x-text="money(kT.net)"></span></div>
                                        <div x-show="kT.statut === 'rendu'" class="flex justify-between gap-3"><span class="text-ink/55" x-text="'Rendu sur votre solde ' + (kT.rendu ? kNomPays(kT.rendu.pays) : '')"></span><span class="text-amber-700" x-text="kT.rendu ? money(kT.rendu.montant) : ''"></span></div>
                                    </div>
                                    <button type="button" x-show="kT.statut === 'programme'" x-on:click="kAgir('annuler')" x-bind:disabled="kAction"
                                            class="mt-2 w-full py-1.5 text-center text-[0.6667rem] text-red-600 underline-offset-2 hover:underline">Annuler l’envoi (rendu sur votre solde)</button>
                                    <p x-show="kT.statut === 'paiement' || kT.statut === 'envoi'" class="mt-3 flex items-center gap-2 pb-1 text-[0.6061rem] text-ink/50">
                                        <span class="h-3 w-3 shrink-0 animate-spin rounded-full border-2 border-ink/15 border-t-brand-500"></span>
                                        <span>Vous pouvez fermer : le transfert continue, il est dans l’historique.</span>
                                    </p>
                                </div>
                                <div class="grid shrink-0 grid-cols-2 gap-2 px-4 pb-4 pt-2.5">
                                    <button type="button" x-on:click="kFermer()" class="rounded-full bg-white px-4 py-3 text-sm ring-1 ring-ink/15 transition hover:ring-ink/30">Fermer</button>
                                    <button type="button" x-show="kT.statut === 'programme'" x-on:click="kAgir('maintenant')" x-bind:disabled="kAction"
                                            class="truncate rounded-full bg-ink px-4 py-3 text-sm text-brand-50 transition-colors hover:bg-coal" x-text="kAction ? 'Un instant…' : 'Envoyer maintenant'"></button>
                                    <button type="button" x-show="kT.statut !== 'programme'" x-on:click="kNouveau()" x-bind:disabled="kT.statut === 'paiement' || kT.statut === 'envoi'"
                                            x-bind:class="kT.statut === 'paiement' || kT.statut === 'envoi' ? 'cursor-not-allowed bg-ink/25 text-white/80' : 'bg-ink text-brand-50 hover:bg-coal'"
                                            class="rounded-full px-4 py-3 text-sm transition-colors" x-text="kT.statut === 'echoue' ? 'Réessayer' : 'Nouveau transfert'"></button>
                                </div>
                            </div>
                        </template>
                    </div>

                    {{-- 3. L'historique --}}
                    <div x-show="kVue === 'historique'" x-cloak class="flex min-h-0 flex-1 flex-col">
                        <div class="flex shrink-0 items-center gap-3 px-4 pb-2.5 pt-4">
                            <span class="grid h-[2.1818rem] w-[2.1818rem] shrink-0 place-items-center rounded-full bg-ink text-brand-50">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l3 2"/></svg>
                            </span>
                            <div class="min-w-0 leading-tight">
                                <h2 class="text-base">Vos transferts</h2>
                                <p class="text-[0.6061rem] text-ink/50" x-text="kr.historique.length ? kr.historique.length + ' dernier' + (kr.historique.length > 1 ? 's' : '') : 'Aucun pour le moment'"></p>
                            </div>
                        </div>
                        <div class="no-scrollbar min-h-0 flex-1 overflow-y-auto px-4">
                            <div class="divide-y divide-ink/5 rounded-2xl bg-white px-3.5 ring-1 ring-ink/10" x-show="kr.historique.length">
                                <template x-for="h in kr.historique" :key="'kh' + h.jeton">
                                    <button type="button" x-on:click="kVoir(h.jeton)" class="flex w-full items-center gap-2.5 py-2.5 text-left">
                                        <span class="relative h-[1.8182rem] w-[2.6667rem] shrink-0">
                                            <img x-bind:src="kImg(h.de_pays, h.de_methode)" alt="" class="absolute left-0 top-0 h-[1.8182rem] w-[1.8182rem] rounded-full bg-white object-cover ring-2 ring-white">
                                            <img x-bind:src="kImg(h.vers_pays, h.vers_methode)" alt="" class="absolute right-0 top-0 h-[1.8182rem] w-[1.8182rem] rounded-full bg-white object-cover ring-2 ring-white">
                                        </span>
                                        <span class="min-w-0 flex-1 leading-tight">
                                            <span class="block truncate text-[0.7273rem]" x-text="kNomPays(h.vers_pays) + ' · ' + kTel(h.vers_tel)"></span>
                                            <span class="block truncate text-[0.6061rem] text-ink/45" x-text="h.statut === 'programme' && h.prevu ? 'Prévu ' + kQuand(h.prevu) : kDate(h.date)"></span>
                                        </span>
                                        <span class="shrink-0 text-right leading-tight">
                                            <span class="block text-[0.7273rem]" x-text="money(h.net)"></span>
                                            <span class="block text-[0.6061rem]" x-bind:class="{ 'text-green-600': h.statut === 'reussi', 'text-red-500': h.statut === 'echoue', 'text-amber-600': ['rendu', 'paiement', 'envoi', 'programme'].includes(h.statut) }"
                                                  x-text="{ paiement: 'Paiement…', envoi: 'En cours…', programme: 'Programmé', reussi: 'Reçu', echoue: 'Non payé', rendu: 'Rendu' }[h.statut]"></span>
                                        </span>
                                    </button>
                                </template>
                            </div>
                            <p x-show="!kr.historique.length" class="rounded-2xl bg-white px-4 py-6 text-center text-[0.7273rem] text-ink/50 ring-1 ring-ink/10">Vos transferts apparaîtront ici.</p>
                        </div>
                        <div class="shrink-0 px-4 pb-4 pt-2.5">
                            <button type="button" x-on:click="kVue = kT && ['paiement', 'envoi', 'programme'].includes(kT.statut) ? 'suivi' : 'form'" class="w-full rounded-full bg-white px-4 py-3 text-sm ring-1 ring-ink/15 transition hover:ring-ink/30">Retour</button>
                        </div>
                    </div>

                    {{-- Les menus : posés au-dessus de la fenêtre, sous ou au-dessus du bouton touché --}}
                    <div x-show="kMenu" x-cloak x-on:click.stop
                         x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 scale-[0.98]" x-transition:enter-end="opacity-100 scale-100"
                         x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                         class="absolute inset-x-4 z-40 rounded-[1.5rem] bg-ink p-[0.3636rem] text-brand-50 shadow-warm"
                         x-bind:class="kPos.dessous ? 'origin-top' : 'origin-bottom'"
                         x-bind:style="kPos.dessous ? 'top:' + kPos.y + 'px' : 'bottom:' + kPos.y + 'px'">
                        <span class="absolute h-[0.7273rem] w-[0.7273rem] -translate-x-1/2 rotate-45 rounded-[0.1212rem] bg-ink" aria-hidden="true"
                              x-bind:class="kPos.dessous ? '-top-[0.3030rem]' : '-bottom-[0.3030rem]'" x-bind:style="'left:' + kPos.pointe + 'px'"></span>
                        <p class="relative px-3 pb-1 pt-1.5 text-[0.6061rem] uppercase tracking-wide text-brand-50/45" x-text="kTitreMenu()"></p>
                        <div class="relative overflow-y-auto" role="listbox" x-bind:style="'max-height:' + kPos.h + 'px'">
                            {{-- Pays --}}
                            <template x-for="c in (kMenu && kMenu.endsWith('-pays') ? kr.pays : [])" :key="'kp' + c.code">
                                <button type="button" role="option" x-on:click="kChoisirPays(kCote(), c)" x-bind:disabled="!kPaysOuvert(kCote(), c)"
                                        class="flex w-full items-center gap-2.5 rounded-full px-3 py-[0.5455rem] text-left transition-colors"
                                        x-bind:class="!kPaysOuvert(kCote(), c) ? 'cursor-not-allowed opacity-35' : (kPays(kCote()) && kPays(kCote()).code === c.code ? 'bg-white/10' : 'hover:bg-white/5 active:bg-white/10')">
                                    <img x-bind:src="c.flag" alt="" class="h-[1rem] w-[1.3939rem] shrink-0 rounded object-cover">
                                    <span class="min-w-0 flex-1 truncate text-[0.7273rem]" x-text="c.name"></span>
                                    <span class="shrink-0 text-[0.6061rem] text-brand-50/45" x-text="kPaysOuvert(kCote(), c) ? c.dial : 'Indisponible'"></span>
                                    <span class="grid h-[1.0909rem] w-[1.0909rem] shrink-0 place-items-center rounded-full" x-bind:class="kPays(kCote()) && kPays(kCote()).code === c.code ? 'bg-brand-500 text-white' : 'ring-1 ring-white/20'">
                                        <svg x-show="kPays(kCote()) && kPays(kCote()).code === c.code" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" class="h-[0.6061rem] w-[0.6061rem]"><path d="M5 12l4.5 4.5L19 7"/></svg>
                                    </span>
                                </button>
                            </template>
                            {{-- Réseaux --}}
                            <template x-for="m in (kMenu && kMenu.endsWith('-reseau') && kPays(kCote()) ? kPays(kCote()).moyens : [])" :key="'km' + m.code">
                                <button type="button" role="option" x-on:click="kChoisirMoyen(kCote(), m)" x-bind:disabled="!kMoyenOuvert(kCote(), m)"
                                        class="flex w-full items-center gap-2.5 rounded-full px-3 py-[0.4242rem] text-left transition-colors"
                                        x-bind:class="!kMoyenOuvert(kCote(), m) ? 'cursor-not-allowed opacity-35' : (kMoyen(kCote()) && kMoyen(kCote()).code === m.code ? 'bg-white/10' : 'hover:bg-white/5 active:bg-white/10')">
                                    <img x-bind:src="m.img" alt="" class="h-[1.6970rem] w-[1.6970rem] shrink-0 rounded-full bg-white object-cover">
                                    <span class="min-w-0 flex-1 truncate text-[0.7273rem]" x-text="m.name"></span>
                                    <span class="shrink-0 text-[0.6061rem] text-brand-50/45" x-text="kMoyenOuvert(kCote(), m) ? 'frais ' + pct(kCote() === 'de' ? m.tauxDe : m.tauxVers) + ' %' : 'Indisponible'"></span>
                                    <span class="grid h-[1.0909rem] w-[1.0909rem] shrink-0 place-items-center rounded-full" x-bind:class="kMoyen(kCote()) && kMoyen(kCote()).code === m.code ? 'bg-brand-500 text-white' : 'ring-1 ring-white/20'">
                                        <svg x-show="kMoyen(kCote()) && kMoyen(kCote()).code === m.code" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" class="h-[0.6061rem] w-[0.6061rem]"><path d="M5 12l4.5 4.5L19 7"/></svg>
                                    </span>
                                </button>
                            </template>
                            {{-- Numéros déjà utilisés --}}
                            <template x-for="n in (kMenu && kMenu.endsWith('-recents') ? kr.recents[kCote()] : [])" :key="'kn' + n.pays + n.tel">
                                <button type="button" role="option" x-on:click="kChoisirRecent(kCote(), n)"
                                        class="flex w-full items-center gap-2.5 rounded-full px-3 py-[0.4242rem] text-left transition-colors hover:bg-white/5 active:bg-white/10">
                                    <img x-bind:src="kImg(n.pays, n.methode)" alt="" class="h-[1.6970rem] w-[1.6970rem] shrink-0 rounded-full bg-white object-cover">
                                    <span class="min-w-0 flex-1 leading-tight">
                                        <span class="block truncate text-[0.7273rem]" x-text="kDial(n.pays) + ' ' + kTel(n.tel)"></span>
                                        <span class="block truncate text-[0.6061rem] text-brand-50/45" x-text="kNomMoyen(n.pays, n.methode) + ' · ' + kNomPays(n.pays)"></span>
                                    </span>
                                    <img x-bind:src="kDrapeau(n.pays)" alt="" class="h-[0.8485rem] w-[1.1515rem] shrink-0 rounded object-cover">
                                </button>
                            </template>
                            {{-- Quand envoyer --}}
                            <template x-if="kMenu === 'quand'">
                                <div>
                                    <template x-for="o in kQuandOptions()" :key="'kq' + o.cle">
                                        <button type="button" role="option" x-on:click="kChoisirQuand(o)"
                                                class="flex w-full items-center gap-2.5 rounded-full px-3 py-[0.5455rem] text-left transition-colors"
                                                x-bind:class="kQuandChoisi(o) ? 'bg-white/10' : 'hover:bg-white/5 active:bg-white/10'">
                                            <span class="min-w-0 flex-1 truncate text-[0.7273rem]" x-text="o.libelle"></span>
                                            <span class="shrink-0 text-[0.6061rem] text-brand-50/45" x-text="o.detail"></span>
                                            <span class="grid h-[1.0909rem] w-[1.0909rem] shrink-0 place-items-center rounded-full" x-bind:class="kQuandChoisi(o) ? 'bg-brand-500 text-white' : 'ring-1 ring-white/20'">
                                                <svg x-show="kQuandChoisi(o)" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" class="h-[0.6061rem] w-[0.6061rem]"><path d="M5 12l4.5 4.5L19 7"/></svg>
                                            </span>
                                        </button>
                                    </template>
                                    <div class="mt-1 flex items-center gap-2 rounded-full bg-white/5 py-1 pl-3 pr-1">
                                        <span class="shrink-0 text-[0.6667rem] text-brand-50/60">Autre</span>
                                        <input type="datetime-local" x-model="kQuandLibre" x-bind:min="kQuandMin()" class="min-w-0 flex-1 bg-transparent text-[0.6667rem] text-brand-50 outline-none [color-scheme:dark]">
                                        <button type="button" x-on:click="kQuandValider()" class="shrink-0 rounded-full bg-brand-500 px-3 py-1.5 text-[0.6061rem] text-white">OK</button>
                                    </div>
                                    <p class="px-3 pb-1 pt-2 text-[0.5455rem] leading-snug text-brand-50/45">Vous payez maintenant ; l’argent part à l’heure choisie. Avant, vous pourrez l’envoyer tout de suite ou annuler.</p>
                                </div>
                            </template>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- ============ RETRAIT (bottomsheet à étapes) ============ --}}
        <div x-show="rOpen" x-cloak data-feuille class="fixed inset-0 z-[100]">
            <div data-feuille-fond class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="rFermer()"></div>
            <div data-feuille-cadre class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="rFermer()">
                <div data-feuille-panneau class="mx-auto max-h-[90vh] w-full max-w-sm overflow-y-auto rounded-4xl border border-ink/10 bg-brand-50 p-5 shadow-warm" x-on:click.stop>

                    @if (! $verified)
                        <x-kyc-gate :status="$kycStatus" action="effectuer un retrait" />
                    @else
                    {{-- ===== LE TCHIN PIN (ou la biométrie) avant le retrait (30 sept. 2026) : components/clavier-pin ===== --}}
                    <x-clavier-pin quand="rp.ouvert" icone="ui-retrait" />

                    {{-- ===== LA FIN d'un retrait réussi : l'animation du dépôt (envoi.json), puis la page s'actualise ===== --}}
                    <div x-show="rFin" x-cloak>
                        <div x-ref="rAnim" class="mx-auto -mt-[0.7273rem] aspect-square w-[64%]" aria-hidden="true"></div>
                        <h2 class="-mt-[0.9697rem] text-center text-lg leading-tight">Retrait envoyé</h2>
                        <p class="mt-1 truncate text-center text-[0.6667rem] text-ink/50" x-text="rFin ? rFin.sous : ''"></p>
                        <div class="mt-4 space-y-1.5 rounded-2xl bg-white px-4 py-3 text-sm ring-1 ring-ink/10">
                            <div class="flex justify-between gap-3"><span class="text-ink/55">Envoyé</span><span class="text-green-700" x-text="rFin ? rFin.envoye : ''"></span></div>
                            <div class="flex justify-between gap-3"><span class="text-ink/55">Retiré de votre solde</span><span x-text="rFin ? rFin.retire : ''"></span></div>
                        </div>
                        <p class="mt-3 flex items-center justify-center gap-2 text-xs text-ink/45"><span class="h-3 w-3 animate-spin rounded-full border-2 border-ink/15 border-t-ink/50"></span>Actualisation de la page…</p>
                    </div>

                    <div x-show="!rp.ouvert && !rFin">
                    {{-- ===== LE CHOIX : Argent (Mobile Money) ou Crypto (TRON) ===== --}}
                    <div x-show="rMode === null" x-cloak>
                        <div class="flex items-center gap-3.5">
                            <span class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-ink text-brand-50"><x-fin name="ui-retrait" class="h-6 w-6" /></span>
                            <h2 class="min-w-0 text-lg leading-snug">Que voulez-vous retirer ?</h2>
                        </div>
                        <div class="mt-5 grid grid-cols-2 gap-2">
                            <button type="button" x-on:click="rMode = 'argent'"
                                    class="flex h-[3.3939rem] min-w-0 items-center gap-[0.4848rem] rounded-full bg-white pl-[0.3636rem] pr-[0.7273rem] text-left ring-1 ring-ink/10 transition hover:ring-ink/30 active:scale-[0.98]">
                                <span class="grid h-[2.6667rem] w-[2.6667rem] shrink-0 place-items-center rounded-full bg-ink text-brand-50"><x-fin name="money-11435455" class="h-[1.2121rem] w-[1.2121rem]" /></span>
                                <span class="min-w-0 flex-1 leading-tight"><span class="block text-[0.7879rem]">Argent</span><span class="block text-[0.6061rem] text-ink/45">Mobile Money</span></span>
                            </button>
                            <button type="button" x-on:click="xOuvrir()" x-bind:disabled="!xr.actif"
                                    x-bind:class="xr.actif ? 'hover:ring-ink/30 active:scale-[0.98]' : 'cursor-not-allowed opacity-50'"
                                    class="flex h-[3.3939rem] min-w-0 items-center gap-[0.4848rem] rounded-full bg-white pl-[0.3636rem] pr-[0.7273rem] text-left ring-1 ring-ink/10 transition">
                                <span class="grid h-[2.6667rem] w-[2.6667rem] shrink-0 place-items-center rounded-full bg-ink text-brand-50"><x-fin name="bitcoin-11435400" class="h-[1.2121rem] w-[1.2121rem]" /></span>
                                {{-- Sous « Crypto » : les logos des cryptos qu'on peut retirer (17 oct. 2026). --}}
                                <span class="min-w-0 flex-1 leading-tight">
                                    <span class="block text-[0.7879rem]">Crypto</span>
                                    <span x-show="xr.actif" class="mt-[0.1212rem] flex items-center">
                                        <template x-for="(c, i) in xCryptosOuvertes()" :key="'lx' + c.code">
                                            <img x-bind:src="c.logo" alt="" class="shrink-0 rounded-full ring-1 ring-white"
                                                 x-bind:style="{ width: '.9697rem', height: '.9697rem', marginLeft: i ? '-0.2424rem' : '0', zIndex: 10 - i }">
                                        </template>
                                    </span>
                                    <span x-show="!xr.actif" class="block text-[0.6061rem] text-ink/45">Bientôt</span>
                                </span>
                            </button>
                        </div>
                        <button type="button" x-on:click="rOpen = false" class="mt-6 w-full rounded-full bg-ink py-3.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">Fermer</button>
                    </div>

                    {{-- ===== CRYPTO (2 oct. 2026) : quelle crypto, combien, l'adresse, le Tchin PIN, puis l'envoi automatique ===== --}}
                    <div x-show="rMode === 'crypto'" x-cloak>
                        {{-- 0. Quelle crypto : les pilules comme au dépôt, avec ce qui est disponible --}}
                        <div x-show="xStep === 0">
                            <div class="mb-4 flex items-center gap-3.5">
                                <span class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-ink text-brand-50"><x-fin name="bitcoin-11435400" class="h-6 w-6" /></span>
                                <h2 class="min-w-0 text-lg leading-snug">Quelle crypto retirer ?</h2>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <template x-for="(c, i) in xr.cryptos" :key="'xc' + c.code">
                                    <button type="button" x-on:click="xChoisirCrypto(c.code)" x-bind:disabled="!xCryptoPossible(c)"
                                            x-bind:class="{ 'bg-white ring-ink/10 hover:ring-ink/30 active:scale-[0.98]': xCryptoPossible(c), 'cursor-not-allowed bg-ink/[0.03] opacity-50 ring-ink/5': !xCryptoPossible(c), 'col-span-2': xr.cryptos.length % 2 === 1 && i === xr.cryptos.length - 1 }"
                                            class="flex h-[3.3939rem] min-w-0 items-center gap-[0.4848rem] rounded-full pl-[0.3636rem] pr-[0.7273rem] text-left ring-1 transition">
                                        <img x-bind:src="c.logo" alt="" class="h-[2.6667rem] w-[2.6667rem] shrink-0 rounded-full">
                                        <span class="min-w-0 flex-1 leading-tight"><span class="block text-[0.7879rem]" x-text="c.nom"></span>
                                            <span class="block truncate text-[0.6061rem] text-ink/45" x-text="c.actif ? nb(c.solde) + ' ' + c.code : 'Bientôt'"></span></span>
                                    </button>
                                </template>
                            </div>
                            <button type="button" x-on:click="rMode = null" class="mt-5 w-full rounded-full bg-white px-4 py-3 text-sm ring-1 ring-ink/15 transition hover:ring-ink/30">Retour</button>
                        </div>

                        {{-- 1. Le montant (frais PRIS DEDANS) et l'adresse qui reçoit --}}
                        <div x-show="xStep === 1">
                            <div class="mb-4 flex items-center gap-3.5">
                                <img x-bind:src="xC().logo" alt="" class="h-12 w-12 shrink-0 rounded-full">
                                <div class="min-w-0">
                                    <h2 class="text-lg leading-snug" x-text="xC().code === 'USDT' ? 'Combien d’USDT ?' : 'Combien de ' + (xC().code === 'TRX' ? 'TRON' : xC().code) + ' ?'"></h2>
                                    <p class="text-[0.6667rem] text-ink/50">Disponible <span class="text-ink" x-text="xu(xC().solde)"></span></p>
                                </div>
                            </div>
                            <div class="flex items-center rounded-full border bg-white py-[0.3636rem] pl-5 pr-[0.3636rem] transition-colors"
                                 x-bind:class="xMontantRouge() ? 'border-red-400 bg-red-50/40' : 'border-ink/15'">
                                <div class="min-w-0 flex-1">
                                    <label class="block text-[0.6061rem] text-ink/55">À retirer de votre solde</label>
                                    <div class="flex items-baseline gap-2">
                                        <input type="text" inputmode="decimal" x-model="xMontant" x-on:blur="xTouche = true" placeholder="0" autocomplete="off"
                                               class="w-full min-w-0 bg-transparent text-xl tracking-tight outline-none">
                                        <span class="shrink-0 text-sm text-ink/45" x-text="xC().code"></span>
                                    </div>
                                </div>
                                <button type="button" x-on:click="xMax()" class="ml-2 h-[2.6667rem] shrink-0 rounded-full bg-ink px-[1.0909rem] text-[0.7273rem] text-brand-50 transition-colors hover:bg-coal active:scale-95">Max</button>
                            </div>
                            <div class="mt-2.5 flex items-center rounded-full border bg-white py-[0.3636rem] pl-5 pr-[0.3636rem] transition-colors"
                                 x-bind:class="xAdresseRouge() ? 'border-red-400 bg-red-50/40' : 'border-ink/15'">
                                <div class="min-w-0 flex-1">
                                    <label class="flex items-center gap-1.5 text-[0.6061rem] text-ink/55"><span x-text="'Adresse ' + xC().reseau + ' qui reçoit'"></span>
                                        <span x-show="xAdr.etat === 'verif'" class="h-2.5 w-2.5 animate-spin rounded-full border-2 border-ink/15 border-t-ink/50"></span>
                                        <svg x-show="xAdr.etat === 'ok'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" class="h-3 w-3 text-green-600"><path d="M5 12l4.5 4.5L19 7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                    </label>
                                    <input type="text" x-model="xAdresse" x-on:input="xAdresseChangee()" x-bind:placeholder="xC().placeholder" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false"
                                           class="w-full min-w-0 truncate bg-transparent py-[0.1212rem] text-[0.7879rem] outline-none">
                                </div>
                                <button type="button" x-on:click="xColler()" class="ml-1.5 h-[2.6667rem] shrink-0 rounded-full bg-ink px-[1.0909rem] text-[0.7273rem] text-brand-50 transition-colors hover:bg-coal active:scale-95">Coller</button>
                            </div>
                            {{-- Sans rien taper : son portefeuille (navigateur de TronLink, OKX…) et ses adresses déjà utilisées --}}
                            <div x-show="xRaccourcis().length" x-cloak class="mt-2 flex flex-wrap gap-1.5">
                                <template x-for="c in xRaccourcis()" :key="c.adresse">
                                    <button type="button" x-on:click="xChoisirAdresse(c.adresse)"
                                            x-bind:class="String(xAdresse).trim() === c.adresse ? 'ring-brand-500 bg-brand-500/10' : 'ring-ink/10 bg-white hover:ring-ink/30'"
                                            class="flex items-center gap-1.5 rounded-full px-3 py-1.5 text-[0.6667rem] ring-1 transition">
                                        <span x-text="c.nom"></span><span class="text-ink/45" x-text="court(c.adresse)"></span>
                                    </button>
                                </template>
                            </div>
                            {{-- GRAM : le commentaire du virement (17 oct. 2026) - Binance, OKX… l'exigent pour créditer. --}}
                            <div x-show="xC().famille === 'ton'" x-cloak class="mt-2 rounded-full border border-ink/15 bg-white px-4 py-[0.4848rem]">
                                <label class="block text-[0.6061rem] text-ink/55">Commentaire (mémo), si votre plateforme le demande</label>
                                <input type="text" x-model="xMemo" maxlength="120" placeholder="Facultatif" autocomplete="off" autocapitalize="off" spellcheck="false"
                                       class="w-full min-w-0 bg-transparent py-[0.1212rem] text-[0.7879rem] outline-none">
                            </div>
                            {{-- Le calcul : pris dans le montant --}}
                            <div x-show="xValideMontant()" x-cloak class="mt-3 space-y-1.5 rounded-2xl bg-white px-4 py-3 text-sm">
                                <div class="flex justify-between gap-3"><span class="text-ink/55">Retiré de votre solde</span><span x-text="xu(xNombre())"></span></div>
                                <div class="flex justify-between gap-3"><span class="text-ink/55" x-text="'Frais Tchin (' + (xNombre() * xC().frais < (xC().fraisMinimum || 0) ? 'minimum' : pct(xC().frais) + ' %') + ')'"></span><span class="text-ink/70" x-text="'− ' + xu(xFrais())"></span></div>
                                <div class="flex justify-between gap-3"><span class="text-ink/55" x-text="'Réseau ' + (xC().reseauCourt || xC().nom)"></span>
                                    <span class="text-ink/70" x-text="xReseauConnu() ? '− ' + xu(xReseau()) : (xAdr.etat === 'reseau' ? 'réseau muet, réessayez' : 'selon l’adresse')"></span></div>
                                <div x-show="xActivation() > 0" class="flex justify-between gap-3"><span class="text-ink/55">Activation de l’adresse</span><span class="text-ink/70" x-text="'− ' + xu(xActivation())"></span></div>
                                <div class="mt-1 flex justify-between gap-3 border-t border-ink/10 pt-2">
                                    <span>Vous recevez</span>
                                    <span class="text-base" x-bind:class="xRecu() >= Math.max(xC().recuMinimum, xRente()) ? 'text-brand-500' : 'text-red-500'" x-text="xReseauConnu() ? xu(Math.max(0, xRecu())) : '…'"></span>
                                </div>
                                <p x-show="xActivation() > 0" class="text-[0.6667rem] leading-snug text-ink/45">Premier envoi vers cette adresse : le réseau TRON la fait payer pour l’activer. Les suivants n’ont pas ces frais.</p>
                                <p x-show="xRente() > 0" class="text-[0.6667rem] leading-snug text-ink/45">Adresse Solana neuve : le réseau lui demande de recevoir au moins <span x-text="xu(xRente())"></span>.</p>
                                <div x-show="xC().xof" class="flex justify-between gap-3 pt-1 text-xs text-ink/50">
                                    <span class="flex items-center gap-1.5"><span class="h-1.5 w-1.5 animate-pulse rounded-full bg-green-500"></span>Cours du moment</span>
                                    <span class="text-right">
                                        <span class="block" x-text="'≈ ' + xDevise(Math.max(0, xRecu()))"></span>
                                        <span x-show="!cCfa()" class="block" x-text="'≈ ' + xFcfa(Math.max(0, xRecu()))"></span>
                                    </span>
                                </div>
                            </div>
                            <p class="mt-3 text-xs text-ink/45" x-text="'Minimum ' + xu(xC().minimum) + '. Les frais sont pris dans le montant. Seulement une adresse du réseau ' + xC().reseau + '.'"></p>
                            <div class="mt-5 grid grid-cols-2 gap-2">
                                <button type="button" x-on:click="xRetourChoix()" class="rounded-full bg-white px-4 py-3 text-sm ring-1 ring-ink/15 transition hover:ring-ink/30">Retour</button>
                                <button type="button" x-on:click="xContinuer()" x-bind:disabled="!xPret()"
                                        x-bind:class="xPret() ? 'bg-ink text-brand-50 hover:bg-coal' : 'cursor-not-allowed bg-ink/25 text-white/80'"
                                        class="rounded-full px-4 py-3 text-sm transition-colors">Continuer</button>
                            </div>
                        </div>

                        {{-- 2. Vérifier avant d'envoyer : un envoi en crypto est définitif --}}
                        <div x-show="xStep === 2" x-cloak>
                            <div class="mb-4 flex items-center gap-3.5">
                                <img x-bind:src="xC().logo" alt="" class="h-12 w-12 shrink-0 rounded-full">
                                <h2 class="min-w-0 text-lg leading-snug">Vérifiez avant d’envoyer</h2>
                            </div>
                            <div class="space-y-1.5 rounded-2xl bg-white px-4 py-3 text-sm ring-1 ring-ink/10">
                                <div class="flex justify-between gap-3"><span class="text-ink/55">Retiré de votre solde</span><span x-text="xu(xNombre())"></span></div>
                                <div class="flex justify-between gap-3"><span class="text-ink/55" x-text="xActivation() > 0 ? 'Frais, réseau et activation' : 'Frais et réseau'"></span><span class="text-ink/70" x-text="'− ' + xu(Math.round((xFrais() + xReseau() + xActivation()) * 1e6) / 1e6)"></span></div>
                                <div class="mt-1 flex justify-between gap-3 border-t border-ink/10 pt-2"><span>Vous recevez</span><span class="text-base text-brand-500" x-text="xu(xRecu())"></span></div>
                            </div>
                            <div class="mt-2.5 rounded-2xl bg-white px-4 py-3 ring-1 ring-ink/10">
                                <p class="text-[0.6061rem] text-ink/55" x-text="'Sur l’adresse ' + xC().reseau"></p>
                                <p class="mt-0.5 break-all font-mono text-[0.7273rem] leading-snug" x-text="String(xAdresse).trim()"></p>
                                <p x-show="xC().famille === 'ton' && String(xMemo || '').trim()" x-cloak class="mt-1.5 text-[0.6061rem] text-ink/55">Commentaire : <span class="font-mono text-ink" x-text="String(xMemo || '').trim()"></span></p>
                            </div>
                            <p class="mt-3 text-xs leading-snug text-ink/50" x-text="'Un envoi en crypto est définitif : vérifiez que cette adresse est bien la vôtre, sur le réseau ' + xC().reseau + '. Votre Tchin PIN vous sera demandé.'"></p>
                            <div class="mt-5 grid grid-cols-2 gap-2">
                                <button type="button" x-on:click="xStep = 1" class="rounded-full bg-white px-4 py-3 text-sm ring-1 ring-ink/15 transition hover:ring-ink/30">Retour</button>
                                <button type="button" x-on:click="rConfirmer('crypto')" x-bind:disabled="xEnvoi"
                                        x-bind:class="xEnvoi ? 'cursor-not-allowed bg-ink/25 text-white/80' : 'bg-ink text-brand-50 hover:bg-coal'"
                                        class="rounded-full px-4 py-3 text-sm transition-colors" x-text="xEnvoi ? 'Un instant…' : 'Retirer'"></button>
                            </div>
                        </div>

                        {{-- 3. L'envoi : Tchin signe et diffuse tout seul ; la fenêtre suit le réseau --}}
                        <div x-show="xStep === 3" x-cloak>
                            <template x-if="xRetrait && (xRetrait.statut === 'attente' || xRetrait.statut === 'envoye' || xEnvol)">
                                <div data-envol-source="crypto">
                                    <div class="flex items-center gap-3">
                                        <span class="relative shrink-0">
                                            <img x-bind:src="xC().logo" alt="" class="h-[2.4242rem] w-[2.4242rem] rounded-full">
                                            <span class="absolute -bottom-0.5 -right-0.5 h-3 w-3 animate-pulse rounded-full bg-brand-500 ring-2 ring-brand-50"></span>
                                        </span>
                                        <div class="min-w-0">
                                            <h2 class="text-lg leading-tight" x-text="xRetrait.statut === 'envoye' ? 'Envoyé sur le réseau' : 'Envoi en cours'"></h2>
                                            <p class="mt-0.5 text-[0.6667rem] text-ink/50" x-text="xu(xRetrait.envoye) + ' · ' + court(xRetrait.adresse)"></p>
                                        </div>
                                    </div>
                                    <p class="mt-4 rounded-2xl bg-white px-4 py-3 text-[0.7879rem] leading-relaxed text-ink/80 ring-1 ring-ink/10"
                                       x-text="xRetrait.statut === 'envoye' ? 'Vos ' + xC().nom + ' sont partis. Le réseau ' + xC().reseau + ' les valide, en général en quelques secondes.' : 'Tchin signe et envoie vos ' + xC().nom + '. Si le réseau est chargé, l’envoi part tout seul dans les minutes qui viennent.'"></p>
                                    <a x-show="xRetrait.lien" x-bind:href="xRetrait.lien || '#'" target="_blank" rel="noopener" class="mt-2 block text-xs text-brand-500 hover:underline" x-text="'Voir la transaction sur ' + xC().explorateur"></a>
                                    <p class="mt-3 flex items-center gap-2 text-[0.7273rem] text-ink/55">
                                        <span class="h-3.5 w-3.5 shrink-0 animate-spin rounded-full border-2 border-ink/15 border-t-brand-500"></span>
                                        <span x-text="'En attente de la confirmation du réseau ' + xC().reseau + '…'"></span>
                                    </p>
                                    <button type="button" x-on:click="rOpen = false" class="mt-4 w-full rounded-full bg-white px-4 py-3 text-sm ring-1 ring-ink/15 transition hover:ring-ink/30">Fermer</button>
                                </div>
                            </template>
                            <template x-if="xRetrait && xRetrait.statut === 'confirme'">
                                <div data-envol-cible="crypto" x-bind:hidden="xEnvol">
                                    <div class="flex items-center gap-3">
                                        <span data-envol-icone class="grid h-[2.4242rem] w-[2.4242rem] shrink-0 place-items-center rounded-full bg-green-100 text-green-600"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" class="h-5 w-5"><path d="M5 12l4.5 4.5L19 7" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                                        <div class="min-w-0">
                                            <h2 class="text-lg leading-tight">Retrait réussi</h2>
                                            <p class="mt-0.5 text-[0.6667rem] text-ink/50" x-text="xC().nom + ' · ' + court(xRetrait.adresse)"></p>
                                        </div>
                                    </div>
                                    <div class="mt-4 space-y-1.5 rounded-2xl bg-white px-4 py-3 text-sm ring-1 ring-ink/10">
                                        <div class="flex justify-between gap-3"><span class="text-ink/55">Envoyé</span><span class="text-green-700" x-text="xu(xRetrait.envoye)"></span></div>
                                        <div class="flex justify-between gap-3"><span class="text-ink/55">Retiré de votre solde</span><span x-text="xu(xRetrait.montant)"></span></div>
                                        <div x-show="xRetrait.lien" class="flex justify-between gap-3"><span class="text-ink/55">Transaction</span><a x-bind:href="xRetrait.lien || '#'" target="_blank" rel="noopener" class="text-brand-500 hover:underline" x-text="xC().explorateur"></a></div>
                                    </div>
                                    <p class="mt-3 flex items-center gap-2 text-xs text-ink/45"><span class="h-3 w-3 animate-spin rounded-full border-2 border-ink/15 border-t-ink/50"></span>Actualisation de la page…</p>
                                </div>
                            </template>
                            <template x-if="xRetrait && xRetrait.statut === 'echoue'">
                                <div>
                                    <div class="flex items-center gap-3">
                                        <span class="grid h-[2.4242rem] w-[2.4242rem] shrink-0 place-items-center rounded-full bg-red-50 text-red-600"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" class="h-5 w-5"><path d="M7 7l10 10M17 7L7 17" stroke-linecap="round"/></svg></span>
                                        <div class="min-w-0">
                                            <h2 class="text-lg leading-tight">Retrait annulé</h2>
                                            <p class="mt-0.5 text-[0.6667rem] text-ink/50" x-text="xC().nom"></p>
                                        </div>
                                    </div>
                                    <p class="mt-3 text-sm text-ink/60" x-text="'Le réseau n’a pas pu envoyer vos ' + xC().nom + '. Ils ont été rendus sur votre solde crypto.'"></p>
                                    <button type="button" x-on:click="rOpen = false" class="mt-5 w-full rounded-full bg-ink px-4 py-3 text-sm text-brand-50 transition-colors hover:bg-coal">Fermer</button>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- ===== ARGENT : le solde → le pays où recevoir → le numéro (réseau reconnu) et le montant → le suivi ===== --}}
                    <div x-show="rMode === 'argent'" x-cloak>
                        {{-- 1. Le solde à retirer : les pays seulement, deux par ligne ; un solde sous le minimum est grisé --}}
                        <div x-show="wStep === 1">
                            <div class="mb-4 flex items-center gap-3">
                                <span class="grid h-[2.4242rem] w-[2.4242rem] shrink-0 place-items-center rounded-full bg-ink text-brand-50"><x-fin name="ui-retrait" class="h-[1.2121rem] w-[1.2121rem]" /></span>
                                <div class="min-w-0">
                                    <h2 class="text-lg leading-tight">Quel solde retirer ?</h2>
                                    <p class="mt-0.5 text-[0.6667rem] text-ink/50">Le pays dont le solde paie le retrait.</p>
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <template x-for="(p, i) in wr.pays" :key="'ws' + p.code">
                                    <button type="button" x-on:click="wChoisirSource(p)" x-bind:disabled="!wSourceActive(p)"
                                            x-bind:class="[!wSourceActive(p) ? 'cursor-not-allowed bg-ink/[0.03] opacity-50 ring-ink/5' : 'bg-white ring-ink/10 hover:ring-ink/30 active:scale-[0.98]', (i === wr.pays.length - 1 && wr.pays.length % 2 === 1) ? 'col-span-2 justify-center' : '']"
                                            class="flex h-[3.3939rem] min-w-0 items-center gap-[0.6061rem] rounded-full pl-[0.7273rem] pr-[0.9091rem] text-left ring-1 transition">
                                        <img x-bind:src="p.flag" alt="" class="h-[1.8182rem] w-auto shrink-0">
                                        <span class="whitespace-nowrap text-[0.7879rem] leading-tight" x-text="p.name"></span>
                                    </button>
                                </template>
                            </div>
                            <button type="button" x-on:click="rMode = null" class="mt-5 w-full rounded-full bg-white px-4 py-3 text-sm ring-1 ring-ink/15 transition hover:ring-ink/30">Retour</button>
                        </div>

                        {{-- 2. Le pays où recevoir (même zone : le Cameroun seul avec le Cameroun) ; ses réseaux qui versent en pastilles --}}
                        <div x-show="wStep === 2" x-cloak>
                            <div class="mb-4 flex items-center gap-3">
                                <img x-bind:src="wSource ? wSource.flag : ''" alt="" class="h-[2.4242rem] w-auto shrink-0">
                                <div class="min-w-0">
                                    <h2 class="text-lg leading-tight">Recevoir dans quel pays ?</h2>
                                    <p class="mt-0.5 text-[0.6667rem] text-ink/50" x-text="wSource ? 'Depuis votre solde ' + wSource.name : ''"></p>
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-x-2 gap-y-4 pb-1">
                                <template x-for="(p, i) in wDestinations()" :key="'wd' + p.code">
                                    <button type="button" x-on:click="wChoisirRecv(p)" x-bind:disabled="!wPaysActif(p)"
                                            x-bind:class="[!wPaysActif(p) ? 'cursor-not-allowed bg-ink/[0.03] opacity-50 ring-ink/5' : 'bg-white ring-ink/10 hover:ring-ink/30 active:scale-[0.98]', (i === wDestinations().length - 1 && wDestinations().length % 2 === 1) ? 'col-span-2 justify-center' : '']"
                                            class="relative flex h-[3.3939rem] min-w-0 items-center gap-[0.6061rem] rounded-full pl-[0.7273rem] pr-[0.9091rem] text-left ring-1 transition">
                                        <img x-bind:src="p.flag" alt="" class="h-[1.8182rem] w-auto shrink-0">
                                        <span class="whitespace-nowrap text-[0.7879rem] leading-tight" x-text="p.name"></span>
                                        <span x-show="wPaysActif(p)" class="absolute -bottom-[0.5455rem] left-1/2 flex w-max -translate-x-1/2">
                                            <template x-for="m in p.moyens.filter((x) => x.dispo)" :key="'wdm' + p.code + m.code">
                                                <img x-bind:src="m.img" alt="" class="-ml-1.5 aspect-square h-[1.0909rem] w-[1.0909rem] max-w-none shrink-0 rounded-full bg-white object-cover ring-2 ring-brand-50 first-of-type:ml-0">
                                            </template>
                                        </span>
                                        <span x-show="!wPaysActif(p)" class="absolute -bottom-[0.4545rem] left-1/2 -translate-x-1/2 whitespace-nowrap rounded-full bg-brand-50 px-1.5 text-[0.5455rem] leading-[0.9091rem] text-ink/45 ring-1 ring-ink/10">Indisponible</span>
                                    </button>
                                </template>
                            </div>
                            <button type="button" x-on:click="wStep = 1" class="mt-5 w-full rounded-full bg-white px-4 py-3 text-sm ring-1 ring-ink/15 transition hover:ring-ink/30">Retour</button>
                        </div>

                        {{-- 3. Le numéro (son réseau est reconnu, son logo s'affiche ; le toucher pour en choisir un autre), puis le montant --}}
                        <div x-show="wStep === 3" x-cloak>
                            <div class="mb-4 flex items-center gap-3">
                                <img x-bind:src="wRecv ? wRecv.flag : ''" alt="" class="h-[2.4242rem] w-auto shrink-0">
                                <div class="min-w-0">
                                    <h2 class="text-lg leading-tight">Où envoyer l’argent ?</h2>
                                    <p class="mt-0.5 text-[0.6667rem] text-ink/50" x-text="wSource && wRecv ? 'Solde ' + wSource.name + (wCroisee() ? ' → ' + wRecv.name : '') : ''"></p>
                                </div>
                            </div>
                            <div class="flex items-stretch rounded-full border bg-white transition-colors"
                                 x-bind:class="wTelRouge() ? 'border-red-400 bg-red-50/40' : 'border-ink/15'">
                                <label class="block min-w-0 flex-1 py-2 pl-5 pr-2">
                                    <span class="block truncate text-[0.6061rem]"
                                          x-bind:class="wMoyenChoisi() && !wMoyenChoisi().dispo ? 'text-red-600' : 'text-ink/55'"
                                          x-text="wLibelleTel()"></span>
                                    <span class="flex min-h-[1.8182rem] items-center gap-2">
                                        <span class="shrink-0 text-base text-ink/45" x-text="wRecv ? wRecv.dial : ''"></span>
                                        <input type="tel" inputmode="tel" x-model="wTel" x-on:blur="wTelTouche = true" autocomplete="tel-national" placeholder="Numéro Mobile Money"
                                               class="w-full min-w-0 bg-transparent text-base outline-none">
                                    </span>
                                </label>
                                <button type="button" x-on:click="wChoix = !wChoix" aria-label="Choisir le réseau"
                                        class="m-[0.3636rem] flex shrink-0 items-center gap-1.5 rounded-full py-0 pl-0 pr-2.5 ring-1 transition active:scale-95"
                                        x-bind:class="wMoyenChoisi() && !wMoyenChoisi().dispo ? 'bg-red-50 ring-red-300' : 'bg-ink/[0.04] ring-ink/10'">
                                    <img x-show="wMoyenChoisi()" x-bind:src="wMoyenChoisi() ? wMoyenChoisi().img : ''" alt="" class="h-[2.6667rem] w-[2.6667rem] rounded-full bg-white object-cover ring-1 ring-ink/10">
                                    <span x-show="!wMoyenChoisi()" class="grid h-[2.6667rem] w-[2.6667rem] place-items-center rounded-full bg-white text-[0.6061rem] leading-tight text-ink/45 ring-1 ring-ink/10">Réseau</span>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-3.5 w-3.5 shrink-0 text-ink/45 transition-transform" x-bind:class="wChoix && 'rotate-180'"><path d="M6 9l6 6 6-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                </button>
                            </div>
                            {{-- Le réseau choisi à la main : numéro porté chez un autre opérateur, Wave, Djamo… --}}
                            <div x-show="wChoix" x-cloak class="mt-2 grid grid-cols-2 gap-2">
                                <template x-for="m in (wRecv ? wRecv.moyens : [])" :key="'wm' + m.code">
                                    <button type="button" x-on:click="wChoisirMoyen(m)" x-bind:disabled="!m.dispo"
                                            x-bind:class="!m.dispo ? 'cursor-not-allowed bg-ink/[0.03] opacity-50 ring-ink/5' : (wMoyenChoisi() && wMoyenChoisi().code === m.code ? 'bg-brand-500/10 ring-brand-500' : 'bg-white ring-ink/10 hover:ring-ink/30 active:scale-[0.98]')"
                                            class="flex h-[3.0303rem] min-w-0 items-center gap-[0.4848rem] rounded-full pl-[0.3636rem] pr-[0.7273rem] text-left ring-1 transition">
                                        <img x-bind:src="m.img" alt="" class="h-[2.303rem] w-[2.303rem] shrink-0 rounded-full bg-white object-cover ring-1 ring-ink/5">
                                        <span class="min-w-0 flex-1 leading-tight">
                                            <span class="block truncate text-[0.7879rem]" x-text="m.name"></span>
                                            <span class="block text-[0.6061rem] text-ink/45" x-text="m.dispo ? 'Frais ' + pct(m.frais) + ' %' : 'Indisponible'"></span>
                                        </span>
                                    </button>
                                </template>
                            </div>
                            <div class="mt-2 flex items-center rounded-full border bg-white py-[0.3636rem] pl-5 pr-[0.3636rem] transition-colors"
                                 x-bind:class="wMontantRouge() ? 'border-red-400 bg-red-50/40' : 'border-ink/15'">
                                <div class="min-w-0 flex-1">
                                    <label class="block truncate text-[0.6061rem] text-ink/55" x-text="'À retirer du solde ' + (wSource ? wSource.name : '')"></label>
                                    <div class="flex items-baseline gap-2">
                                        <input type="text" inputmode="numeric" x-model="wMontant" x-on:blur="wMontantTouche = true" placeholder="0" autocomplete="off"
                                               class="w-full min-w-0 bg-transparent text-xl tracking-tight outline-none">
                                        <span class="shrink-0 text-sm text-ink/45">FCFA</span>
                                    </div>
                                </div>
                                <button type="button" x-on:click="wMax()" class="ml-2 h-[2.6667rem] shrink-0 rounded-full bg-ink px-[1.0909rem] text-[0.7273rem] text-brand-50 transition-colors hover:bg-coal active:scale-95">Max</button>
                            </div>
                            <div x-show="wValideMontant() && wMoyenChoisi()" x-cloak class="mt-2 space-y-1.5 rounded-2xl bg-white px-4 py-3 text-sm">
                                <div class="flex justify-between gap-3"><span class="text-ink/55" x-text="'Retiré du solde ' + (wSource ? wSource.name : '')"></span><span x-text="money(wNombre())"></span></div>
                                <div class="flex justify-between gap-3"><span class="text-ink/55" x-text="'Frais ' + (wMoyenChoisi() ? wMoyenChoisi().name + ' (' + pct(wMoyenChoisi().frais) + ' %)' : '')"></span><span class="text-ink/70" x-text="'− ' + money(wFrais())"></span></div>
                                <div x-show="wCroisee()" class="flex justify-between gap-3"><span class="text-ink/55" x-text="wSource && wRecv ? 'Transfert ' + wSource.name + ' → ' + wRecv.name + (wr.transfert ? ' (' + pct(wr.transfert / 100) + ' %)' : '') : ''"></span><span class="text-ink/70" x-text="wFraisTransfert() ? '− ' + money(wFraisTransfert()) : 'Offert'"></span></div>
                                <div class="mt-1 flex justify-between gap-3 border-t border-ink/10 pt-2">
                                    <span>Vous recevez</span>
                                    <span class="text-right">
                                        <span class="block text-base" x-bind:class="wNet() >= wNetMin() ? 'text-brand-500' : 'text-red-500'" x-text="money(Math.max(0, wNet()))"></span>
                                        <span x-show="aConversion(Math.max(0, wNet()))" class="block text-xs text-ink/50" x-text="'≈ ' + aConversion(Math.max(0, wNet()))"></span>
                                    </span>
                                </div>
                            </div>
                            <p class="mt-3 text-xs text-ink/45">Minimum <span x-text="money(wr.min)"></span>. Les frais sont pris dans le montant.</p>
                            <div class="mt-5 grid grid-cols-2 gap-2">
                                <button type="button" x-on:click="wStep = wDestinations().filter((c) => wPaysActif(c)).length > 1 ? 2 : 1; wChoix = false" class="rounded-full bg-white px-4 py-3 text-sm ring-1 ring-ink/15 transition hover:ring-ink/30">Retour</button>
                                <button type="button" x-on:click="rConfirmer('argent')" x-bind:disabled="!wPret() || wEnvoi"
                                        x-bind:class="wPret() && !wEnvoi ? 'bg-ink text-brand-50 hover:bg-coal' : 'cursor-not-allowed bg-ink/25 text-white/80'"
                                        class="rounded-full px-4 py-3 text-sm transition-colors" x-text="wEnvoi ? 'Un instant…' : 'Retirer'"></button>
                            </div>
                        </div>

                        {{-- 4. Le suivi : la fenêtre suit le retrait ; réussi ou non, la page s'actualise --}}
                        <div x-show="wStep === 4" x-cloak>
                            <template x-if="wRetrait && (wRetrait.statut === 'en_cours' || wEnvol)">
                                <div data-envol-source="argent">
                                    <div class="flex items-center gap-3">
                                        <span class="relative shrink-0">
                                            <img x-bind:src="wRetrait.img || ''" alt="" class="h-[2.4242rem] w-[2.4242rem] rounded-full bg-white object-cover ring-1 ring-ink/10">
                                            <span class="absolute -bottom-0.5 -right-0.5 h-3 w-3 animate-pulse rounded-full bg-brand-500 ring-2 ring-brand-50"></span>
                                        </span>
                                        <div class="min-w-0">
                                            <h2 class="text-lg leading-tight">Retrait en cours</h2>
                                            <p class="mt-0.5 truncate text-[0.6667rem] text-ink/50" x-text="money(wRetrait.net) + ' · ' + (wRetrait.dial || '') + ' ' + wRetrait.telephone"></p>
                                        </div>
                                    </div>
                                    <p class="mt-4 rounded-2xl bg-white px-4 py-3 text-[0.7879rem] leading-relaxed text-ink/80 ring-1 ring-ink/10" x-text="wMessage()"></p>
                                    <p class="mt-3 flex items-center gap-2 text-[0.7273rem] text-ink/55">
                                        <span class="h-3.5 w-3.5 shrink-0 animate-spin rounded-full border-2 border-ink/15 border-t-brand-500"></span>
                                        <span x-text="wRetrait.attente ? 'L’opérateur traite le versement…' : 'Envoi en cours…'"></span>
                                    </p>
                                    <button type="button" x-on:click="rOpen = false" class="mt-4 w-full rounded-full bg-white px-4 py-3 text-sm ring-1 ring-ink/15 transition hover:ring-ink/30">Fermer</button>
                                </div>
                            </template>
                            <template x-if="wRetrait && wRetrait.statut === 'reussi'">
                                <div data-envol-cible="argent" x-bind:hidden="wEnvol">
                                    <div class="flex items-center gap-3">
                                        <span data-envol-icone class="grid h-[2.4242rem] w-[2.4242rem] shrink-0 place-items-center rounded-full bg-green-100 text-green-600"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" class="h-5 w-5"><path d="M5 12l4.5 4.5L19 7" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                                        <div class="min-w-0">
                                            <h2 class="text-lg leading-tight">Retrait réussi</h2>
                                            <p class="mt-0.5 truncate text-[0.6667rem] text-ink/50" x-text="(wRetrait.reseau || '') + ' · ' + (wRetrait.dial || '') + ' ' + wRetrait.telephone"></p>
                                        </div>
                                    </div>
                                    <div class="mt-4 space-y-1.5 rounded-2xl bg-white px-4 py-3 text-sm ring-1 ring-ink/10">
                                        <div class="flex justify-between gap-3"><span class="text-ink/55">Envoyé</span><span class="text-green-700" x-text="money(wRetrait.net)"></span></div>
                                        <div class="flex justify-between gap-3"><span class="text-ink/55">Retiré du solde</span><span x-text="money(wRetrait.montant)"></span></div>
                                    </div>
                                    <p class="mt-3 flex items-center gap-2 text-xs text-ink/45"><span class="h-3 w-3 animate-spin rounded-full border-2 border-ink/15 border-t-ink/50"></span>Actualisation de la page…</p>
                                </div>
                            </template>
                            <template x-if="wRetrait && wRetrait.statut === 'echoue'">
                                <div>
                                    <div class="flex items-center gap-3">
                                        <span class="grid h-[2.4242rem] w-[2.4242rem] shrink-0 place-items-center rounded-full bg-red-50 text-red-600"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" class="h-5 w-5"><path d="M7 7l10 10M17 7L7 17" stroke-linecap="round"/></svg></span>
                                        <div class="min-w-0">
                                            <h2 class="text-lg leading-tight">Retrait non abouti</h2>
                                            <p class="mt-0.5 truncate text-[0.6667rem] text-ink/50" x-text="(wRetrait.reseau || '') + ' · ' + (wRetrait.dial || '') + ' ' + wRetrait.telephone"></p>
                                        </div>
                                    </div>
                                    <p class="mt-3 text-sm text-ink/60" x-text="wRetrait.motif || 'Le retrait n’a pas pu aboutir. Votre solde est recrédité.'"></p>
                                    <p class="mt-3 flex items-center gap-2 text-xs text-ink/45"><span class="h-3 w-3 animate-spin rounded-full border-2 border-ink/15 border-t-ink/50"></span>Actualisation de la page…</p>
                                </div>
                            </template>
                        </div>
                    </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- ============ MULTI-ENVOI (comptes Business) : plusieurs destinataires en une fois ============
             Jamais plus de 65 % de l'écran (les lignes défilent). Pendant l'envoi, la fenêtre ne se
             ferme pas : les destinataires, reliés par une chaîne, passent un à un ; elle se ferme seule à la fin. --}}
        @if ($business)
        @php
            $chaineMulti = rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="6" height="11" viewBox="0 0 6 11"><rect x=".75" y=".75" width="4.5" height="6" rx="2.25" fill="none" stroke="#161616" stroke-opacity=".3" stroke-width="1.1"/><path d="M3 6.2V11" stroke="#161616" stroke-opacity=".3" stroke-width="1.1"/></svg>');
        @endphp
        <div x-show="mOpen" x-cloak data-feuille class="fixed inset-0 z-[100]">
            <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="mFermer()"></div>
            <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="mFermer()">
                <div class="mx-auto flex max-h-[65dvh] w-full max-w-sm flex-col overflow-hidden rounded-4xl border border-ink/10 bg-brand-50 p-5 shadow-warm" x-on:click.stop>

                    {{-- Le choix : Argent ou Crypto --}}
                    <div x-show="mMode === null" class="overflow-y-auto">
                        <div class="flex items-center gap-3.5">
                            <span class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-ink text-brand-50"><x-fin name="crowdfunding-11435399" class="h-6 w-6" /></span>
                            <h2 class="min-w-0 text-lg leading-snug">Envoyer à plusieurs</h2>
                        </div>
                        <div class="mt-5 grid grid-cols-2 gap-2">
                            <button type="button" x-on:click="mChoisir('argent')"
                                    class="flex h-[3.3939rem] min-w-0 items-center gap-[0.4848rem] rounded-full bg-white pl-[0.3636rem] pr-[0.7273rem] text-left ring-1 ring-ink/10 transition hover:ring-ink/30 active:scale-[0.98]">
                                <span class="grid h-[2.6667rem] w-[2.6667rem] shrink-0 place-items-center rounded-full bg-ink text-brand-50"><x-fin name="money-11435455" class="h-[1.2121rem] w-[1.2121rem]" /></span>
                                <span class="min-w-0 flex-1 leading-tight"><span class="block text-[0.7879rem]">Argent</span><span class="block text-[0.6061rem] text-ink/45">Mobile Money</span></span>
                            </button>
                            <button type="button" x-on:click="if (xr.actif) { mChoisir('crypto') }" x-bind:disabled="!xr.actif"
                                    x-bind:class="xr.actif ? 'hover:ring-ink/30 active:scale-[0.98]' : 'cursor-not-allowed opacity-50'"
                                    class="flex h-[3.3939rem] min-w-0 items-center gap-[0.4848rem] rounded-full bg-white pl-[0.3636rem] pr-[0.7273rem] text-left ring-1 ring-ink/10 transition">
                                <span class="grid h-[2.6667rem] w-[2.6667rem] shrink-0 place-items-center rounded-full bg-ink text-brand-50"><x-fin name="bitcoin-11435400" class="h-[1.2121rem] w-[1.2121rem]" /></span>
                                {{-- Sous « Crypto » : les logos des cryptos qu'on peut retirer (17 oct. 2026). --}}
                                <span class="min-w-0 flex-1 leading-tight">
                                    <span class="block text-[0.7879rem]">Crypto</span>
                                    <span x-show="xr.actif" class="mt-[0.1212rem] flex items-center">
                                        <template x-for="(c, i) in xCryptosOuvertes()" :key="'lx' + c.code">
                                            <img x-bind:src="c.logo" alt="" class="shrink-0 rounded-full ring-1 ring-white"
                                                 x-bind:style="{ width: '.9697rem', height: '.9697rem', marginLeft: i ? '-0.2424rem' : '0', zIndex: 10 - i }">
                                        </template>
                                    </span>
                                    <span x-show="!xr.actif" class="block text-[0.6061rem] text-ink/45">Bientôt</span>
                                </span>
                            </button>
                        </div>
                        <button type="button" x-on:click="mOpen = false" class="mt-6 w-full rounded-full bg-ink py-3.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">Fermer</button>
                    </div>

                    {{-- 0. Crypto : laquelle ? (USDT, TRON, BNB, SOL — 2 oct. 2026) --}}
                    <div x-show="mMode === 'crypto' && mStep === 0" x-cloak class="overflow-y-auto">
                        <div class="flex items-center gap-3.5">
                            <span class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-ink text-brand-50"><x-fin name="crowdfunding-11435399" class="h-6 w-6" /></span>
                            <h2 class="min-w-0 text-lg leading-snug">Quelle crypto envoyer ?</h2>
                        </div>
                        <div class="mt-5 grid grid-cols-2 gap-2">
                            <template x-for="c in (xr.cryptos || [])" :key="'mcc' + c.code">
                                <button type="button" x-on:click="mChoisirCrypto(c.code)" x-bind:disabled="!xCryptoPossible(c)"
                                        x-bind:class="xCryptoPossible(c) ? 'hover:ring-ink/30 active:scale-[0.98]' : 'cursor-not-allowed opacity-50'"
                                        class="flex h-[3.3939rem] min-w-0 items-center gap-[0.4848rem] rounded-full bg-white pl-[0.3636rem] pr-[0.7273rem] text-left ring-1 ring-ink/10 transition">
                                    <img x-bind:src="c.logo" alt="" class="h-[2.6667rem] w-[2.6667rem] shrink-0 rounded-full object-cover">
                                    <span class="min-w-0 flex-1 leading-tight"><span class="block truncate text-[0.7879rem]" x-text="c.nom"></span><span class="block truncate text-[0.6061rem] text-ink/45" x-text="c.actif ? (nb(c.solde) + ' ' + c.code) : 'Bientôt'"></span></span>
                                </button>
                            </template>
                        </div>
                        <button type="button" x-on:click="mMode = null; mStep = 1" class="mt-6 w-full rounded-full bg-white py-3.5 text-sm ring-1 ring-ink/15 transition hover:ring-ink/30">Retour</button>
                    </div>

                    {{-- 1. Les destinataires : une ligne chacun (adresse ou numéro, montant) --}}
                    <div x-show="mMode !== null && mStep === 1" x-cloak class="flex min-h-0 flex-1 flex-col">
                        <div class="mb-3 flex shrink-0 items-center gap-3">
                            <span class="grid h-[2.4242rem] w-[2.4242rem] shrink-0 place-items-center rounded-full bg-ink text-brand-50"
                                  x-bind:class="{ 'overflow-hidden': mMode === 'crypto' }">
                                <img x-show="mMode === 'crypto'" x-bind:src="mC().logo" alt="" class="h-full w-full object-cover">
                                <span x-show="mMode === 'argent'" class="grid place-items-center"><x-fin name="crowdfunding-11435399" class="h-[1.2121rem] w-[1.2121rem]" /></span>
                            </span>
                            <div class="min-w-0">
                                <h2 class="text-lg leading-tight">À qui envoyer ?</h2>
                                <p class="mt-0.5 truncate text-[0.6667rem] text-ink/50">Disponible <span class="text-ink" x-text="mMode === 'crypto' ? mMontant(mC().solde) : money(mDispo())"></span><span x-show="mMode === 'argent'"> · soldes UEMOA réunis</span></p>
                            </div>
                        </div>
                        <div x-ref="mListe" class="-mx-1 min-h-[3.6364rem] flex-1 space-y-1.5 overflow-y-auto px-1 pb-1">
                            {{-- Crypto : adresse et montant sur la même ligne --}}
                            <template x-for="(l, i) in (mMode === 'crypto' ? mLignes : [])" :key="'mc' + l.id">
                                <div class="flex items-center gap-1.5">
                                    <span class="w-4 shrink-0 text-center text-[0.6061rem] text-ink/40" x-text="i + 1"></span>
                                    <div class="relative min-w-0 flex-1">
                                        <input type="text" x-model="l.adresse" x-on:input="mAdresseChangee(l)" x-bind:placeholder="'Adresse ' + (mC().placeholder || 'T…')" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false"
                                               class="w-full rounded-full border bg-white py-2 pl-3 pr-6 text-[0.7273rem] outline-none transition-colors focus:border-brand-500"
                                               x-bind:class="l.etat === 'faux' || mDoublon(l) ? 'border-red-400 bg-red-50/40' : 'border-ink/15'">
                                        <span x-show="l.etat === 'verif'" class="absolute right-2.5 top-1/2 h-2.5 w-2.5 -translate-y-1/2 animate-spin rounded-full border-2 border-ink/15 border-t-ink/50"></span>
                                        <span x-show="l.etat === 'ok' && (l.activee === false || l.rente > 0)" x-bind:title="l.rente > 0 ? 'Adresse Solana neuve : elle doit recevoir au moins ' + nb(l.rente) + ' SOL' : 'Adresse neuve : 1,1 TRX d’activation'" class="absolute right-2.5 top-1/2 h-2 w-2 -translate-y-1/2 rounded-full bg-amber-400"></span>
                                        <span x-show="l.etat === 'ok' && l.activee !== false && !(l.rente > 0)" class="absolute right-2.5 top-1/2 h-2 w-2 -translate-y-1/2 rounded-full bg-green-500"></span>
                                        <span x-show="l.etat === 'reseau'" title="Réseau muet : réessayez" class="absolute right-2.5 top-1/2 h-2 w-2 -translate-y-1/2 rounded-full bg-ink/30"></span>
                                    </div>
                                    <input type="text" inputmode="decimal" x-model="l.montant" x-on:change="mAdresseChangee(l)" x-bind:placeholder="mC().code" autocomplete="off"
                                           class="w-[4.2424rem] shrink-0 rounded-full border bg-white px-2.5 py-2 text-right text-[0.7273rem] outline-none transition-colors focus:border-brand-500"
                                           x-bind:class="mMontantRouge(l) ? 'border-red-400 bg-red-50/40' : 'border-ink/15'">
                                    <button type="button" x-on:click="mRetirer(l)" aria-label="Retirer cette ligne" class="grid h-7 w-7 shrink-0 place-items-center rounded-full text-ink/40 transition hover:bg-ink/5 hover:text-ink"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-3.5 w-3.5"><path d="M6 12h12" stroke-linecap="round"/></svg></button>
                                </div>
                            </template>
                            {{-- Mobile Money : pays (drapeau), numéro (réseau reconnu), montant --}}
                            <template x-for="(l, i) in (mMode === 'argent' ? mLignes : [])" :key="'ma' + l.id">
                                <div>
                                    <div class="flex items-center gap-1.5">
                                        <button type="button" x-on:click="l.choixPays = !l.choixPays; l.choixReseau = false" aria-label="Choisir le pays"
                                                class="flex h-[2.2424rem] shrink-0 items-center gap-1 rounded-full bg-white pl-1.5 pr-2 ring-1 ring-ink/15 transition hover:ring-ink/30">
                                            <img x-bind:src="mPays(l) ? mPays(l).flag : ''" alt="" class="h-[1.0909rem] w-auto">
                                            <span class="text-[0.6061rem] text-ink/55" x-text="mPays(l) ? mPays(l).dial : ''"></span>
                                        </button>
                                        <div class="relative min-w-0 flex-1">
                                            <input type="tel" inputmode="tel" x-model="l.tel" x-on:input="mTelSaisie(l)" placeholder="Numéro" autocomplete="off"
                                                   class="w-full rounded-full border bg-white py-2 pl-3 pr-9 text-[0.7273rem] outline-none transition-colors focus:border-brand-500"
                                                   x-bind:class="mTelRouge(l) || mDoublon(l) ? 'border-red-400 bg-red-50/40' : 'border-ink/15'">
                                            <button type="button" x-on:click="l.choixReseau = !l.choixReseau; l.choixPays = false" aria-label="Choisir le réseau"
                                                    class="absolute right-1 top-1/2 grid h-7 w-7 -translate-y-1/2 place-items-center rounded-full bg-ink/[0.05]">
                                                <img x-show="mMoyen(l)" x-bind:src="mMoyen(l) ? mMoyen(l).img : ''" alt="" class="h-7 w-7 rounded-full bg-white object-cover ring-1 ring-ink/10"
                                                     x-bind:class="mMoyen(l) && !mMoyen(l).dispo && 'opacity-40'">
                                                <svg x-show="!mMoyen(l)" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-3 w-3 text-ink/45"><path d="M6 9l6 6 6-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                            </button>
                                        </div>
                                        <input type="text" inputmode="numeric" x-model="l.montant" placeholder="FCFA" autocomplete="off"
                                               class="w-[4.8485rem] shrink-0 rounded-full border bg-white px-2.5 py-2 text-right text-[0.7273rem] outline-none transition-colors focus:border-brand-500"
                                               x-bind:class="mMontantRouge(l) ? 'border-red-400 bg-red-50/40' : 'border-ink/15'">
                                        <button type="button" x-on:click="mRetirer(l)" aria-label="Retirer cette ligne" class="grid h-7 w-7 shrink-0 place-items-center rounded-full text-ink/40 transition hover:bg-ink/5 hover:text-ink"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-3.5 w-3.5"><path d="M6 12h12" stroke-linecap="round"/></svg></button>
                                    </div>
                                    <div x-show="l.choixPays" x-cloak class="mt-1.5 flex flex-wrap gap-1 pl-1">
                                        <template x-for="c in mPaysUemoa()" :key="'mcp' + l.id + c.code">
                                            <button type="button" x-on:click="l.pays = c.code; l.methode = null; l.choixPays = false"
                                                    x-bind:class="l.pays === c.code ? 'ring-brand-500 bg-brand-500/10' : 'ring-ink/10 bg-white'"
                                                    class="flex items-center gap-1 rounded-full px-2 py-1 text-[0.6061rem] ring-1"><img x-bind:src="c.flag" alt="" class="h-3.5 w-auto"><span x-text="c.name"></span></button>
                                        </template>
                                    </div>
                                    <div x-show="l.choixReseau" x-cloak class="mt-1.5 flex flex-wrap gap-1 pl-1">
                                        <template x-for="m in (mPays(l) ? mPays(l).moyens : [])" :key="'mcr' + l.id + m.code">
                                            <button type="button" x-on:click="if (m.dispo) { l.methode = m.code; l.choixReseau = false }" x-bind:disabled="!m.dispo"
                                                    x-bind:class="!m.dispo ? 'cursor-not-allowed opacity-40 ring-ink/5' : (mMoyen(l) && mMoyen(l).code === m.code ? 'ring-brand-500 bg-brand-500/10' : 'ring-ink/10 bg-white')"
                                                    class="flex items-center gap-1 rounded-full py-0.5 pl-0.5 pr-2 text-[0.6061rem] ring-1"><img x-bind:src="m.img" alt="" class="h-5 w-5 rounded-full object-cover"><span x-text="m.name"></span></button>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>
                        <button type="button" x-on:click="mAjouter()" x-bind:disabled="mLignes.length >= mr.max"
                                class="mt-1.5 flex shrink-0 items-center justify-center gap-1.5 rounded-full border border-dashed border-ink/20 py-2 text-[0.7273rem] text-ink/60 transition hover:border-ink/40 hover:text-ink disabled:opacity-40">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-3.5 w-3.5"><path d="M12 6v12M6 12h12" stroke-linecap="round"/></svg>
                            <span x-text="'Ajouter un destinataire (' + mLignes.length + '/' + mr.max + ')'"></span>
                        </button>
                        <div class="mt-2 shrink-0 rounded-2xl bg-white px-3.5 py-2 text-[0.7273rem]">
                            <div class="flex justify-between gap-2">
                                <span class="text-ink/55">Débité de votre solde</span>
                                <span class="text-right" x-bind:class="mTotal() > mDispoMode() && 'text-red-500'">
                                    <span x-text="mMontant(mTotal())"></span><span x-show="mConv(mTotal())" class="text-ink/45" x-text="' ≈ ' + mConv(mTotal())"></span>
                                </span>
                            </div>
                            <div class="flex justify-between gap-2"><span class="text-ink/55" x-text="mMode === 'crypto' && mNouvelles() ? 'Frais + activation (' + mNouvelles() + ' nouvelle' + (mNouvelles() > 1 ? 's' : '') + ')' : (mMode === 'crypto' && mCode !== 'TRX' ? 'Frais Tchin + réseau' : 'Frais')"></span><span class="text-ink/70" x-text="'− ' + mMontant(mFrais())"></span></div>
                            <div class="mt-0.5 flex justify-between gap-2 border-t border-ink/10 pt-1">
                                <span x-text="mLignes.length > 1 ? 'Ils reçoivent' : 'Il reçoit'"></span>
                                <span class="text-right"><span class="text-brand-500" x-text="mMontant(mRecu())"></span><span x-show="mConv(mRecu())" class="text-ink/45" x-text="' ≈ ' + mConv(mRecu())"></span></span>
                            </div>
                        </div>
                        <div class="mt-3 grid shrink-0 grid-cols-2 gap-2">
                            <button type="button" x-on:click="mRetour()" class="rounded-full bg-white px-4 py-3 text-sm ring-1 ring-ink/15 transition hover:ring-ink/30">Retour</button>
                            <button type="button" x-on:click="mContinuer()" x-bind:disabled="!mPret() || mDevisEnCours"
                                    x-bind:class="mPret() && !mDevisEnCours ? 'bg-ink text-brand-50 hover:bg-coal' : 'cursor-not-allowed bg-ink/25 text-white/80'"
                                    class="rounded-full px-4 py-3 text-sm transition-colors" x-text="mDevisEnCours ? 'Un instant…' : 'Continuer'"></button>
                        </div>
                    </div>

                    {{-- Le Tchin PIN (ou la biométrie) avant d'envoyer (2 oct. 2026) --}}
                    <x-clavier-pin quand="rp.ouvert && rp.sorte === 'multi'" icone="crowdfunding-11435399" class="min-h-0 overflow-y-auto" />

                    {{-- 2. Le résumé : on confirme --}}
                    <div x-show="mMode !== null && mStep === 2 && !(rp.ouvert && rp.sorte === 'multi')" x-cloak class="flex min-h-0 flex-1 flex-col">
                        <div class="mb-3 flex shrink-0 items-center gap-3">
                            <span class="grid h-[2.4242rem] w-[2.4242rem] shrink-0 place-items-center rounded-full bg-ink text-brand-50"><x-fin name="crowdfunding-11435399" class="h-[1.2121rem] w-[1.2121rem]" /></span>
                            <div class="min-w-0">
                                <h2 class="text-lg leading-tight">Vérifiez avant d’envoyer</h2>
                                <p class="mt-0.5 text-[0.6667rem] text-ink/50" x-text="mLignes.length + ' destinataire' + (mLignes.length > 1 ? 's' : '') + (mMode === 'crypto' ? ' · ' + mC().nom : ' · Mobile Money')"></p>
                            </div>
                        </div>
                        <div class="min-h-0 flex-1 divide-y divide-ink/5 overflow-y-auto rounded-2xl bg-white px-3.5 text-[0.7273rem] ring-1 ring-ink/10">
                            <template x-for="(l, i) in mLignes" :key="'mr' + l.id">
                                <div class="flex items-center gap-2 py-1.5">
                                    <span class="w-4 shrink-0 text-center text-ink/40" x-text="i + 1"></span>
                                    <img x-show="mMode === 'argent' && mMoyen(l)" x-bind:src="mMoyen(l) ? mMoyen(l).img : ''" alt="" class="h-5 w-5 shrink-0 rounded-full object-cover">
                                    <span class="min-w-0 flex-1 truncate" x-text="mLibelle(l)"></span>
                                    <span class="shrink-0 text-right leading-tight">
                                        <span class="block" x-text="mMontant(mDevisLigne(i).recu)"></span>
                                        <span class="block text-[0.6061rem] text-ink/40" x-text="(mConv(mDevisLigne(i).recu) ? '≈ ' + mConv(mDevisLigne(i).recu) + ' · ' : '') + 'sur ' + mMontant(mDevisLigne(i).montant)"></span>
                                    </span>
                                </div>
                            </template>
                        </div>
                        {{-- Les transferts entre soldes qui couvrent l'envoi (Mobile Money) --}}
                        <div x-show="mMode === 'argent' && mDevis && mDevis.transferts.length" x-cloak class="mt-2 shrink-0 rounded-2xl bg-white px-3.5 py-2 text-[0.7273rem] ring-1 ring-ink/10">
                            <p class="text-[0.6061rem] text-ink/45">Transferts entre vos soldes pour couvrir l’envoi</p>
                            <template x-for="t in (mDevis ? mDevis.transferts : [])" :key="'mt' + t.de + t.vers">
                                <div class="mt-1 flex items-center gap-1.5">
                                    <img x-bind:src="mPaysDe(t.de) ? mPaysDe(t.de).flag : ''" alt="" class="h-3.5 w-auto shrink-0">
                                    <span class="truncate" x-text="mPaysDe(t.de) ? mPaysDe(t.de).name : t.de"></span>
                                    <span class="shrink-0 text-ink/35">→</span>
                                    <img x-bind:src="mPaysDe(t.vers) ? mPaysDe(t.vers).flag : ''" alt="" class="h-3.5 w-auto shrink-0">
                                    <span class="truncate" x-text="mPaysDe(t.vers) ? mPaysDe(t.vers).name : t.vers"></span>
                                    <span class="ml-auto shrink-0" x-text="money(t.montant)"></span>
                                    <span class="shrink-0 text-ink/45" x-text="t.frais ? '− ' + money(t.frais) : 'offert'"></span>
                                </div>
                            </template>
                        </div>
                        <div class="mt-2 shrink-0 space-y-0.5 px-1 text-[0.7273rem]">
                            <div class="flex justify-between gap-2"><span class="text-ink/55">Débité de votre solde</span><span class="text-right"><span x-text="mMontant(mDevis ? mDevis.total : mTotal())"></span><span x-show="mConv(mDevis ? mDevis.total : mTotal())" class="text-ink/45" x-text="' ≈ ' + mConv(mDevis ? mDevis.total : mTotal())"></span></span></div>
                            <div class="flex justify-between gap-2"><span class="text-ink/55">Frais<span x-show="mMode === 'crypto' && mNouvelles()"> et activation</span>, pris dedans</span><span class="text-ink/70" x-text="'− ' + mMontant(mDevis ? mDevis.frais : mFrais())"></span></div>
                            <div class="flex justify-between gap-2"><span x-text="mLignes.length > 1 ? 'Ils reçoivent' : 'Il reçoit'"></span><span class="text-right"><span class="text-brand-500" x-text="mMontant(mDevis ? mDevis.recu : mRecu())"></span><span x-show="mConv(mDevis ? mDevis.recu : mRecu())" class="text-ink/45" x-text="' ≈ ' + mConv(mDevis ? mDevis.recu : mRecu())"></span></span></div>
                        </div>
                        <p x-show="mMode === 'crypto'" class="mt-1 shrink-0 px-1 text-[0.6061rem] leading-snug text-ink/45" x-text="'Un envoi en crypto est définitif : vérifiez les adresses (réseau ' + (mC().reseau || 'TRON') + '). Votre Tchin PIN vous sera demandé.'"></p>
                        <div class="mt-3 grid shrink-0 grid-cols-2 gap-2">
                            <button type="button" x-on:click="mStep = 1" class="rounded-full bg-white px-4 py-3 text-sm ring-1 ring-ink/15 transition hover:ring-ink/30">Retour</button>
                            <button type="button" x-on:click="rConfirmer('multi')" x-bind:disabled="mEnvoi"
                                    x-bind:class="mEnvoi ? 'cursor-not-allowed bg-ink/25 text-white/80' : 'bg-ink text-brand-50 hover:bg-coal'"
                                    class="rounded-full px-4 py-3 text-sm transition-colors" x-text="mEnvoi ? 'Un instant…' : 'Envoyer'"></button>
                        </div>
                    </div>

                    {{-- 3. Le suivi : les destinataires reliés par une chaîne, l'un après l'autre --}}
                    <div x-show="mStep === 3 && mLot && !(rp.ouvert && rp.sorte === 'multi')" x-cloak class="flex min-h-0 flex-1 flex-col">
                        <div class="mb-3 flex shrink-0 items-center gap-3">
                            <span class="relative shrink-0">
                                <span class="grid h-[2.4242rem] w-[2.4242rem] place-items-center rounded-full"
                                      x-bind:class="mLot && mLot.statut === 'termine' ? 'bg-green-100 text-green-600' : 'bg-ink text-brand-50'">
                                    <svg x-show="mLot && mLot.statut === 'termine'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" class="h-5 w-5"><path d="M5 12l4.5 4.5L19 7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                    <span x-show="!mLot || mLot.statut !== 'termine'" class="grid place-items-center"><x-fin name="crowdfunding-11435399" class="h-[1.2121rem] w-[1.2121rem]" /></span>
                                </span>
                                <span x-show="mLot && mLot.statut !== 'termine'" class="absolute -bottom-0.5 -right-0.5 h-3 w-3 animate-pulse rounded-full bg-brand-500 ring-2 ring-brand-50"></span>
                            </span>
                            <div class="min-w-0">
                                <h2 class="text-lg leading-tight" x-text="mLot && mLot.statut === 'termine' ? 'Envoi terminé' : 'Envoi en cours'"></h2>
                                <p class="mt-0.5 truncate text-[0.6667rem] text-ink/50" x-text="mResume()"></p>
                            </div>
                        </div>
                        <div x-ref="mChaine" class="min-h-0 flex-1 overflow-y-auto pr-1">
                            <template x-for="(l, i) in (mLot ? mLot.lignes : [])" :key="'ms' + l.ordre">
                                <div x-bind:data-ordre="l.ordre">
                                    <div x-show="i > 0" class="ml-[0.9091rem] h-[0.7273rem] w-[0.3636rem] -translate-x-1/2"
                                         style="background-image: url('data:image/svg+xml,{{ $chaineMulti }}'); background-repeat: repeat-y; background-size: 100% auto"></div>
                                    <div class="flex items-center gap-2.5" x-bind:class="l.statut === 'attente' && 'opacity-50'">
                                        <span class="grid h-[1.8182rem] w-[1.8182rem] shrink-0 place-items-center rounded-full text-[0.6061rem]"
                                              x-bind:class="{ 'bg-ink/10 text-ink/50': l.statut === 'attente', 'bg-white ring-2 ring-brand-500': l.statut === 'en_cours', 'bg-green-100 text-green-600': l.statut === 'reussi', 'bg-red-50 text-red-600': l.statut === 'echoue', 'bg-amber-50 text-amber-600': l.statut === 'operateur' }">
                                            <span x-show="l.statut === 'attente'" x-text="l.ordre"></span>
                                            <span x-show="l.statut === 'en_cours'" class="h-3.5 w-3.5 animate-spin rounded-full border-2 border-ink/15 border-t-brand-500"></span>
                                            <svg x-show="l.statut === 'reussi'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" class="h-3.5 w-3.5"><path d="M5 12l4.5 4.5L19 7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                            <svg x-show="l.statut === 'echoue'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" class="h-3.5 w-3.5"><path d="M7 7l10 10M17 7L7 17" stroke-linecap="round"/></svg>
                                            <svg x-show="l.statut === 'operateur'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-3.5 w-3.5"><circle cx="12" cy="12" r="8"/><path d="M12 8v4l2.5 1.5" stroke-linecap="round"/></svg>
                                        </span>
                                        <div class="min-w-0 flex-1 leading-tight">
                                            <p class="truncate text-[0.7273rem]" x-text="mLibelleSuivi(l)"></p>
                                            <p class="truncate text-[0.6061rem]"
                                               x-bind:class="l.statut === 'echoue' ? 'text-red-600' : 'text-ink/45'"
                                               x-text="{ attente: 'En attente', en_cours: 'Envoi en cours…', reussi: 'Envoyé', echoue: (l.motif || 'Échoué — remboursé'), operateur: 'Chez l’opérateur' }[l.statut]"></p>
                                        </div>
                                        <span class="shrink-0 text-right text-[0.7273rem] leading-tight"><span class="block" x-text="mMontant(l.montant)"></span><span x-show="mConv(l.montant)" class="block text-[0.6061rem] text-ink/40" x-text="'≈ ' + mConv(l.montant)"></span></span>
                                    </div>
                                </div>
                            </template>
                        </div>
                        <p x-show="mLot && mLot.statut === 'termine'" class="mt-3 flex shrink-0 items-center gap-2 text-xs text-ink/45"><span class="h-3 w-3 animate-spin rounded-full border-2 border-ink/15 border-t-ink/50"></span>Actualisation de la page…</p>
                        <button type="button" x-show="mArriere && mLot && mLot.statut !== 'termine'" x-cloak x-on:click="mOpen = false"
                                class="mt-3 shrink-0 text-center text-xs text-ink/50 underline">Continuer en arrière-plan</button>
                    </div>
                </div>
            </div>
        </div>
        @endif

        {{-- ============ DEMANDES DE PAIEMENT (19 oct. 2026) : les échéances des abonnements à payer ============
             Au plus 3 dans la feuille (pas de défilement) ; « Gérer mes abonnements » ouvre la page Prélèvements. --}}
        <div x-show="dmOpen" x-cloak data-feuille class="fixed inset-0 z-[100]">
            <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="dmOpen = false"></div>
            <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="dmOpen = false">
                <div class="mx-auto w-full max-w-sm rounded-4xl border border-ink/10 bg-brand-50 p-5 shadow-warm" x-on:click.stop>
                    <div class="flex items-center gap-3.5">
                        <span class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-ink text-brand-50"><x-fin name="invoice-11435427" class="h-6 w-6" /></span>
                        <h2 class="min-w-0 truncate text-lg">Demandes de paiement</h2>
                    </div>
                    <p x-show="!demandes.length" class="mt-4 text-sm leading-relaxed text-ink/60">Aucune demande en ce moment. Les échéances de vos abonnements arrivent ici 3 jours avant.</p>
                    <div class="mt-4 space-y-2">
                        <template x-for="a in demandes.slice(0, 3)" :key="'dm' + a.ref">
                            <div class="rounded-3xl bg-white p-3 ring-1 ring-ink/10">
                                <div class="flex items-center gap-3">
                                    <span class="grid h-10 w-10 shrink-0 place-items-center overflow-hidden rounded-full bg-ink text-brand-50">
                                        <template x-if="a.logo"><img x-bind:src="a.logo" alt="" class="h-full w-full object-cover"></template>
                                        <template x-if="!a.logo"><span x-text="(a.nom || '?').charAt(0).toUpperCase()"></span></template>
                                    </span>
                                    <span class="min-w-0 flex-1 leading-tight">
                                        <span class="block truncate text-sm" x-text="a.plan"></span>
                                        <span class="block truncate text-[0.6667rem] text-ink/50" x-text="a.nom + ' · ' + a.moyen"></span>
                                    </span>
                                    <span class="shrink-0 whitespace-nowrap text-sm" x-text="nbEntier(a.montant) + ' F'"></span>
                                </div>
                                <div class="mt-2 flex items-center gap-2">
                                    <span class="min-w-0 flex-1 truncate text-[0.6667rem]" x-bind:class="{ 'text-red-600': a.retard, 'text-ink/50': !a.retard }"
                                          x-text="a.retard ? 'À payer avant le ' + a.limite : (a.jours <= 0 ? 'Aujourd’hui' : (a.jours === 1 ? 'Demain' : 'Dans ' + a.jours + ' jours')) + ' · ' + a.date"></span>
                                    <button type="button" x-on:click="annulerDemande(a)" class="shrink-0 whitespace-nowrap rounded-full bg-ink/5 px-3 py-1.5 text-[0.6667rem] transition-colors hover:bg-ink/10"
                                            x-text="dmConfirme === a.ref ? 'Confirmer' : 'Annuler'"></button>
                                    <a x-bind:href="a.payer" target="_top" class="shrink-0 whitespace-nowrap rounded-full bg-brand-500 px-4 py-1.5 text-[0.7273rem] text-ink transition-colors hover:bg-brand-300">Payer</a>
                                </div>
                            </div>
                        </template>
                    </div>
                    <p x-show="demandes.length > 3" class="mt-2 px-1 text-[0.6667rem] text-ink/50" x-text="'+ ' + (demandes.length - 3) + ' autre(s) dans vos abonnements'"></p>
                    {{-- « Fermer » à sa taille, « Gérer mes abonnements » prend le reste : le texte tient dans son bouton. --}}
                    <div class="mt-4 flex gap-2">
                        <button type="button" x-on:click="dmOpen = false" class="shrink-0 whitespace-nowrap rounded-full bg-white text-[0.7879rem] ring-1 ring-ink/10 transition hover:ring-ink/30" style="padding: .7273rem 1.2121rem">Fermer</button>
                        <button type="button" x-on:click="dmOpen = false; ouvrirPrelevements()" class="min-w-0 flex-1 truncate whitespace-nowrap rounded-full bg-ink text-[0.7879rem] text-brand-50 transition-colors hover:bg-coal" style="padding: .7273rem .9091rem">Gérer mes abonnements</button>
                    </div>
                </div>
            </div>
        </div>

        {{-- ============ DÉPÔT / RECHARGE (bottomsheet à étapes) ============ --}}
        <div x-show="dOpen" x-cloak data-feuille class="fixed inset-0 z-[100]">
            <div data-feuille-fond class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="dOpen=false"></div>
            <div data-feuille-cadre class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="dOpen=false">
                <div data-feuille-panneau class="mx-auto max-h-[90vh] w-full max-w-sm overflow-y-auto rounded-4xl border border-ink/10 bg-brand-50 p-5 shadow-warm" x-on:click.stop>
                    @if (! $verified)
                        <x-kyc-gate :status="$kycStatus" action="recharger votre solde" />
                    @else
                    {{-- ===== LE CHOIX : Argent (Mobile Money) ou Crypto (TRON) ===== --}}
                    <div x-show="dMode === null" x-cloak>
                        <div class="flex items-center gap-3.5">
                            <span class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-ink text-brand-50"><x-fin name="ui-depot" class="h-6 w-6" /></span>
                            <h2 class="min-w-0 text-lg leading-snug">Que voulez-vous déposer ?</h2>
                        </div>
                        <div class="mt-5 grid grid-cols-2 gap-2">
                            <button type="button" x-on:click="dMode = 'argent'"
                                    class="relative flex h-[3.3939rem] min-w-0 items-center gap-[0.4848rem] rounded-full bg-white pl-[0.3636rem] pr-[0.7273rem] text-left ring-1 ring-ink/10 transition hover:ring-ink/30 active:scale-[0.98]">
                                <span class="grid h-[2.6667rem] w-[2.6667rem] shrink-0 place-items-center rounded-full bg-ink text-brand-50"><x-fin name="money-11435455" class="h-[1.2121rem] w-[1.2121rem]" /></span>
                                <span class="min-w-0 flex-1 leading-tight"><span class="block text-[0.7879rem]">Argent</span><span class="block text-[0.6061rem] text-ink/45">Mobile Money</span></span>
                                @if ($promoDepot === 'argent')<span class="absolute -top-1.5 right-2 rounded-full bg-green-500 text-[0.5455rem] leading-none text-white" style="padding: .1818rem .3636rem">{{ $promoTexte }}</span>@endif
                            </button>
                            <button type="button" x-on:click="if (crypto.actif) { dMode = 'crypto'; cStep = 0 }" x-bind:disabled="!crypto.actif"
                                    x-bind:class="crypto.actif ? 'hover:ring-ink/30 active:scale-[0.98]' : 'cursor-not-allowed opacity-50'"
                                    class="relative flex h-[3.3939rem] min-w-0 items-center gap-[0.4848rem] rounded-full bg-white pl-[0.3636rem] pr-[0.7273rem] text-left ring-1 ring-ink/10 transition">
                                @if ($promoDepot === 'crypto')<span class="absolute -top-1.5 right-2 rounded-full bg-green-500 text-[0.5455rem] leading-none text-white" style="padding: .1818rem .3636rem">{{ $promoTexte }}</span>@endif
                                <span class="grid h-[2.6667rem] w-[2.6667rem] shrink-0 place-items-center rounded-full bg-ink text-brand-50"><x-fin name="bitcoin-11435400" class="h-[1.2121rem] w-[1.2121rem]" /></span>
                                {{-- Sous « Crypto » : les logos de toutes les cryptos, en éventail (17 oct. 2026). --}}
                                <span class="min-w-0 flex-1 leading-tight">
                                    <span class="block text-[0.7879rem]">Crypto</span>
                                    <span class="mt-[0.1212rem] flex items-center">
                                        @foreach (['usdt', 'trx', 'bnb', 'sol', 'gram'] as $logoCrypto)
                                            <img src="{{ asset('images/cryptos/'.$logoCrypto.'.svg') }}" alt="" class="shrink-0 rounded-full ring-1 ring-white"
                                                 style="width: .9697rem; height: .9697rem; margin-left: {{ $loop->first ? '0' : '-0.2424rem' }}; z-index: {{ 10 - $loop->index }}">
                                        @endforeach
                                    </span>
                                </span>
                            </button>
                        </div>
                        <button type="button" x-on:click="dOpen = false" class="mt-6 w-full rounded-full bg-ink py-3.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">Fermer</button>
                    </div>

                    {{-- ===== LA FIN : dépôt réussi, Mobile Money comme crypto (29 sept. 2026) =====
                         L'animation de l'utilisateur (send.json → animations/envoi.json, lue par
                         lottie_light), ce qui arrive sur le solde, les Tchin du cashback ; puis la
                         page s'actualise. --}}
                    <div x-show="dMode === 'fin'" x-cloak>
                        <div x-ref="dAnim" class="mx-auto -mt-[0.7273rem] aspect-square w-[64%]" aria-hidden="true"></div>
                        <h2 class="-mt-[0.9697rem] text-center text-lg leading-tight">Dépôt réussi</h2>
                        <p class="mt-1 text-center text-[0.6667rem] text-ink/50" x-text="dFin ? dFin.sous : ''"></p>
                        <div class="mt-4 space-y-1.5 rounded-2xl bg-white px-4 py-3 text-sm ring-1 ring-ink/10">
                            <div class="flex justify-between gap-3"><span class="text-ink/55" x-text="dFin ? dFin.solde : ''"></span><span class="text-green-700" x-text="dFin ? '+ ' + dFin.montant : ''"></span></div>
                            <div x-show="dFin && dFin.paye" class="flex justify-between gap-3"><span class="text-ink/55">Payé</span><span x-text="dFin ? dFin.paye : ''"></span></div>
                        </div>
                        <div x-show="dFin && dFin.cashback > 0" class="mt-2 flex items-center gap-3 rounded-2xl bg-ink px-4 py-3 text-brand-50">
                            <span class="grid h-[2.1818rem] w-[2.1818rem] shrink-0 place-items-center rounded-full bg-brand-500 text-white"><x-fin name="money-in-11435454" class="h-[1.0909rem] w-[1.0909rem]" /></span>
                            <p class="min-w-0 flex-1 text-[0.7879rem] leading-snug">Une <span class="text-brand-300">carte à gratter</span> vous attend dans Cashback</p>
                        </div>
                        <p class="mt-3 flex items-center justify-center gap-2 text-xs text-ink/45"><span class="h-3 w-3 animate-spin rounded-full border-2 border-ink/15 border-t-ink/50"></span>Actualisation de la page…</p>
                    </div>

                    {{-- ===== CRYPTO : quelle crypto, combien, puis l'adresse du dépôt ===== --}}
                    <div x-show="dMode === 'crypto'" x-cloak>
                        {{-- 0. Quelle crypto (29 sept. 2026) : l'USDT (TRC-20) et le TRON arrivent sur la
                             même adresse TRON du client. Pilules comme les pays : logo, code, réseau. --}}
                        <div x-show="cStep === 0">
                            <div class="mb-4 flex items-center gap-3.5">
                                <span class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-ink text-brand-50"><x-fin name="bitcoin-11435400" class="h-6 w-6" /></span>
                                <h2 class="min-w-0 text-lg leading-snug">Quelle crypto ?</h2>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <template x-for="(c, i) in crypto.cryptos" :key="'cc' + c.code">
                                    {{-- La dernière, seule sur sa ligne (nombre impair, avec TON) : toute la largeur (17 oct. 2026). --}}
                                    <button type="button" x-on:click="cChoisir(c.code)" x-bind:class="{ 'col-span-2': crypto.cryptos.length % 2 === 1 && i === crypto.cryptos.length - 1 }"
                                            class="flex h-[3.3939rem] min-w-0 items-center gap-[0.4848rem] rounded-full bg-white pl-[0.3636rem] pr-[0.7273rem] text-left ring-1 ring-ink/10 transition hover:ring-ink/30 active:scale-[0.98]">
                                        <img x-bind:src="c.logo" alt="" class="h-[2.6667rem] w-[2.6667rem] shrink-0 rounded-full">
                                        <span class="min-w-0 flex-1 leading-tight"><span class="block text-[0.7879rem]" x-text="c.nom"></span><span class="block truncate text-[0.6061rem] text-ink/45" x-text="c.sous"></span></span>
                                    </button>
                                </template>
                            </div>
                            <button type="button" x-on:click="dMode = null" class="mt-5 w-full rounded-full bg-white px-4 py-3 text-sm ring-1 ring-ink/15 transition hover:ring-ink/30">Retour</button>
                        </div>

                        {{-- 1. Le montant : les frais S'AJOUTENT (on ne retire rien de ce qu'il veut) --}}
                        <div x-show="cStep === 1">
                            <div class="mb-4 flex items-center gap-3.5">
                                <img x-bind:src="cCrypto().logo" alt="" class="h-12 w-12 shrink-0 rounded-full">
                                <h2 class="min-w-0 text-lg leading-snug" x-text="cCrypto().titre"></h2>
                            </div>
                            <div class="rounded-full border bg-white px-5 py-2 transition-colors"
                                 x-bind:class="(String(cMontant).trim() !== '' && cNombre() > 1000000) || (cTouche && String(cMontant).trim() !== '' && cNombre() < cCrypto().minimum) ? 'border-red-400 bg-red-50/40' : 'border-ink/15'">
                                <label class="block text-[0.6061rem] text-ink/55">À déposer sur votre solde</label>
                                <div class="flex items-baseline gap-2">
                                    <input type="text" inputmode="decimal" x-model="cMontant" x-on:blur="cTouche = true" placeholder="0" autocomplete="off"
                                           class="w-full min-w-0 bg-transparent text-xl tracking-tight outline-none">
                                    <span class="shrink-0 text-sm text-ink/45" x-text="cCode"></span>
                                </div>
                            </div>
                            <div x-show="cValide()" x-cloak class="mt-3 space-y-1.5 rounded-2xl bg-white px-4 py-3 text-sm">
                                <div class="flex justify-between gap-3"><span class="text-ink/55">Sur votre solde</span><span x-text="cu(cNombre())"></span></div>
                                <div class="flex justify-between gap-3"><span class="text-ink/55" x-text="'Frais Tchin (' + (cNombre() * cCrypto().frais < cCrypto().fraisMinimum ? 'minimum' : pct(cCrypto().frais) + ' %') + ')'"></span><span class="text-ink/70" x-text="'+ ' + cu(cFrais())"></span></div>
                                <div x-show="cDeblocage() > 0" class="flex justify-between gap-3"><span class="text-ink/55">Déblocage d’adresse</span><span class="text-ink/70" x-text="'+ ' + trx(cDeblocage())"></span></div>
                                <div class="mt-1 flex justify-between gap-3 border-t border-ink/10 pt-2">
                                    <span x-text="cDeblocage() > 0 ? 'Total à payer' : 'À envoyer'"></span>
                                    <span class="text-base text-brand-500" x-text="cu(cPaye())"></span>
                                </div>
                                <p x-show="cDeblocage() > 0" class="text-[0.6667rem] leading-snug text-ink/45">Premier dépôt seulement : vous envoyez <span x-text="trx(cTotal())"></span> et le réseau TRON prélève <span x-text="trx(cDeblocage())"></span> pour débloquer votre adresse.</p>
                                <p x-show="cCode === 'USDT'" class="text-[0.6667rem] leading-snug text-ink/45">Votre portefeuille paie aussi le réseau TRON : jusqu’à <span x-text="trx(cCrypto().reseauTrx || 13)"></span><span x-show="crypto.xofParTrx" x-text="' (≈ ' + nbEntier((cCrypto().reseauTrx || 13) * crypto.xofParTrx) + ' F)'"></span> pour ce virement, quel que soit le montant.</p>
                                <div x-show="cCrypto().xof" class="flex justify-between gap-3 pt-1 text-xs text-ink/50">
                                    <span class="flex items-center gap-1.5"><span class="h-1.5 w-1.5 animate-pulse rounded-full bg-green-500"></span>Cours du moment</span>
                                    <span class="text-right">
                                        <span class="block" x-text="'≈ ' + cDeviseD(cPaye())"></span>
                                        <span x-show="!cCfa()" class="block" x-text="'≈ ' + cFcfaD(cPaye())"></span>
                                    </span>
                                </div>
                            </div>
                            <p class="mt-3 text-xs text-ink/45">Minimum <span x-text="cu(cCrypto().minimum)"></span>. Les frais s’ajoutent au montant : vous recevez exactement ce que vous demandez.</p>
                            <p x-show="cErreur" x-cloak class="mt-2 text-sm text-red-600" x-text="cErreur"></p>
                            <div class="mt-5 grid grid-cols-2 gap-2">
                                <button type="button" x-on:click="cStep = 0; cErreur = ''" class="rounded-full bg-white px-4 py-3 text-sm ring-1 ring-ink/15 transition hover:ring-ink/30">Retour</button>
                                <button type="button" x-on:click="cCreer()" x-bind:disabled="!cValide() || cEnvoi"
                                        x-bind:class="cValide() && !cEnvoi ? 'bg-ink text-brand-50 hover:bg-coal' : 'cursor-not-allowed bg-ink/25 text-white/80'"
                                        class="rounded-full px-4 py-3 text-sm transition-colors" x-text="cEnvoi ? 'Un instant…' : 'Continuer'">Continuer</button>
                            </div>
                        </div>

                        {{-- 2. L'adresse du dépôt : le montant exact, le QR code, l'adresse à copier,
                             et les portefeuilles ; la fenêtre guette l'arrivée de la crypto. --}}
                        <div x-show="cStep === 2" x-cloak>
                            <template x-if="cDepot && cEtat !== 'recu'">
                                <div>
                                    <div class="flex items-center gap-3">
                                        <img x-bind:src="cCrypto().logo" alt="" class="h-[2.4242rem] w-[2.4242rem] shrink-0 rounded-full">
                                        <div class="min-w-0 flex-1">
                                            <h2 class="text-lg leading-tight" x-text="cCrypto().envoyez"></h2>
                                            <p class="mt-0.5 flex items-center gap-1.5 text-[0.6667rem] text-ink/50">
                                                <span class="h-2 w-2 shrink-0 animate-pulse rounded-full" x-bind:class="cEtat === 'detecte' ? 'bg-green-500' : 'bg-brand-500'"></span>
                                                <span x-bind:class="cEtat === 'detecte' ? 'text-green-700' : ''"
                                                      x-text="cEtat === 'detecte' ? 'Paiement reçu · confirmation du réseau…' : (wc.etat === 'envoye' ? 'Virement envoyé : confirmation en cours' : 'En attente de votre paiement')"></span>
                                            </p>
                                        </div>
                                        <button type="button" x-on:click="cQrBasculer()" x-bind:aria-label="cQrVu ? 'Masquer le QR code' : 'Afficher le QR code'"
                                                class="grid h-[2.4242rem] w-[2.4242rem] shrink-0 place-items-center rounded-full ring-1 transition-colors"
                                                x-bind:class="cQrVu ? 'bg-ink text-brand-50 ring-ink' : 'bg-white text-ink ring-ink/15 hover:ring-ink/30'">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" class="h-[1.0909rem] w-[1.0909rem]">{!! $qrIcone !!}</svg>
                                        </button>
                                    </div>

                                    {{-- Le montant à gauche, l'adresse à droite (on touche pour copier) ; le QR code à la demande --}}
                                    <div class="mt-3 rounded-3xl bg-white px-4 py-3 ring-1 ring-ink/10">
                                        <div class="flex items-end justify-between gap-3">
                                            <button type="button" x-on:click="cCopier(String(cDepot.total), 'montant')" class="shrink-0 text-left">
                                                <span class="block text-[0.6667rem] text-ink/50">À envoyer</span>
                                                <span class="mt-0.5 flex items-center gap-1">
                                                    <span class="text-[1.4545rem] leading-none tracking-tight" x-text="nb(cDepot.total)"></span>
                                                    <span class="text-[0.7879rem] text-brand-500" x-text="cCode"></span>
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 shrink-0 text-ink/35"><rect x="8.5" y="8.5" width="11" height="11" rx="2"/><path d="M15.5 8.5V6A1.5 1.5 0 0 0 14 4.5H6A1.5 1.5 0 0 0 4.5 6v8A1.5 1.5 0 0 0 6 15.5h2.5"/></svg>
                                                </span>
                                            </button>
                                            <button type="button" x-on:click="cCopier(cDepot.adresse, 'adresse')" class="min-w-0 text-right">
                                                <span class="block text-[0.6667rem] text-ink/50" x-text="cCopie === 'adresse' ? 'Adresse copiée' : 'Adresse'"></span>
                                                <span class="mt-0.5 flex items-center justify-end gap-1">
                                                    <span class="truncate font-mono text-[0.7273rem]" x-text="cCourt(cDepot.adresse)"></span>
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 shrink-0 text-ink/35"><rect x="8.5" y="8.5" width="11" height="11" rx="2"/><path d="M15.5 8.5V6A1.5 1.5 0 0 0 14 4.5H6A1.5 1.5 0 0 0 4.5 6v8A1.5 1.5 0 0 0 6 15.5h2.5"/></svg>
                                                </span>
                                            </button>
                                        </div>
                                        <div x-show="cQrVu" x-cloak x-ref="cQr" class="mx-auto mt-3 aspect-square w-[52%]" role="img" aria-label="QR code de l’adresse du dépôt"></div>
                                    </div>
                                    {{-- TON : le commentaire du client, obligatoire (c'est lui qui dit à qui revient l'argent). --}}
                                    <button type="button" x-show="cCrypto().famille === 'ton' && cDepot.memo" x-cloak x-on:click="cCopier(cDepot.memo, 'memo')"
                                            class="mt-2 flex w-full items-center gap-3 rounded-3xl bg-brand-500/10 px-4 py-2.5 text-left ring-1 ring-brand-500/40">
                                        <span class="min-w-0 flex-1">
                                            <span class="block text-[0.6667rem] text-ink/55" x-text="cCopie === 'memo' ? 'Commentaire copié' : 'Commentaire obligatoire'"></span>
                                            <span class="mt-0.5 block truncate font-mono text-sm" x-text="cDepot.memo"></span>
                                        </span>
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 shrink-0 text-ink/45"><rect x="8.5" y="8.5" width="11" height="11" rx="2"/><path d="M15.5 8.5V6A1.5 1.5 0 0 0 14 4.5H6A1.5 1.5 0 0 0 4.5 6v8A1.5 1.5 0 0 0 6 15.5h2.5"/></svg>
                                    </button>
                                    <button type="button" x-show="cCrypto().famille === 'ton'" x-cloak x-on:click="cPortefeuille(null)"
                                            class="mt-3 flex w-full items-center justify-center gap-2 whitespace-nowrap rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-brand-500">
                                        <img x-bind:src="cCrypto().logo" alt="" class="h-5 w-5 rounded-full"> Ouvrir mon portefeuille
                                    </button>

                                    {{-- Les portefeuilles : trois en vue et « Autre » sur la même ligne --}}
                                    <div x-show="cCrypto().famille !== 'ton'" class="mt-3 grid grid-cols-4 gap-2">
                                        <template x-for="p in cPortefeuilles().filter((x) => x.rang === 1)" :key="cCode + p.cle">
                                            <button type="button" x-on:click="cPortefeuille(p)" class="group flex min-w-0 flex-col items-center gap-1">
                                                <span class="block h-[2.7273rem] w-[2.7273rem] overflow-hidden rounded-[0.8485rem] bg-white ring-1 ring-ink/10 transition group-active:scale-95"
                                                      x-bind:class="wc.p && wc.p.cle === p.cle && wc.etat ? 'ring-2 ring-brand-500' : ''">
                                                    <img x-bind:src="p.logo" alt="" class="h-full w-full object-cover">
                                                </span>
                                                <span class="w-full truncate text-center text-[0.6061rem] text-ink/70" x-text="p.nom"></span>
                                            </button>
                                        </template>
                                        <button type="button" x-on:click="cAutresBasculer()" class="group flex min-w-0 flex-col items-center gap-1">
                                            <span class="grid h-[2.7273rem] w-[2.7273rem] place-items-center rounded-[0.8485rem] bg-ink text-brand-50 transition group-active:scale-95"
                                                  x-bind:class="cAutres ? 'ring-2 ring-brand-500' : ''"><x-fin name="wallet-11435500" class="h-[1.2121rem] w-[1.2121rem]" /></span>
                                            <span class="w-full truncate text-center text-[0.6061rem] text-ink/70">Autre</span>
                                        </button>
                                    </div>
                                    <div x-show="cAutres" x-cloak class="mt-3 grid grid-cols-4 gap-2">
                                        <template x-for="p in cPortefeuilles().filter((x) => x.rang === 2)" :key="cCode + p.cle">
                                            <button type="button" x-on:click="cPortefeuille(p)" class="group flex min-w-0 flex-col items-center gap-1">
                                                <span class="block h-[2.7273rem] w-[2.7273rem] overflow-hidden rounded-[0.8485rem] bg-white ring-1 ring-ink/10 transition group-active:scale-95"
                                                      x-bind:class="wc.p && wc.p.cle === p.cle && wc.etat ? 'ring-2 ring-brand-500' : ''">
                                                    <img x-bind:src="p.logo" alt="" class="h-full w-full object-cover">
                                                </span>
                                                <span class="w-full truncate text-center text-[0.6061rem] text-ink/70" x-text="p.nom"></span>
                                            </button>
                                        </template>
                                        <button type="button" x-on:click="cPortefeuille(null)" class="group flex min-w-0 flex-col items-center gap-1">
                                            <span class="grid h-[2.7273rem] w-[2.7273rem] place-items-center rounded-[0.8485rem] bg-white text-ink ring-1 ring-ink/10 transition group-active:scale-95"
                                                  x-bind:class="wc.etat && !wc.p ? 'ring-2 ring-brand-500' : ''"><x-fin name="wallet-11435500" class="h-[1.2121rem] w-[1.2121rem]" /></span>
                                            <span class="w-full truncate text-center text-[0.6061rem] text-ink/70">Autre appli</span>
                                        </button>
                                    </div>

                                    {{-- Où en est le paiement par le portefeuille choisi (seulement pendant) --}}
                                    <div x-show="wc.etat" x-cloak class="mt-3 rounded-2xl bg-white px-3 py-2.5 ring-1 ring-ink/10">
                                        <div class="flex items-center gap-2.5">
                                            <img x-show="wc.logo" x-bind:src="wc.logo" alt="" class="h-7 w-7 shrink-0 rounded-[0.4848rem] object-cover ring-1 ring-ink/10">
                                            <span x-show="!wc.logo" class="grid h-7 w-7 shrink-0 place-items-center rounded-[0.4848rem] bg-ink text-brand-50"><x-fin name="wallet-11435500" class="h-[0.9091rem] w-[0.9091rem]" /></span>
                                            <p class="min-w-0 flex-1 text-[0.7273rem] leading-snug" x-bind:class="wc.etat === 'erreur' ? 'text-red-600' : (wc.etat === 'envoye' ? 'text-green-700' : 'text-ink/80')" x-text="wcTexte()"></p>
                                            <span x-show="['lien', 'connexion', 'preparation', 'signature', 'envoi'].includes(wc.etat)" class="h-3.5 w-3.5 shrink-0 animate-spin rounded-full border-2 border-ink/15 border-t-brand-500"></span>
                                        </div>
                                        <div x-show="wc.qr && wc.etat === 'connexion'" x-ref="wcQr" class="mx-auto mt-2 aspect-square w-[55%]" role="img" aria-label="QR code de connexion"></div>
                                        <button type="button" x-show="(wc.etat === 'connexion' && wc.lien && !wc.qr) || (wc.etat === 'signature' && wc.ouvrir)" x-on:click="wcOuvrir()"
                                                class="mt-2 w-full rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-coal" x-text="'Ouvrir ' + wc.nom"></button>
                                        <button type="button" x-show="wc.etat === 'connexion' && !wc.p && wc.lien" x-on:click="cCopier(wc.lien, 'lien')"
                                                class="mx-auto mt-1.5 block text-[0.6667rem] text-ink/50 hover:text-ink" x-text="cCopie === 'lien' ? 'Lien copié' : 'Copier le lien de connexion'"></button>
                                        <button type="button" x-show="wc.etat === 'erreur'" x-on:click="cPortefeuille(wc.p)"
                                                class="mt-2 w-full rounded-full bg-ink py-2.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-coal">Réessayer</button>
                                    </div>

                                    <p class="mt-2.5 text-center text-[0.6667rem] text-ink/45" x-text="cCrypto().consigne"></p>
                                    <div class="mt-3 grid grid-cols-2 gap-2">
                                        <button type="button" x-on:click="wcAnnuler(); cAutres = false; cStep = 1; cTauxLive()" class="rounded-full bg-white px-4 py-2.5 text-sm ring-1 ring-ink/15 transition hover:ring-ink/30">Retour</button>
                                        <button type="button" x-on:click="dOpen = false" class="rounded-full bg-ink px-4 py-2.5 text-sm text-brand-50 transition-colors hover:bg-coal">Fermer</button>
                                    </div>
                                </div>
                            </template>

                        </div>
                    </div>

                    {{-- ===== ARGENT : le solde à recharger → le pays d'où il paie → le réseau → numéro et montant → attente ===== --}}
                    <div x-show="dMode === 'argent'" x-cloak>
                        {{-- 1. Le solde à recharger : les pays seulement, deux par ligne ; le dernier seul prend toute la ligne --}}
                        <div x-show="aStep === 1">
                            <div class="mb-4 flex items-center gap-3">
                                <span class="grid h-[2.4242rem] w-[2.4242rem] shrink-0 place-items-center rounded-full bg-ink text-brand-50"><x-fin name="money-11435455" class="h-[1.2121rem] w-[1.2121rem]" /></span>
                                <div class="min-w-0">
                                    <h2 class="text-lg leading-tight">Quel solde recharger ?</h2>
                                    <p class="mt-0.5 text-[0.6667rem] text-ink/50">Le pays dont le solde reçoit l’argent.</p>
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <template x-for="(p, i) in argent.pays" :key="'ad' + p.code">
                                    <button type="button" x-on:click="aChoisirDest(p)" x-bind:disabled="!aZoneOuverte(p)"
                                            x-bind:class="[!aZoneOuverte(p) ? 'cursor-not-allowed bg-ink/[0.03] opacity-50 ring-ink/5' : 'bg-white ring-ink/10 hover:ring-ink/30 active:scale-[0.98]', (i === argent.pays.length - 1 && argent.pays.length % 2 === 1) ? 'col-span-2 justify-center' : '']"
                                            class="flex h-[3.3939rem] min-w-0 items-center gap-[0.6061rem] rounded-full pl-[0.7273rem] pr-[0.9091rem] text-left ring-1 transition">
                                        <img x-bind:src="p.flag" alt="" class="h-[1.8182rem] w-auto shrink-0">
                                        <span class="whitespace-nowrap text-[0.7879rem] leading-tight" x-text="p.name"></span>
                                    </button>
                                </template>
                            </div>
                            <button type="button" x-on:click="dMode = null" class="mt-5 w-full rounded-full bg-white px-4 py-3 text-sm ring-1 ring-ink/15 transition hover:ring-ink/30">Retour</button>
                        </div>

                        {{-- 2. Le pays d'où il paie (même zone monétaire) : ses réseaux Mobile Money paieront --}}
                        <div x-show="aStep === 2" x-cloak>
                            <div class="mb-4 flex items-center gap-3">
                                <img x-bind:src="aDest ? aDest.flag : ''" alt="" class="h-[2.4242rem] w-auto shrink-0">
                                <div class="min-w-0">
                                    <h2 class="text-lg leading-tight">Depuis quel pays ?</h2>
                                    <p class="mt-0.5 text-[0.6667rem] text-ink/50" x-text="aDest ? 'Pour recharger votre solde ' + aDest.name : ''"></p>
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-x-2 gap-y-4 pb-1">
                                <template x-for="(p, i) in aSources()" :key="'as' + p.code">
                                    <button type="button" x-on:click="aChoisirSource(p)" x-bind:disabled="!aPaysActif(p)"
                                            x-bind:class="[!aPaysActif(p) ? 'cursor-not-allowed bg-ink/[0.03] opacity-50 ring-ink/5' : 'bg-white ring-ink/10 hover:ring-ink/30 active:scale-[0.98]', (i === aSources().length - 1 && aSources().length % 2 === 1) ? 'col-span-2 justify-center' : '']"
                                            class="relative flex h-[3.3939rem] min-w-0 items-center gap-[0.6061rem] rounded-full pl-[0.7273rem] pr-[0.9091rem] text-left ring-1 transition">
                                        <img x-bind:src="p.flag" alt="" class="h-[1.8182rem] w-auto shrink-0">
                                        <span class="whitespace-nowrap text-[0.7879rem] leading-tight" x-text="p.name"></span>
                                        <span x-show="aPaysActif(p)" class="absolute -bottom-[0.5455rem] left-1/2 flex w-max -translate-x-1/2">
                                            <template x-for="m in p.moyens" :key="'asm' + p.code + m.code">
                                                <img x-bind:src="m.img" alt="" class="-ml-1.5 aspect-square h-[1.0909rem] w-[1.0909rem] max-w-none shrink-0 rounded-full bg-white object-cover ring-2 ring-brand-50 first-of-type:ml-0">
                                            </template>
                                        </span>
                                        <span x-show="!aPaysActif(p)" class="absolute -bottom-[0.4545rem] left-1/2 -translate-x-1/2 whitespace-nowrap rounded-full bg-brand-50 px-1.5 text-[0.5455rem] leading-[0.9091rem] text-ink/45 ring-1 ring-ink/10">Indisponible</span>
                                    </button>
                                </template>
                            </div>
                            <button type="button" x-on:click="aStep = 1" class="mt-5 w-full rounded-full bg-white px-4 py-3 text-sm ring-1 ring-ink/15 transition hover:ring-ink/30">Retour</button>
                        </div>

                        {{-- 3. Le réseau (ceux du pays d'où il paie qui encaissent) --}}
                        <div x-show="aStep === 3" x-cloak>
                            <div class="mb-4 flex items-center gap-3">
                                <img x-bind:src="aSource ? aSource.flag : ''" alt="" class="h-[2.4242rem] w-auto shrink-0">
                                <div class="min-w-0">
                                    <h2 class="text-lg leading-tight">Quel réseau ?</h2>
                                    <p class="mt-0.5 text-[0.6667rem] text-ink/50" x-text="aSource ? 'Mobile Money · ' + aSource.name : ''"></p>
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <template x-for="m in (aSource ? aSource.moyens : [])" :key="'am' + m.code">
                                    <button type="button" x-on:click="aChoisirMoyen(m)" x-bind:disabled="!m.dispo"
                                            x-bind:class="m.dispo ? 'bg-white ring-ink/10 hover:ring-ink/30 active:scale-[0.98]' : 'cursor-not-allowed bg-ink/[0.03] opacity-50 ring-ink/5'"
                                            class="flex h-[3.3939rem] min-w-0 items-center gap-[0.4848rem] rounded-full pl-[0.3636rem] pr-[0.7273rem] text-left ring-1 transition">
                                        <img x-bind:src="m.img" alt="" class="h-[2.6667rem] w-[2.6667rem] shrink-0 rounded-full bg-white object-cover ring-1 ring-ink/5">
                                        <span class="min-w-0 flex-1 leading-tight">
                                            <span class="block truncate text-[0.7879rem]" x-text="m.name"></span>
                                            <span class="block text-[0.6061rem] text-ink/45" x-text="m.dispo ? 'Frais ' + pct(m.frais) + ' %' : 'Interrompu'"></span>
                                        </span>
                                    </button>
                                </template>
                            </div>
                            <button type="button" x-on:click="aStep = aSources().length > 1 ? 2 : 1" class="mt-5 w-full rounded-full bg-white px-4 py-3 text-sm ring-1 ring-ink/15 transition hover:ring-ink/30">Retour</button>
                        </div>

                        {{-- 4. Le numéro qui paie (vérifié : bien un numéro de ce réseau), puis le montant --}}
                        <div x-show="aStep === 4" x-cloak>
                            <div class="mb-4 flex items-center gap-3">
                                <img x-bind:src="aMoyen ? aMoyen.img : ''" alt="" class="h-[2.4242rem] w-[2.4242rem] shrink-0 rounded-full bg-white object-cover ring-1 ring-ink/10">
                                <div class="min-w-0">
                                    <h2 class="truncate text-lg leading-tight" x-text="aMoyen ? 'Payer avec ' + aMoyen.name : ''"></h2>
                                    <p class="mt-0.5 flex items-center gap-1.5 text-[0.6667rem] text-ink/50">
                                        <img x-bind:src="aDest ? aDest.flag : ''" alt="" class="h-[0.8485rem] w-auto">
                                        <span x-text="aDest ? 'Solde ' + aDest.name + (aCroisee() ? ' · payé depuis ' + aSource.name : '') : ''"></span>
                                    </p>
                                </div>
                            </div>
                            {{-- Le numéro. S'il est d'un autre réseau de ce pays, une pastille de toute la
                                 hauteur, à droite : son logo + « Payer avec … » (un point qui clignote attire
                                 l'œil) ; la toucher fait payer avec ce réseau. Rouge si le numéro est faux. --}}
                            <div class="flex items-stretch rounded-full border bg-white transition-colors"
                                 x-bind:class="aTelRouge() ? 'border-red-400 bg-red-50/40' : (aTelEtat().suggestion ? 'border-amber-300' : 'border-ink/15')">
                                <label class="block min-w-0 flex-1 py-2 pl-5 pr-2">
                                    <span class="block truncate text-[0.6061rem]"
                                          x-bind:class="aTelEtat().suggestion ? (aTelEtat().ok === false ? 'text-red-600' : 'text-amber-700') : 'text-ink/55'"
                                          x-text="aTelEtat().suggestion ? 'Numéro ' + aTelEtat().suggestion.name + ' détecté' : 'Numéro ' + (aMoyen ? aMoyen.name : '') + ' qui paie'"></span>
                                    <span class="flex min-h-[1.8182rem] items-center gap-2">
                                        <span class="shrink-0 text-base text-ink/45" x-text="aSource ? aSource.dial : ''"></span>
                                        <input type="tel" inputmode="tel" x-model="aTel" x-on:blur="aTelTouche = true" autocomplete="tel-national" placeholder="Numéro Mobile Money"
                                               class="w-full min-w-0 bg-transparent text-base outline-none">
                                        <svg x-show="aTelEtat().ok === true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" class="mr-2 h-4 w-4 shrink-0 text-green-600"><path d="M5 12l4.5 4.5L19 7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                    </span>
                                </label>
                                <button type="button" x-show="aTelEtat().suggestion" x-cloak x-on:click="aChangerReseau(aTelEtat().suggestion)"
                                        x-bind:aria-label="aTelEtat().suggestion ? 'Payer avec ' + aTelEtat().suggestion.name : ''"
                                        class="m-[0.3636rem] flex max-w-[48%] shrink-0 items-center gap-2 rounded-full py-0 pl-0 pr-3.5 text-left ring-1 transition active:scale-95"
                                        x-bind:class="aTelEtat().ok === false ? 'bg-red-50 ring-red-300' : 'bg-amber-50 ring-amber-300'">
                                    <span class="relative shrink-0">
                                        <img x-bind:src="aTelEtat().suggestion ? aTelEtat().suggestion.img : ''" alt="" class="h-[2.6667rem] w-[2.6667rem] rounded-full bg-white object-cover ring-1 ring-ink/10">
                                        <span class="absolute -right-0.5 -top-0.5 flex h-3 w-3">
                                            <span class="absolute inline-flex h-full w-full animate-ping rounded-full opacity-75" x-bind:class="aTelEtat().ok === false ? 'bg-red-400' : 'bg-amber-400'"></span>
                                            <span class="relative inline-flex h-3 w-3 rounded-full ring-2 ring-white" x-bind:class="aTelEtat().ok === false ? 'bg-red-500' : 'bg-amber-500'"></span>
                                        </span>
                                    </span>
                                    <span class="min-w-0 leading-tight">
                                        <span class="block text-[0.5455rem] text-ink/55">Payer avec</span>
                                        <span class="block truncate text-[0.7879rem]" x-text="aTelEtat().suggestion ? aTelEtat().suggestion.name : ''"></span>
                                    </span>
                                </button>
                            </div>
                            <label class="mt-2 block rounded-full border bg-white px-5 py-2 transition-colors"
                                   x-bind:class="aMontantRouge() ? 'border-red-400 bg-red-50/40' : 'border-ink/15'">
                                <span class="block text-[0.6061rem] text-ink/55" x-text="'À recharger sur votre solde ' + (aDest ? aDest.name : '')"></span>
                                <span class="flex items-baseline gap-2">
                                    <input type="text" inputmode="numeric" x-model="aMontant" x-on:blur="aMontantTouche = true" placeholder="0" autocomplete="off"
                                           class="w-full min-w-0 bg-transparent text-xl tracking-tight outline-none">
                                    <span class="shrink-0 text-sm text-ink/45">FCFA</span>
                                </span>
                            </label>
                            {{-- Réseau à code (Orange CI, Burkina) : composer le code USSD (un toucher),
                                 recevoir un code par SMS, le saisir. Au Burkina le code contient le montant. --}}
                            <div x-show="aMoyen && aMoyen.flow === 'otp'" x-cloak class="mt-2 space-y-2">
                                <p class="px-2 text-[0.7273rem] leading-snug text-ink/60" x-text="aOtpConsigne()"></p>
                                <a x-show="aOtpUssd()" x-bind:href="aTelLien(aOtpUssd())"
                                   class="flex w-full items-center justify-center gap-2 rounded-full bg-ink/[0.06] py-3 text-sm text-ink transition-colors hover:bg-ink/10">
                                    <span x-text="'Composer ' + aOtpUssd()"></span>
                                </a>
                                <input type="text" inputmode="numeric" x-model="aOtp" placeholder="Code reçu par SMS" autocomplete="one-time-code"
                                       class="w-full rounded-full border border-ink/15 bg-white px-5 py-3 text-sm outline-none focus:border-brand-500">
                            </div>
                            <div x-show="aValideMontant()" x-cloak class="mt-2 space-y-1.5 rounded-2xl bg-white px-4 py-3 text-sm">
                                <div class="flex justify-between gap-3"><span class="text-ink/55" x-text="'Sur votre solde ' + (aDest ? aDest.name : '')"></span><span x-text="money(aNombre())"></span></div>
                                <div class="flex justify-between gap-3"><span class="text-ink/55" x-text="'Frais ' + (aMoyen ? aMoyen.name : '') + ' (' + pct(aMoyen ? aMoyen.frais : 0) + ' %' + (aRemise() > 0 ? ', -0,25 % offert' : '') + ')'"></span><span class="text-ink/70" x-text="'+ ' + money(aFrais())"></span></div>
                                <div x-show="aCroisee()" class="flex justify-between gap-3"><span class="text-ink/55" x-text="aSource && aDest ? 'Transfert ' + aSource.name + ' → ' + aDest.name : ''"></span><span class="text-ink/70" x-text="aFraisTransfert() > 0 ? '+ ' + money(aFraisTransfert()) : 'Offert'"></span></div>
                                <div class="mt-1 flex justify-between gap-3 border-t border-ink/10 pt-2">
                                    <span>Total à payer</span>
                                    <span class="text-right">
                                        <span class="block text-base text-brand-500" x-text="money(aTotal())"></span>
                                        <span x-show="aConversion(aTotal())" class="block text-xs text-ink/50" x-text="'≈ ' + aConversion(aTotal())"></span>
                                    </span>
                                </div>
                            </div>
                            <p class="mt-2 text-xs text-ink/45" x-text="'De ' + money(argent.min) + ' à ' + money(argent.max) + '. Les frais s’ajoutent : vous recevez exactement ce que vous rechargez.'"></p>
                            <p x-show="aMoyen && aMoyen.code === 'moov-ci'" x-cloak class="mt-2 px-2 text-[0.7273rem] leading-snug text-ink/60">En touchant « Payer », une fenêtre s’ouvre sur ce téléphone : tapez votre code secret Moov dans les 30 secondes.</p>
                            <p x-show="aErreur" x-cloak class="mt-2 text-sm text-red-600" x-text="aErreur"></p>
                            <div class="mt-4 grid grid-cols-2 gap-2">
                                <button type="button" x-on:click="aStep = 3; aErreur = ''" class="rounded-full bg-white px-4 py-3 text-sm ring-1 ring-ink/15 transition hover:ring-ink/30">Retour</button>
                                <button type="button" x-on:click="aPayer()" x-bind:disabled="!aPret() || aEnvoi"
                                        x-bind:class="aPret() && !aEnvoi ? 'bg-ink text-brand-50 hover:bg-coal' : 'cursor-not-allowed bg-ink/25 text-white/80'"
                                        class="truncate rounded-full px-3 py-3 text-sm transition-colors" x-text="aEnvoi ? (aMoyen && aMoyen.code === 'moov-ci' ? 'Tapez votre code…' : 'Un instant…') : 'Payer'">Payer</button>
                            </div>
                        </div>

                        {{-- 5. L'attente : ce qu'il doit faire selon le réseau ; la fenêtre suit le paiement --}}
                        <div x-show="aStep === 5" x-cloak>
                            <template x-if="aEtat === 'attente'">
                                <div>
                                    <div class="flex items-center gap-3">
                                        <span class="relative shrink-0">
                                            <img x-bind:src="aMoyen ? aMoyen.img : ''" alt="" class="h-[2.4242rem] w-[2.4242rem] rounded-full bg-white object-cover ring-1 ring-ink/10">
                                            <span class="absolute -bottom-0.5 -right-0.5 h-3 w-3 animate-pulse rounded-full bg-brand-500 ring-2 ring-brand-50"></span>
                                        </span>
                                        <div class="min-w-0">
                                            <h2 class="text-lg leading-tight">Validez le paiement</h2>
                                            <p class="mt-0.5 text-[0.6667rem] text-ink/50" x-text="(aPaiement ? money(aPaiement.total) : '') + ' · ' + (aMoyen ? aMoyen.name : '')"></p>
                                        </div>
                                    </div>
                                    <p class="mt-4 rounded-2xl bg-white px-4 py-3 text-[0.7879rem] leading-relaxed text-ink/80 ring-1 ring-ink/10" x-text="aMessage()"></p>
                                    <div class="mt-3 space-y-2">
                                        {{-- Orange Money Sénégal : ouvrir l'application (Orange Money ou Max it) --}}
                                        <div x-show="aLiensOm()" class="grid grid-cols-2 gap-2">
                                            <a x-show="aPaiement && aPaiement.liens && aPaiement.liens.orange_money" x-bind:href="aPaiement && aPaiement.liens ? aPaiement.liens.orange_money : '#'" target="_blank" rel="noopener"
                                               x-bind:class="aPaiement && aPaiement.liens && aPaiement.liens.maxit ? '' : 'col-span-2'"
                                               class="rounded-full bg-ink py-3 text-center text-sm text-brand-50 transition-colors hover:bg-coal">Orange Money</a>
                                            <a x-show="aPaiement && aPaiement.liens && aPaiement.liens.maxit" x-bind:href="aPaiement && aPaiement.liens ? aPaiement.liens.maxit : '#'" target="_blank" rel="noopener"
                                               x-bind:class="aPaiement && aPaiement.liens && aPaiement.liens.orange_money ? '' : 'col-span-2'"
                                               class="rounded-full bg-white py-3 text-center text-sm ring-1 ring-ink/15 transition hover:ring-ink/30">Max it</a>
                                        </div>
                                        {{-- Wave, Djamo : leur page (l'application s'ouvre) --}}
                                        <a x-show="aPaiement && aPaiement.url && !aLiensOm()" x-bind:href="aPaiement ? aPaiement.url : '#'" target="_blank" rel="noopener"
                                           class="block w-full rounded-full bg-ink py-3 text-center text-sm text-brand-50 transition-colors hover:bg-coal" x-text="'Ouvrir ' + (aMoyen ? aMoyen.name : '')"></a>
                                        {{-- Un code à composer pour finaliser (Yas Sénégal #150#, Moov Burkina *555*6#) --}}
                                        <a x-show="aPaiement && aPaiement.ussd && !aPaiement.url" x-bind:href="aTelLien(aPaiement ? aPaiement.ussd : '')"
                                           class="block w-full rounded-full bg-ink py-3 text-center text-sm text-brand-50 transition-colors hover:bg-coal" x-text="'Composer ' + (aPaiement ? aPaiement.ussd : '')"></a>
                                        {{-- Wizall : le code reçu par SMS, renvoyé pour valider --}}
                                        <div x-show="aPaiement && aPaiement.confirmation && !aConfirme" class="space-y-2">
                                            <input type="text" inputmode="numeric" x-model="aCodeSms" placeholder="Code reçu par SMS" autocomplete="one-time-code"
                                                   class="w-full rounded-full border bg-white px-5 py-3 text-sm outline-none focus:border-brand-500"
                                                   x-bind:class="aConfirmErreur ? 'border-red-400 bg-red-50/40' : 'border-ink/15'">
                                            <button type="button" x-on:click="aConfirmer()" x-bind:disabled="aConfirmEnvoi || String(aCodeSms).trim().length < 4"
                                                    x-bind:class="!aConfirmEnvoi && String(aCodeSms).trim().length >= 4 ? 'bg-ink text-brand-50 hover:bg-coal' : 'cursor-not-allowed bg-ink/25 text-white/80'"
                                                    class="w-full rounded-full py-3 text-sm transition-colors" x-text="aConfirmEnvoi ? 'Un instant…' : 'Valider le code'"></button>
                                        </div>
                                    </div>
                                    <p class="mt-3 flex items-center gap-2 text-[0.7273rem] text-ink/55">
                                        <span class="h-3.5 w-3.5 shrink-0 animate-spin rounded-full border-2 border-ink/15 border-t-brand-500"></span>
                                        <span x-text="aTic > 45 ? 'Toujours en attente. Vous pouvez fermer : votre solde sera crédité dès la confirmation.' : 'En attente de la confirmation de ' + (aMoyen ? aMoyen.name : 'l’opérateur') + '…'"></span>
                                    </p>
                                    <button type="button" x-on:click="dOpen = false" class="mt-4 w-full rounded-full bg-white px-4 py-3 text-sm ring-1 ring-ink/15 transition hover:ring-ink/30">Fermer</button>
                                </div>
                            </template>
                            <template x-if="aEtat === 'echoue'">
                                <div>
                                    <div class="flex items-center gap-3">
                                        <span class="grid h-[2.4242rem] w-[2.4242rem] shrink-0 place-items-center rounded-full bg-red-50 text-red-600"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" class="h-5 w-5"><path d="M7 7l10 10M17 7L7 17" stroke-linecap="round"/></svg></span>
                                        <div class="min-w-0">
                                            <h2 class="text-lg leading-tight">Paiement non abouti</h2>
                                            <p class="mt-0.5 text-[0.6667rem] text-ink/50" x-text="aMoyen ? aMoyen.name : ''"></p>
                                        </div>
                                    </div>
                                    <p x-show="!aRapide" class="mt-3 text-sm text-ink/60">Le paiement a été refusé ou annulé. Rien n’a été crédité.</p>
                                    <div x-show="aRapide" x-cloak class="mt-3 space-y-2 text-sm text-ink/60">
                                        <p><span x-text="aMoyen ? aMoyen.name : 'L’opérateur'"></span> a refusé tout de suite : aucune demande n’a été envoyée sur votre téléphone. Rien n’a été prélevé.</p>
                                        <p>Vérifiez que votre compte <span x-text="aMoyen ? aMoyen.name : ''"></span> contient au moins <span class="text-ink" x-text="aPaiement ? money(aPaiement.total) : ''"></span> (frais compris), qu’il est actif sur ce numéro et qu’aucune autre opération n’est en cours, puis réessayez.</p>
                                    </div>
                                    <div class="mt-5 grid grid-cols-2 gap-2">
                                        <button type="button" x-on:click="aStep = 4; aEtat = ''; aPaiement = null" class="rounded-full bg-white px-4 py-3 text-sm ring-1 ring-ink/15 transition hover:ring-ink/30">Retour</button>
                                        <button type="button" x-on:click="dOpen = false" class="rounded-full bg-ink px-4 py-3 text-sm text-brand-50 transition-colors hover:bg-coal">Fermer</button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- ============ ENVOI à un utilisateur Tchin — même pays (bottomsheet à étapes) ============ --}}
        <div x-show="sOpen" x-cloak class="fixed inset-0 z-[100]">
            <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="sOpen=false"></div>
            <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="sOpen=false">
                <div class="mx-auto max-h-[90vh] w-full max-w-sm overflow-y-auto rounded-4xl border border-ink/10 bg-brand-50 p-6 shadow-warm" x-on:click.stop>
                    <div class="mx-auto mb-4 h-1.5 w-12 rounded-full bg-ink/15 sm:hidden"></div>
                    
                    @if (! $verified)
                        <x-kyc-gate :status="$kycStatus" action="envoyer de l'argent à un autre utilisateur" />
                    @else
                    {{-- en-tête + progression --}}
                    <div class="mb-3 flex items-center gap-2">
                        <button type="button" x-show="sStep>1" x-on:click="sPrev()" class="grid h-8 w-8 place-items-center rounded-full bg-ink/5"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4"><path d="M14 6l-6 6 6 6" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
                        <h2 class="text-lg" x-text="['', 'Envoyer depuis quel solde ?', 'À qui ?', 'Quel montant ?'][sStep]"></h2>
                    </div>
                    <div class="mb-5 flex gap-1">
                        <template x-for="i in 3" :key="i"><span class="h-1 flex-1 rounded-full" x-bind:class="i<=sStep ? 'bg-ink' : 'bg-ink/15'"></span></template>
                    </div>

                    <form method="POST" action="{{ route('user.transfer') }}"
                          x-data="{ envoi: false }" x-on:submit="envoi = true">
                        @csrf
                        <input type="hidden" name="country" x-bind:value="sCountry">
                        <input type="hidden" name="identifier" x-bind:value="sQuery">
                        <input type="hidden" name="amount" x-bind:value="sAmount">

                        {{-- Étape 1 : solde de départ — pilules 3 / 2 / 2.
                             Le destinataire recevra sur ce même pays. --}}
                        <div x-show="sStep===1">
                            <div class="grid grid-cols-6 gap-2">
                                <template x-for="(c, i) in dOrder()" :key="'sf'+c.code">
                                    <button type="button"
                                            x-bind:disabled="c.balance < minSend"
                                            x-on:click="sCountry=c.code; sNext()"
                                            x-bind:class="[
                                                rSpan(i, dOrder().length),
                                                c.balance < minSend
                                                    ? 'cursor-not-allowed border-ink/10 bg-ink/[0.03] opacity-45'
                                                    : (sCountry===c.code ? 'border-brand-500 bg-brand-500/10 ring-1 ring-brand-500' : 'border-ink/10 bg-white hover:border-brand-300')
                                            ]"
                                            class="flex items-center gap-2 rounded-full border px-3 py-2.5 transition-colors">
                                        <img x-bind:src="c.flag" class="h-5 w-6 shrink-0 rounded object-cover" alt="">
                                        <span class="min-w-0 flex-1 truncate text-left text-sm" x-text="c.name"></span>
                                    </button>
                                </template>
                            </div>
                        </div>

                        {{-- Étape 2 : destinataire — email OU numéro de téléphone --}}
                        <div x-show="sStep===2" x-cloak class="space-y-3">
                            <div class="rounded-2xl border border-ink/15 bg-white px-4 py-3">
                                <label class="text-xs text-ink/55">Email ou numéro de téléphone</label>
                                <input type="text" x-model="sQuery" x-on:input="sErr=''; sName=''"
                                       x-on:keydown.enter.prevent="sVerify()"
                                       placeholder="ex. awa@boutique.com ou 90 12 34 56"
                                       class="mt-1 w-full bg-transparent text-sm outline-none">
                            </div>

                            <template x-if="sName">
                                <div class="flex items-center gap-3 rounded-2xl border border-brand-500 bg-brand-500/10 px-4 py-3">
                                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-ink text-sm text-brand-50" x-text="sName.slice(0,1).toUpperCase()"></span>
                                    <div class="min-w-0">
                                        <p class="truncate text-sm" x-text="sName"></p>
                                        <p class="truncate text-xs text-ink/45" x-text="sHint"></p>
                                    </div>
                                </div>
                            </template>

                            <p x-show="sErr" x-cloak class="text-xs text-red-500" x-text="sErr"></p>
                            <p class="text-xs text-ink/45">On vérifie le compte avant l'envoi. Le destinataire recevra sur son solde <b x-text="sCountryObj() ? sCountryObj().name : '—'"></b>.</p>
                        </div>

                        {{-- Étape 3 : montant + détail du calcul --}}
                        <div x-show="sStep===3" x-cloak class="space-y-3">
                            <div class="flex items-center gap-3 rounded-2xl border border-ink/10 bg-white px-3 py-2.5">
                                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-ink text-sm text-brand-50" x-text="sName.slice(0,1).toUpperCase()"></span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm" x-text="sName"></p>
                                    <p class="truncate text-xs text-ink/45" x-text="sHint"></p>
                                </div>
                                <button type="button" x-on:click="sStep=2" class="shrink-0 text-xs text-brand-500 hover:underline">Changer</button>
                            </div>

                            <div class="rounded-2xl border border-ink/15 bg-white px-4 py-3">
                                <label class="text-xs text-ink/55">Montant à envoyer</label>
                                <div class="mt-1 flex items-baseline gap-2">
                                    <input type="number" x-model.number="sAmount" x-bind:min="minSend" placeholder="0"
                                           class="w-full bg-transparent text-2xl tracking-tight outline-none">
                                    <span class="shrink-0 text-sm text-ink/45">FCFA</span>
                                </div>
                            </div>

                            <div x-show="sAmount >= minSend" x-cloak class="space-y-1.5 rounded-2xl bg-white px-4 py-3 text-sm">
                                <div class="flex justify-between"><span class="text-ink/55">Retiré de votre solde</span><span x-text="money(sAmount)"></span></div>
                                <div class="flex justify-between"><span class="text-ink/55">Frais</span><span class="text-ink/70" x-text="feeUserSend > 0 ? '− '+money(sFee()) : 'Gratuit'"></span></div>
                                <div class="mt-1 flex justify-between border-t border-ink/10 pt-2">
                                    <span x-text="sName+' reçoit'"></span>
                                    <span class="text-base text-brand-500" x-text="money(sNet())"></span>
                                </div>
                            </div>
                            <p x-show="sAmount > sSrcBalance()" x-cloak class="text-xs text-red-500">Montant supérieur à votre solde.</p>
                            <p class="text-xs text-ink/45">Minimum <span x-text="money(minSend)"></span>.</p>
                        </div>

                        {{-- navigation --}}
                        <div class="mt-5 flex gap-2">
                            <button type="button" x-show="sStep===1" x-bind:disabled="!sStepValid()" x-on:click="sNext()" x-bind:class="sStepValid() ? 'bg-ink text-brand-50 hover:bg-coal' : 'cursor-not-allowed bg-ink/25 text-white/80'" class="flex-1 rounded-full px-4 py-3 text-sm transition-colors">Continuer</button>
                            <button type="button" x-show="sStep===2" x-bind:disabled="!sStepValid() || sVerifying" x-on:click="sVerify()" x-bind:class="(sStepValid() && !sVerifying) ? 'bg-ink text-brand-50 hover:bg-coal' : 'cursor-not-allowed bg-ink/25 text-white/80'" class="flex-1 rounded-full px-4 py-3 text-sm transition-colors"><span x-show="!sVerifying">Vérifier</span><span x-show="sVerifying" x-cloak>Vérification…</span></button>
                            <button type="submit" x-show="sStep===3" x-bind:disabled="!sStepValid() || envoi" x-bind:class="sStepValid() && !envoi ? 'bg-ink text-brand-50 hover:bg-coal' : 'cursor-not-allowed bg-ink/25 text-white/80'" class="flex-1 rounded-full px-4 py-3 text-sm transition-colors" x-text="envoi ? 'Un instant…' : 'Envoyer maintenant'">Envoyer maintenant</button>
                        </div>
                    </form>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if ($barre['tchinId'] || $cryptoDepot['actif'])
        <script src="{{ asset('js/qrcode.min.js') }}"></script>
    @endif
    <script>
        /* Un QR code dessiné : la grille vient de qrcode.min.js (correction H,
           30 % : le logo au centre ne gêne pas la lecture), le rendu est à nous —
           modules en points ronds, trois « yeux » aux coins arrondis, et au
           milieu les pièces de Tchin, sans fond, dans une réserve laissée vide.
           Vérifié en le faisant lire par OpenCV (logo et cadre compris) : lu
           21 fois sur 21 (7 tailles × 3 flous) avec des points de 0,47 module,
           4 modules de marge et un cadre tout orange ; un dégradé finissant en
           noir ou une marge de 2,5 modules faisaient échouer la lecture. */
        /* Réglages : ceux du Tchin ID par défaut ; l'adresse d'un dépôt TRON, plus
           longue, prend { niveau: 'Q', rayon: 0.5, reserve: 0.2 } — lu 23 fois sur 24
           (OpenCV, 8 tailles × 3 flous) contre 18 avec les réglages du Tchin ID. */
        function qrDessine(texte, logo, reglages) {
            const o = Object.assign({ niveau: 'H', rayon: 0.47, reserve: 0.24 }, reglages || {});
            const tmp = document.createElement('div');
            const m = new QRCode(tmp, { text: texte, width: 64, height: 64, correctLevel: QRCode.CorrectLevel[o.niveau] })._oQRCode;
            const n = m.getModuleCount();
            let reserve = Math.round(n * o.reserve); if (reserve % 2 !== n % 2) { reserve++ }
            const r0 = (n - reserve) / 2;
            const oeil = (r, c) => (r < 7 && c < 7) || (r < 7 && c >= n - 7) || (r >= n - 7 && c < 7);
            const centre = (r, c) => r >= r0 && r < r0 + reserve && c >= r0 && c < r0 + reserve;
            let points = '';
            for (let r = 0; r < n; r++) {
                for (let c = 0; c < n; c++) {
                    if (!oeil(r, c) && !centre(r, c) && m.isDark(r, c)) { points += '<circle cx="' + (c + 0.5) + '" cy="' + (r + 0.5) + '" r="' + o.rayon + '"/>' }
                }
            }
            // Les yeux : arrondis d'un module, pas plus. Mesuré le 25 sept. 2026 avec
            // les lecteurs d'OpenCV : au-delà (1,8 module), le code ne se lit plus.
            let yeux = '';
            for (const [x, y] of [[0, 0], [n - 7, 0], [0, n - 7]]) {
                yeux += '<rect x="' + x + '" y="' + y + '" width="7" height="7" rx="1" fill="#161616"/>'
                      + '<rect x="' + (x + 1) + '" y="' + (y + 1) + '" width="5" height="5" rx="0.3" fill="#fff"/>'
                      + '<rect x="' + (x + 2) + '" y="' + (y + 2) + '" width="3" height="3" rx="0.5" fill="#161616"/>';
            }
            const l = reserve - 1;
            // Quatre modules de marge blanche, dans le dessin lui-même : la norme,
            // quelle que soit la taille de la grille.
            return '<svg viewBox="-4 -4 ' + (n + 8) + ' ' + (n + 8) + '" xmlns="http://www.w3.org/2000/svg" class="block h-full w-full" shape-rendering="geometricPrecision">'
                + '<g fill="#161616">' + points + '</g>' + yeux
                + '<image href="' + logo + '" x="' + (r0 + 0.5) + '" y="' + (r0 + 0.5) + '" width="' + l + '" height="' + l + '" preserveAspectRatio="xMidYMid meet"/>'
                + '</svg>';
        }

        /* L'accueil sur téléphone : la devise (enregistrée sur le compte) et le
           taux du moment, le pays affiché, le solde masqué ou non (mémorisé sur
           l'appareil), le QR code et le Tchin ID à copier. */
        function accueilMobile(cfg) {
            let masque = false;
            try { masque = localStorage.getItem('tchin_solde_masque') === '1' } catch (_) {}
            return {
                /* À la première visite de l'accueil : la feuille « Suivez Tchin ». Vue
                   une fois, elle ne revient pas (mémorisé sur l'appareil, par compte). */
                init() {
                    // Depuis le 17 oct. 2026, la bienvenue (premiere-visite) propose la chaîne WhatsApp en premier :
                    // la feuille « Suivez Tchin » ne s'ouvre plus d'elle-même (elle reste là pour plus tard).
                    if (!cfg.reseauxCle || window.innerWidth >= 1024 || !window.tchinSuivezAuto) { return }
                    try {
                        if (localStorage.getItem(cfg.reseauxCle)) { return }
                        localStorage.setItem(cfg.reseauxCle, '1');
                    } catch (_) { return }
                    const montrer = () => setTimeout(() => { if (!this.feuille) { this.feuille = 'reseaux' } }, 700);
                    // La première visite (Tchin PIN, biométrie) passe d'abord : on attend qu'elle ait fini.
                    if (window.tchinFile && window.tchinFile.occupe) { window.addEventListener('tchin-file-libre', montrer, { once: true }) } else { montrer() }
                },
                feuille: null, copie: false, qrFait: false,
                devise: cfg.devise, devises: cfg.devises, taux: cfg.taux,
                pays: cfg.pays, index: cfg.depart, masque: masque,
                crypto: cfg.crypto, cryptos: cfg.cryptos || [], cryptoIndex: 0,
                symbole() { return this.devises[this.devise].symbole },
                cfa() { return this.devise === 'XOF' || this.devise === 'XAF' },
                /* Les onglets : les pays (leur index), puis « Crypto » (juste après le dernier). */
                avecCrypto() { return !!(this.crypto && this.cryptos.length) },
                estCrypto() { return this.avecCrypto() && this.index === this.pays.length },
                choisir(i) { this.index = i },
                /* L'onglet Crypto montre une crypto à la fois (ses logos, en haut à droite de la carte). */
                cryptoActive() { return this.cryptos[this.cryptoIndex] || this.cryptos[0] },
                nomActif() {
                    if (!this.estCrypto()) { return this.pays[this.index].name }
                    const c = this.cryptoActive();
                    return c.code + (c.reseau !== c.nom ? ' ' + c.reseau : '');
                },
                drapeau() { return this.estCrypto() ? '' : this.pays[this.index].flag },
                /* Le solde du pays (en francs CFA). */
                solde() { return this.estCrypto() ? 0 : ((this.pays[this.index] || {}).solde || 0) },
                /* Le grand chiffre et sa monnaie : le pays dans la devise choisie, la crypto dans sa monnaie. */
                grand() {
                    if (!this.estCrypto()) { return this.parts(this.solde()) }
                    const c = this.cryptoActive();
                    return { n: new Intl.NumberFormat('fr-FR', { maximumFractionDigits: c.decimales }).format(c.solde), u: c.code };
                },
                /* La petite ligne « ≈ » : en francs CFA pour une devise étrangère ; pour une crypto,
                   sa valeur dans la devise choisie. */
                voirApprox() { return !this.masque && (this.estCrypto() || !this.cfa()) },
                approx() {
                    if (!this.estCrypto()) { return '≈ ' + this.fcfa(this.solde()) }
                    const c = this.cryptoActive();
                    const reseau = c.reseau !== c.nom ? ' · réseau ' + c.reseau : '';
                    if (c.bientot) { return '≈ ' + this.montant(0) + reseau }
                    return (c.xof ? '≈ ' + this.montant(c.solde * c.xof) : 'Cours indisponible') + reseau;
                },
                fcfa(n) { return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(n) + '\u00A0FCFA' },
                /* Un montant en francs CFA, montré dans la devise choisie. */
                montant(xof) {
                    const t = this.taux[this.devise];
                    if (this.cfa() || !t) { return this.fcfa(xof) }
                    return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: this.devise, currencyDisplay: 'narrowSymbol', maximumFractionDigits: 2 }).format(xof * t);
                },
                /* Le même montant en deux morceaux : le chiffre (en grand sur la
                   carte) et la devise (en petit). */
                parts(xof) {
                    const t = this.taux[this.devise];
                    if (this.cfa() || !t) { return { n: new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(xof), u: 'FCFA' } }
                    return { n: new Intl.NumberFormat('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(xof * t), u: this.symbole() };
                },
                basculerMasque() {
                    this.masque = !this.masque;
                    try { localStorage.setItem('tchin_solde_masque', this.masque ? '1' : '0') } catch (_) {}
                },
                choisirDevise(code) {
                    this.feuille = null;
                    if (code === this.devise) { return }
                    const avant = this.devise;
                    this.devise = code;
                    fetch(cfg.route, {
                        method: 'POST', credentials: 'same-origin',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                        body: JSON.stringify({ devise: code }),
                    }).then((r) => r.json().then((j) => { if (!r.ok || !j.ok) { throw new Error(j.message || 'Devise non enregistrée. Réessayez.') } return j }))
                      .then((j) => window.toast('Devise : ' + j.nom + ' (' + code + ')', 'ok'))
                      .catch((e) => { this.devise = avant; window.toast(e.message, 'erreur') });
                },
                ouvrirQr() {
                    if (!this.qrFait && cfg.tchinId && typeof QRCode !== 'undefined') { this.$refs.qr.innerHTML = qrDessine(cfg.tchinId, cfg.icone); this.qrFait = true }
                    this.ouvrirFeuille('qr');
                },
                /* Une feuille de la carte (devise, QR code). Sur ordinateur large, elle s'ouvre
                   dans l'écran de droite (28 sept. 2026, demandé) : sa carte, déjà remplie, y est
                   envoyée (components/feuille-ecran) — les boutons y gardent leur effet par
                   data-action (le choix revient ici), data-copier (copié là-bas) et data-fermer. */
                ouvrirFeuille(nom) {
                    const carte = this.$root.querySelector('[data-feuille-carte]');
                    if (carte && window.tchinEcran && window.tchinEcran.actif()) {
                        const c = carte.cloneNode(true);
                        c.querySelectorAll('[x-show]').forEach((e) => {
                            const m = /^feuille === '(\w+)'$/.exec(e.getAttribute('x-show'));
                            if (m) { e.style.display = m[1] === nom ? '' : 'none' }
                        });
                        c.classList.remove('bg-brand-50', 'bg-brand-300');
                        c.classList.add(nom === 'qr' ? 'bg-brand-300' : 'bg-brand-50');
                        c.querySelectorAll('template').forEach((t) => t.remove());
                        [c, ...c.querySelectorAll('*')].forEach((e) => [...e.attributes].forEach((a) => { if (/^(x-|:|@)/.test(a.name)) { e.removeAttribute(a.name) } }));
                        if (window.tchinEcran.relayer('tchin-feuille-html', { html: c.outerHTML })) { return }
                    }
                    this.feuille = nom;
                },
                /* Un bouton d'une feuille ouverte dans l'écran (data-action). */
                actionFeuille(d) {
                    if (d && d.action === 'devise' && d.valeur && this.devises[d.valeur]) { this.choisirDevise(d.valeur) }
                    // Le menu « Toutes les actions » ouvert dans l'écran (2 oct. 2026) : l'action choisie.
                    if (d && d.action === 'menu' && d.valeur) { window.dispatchEvent(new CustomEvent('tchin-action', { detail: { quoi: d.valeur } })) }
                    if (d && d.action === 'bientot' && d.valeur && window.toast) { window.toast(d.valeur + ' arrive très bientôt sur Tchin.', 'info') }
                },
                copierId() {
                    navigator.clipboard.writeText(cfg.tchinId)
                        .then(() => { this.copie = true; window.toast('Tchin ID copié', 'ok'); setTimeout(() => { this.copie = false }, 1600) })
                        .catch(() => window.toast('Copie impossible : ' + cfg.tchinId, 'info'));
                },
            }
        }

        /* Les bannières : une à une, en fondu, toutes les 5 secondes (en pause
           quand l'onglet est caché et pendant un geste) ; glisser à gauche =
           suivante, à droite = précédente. Après un glissement, le toucher
           n'ouvre pas le lien. */
        function bannieres(n) {
            return {
                i: 0, n: n, x0: null, glisse: false, _t: null,
                init() {
                    this.lancer();
                    document.addEventListener('visibilitychange', () => { document.hidden ? this.arreter() : this.lancer() });
                },
                lancer() { this.arreter(); if (this.n > 1) { this._t = setInterval(() => this.aller(1), 5000) } },
                arreter() { clearInterval(this._t) },
                aller(s) { this.i = ((this.i + s) % this.n + this.n) % this.n },
                debut(e) { this.x0 = e.clientX; this.glisse = false; this.arreter() },
                fin(e) {
                    if (this.x0 === null) { return }
                    const dx = e.clientX - this.x0;
                    this.x0 = null;
                    if (Math.abs(dx) > 30 && this.n > 1) { this.glisse = true; this.aller(dx < 0 ? 1 : -1) }
                    this.lancer();
                },
            }
        }

        const WC_TRON = 'tron:0x2b6653dc';
        // Le contrat officiel de l'USDT sur TRON (TRC-20).
        const USDT_TRON = @js(\App\Support\Tron::USDT);
        // Le dépôt dans l'écran de droite (ordinateur large), la carte cadeau, l'animation de fin.
        const DEPOT_ECRAN = @js(route('dashboard', ['depot' => 1], false));
        const RETRAIT_ECRAN = @js(route('dashboard', ['retrait' => 1], false));
        const CASHBACK_URL = @js(route('cashback', [], false));
        // Les autres fenêtres du menu, sur la couche de l'écran de droite (2 oct. 2026).
        const ECRAN_DEPLACER = @js(route('dashboard', ['ouvrir' => 'deplacer'], false));
        const ECRAN_TRANSFERT = @js(route('dashboard', ['ouvrir' => 'transfert'], false));
        const ECRAN_MULTI = @js(route('dashboard', ['ouvrir' => 'multi'], false));
        const ECRAN_TPE = @js(route('dashboard', ['ouvrir' => 'tpe'], false));
        // Dépôt et retrait possibles (compte vérifié) : la couche de l'écran de droite se prépare d'avance.
        const COUCHE_PRETE = @js(! $bloque);
        const LOTTIE_JS = @js(asset('js/lottie_light.min.js').'?v=5.13.0');
        const ANIM_ENVOI = @js(asset('animations/envoi.json').'?v=2'); // v2 : l'avion en orange Tchin (29 sept. 2026)
        const wcHors = { client: null, uri: null, expire: 0, approbation: null, enCours: null };

        function dashActions(opts) {
            return {
                /* Un paiement lancé avant un rechargement de la page (retour de Wave,
                   onglet fermé…) : la fenêtre se rouvre et reprend l'attente. */
                init() {
                    window.addEventListener('keydown', (e) => this.rpClavier(e));
                    if (!this.veille()) try {
                        const r = JSON.parse(localStorage.getItem('tchin_recharge_en_cours') || 'null');
                        if (r && Date.now() - r.t < 30 * 60 * 1000) { this.aReprendre(r) } else if (r) { this.aOublier() }
                    } catch (_) {}
                    if (!this.dansEcran()) try {
                        const q = new URLSearchParams(window.location.search).get('transfert');
                        const k = JSON.parse(localStorage.getItem('tchin_transfert_en_cours') || 'null');
                        if (q) { this.kReprendre(q) } else if (k && k.j && Date.now() - k.t < 30 * 60 * 1000) { if (!this.ecranDessus(ECRAN_TRANSFERT)) { this.kReprendre(k.j) } } else if (k) { this.kOublier() }
                    } catch (_) {}
                    if (!this.dansEcran()) try {
                        const m = JSON.parse(localStorage.getItem('tchin_lot_en_cours') || 'null');
                        if (m && m.l && Date.now() - m.t < 60 * 60 * 1000 && this.mr.route) { if (!this.ecranDessus(ECRAN_MULTI)) { this.mReprendre(m) } } else if (m) { this.mOublier() }
                    } catch (_) {}
                    if (!this.dansEcran()) try {
                        const w = JSON.parse(localStorage.getItem('tchin_retrait_en_cours') || 'null');
                        if (w && w.r && Date.now() - w.t < 30 * 60 * 1000) { if (!this.dOpen) { this.wReprendre(w) } } else if (w) { this.wOublier() }
                    } catch (_) {}
                    if (!this.dansEcran()) try {
                        const x = JSON.parse(localStorage.getItem('tchin_retrait_crypto_en_cours') || 'null');
                        if (x && x.r && Date.now() - x.t < 30 * 60 * 1000) { if (!this.dOpen) { this.xReprendre(x) } } else if (x) { this.xOublier() }
                    } catch (_) {}
                    if (!this.veille()) try {
                        const c = JSON.parse(localStorage.getItem('tchin_crypto_en_cours') || 'null');
                        if (c && Date.now() - c.t < 60 * 60 * 1000) { if (!this.dOpen) { this.cReprendre(c) } } else if (c) { this.cOublier() }
                    } catch (_) {}
                    // La grande page, sur ordinateur large : la couche du dépôt et du retrait se prépare,
                    // cachée, pour s'ouvrir d'un coup au clic (2 oct. 2026).
                    if (!this.dansEcran() && COUCHE_PRETE) { this.couchePreparer(false) }
                    // Dans l'écran de droite (ordinateur large) : la fenêtre du dépôt demandée
                    // par la grande page (tableau-de-bord?depot=1), et ce que l'écran doit savoir.
                    if (this.dansEcran()) {
                        this.$watch('dOpen', (v) => {
                            window.dispatchEvent(new CustomEvent('tchin-feuille', { detail: { nom: 'depot', ouverte: v } }));
                            // Fermée : l'écran revient à ses notifications (sauf si l'écran change déjà de vue).
                            if (!v && this._dEcran) {
                                this._dEcran = false;
                                if (this._dFermeParEcran) { this._dFermeParEcran = false; return }
                                this.ecranFermer();
                            }
                        });
                        window.addEventListener('tchin-feuille-fermer', () => { if (this.dOpen) { this._dFermeParEcran = true; this.dOpen = false } });
                        // Le retrait aussi (30 sept. 2026) : la fenêtre seule, demandée par la grande page.
                        this.$watch('rOpen', (v) => {
                            window.dispatchEvent(new CustomEvent('tchin-feuille', { detail: { nom: 'retrait', ouverte: v } }));
                            if (!v && this._rEcran) {
                                this._rEcran = false;
                                if (this._rFermeParEcran) { this._rFermeParEcran = false; return }
                                this.ecranFermer();
                            }
                        });
                        window.addEventListener('tchin-feuille-fermer', () => { if (this.rOpen) { this._rFermeParEcran = true; this.rOpen = false } });
                        // Le TPE (20 oct. 2026) : la feuille et la caméra refermées, la couche s'en va.
                        window.addEventListener('tpe-ferme', () => {
                            if (!this._tpeEcran) { return }
                            this._tpeEcran = false;
                            window.dispatchEvent(new CustomEvent('tchin-feuille', { detail: { nom: 'tpe', ouverte: false } }));
                            this.ecranFermer();
                        });
                        window.addEventListener('tchin-feuille-fermer', () => { if (this._tpeEcran) { window.dispatchEvent(new CustomEvent('tpe-fermer')) } });
                        // Déplacer, Transfert, Multi-envoi (2 oct. 2026) : la fenêtre seule, comme le dépôt.
                        [['vOpen', 'deplacer'], ['kOpen', 'transfert'], ['mOpen', 'multi']].forEach(([cle, nom]) => {
                            this.$watch(cle, (v) => {
                                window.dispatchEvent(new CustomEvent('tchin-feuille', { detail: { nom: nom, ouverte: v } }));
                                if (!v && this._ecranAutres[nom]) { this._ecranAutres[nom] = false; this.ecranFermer() }
                            });
                        });
                        const q = new URLSearchParams(window.location.search);
                        if (q.get('retrait') === '1') { this.ecranOuvrirRetrait() }
                        if (q.get('depot') === '1') { this.ecranOuvrirDepot() }
                        if (['deplacer', 'transfert', 'multi'].includes(q.get('ouvrir'))) { this.ecranOuvrirAutre(q.get('ouvrir')) }
                        if (q.get('ouvrir') === 'tpe') { setTimeout(() => this.ecranOuvrirTpe(), 0) }
                        // La couche préparée d'avance (?feuille=1) : elle attend, cachée, que la grande
                        // page lui demande sa fenêtre, puis dit qu'elle est prête.
                        if (this.dansDessus()) {
                            window.addEventListener('tchin-dessus-ouvrir', (e) => {
                                const quoi = e.detail && e.detail.quoi;
                                if (quoi === 'depot') { this.ecranOuvrirDepot() } else if (quoi === 'retrait') { this.ecranOuvrirRetrait() }
                                else if (['deplacer', 'transfert', 'multi'].includes(quoi)) { this.ecranOuvrirAutre(quoi) }
                                else if (quoi === 'tpe') { this.ecranOuvrirTpe() }
                            });
                            setTimeout(() => { try { window.top.dispatchEvent(new window.top.CustomEvent('tchin-dessus-pret')) } catch (_) {} }, 0);
                        }
                    }
                },
                /* Le menu « Toutes les actions » ouvert dans l'écran : l'action choisie (tchin-action). */
                ecranAction(d) {
                    const quoi = d && d.quoi;
                    if (quoi === 'deplacer') { this.openTransfer() } else if (quoi === 'transfert') { this.kOuvrir() }
                    else if (quoi === 'multi' && this.mr.route) { this.openMulti() } else if (quoi === 'cashback') { this.ouvrirCashback() } else if (quoi === 'prelevements') { this.ouvrirPrelevements() }
                },
                _ecranAutres: { deplacer: false, transfert: false, multi: false },
                /* Dans la couche : fermer Déplacer, Transfert, Multi-envoi sans fermer la couche (une autre fenêtre arrive). */
                ecranFermerAutres(sauf) {
                    [['vOpen', 'deplacer'], ['kOpen', 'transfert'], ['mOpen', 'multi']].forEach(([cle, nom]) => {
                        if (nom !== sauf && this[cle]) { this._ecranAutres[nom] = false; this[cle] = false }
                    });
                },
                /* Dans la couche : Déplacer, Transfert ou Multi-envoi. Un transfert ou un lot en cours reprend. */
                ecranOuvrirAutre(quoi) {
                    const cle = { deplacer: 'vOpen', transfert: 'kOpen', multi: 'mOpen' }[quoi];
                    if (!cle) { return }
                    this._ecranAutres[quoi] = true;
                    if (this[cle]) { window.dispatchEvent(new CustomEvent('tchin-feuille', { detail: { nom: quoi, ouverte: true } })); return }
                    if (this.rp.attente) { this._ecranAutres[quoi] = false; return }
                    this.rp.ouvert = false;
                    if (this.dOpen) { this._dFermeParEcran = true; this.dOpen = false }
                    if (this.rOpen) {
                        if (this.rFin) { this._ecranAutres[quoi] = false; return }
                        this._rFermeParEcran = true; this.rp.ouvert = false; this.rOpen = false;
                    }
                    this.ecranFermerAutres(quoi);
                    this._ecranAutres[quoi] = true;
                    if (quoi === 'deplacer') { this.openTransfer(); return }
                    if (quoi === 'transfert') {
                        try {
                            const k = JSON.parse(localStorage.getItem('tchin_transfert_en_cours') || 'null');
                            if (k && k.j && Date.now() - k.t < 30 * 60 * 1000) { this.kReprendre(k.j); return }
                        } catch (_) {}
                        this.kOuvrir(); return;
                    }
                    try {
                        const m = JSON.parse(localStorage.getItem('tchin_lot_en_cours') || 'null');
                        if (m && m.l && Date.now() - m.t < 60 * 60 * 1000) { this.mReprendre(m); return }
                    } catch (_) {}
                    if (this.mr.route) { this.openMulti() } else { this._ecranAutres[quoi] = false; this.ecranFermer() }
                },
                /* La page cachée de la couche, qui attend le clic (?feuille=1) ? */
                veille() { return this.dansDessus() && new URLSearchParams(window.location.search).get('feuille') === '1' },
                /* La grande page : préparer la couche de l'écran de droite (vite : au survol du bouton). */
                couchePreparer(vite) {
                    try { if (COUCHE_PRETE && window.self === window.top && window.tchinEcran && window.tchinEcran.precharger) { window.tchinEcran.precharger(DEPOT_ECRAN, vite) } } catch (_) {}
                },
                /* Dans la couche : la fenêtre du retrait. Un retrait en cours (lancé ici ou sur le
                   téléphone) reprend ; sinon, la fenêtre neuve. Le dépôt ouvert se ferme d'abord. */
                ecranOuvrirRetrait() {
                    this._rEcran = true;
                    this.ecranFermerAutres(null);
                    if (this.rOpen) { window.dispatchEvent(new CustomEvent('tchin-feuille', { detail: { nom: 'retrait', ouverte: true } })); return }
                    // Le dépôt se ferme sans fermer la couche (_dFermeParEcran : voir le suivi de dOpen).
                    if (this.dOpen) { this._dFermeParEcran = true; this.dOpen = false }
                    try {
                        const w = JSON.parse(localStorage.getItem('tchin_retrait_en_cours') || 'null');
                        const x = JSON.parse(localStorage.getItem('tchin_retrait_crypto_en_cours') || 'null');
                        if (w && w.r && Date.now() - w.t < 30 * 60 * 1000) { this.wReprendre(w) }
                        else if (x && x.r && Date.now() - x.t < 30 * 60 * 1000) { this.xReprendre(x) }
                        else { this.openRetrait() }
                    } catch (_) { this.openRetrait() }
                },
                /* Dans la couche : la fenêtre du dépôt. Une recharge ou un dépôt crypto en cours
                   reprend ; sinon, la fenêtre neuve. Le retrait ouvert se ferme d'abord. */
                ecranOuvrirDepot() {
                    this._dEcran = true;
                    this.ecranFermerAutres(null);
                    if (this.dOpen) { window.dispatchEvent(new CustomEvent('tchin-feuille', { detail: { nom: 'depot', ouverte: true } })); return }
                    // Le retrait se ferme sans fermer la couche (pas pendant le code ni la fin animée).
                    if (this.rOpen) {
                        if (this.rp.attente || this.rFin) { return }
                        this._rFermeParEcran = true; this.rp.ouvert = false; this.rOpen = false;
                    }
                    if (this.veille()) {
                        try {
                            const r = JSON.parse(localStorage.getItem('tchin_recharge_en_cours') || 'null');
                            if (r && Date.now() - r.t < 30 * 60 * 1000) { this.aReprendre(r) } else if (r) { this.aOublier() }
                        } catch (_) {}
                        try {
                            const c = JSON.parse(localStorage.getItem('tchin_crypto_en_cours') || 'null');
                            if (!this.dOpen && c && Date.now() - c.t < 60 * 60 * 1000) { this.cReprendre(c) } else if (c && Date.now() - c.t >= 60 * 60 * 1000) { this.cOublier() }
                        } catch (_) {}
                    }
                    if (!this.dOpen) { this.openDepot() }
                },
                /* La page est-elle celle de l'écran de droite ? */
                dansEcran() { return document.documentElement.classList.contains('ecran') },
                /* … ou la couche posée sur l'écran (dépôt, retrait : components/colonne-ecran) ? */
                dansDessus() { try { return !!(window.frameElement && window.frameElement.hasAttribute('data-dessus')) } catch (_) { return false } },
                /* La fenêtre fermée : la couche s'en va (l'écran est comme avant) ; ancienne façon : les notifications. */
                ecranFermer() {
                    setTimeout(() => {
                        try { const t = window.top.tchinEcran; if (this.dansDessus() && t.fermerDessus) { t.fermerDessus() } else { t.ouvrir('notifications') } } catch (_) {}
                    }, 60);
                },
                /* Ouvrir sur ordinateur large : par-dessus l'écran de droite (couche), sinon dans l'écran. */
                ecranDessus(url) {
                    try {
                        if (window.self !== window.top || !window.tchinEcran) { return false }
                        return window.tchinEcran.dessus ? window.tchinEcran.dessus(url) : window.tchinEcran.ouvrir(url);
                    } catch (_) { return false }
                },
                /* Sur ordinateur large, le dépôt s'ouvre dans l'écran de droite (choisi le
                   29 sept. 2026) : vrai si l'écran s'en charge. */
                depotDansEcran() { return this.ecranDessus(DEPOT_ECRAN) },
                /* Le retrait aussi, dans l'écran de droite (30 sept. 2026) : vrai si l'écran s'en charge. */
                retraitDansEcran() { return this.ecranDessus(RETRAIT_ECRAN) },
                _rEcran: false, _rFermeParEcran: false,
                /* La carte cadeau : dans l'écran de droite sur ordinateur large, sinon la page. */
                /* Le TPE (20 oct. 2026) : la feuille du montant s'ouvre sur place (composant x-tpe-visage). */
                ouvrirTpe() {
                    // Sur ordinateur large : dans l'écran de droite, comme Déplacer (20 oct. 2026).
                    if (this.ecranDessus(ECRAN_TPE)) { return }
                    window.dispatchEvent(new CustomEvent('tpe-ouvrir'));
                },
                /* Dans la couche de l'écran : la feuille du TPE ; refermée, la couche s'en va. */
                ecranOuvrirTpe() {
                    this._tpeEcran = true;
                    window.dispatchEvent(new CustomEvent('tpe-ouvrir'));
                    window.dispatchEvent(new CustomEvent('tchin-feuille', { detail: { nom: 'tpe', ouverte: true } }));
                },
                ouvrirCashback() {
                    // Depuis la couche (la fin d'un dépôt) : la couche s'en va, l'écran montre la carte cadeau.
                    try { if (this.dansDessus() && window.top.tchinEcran) { window.top.tchinEcran.fermerDessus(); window.top.tchinEcran.ouvrir(CASHBACK_URL); return } } catch (_) {}
                    try { if (window.self === window.top && window.tchinEcran && window.tchinEcran.ouvrir(CASHBACK_URL)) { return } } catch (_) {}
                    window.location.href = CASHBACK_URL;
                },
                /* Prélèvements (19 oct. 2026) : comme la carte cadeau, dans l'écran de droite sur ordinateur large. */
                ouvrirPrelevements() {
                    const u = @js(route('prelevements', ['onglet' => 'abonnements'], false));
                    try { if (this.dansDessus() && window.top.tchinEcran) { window.top.tchinEcran.fermerDessus(); window.top.tchinEcran.ouvrir(u); return } } catch (_) {}
                    try { if (window.self === window.top && window.tchinEcran && window.tchinEcran.ouvrir(u)) { return } } catch (_) {}
                    window.location.href = u;
                },
                nbEntier(n) { return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(n || 0) },
                countries: (opts && opts.countries) || [],
                methods: (opts && opts.methods) || {},
                depositRates: (opts && opts.depositRates) || {},
                promoDepot: (opts && opts.promoDepot) || null, promoTaux: (opts && opts.promoTaux) || 0.0025,
                /* Les demandes de paiement (19 oct. 2026) : la feuille sur téléphone ; sur ordinateur large, dans l'écran de droite. */
                demandes: (opts && opts.demandes) || [], dmOpen: false, dmConfirme: null,
                ouvrirDemandes() { this.dmConfirme = null; this.dmOpen = true },
                async annulerDemande(a) {
                    if (this.dmConfirme !== a.ref) { this.dmConfirme = a.ref; return }
                    this.dmConfirme = null;
                    try {
                        const r = await fetch(@js(url('/prelevements')) + '/' + encodeURIComponent(a.ref) + '/annuler', { method: 'POST', credentials: 'same-origin',
                            headers: { 'X-CSRF-TOKEN': this.csrf, 'Accept': 'application/json', 'Content-Type': 'application/json' }, body: '{}' });
                        const j = await r.json().catch(() => ({}));
                        if (!r.ok || !j.ok) { if (window.toast) { window.toast(j.message || 'Impossible pour le moment.') } return }
                        this.demandes = this.demandes.filter((x) => x.ref !== a.ref);
                        if (window.toast) { window.toast('Échéance annulée') }
                    } catch (_) { if (window.toast) { window.toast('Connexion impossible.') } }
                },
                feeTransfer: (opts && typeof opts.feeTransfer === 'number') ? opts.feeTransfer : 0,
                feeWithdraw: (opts && opts.feeWithdraw) || 0.035,
                feeUserSend: (opts && opts.feeUserSend) || 0,
                csrf: (opts && opts.csrf) || '',
                money(n) { return new Intl.NumberFormat('fr-FR').format(n || 0) + ' FCFA'; },
                /* La santé des réseaux en direct (composant reseaux-direct, toutes les 30 s) : ce qui ne peut
                   plus encaisser ou verser se grise dans toutes les fenêtres — dépôt (argent), retrait et
                   multi-envoi (wr), transfert (kr), ancien retrait (methods). */
                reseauxAppliquer(e) {
                    if (!e || !e.payin) { return }
                    const pi = e.payin, po = e.payout || {};
                    const chaque = (pays, f) => (pays || []).forEach((c) => (c.moyens || []).forEach(f));
                    chaque(this.argent && this.argent.pays, (m) => { if (m.code in pi) { m.dispo = pi[m.code] } });
                    chaque(this.wr && this.wr.pays, (m) => { if (m.code in po) { m.dispo = po[m.code] } });
                    chaque(this.kr && this.kr.pays, (m) => {
                        if (m.code in pi) { m.paie = pi[m.code] && m.code !== 'wizall-senegal' }
                        if (m.code in po) { m.recoit = po[m.code] }
                    });
                    Object.values(this.methods || {}).forEach((l) => (l || []).forEach((m) => {
                        if (m.code in pi) { m.encaissement = pi[m.code] }
                        if (m.code in po) { m.versement = po[m.code] }
                    }));
                },
                reseauxLire() { if (window.tchinReseauxLire) { window.tchinReseauxLire() } },
                pct(r) { return (Math.round(r * 1000) / 10).toString().replace('.', ','); },

                /* ----- Déplacer entre ses soldes (App\Services\Deplacements), façon swap ----- */
                vOpen: false, vDe: '', vVers: '', vMontant: '', vTouche: false, vEnvoi: false, vCle: '', vFait: null, vMenu: null,
                vPaysCompte: @js($user->country ?? ''),
                vRouteDefi: @js(route('transfert.defi')),
                openTransfer() {
                    if (this.ecranDessus(ECRAN_DEPLACER)) { return false }
                    this.rp.ouvert = false;
                    this.vOpen = true; this.vFait = null; this.vMontant = ''; this.vTouche = false; this.vCle = ''; this.vMenu = null;
                    // De : le plus gros solde qui peut bouger ; Vers : le pays du compte, sinon le premier de la même zone.
                    const sources = this.countries.filter((c) => c.balance >= this.minMove && this.vAilleurs(c)).sort((a, b) => b.balance - a.balance);
                    this.vDe = sources.length ? sources[0].code : ((this.dOrder().find((c) => this.vAilleurs(c)) || {}).code || '');
                    const de = this.vPays(this.vDe);
                    const zone = this.dOrder().filter((c) => de && c.zone === de.zone && c.code !== this.vDe);
                    this.vVers = (zone.find((c) => c.code === this.vPaysCompte) || zone[0] || {}).code || '';
                },
                vFermer() { if (this.rp.ouvert && this.rp.sorte === 'deplacer') { if (!this.rp.attente) { this.rp.ouvert = false } return } if (!this.vEnvoi) { this.vOpen = false } },
                vPays(code) { return this.countries.find((c) => c.code === code) || null },
                vSolde(code) { const c = this.vPays(code); return c ? c.balance : 0 },
                // Un solde seul dans sa zone (le Cameroun) n'a nulle part où aller.
                vAilleurs(c) { return this.countries.some((x) => x.zone === c.zone && x.code !== c.code) },
                /* Les soldes possibles. De : ceux qui ont de quoi (au moins le minimum) et un ailleurs
                   dans leur zone, sauf celui d'arrivée. Vers : la même zone que le départ. */
                vListe(cote) {
                    if (cote === 'de') { return this.dOrder().filter((c) => c.balance >= this.minMove && this.vAilleurs(c) && c.code !== this.vVers) }
                    const de = this.vPays(this.vDe);
                    return this.dOrder().filter((c) => de && c.zone === de.zone && c.code !== this.vDe);
                },
                /* Le menu déroulant : ce qu'on peut choisir, ce qui est choisi, le choix. */
                vChoisi(cote, c) { return !!cote && (cote === 'de' ? this.vDe : this.vVers) === c.code },
                // Pas le Cameroun (demandé) : seul dans sa monnaie, il n'a nulle part où aller.
                vPaysMenu() { return this.dOrder().filter((c) => this.vAilleurs(c)) },
                vPossible(cote, c) {
                    if (!cote || !this.vAilleurs(c)) { return false }
                    if (cote === 'de') { return c.balance >= this.minMove }
                    const de = this.vPays(this.vDe);
                    return c.code === this.vDe || !de || c.zone === de.zone;
                },
                /* Le pays déjà de l'autre côté : les deux s'échangent (comme un swap). */
                vChoisir(cote, c) {
                    if (!this.vPossible(cote, c)) { return }
                    if (cote === 'de') {
                        if (c.code === this.vVers) { this.vVers = this.vDe }
                        this.vDe = c.code;
                        if (!this.vListe('vers').some((x) => x.code === this.vVers)) { this.vVers = (this.vListe('vers')[0] || {}).code || '' }
                    } else {
                        if (c.code === this.vDe) { this.vDe = this.vVers }
                        this.vVers = c.code;
                    }
                    this.vMenu = null;
                },
                vInverser() { const d = this.vDe; this.vDe = this.vVers; this.vVers = d; this.vMenu = null },
                vNombre() { const n = parseInt(String(this.vMontant).replace(/\D/g, ''), 10); return isFinite(n) ? n : 0 },
                vChiffre(n) { return new Intl.NumberFormat('fr-FR').format(n || 0) },
                vMax() { this.vMontant = this.vChiffre(this.vSolde(this.vDe)); this.vTouche = true },
                // Comme le serveur : le tarif de l'admin, arrondi au franc supérieur, pris dans le montant.
                vFrais() { return Math.min(this.vNombre(), Math.ceil(this.vNombre() * this.feeTransfer - 1e-9)) },
                vNet() { return Math.max(0, this.vNombre() - this.vFrais()) },
                vMontantRouge() {
                    if (String(this.vMontant).trim() === '') { return false }
                    const n = this.vNombre();
                    return n > this.vSolde(this.vDe) || (this.vTouche && n < this.minMove);
                },
                vPret() {
                    const de = this.vPays(this.vDe), vers = this.vPays(this.vVers), n = this.vNombre();
                    return !!(de && vers && de.code !== vers.code && de.zone === vers.zone && n >= this.minMove && n <= de.balance && this.vNet() > 0);
                },
                /* Avec le Tchin PIN (ou la biométrie) depuis le 2 oct. 2026 : appelé par le clavier (rpEnvoyer). */
                async vEnvoyer(conf) {
                    if (!this.vPret() || this.vEnvoi) { return { ok: false } }
                    this.vEnvoi = true;
                    // Une clé par demande : un double appui, ou un réseau qui coupe, ne déplace jamais deux fois.
                    if (!this.vCle) { this.vCle = this.rNouvelleCle() }
                    try {
                        const r = await fetch('{{ route('transfert') }}', {
                            method: 'POST', credentials: 'same-origin',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrf },
                            body: JSON.stringify(Object.assign({ from: this.vDe, to: this.vVers, amount: this.vNombre(), cle: this.vCle }, conf || {})),
                        });
                        const j = await r.json().catch(() => ({}));
                        if (!r.ok || !j.ok) {
                            if (r.status === 422 && !j.pin) { this.vCle = '' }
                            return { ok: false, pin: !!j.pin, message: j.message && !j.errors ? j.message : ((j.errors && Object.values(j.errors)[0][0]) || 'Le déplacement n’a pas pu se faire. Réessayez.') };
                        }
                        this.vFait = j;
                        if (navigator.vibrate) { navigator.vibrate(30) }
                        setTimeout(() => this.dActualiser(), 2500);
                        return { ok: true };
                    } catch (e) {
                        return { ok: false, message: 'Connexion impossible. Vérifiez votre connexion et réessayez.' };
                    } finally {
                        this.vEnvoi = false;
                    }
                },

/* ----- Transfert Mobile Money → Mobile Money (App\Services\Transferts) -----
                   Deux cadres façon swap (pays + réseau, menus déroulants), le numéro, le
                   montant ; frais = réseau qui paie + réseau qui reçoit, pris dedans. Puis
                   le suivi (paiement → conversion → envoi) et l'historique. */
                kr: Object.assign({ pays: [], min: 200, max: 1000000, maxJour: 10000000, fait: 0, numeros: {}, historique: [], paysCompte: '', recents: { de: [], vers: [] } }, (opts && opts.transfertArgent) || {}),
                kOpen: false, kVue: 'form', kMenu: null, kPos: { dessous: true, y: 0, h: 240, pointe: 40 }, kEnvoi: false, kAction: false, kCle: '', kT: null, kTour: 0, kQuandLibre: '', _kSuivi: null, _kEnCours: false,
                k: { dePays: '', deMoyen: '', deTel: '', deManuel: false, versPays: '', versMoyen: '', versTel: '', versManuel: false, montant: '', otp: '', touche: false, prevu: '' },
                kOuvrir() {
                    if (this.ecranDessus(ECRAN_TRANSFERT)) { return false }
                    this.kOpen = true; this.kMenu = null; this.reseauxLire();
                    if (this.kT && ['paiement', 'envoi', 'programme'].includes(this.kT.statut)) { this.kVue = 'suivi'; this.kSuivre(); return }
                    this.kVue = 'form';
                    if (!this.k.dePays) {
                        const compte = this.kr.pays.find((c) => c.code === this.kr.paysCompte) || this.kr.pays[0];
                        this.k.dePays = compte ? compte.code : '';
                        this.k.versPays = compte ? compte.code : '';
                    }
                },
                kFermer() { if (this.kMenu) { this.kMenu = null; return } this.kOpen = false; clearInterval(this._kSuivi) },
                kPays(cote) { return this.kr.pays.find((c) => c.code === this.k[cote + 'Pays']) || null },
                kMoyen(cote) { const c = this.kPays(cote); return c ? (c.moyens.find((m) => m.code === this.k[cote + 'Moyen']) || null) : null },
                kMoyenOuvert(cote, m) { return !!(cote === 'de' ? m.paie : m.recoit) },
                kPaysOuvert(cote, c) { return c.moyens.some((m) => this.kMoyenOuvert(cote, m)) },
                /* Un menu s'ouvre AU-DESSUS de la fenêtre, sous le bouton touché s'il y a la place, sinon au-dessus ;
                   la pointe vise le bouton. Rien n'est coupé par le défilement. */
                kMenuOuvrir(nom, ev) {
                    if (this.kMenu === nom) { this.kMenu = null; return }
                    const f = this.$refs.kFeuille, b = ev && ev.currentTarget;
                    if (f && b) {
                        const F = f.getBoundingClientRect(), B = b.getBoundingClientRect();
                        const dessous = F.bottom - B.bottom - 16, dessus = B.top - F.top - 16;
                        const enBas = dessous >= 230 || dessous >= dessus;
                        this.kPos = {
                            dessous: enBas,
                            y: enBas ? Math.round(B.bottom - F.top + 9) : Math.round(F.bottom - B.top + 9),
                            h: Math.max(120, Math.round((enBas ? dessous : dessus) - 50)),
                            pointe: Math.round(Math.min(F.width - 40, Math.max(24, B.left + B.width / 2 - F.left - 16))),
                        };
                    }
                    this.kMenu = nom;
                },
                kCote() { return this.kMenu && this.kMenu.startsWith('vers') ? 'vers' : 'de' },
                kTitreMenu() {
                    const m = this.kMenu || '', de = m.startsWith('de');
                    if (m === 'quand') { return 'Quand envoyer ?' }
                    if (m.endsWith('-pays')) { return de ? 'Payer depuis quel pays ?' : 'Envoyer dans quel pays ?' }
                    if (m.endsWith('-reseau')) { return de ? 'Payer avec quel réseau ?' : 'Recevoir sur quel réseau ?' }
                    return de ? 'Numéros qui ont déjà payé' : 'Numéros qui ont déjà reçu';
                },
                kChoisirRecent(cote, n) {
                    const c = this.kr.pays.find((x) => x.code === n.pays);
                    if (!c) { return }
                    const m = c.moyens.find((x) => x.code === n.methode);
                    this.k[cote + 'Pays'] = n.pays; this.k[cote + 'Tel'] = this.kTel(n.tel);
                    this.k[cote + 'Moyen'] = m && this.kMoyenOuvert(cote, m) ? m.code : ''; this.k[cote + 'Manuel'] = !!this.k[cote + 'Moyen'];
                    this.kMenu = null;
                    if (!this.k[cote + 'Moyen'] && window.toast) { window.toast((m ? m.name : 'Ce réseau') + ' est indisponible pour le moment : choisissez-en un autre.', 'info') }
                },
                kDrapeau(code) { const c = this.kr.pays.find((x) => x.code === code); return c ? c.flag : '' },
                /* Programmer : des choix tout faits, ou une date libre. */
                kQuandOptions() {
                    const now = new Date(), o = [{ cle: 'maintenant', libelle: 'Maintenant', detail: 'tout de suite', iso: '' }];
                    const a = (d, h, m) => { const x = new Date(d); x.setHours(h, m || 0, 0, 0); return x };
                    const dans1h = new Date(now.getTime() + 3600000);
                    o.push({ cle: '1h', libelle: 'Dans 1 heure', detail: this.kHeure(dans1h), iso: dans1h.toISOString() });
                    const soir = a(now, 18);
                    if (soir.getTime() - now.getTime() > 15 * 60000) { o.push({ cle: 'soir', libelle: 'Ce soir', detail: '18:00', iso: soir.toISOString() }) }
                    const demain = new Date(now.getTime() + 86400000);
                    o.push({ cle: 'demain8', libelle: 'Demain matin', detail: '08:00', iso: a(demain, 8).toISOString() });
                    o.push({ cle: 'demain12', libelle: 'Demain midi', detail: '12:00', iso: a(demain, 12).toISOString() });
                    return o;
                },
                kQuandChoisi(o) { return o.iso === '' ? !this.k.prevu : this.k.prevu === o.iso },
                kChoisirQuand(o) { this.k.prevu = o.iso; this.kMenu = null },
                kQuandMin() { const d = new Date(Date.now() + 6 * 60000), p = (n) => String(n).padStart(2, '0'); return d.getFullYear() + '-' + p(d.getMonth() + 1) + '-' + p(d.getDate()) + 'T' + p(d.getHours()) + ':' + p(d.getMinutes()) },
                kQuandValider() {
                    if (!this.kQuandLibre) { return }
                    const d = new Date(this.kQuandLibre);
                    if (isNaN(d.getTime()) || d.getTime() < Date.now() + 5 * 60000) { if (window.toast) { window.toast('Choisissez une heure au moins 5 minutes plus tard.', 'erreur') } return }
                    if (d.getTime() > Date.now() + 30 * 86400000) { if (window.toast) { window.toast('Au plus 30 jours à l’avance.', 'erreur') } return }
                    this.k.prevu = d.toISOString(); this.kMenu = null;
                },
                kHeure(d) { return new Intl.DateTimeFormat('fr-FR', { hour: '2-digit', minute: '2-digit' }).format(d) },
                kQuand(iso) {
                    const d = new Date(iso), auj = new Date(), dem = new Date(Date.now() + 86400000);
                    const meme = (x, y) => x.toDateString() === y.toDateString();
                    const jour = meme(d, auj) ? 'Aujourd’hui' : (meme(d, dem) ? 'Demain' : new Intl.DateTimeFormat('fr-FR', { day: 'numeric', month: 'short' }).format(d));
                    return jour + ' ' + this.kHeure(d);
                },
                kLigneFrais() {
                    if (!this.kNombre()) { return 'De ' + this.kChiffre(this.kr.min) + ' à ' + this.kChiffre(this.kr.max) + ' F · ' + this.kChiffre(Math.max(0, this.kr.maxJour - this.kr.fait)) + ' F encore aujourd’hui' }
                    const de = this.kMoyen('de'), vers = this.kMoyen('vers');
                    return 'Frais ' + this.kChiffre(this.kFraisDe() + this.kFraisVers()) + ' F' + (de && vers ? ' · ' + de.name + ' ' + this.pct(de.tauxDe) + ' % + ' + vers.name + ' ' + this.pct(vers.tauxVers) + ' %' : '');
                },
                kChoisirPays(cote, c) {
                    if (!this.kPaysOuvert(cote, c)) { return }
                    if (this.k[cote + 'Pays'] !== c.code) { this.k[cote + 'Pays'] = c.code; this.k[cote + 'Moyen'] = ''; this.k[cote + 'Manuel'] = false; this.k[cote + 'Tel'] = '' }
                    this.kMenu = null;
                    // Un seul réseau possible : il est choisi d'office ; sinon, le menu des réseaux s'ouvre.
                    const ouverts = c.moyens.filter((m) => this.kMoyenOuvert(cote, m));
                    if (ouverts.length === 1) { this.k[cote + 'Moyen'] = ouverts[0].code } else if (!this.k[cote + 'Moyen']) { this.$nextTick(() => { this.kMenu = cote + '-reseau' }) }
                },
                kChoisirMoyen(cote, m) {
                    if (!this.kMoyenOuvert(cote, m)) { return }
                    this.k[cote + 'Moyen'] = m.code; this.k[cote + 'Manuel'] = true; this.kMenu = null;
                },
                /* L'un devient l'autre (pays, réseau, numéro). */
                kInverser() {
                    const k = this.k;
                    [k.dePays, k.versPays] = [k.versPays, k.dePays];
                    [k.deMoyen, k.versMoyen] = [k.versMoyen, k.deMoyen];
                    [k.deTel, k.versTel] = [k.versTel, k.deTel];
                    [k.deManuel, k.versManuel] = [k.versManuel, k.deManuel];
                    k.otp = ''; this.kMenu = null; this.kTour++;
                },
                /* Le numéro : sans indicatif ni espaces ; le réseau reconnu par ses premiers chiffres. */
                kNational(cote) {
                    let d = String(this.k[cote + 'Tel']).replace(/\D/g, '');
                    const c = this.kPays(cote), plan = c ? this.kr.numeros[c.code] : null;
                    const ind = String((c && c.dial) || '').replace(/\D/g, '');
                    if (ind && d.startsWith('00' + ind)) { d = d.slice(2 + ind.length) }
                    else if (ind && plan && d.startsWith(ind) && d.length > plan.longueur) { d = d.slice(ind.length) }
                    if (c && c.code === 'BJ' && d.length === 8) { d = '01' + d }
                    return d;
                },
                kDetecte(cote) {
                    const c = this.kPays(cote), plan = c ? this.kr.numeros[c.code] : null, d = this.kNational(cote);
                    if (!plan || d.length !== plan.longueur) { return null }
                    for (const [code, o] of Object.entries(plan.operateurs || {})) {
                        if ((o.prefixes || []).some((x) => d.startsWith(x))) { return c.moyens.find((m) => m.code === code) || null }
                    }
                    return null;
                },
                kTelSaisi(cote) {
                    if (this.k[cote + 'Manuel']) { return }
                    const m = this.kDetecte(cote);
                    if (m && this.kMoyenOuvert(cote, m)) { this.k[cote + 'Moyen'] = m.code }
                },
                kTelEtat(cote) {
                    const c = this.kPays(cote), plan = c ? this.kr.numeros[c.code] : null, d = this.kNational(cote);
                    if (!d) { return 'vide' }
                    if (!plan) { return d.length >= 6 ? 'ok' : 'court' }
                    if (d.length < plan.longueur) { return 'court' }
                    if (d.length > plan.longueur || (plan.fixes || []).some((x) => d.startsWith(x))) { return 'faux' }
                    const m = this.kMoyen(cote);
                    if (!m || (plan.libres || []).includes(m.code)) { return 'ok' }
                    const op = (plan.operateurs || {})[m.code];
                    if (!op || (op.prefixes || []).some((x) => d.startsWith(x))) { return 'ok' }
                    return plan.portabilite ? 'ok' : 'faux';
                },
                kTelRouge(cote) { return this.kTelEtat(cote) === 'faux' },
                kNombre() { const n = parseInt(String(this.k.montant).replace(/\D/g, ''), 10); return isFinite(n) ? n : 0 },
                kChiffre(n) { return new Intl.NumberFormat('fr-FR').format(n || 0) },
                // Comme le serveur : chaque frais arrondi au franc supérieur, sur le montant.
                kFraisDe() { const m = this.kMoyen('de'); return m ? Math.ceil(this.kNombre() * m.tauxDe - 1e-9) : 0 },
                kFraisVers() { const m = this.kMoyen('vers'); return m ? Math.ceil(this.kNombre() * m.tauxVers - 1e-9) : 0 },
                kNet() { return this.kNombre() - this.kFraisDe() - this.kFraisVers() },
                kMontantRouge() {
                    if (String(this.k.montant).trim() === '') { return false }
                    const n = this.kNombre(), m = this.kMoyen('vers');
                    return n > this.kr.max || n > this.kr.maxJour - this.kr.fait || (this.k.touche && n < this.kr.min) || (n >= this.kr.min && !!m && this.kNet() < (m.min || 200));
                },
                kPret() {
                    const de = this.kMoyen('de'), vers = this.kMoyen('vers'), n = this.kNombre();
                    if (!de || !vers || !de.paie || !vers.recoit) { return false }
                    if (this.kTelEtat('de') !== 'ok' || this.kTelEtat('vers') !== 'ok') { return false }
                    if (this.k.dePays === this.k.versPays && this.kNational('de') === this.kNational('vers') && de.code === vers.code) { return false }
                    if (de.flow === 'otp' && String(this.k.otp).trim().length < 4) { return false }
                    return n >= this.kr.min && !this.kMontantRouge();
                },
                async kEnvoyer() {
                    if (!this.kPret() || this.kEnvoi) { return }
                    this.kEnvoi = true;
                    // Une clé par demande : un double appui ne paie jamais deux fois.
                    if (!this.kCle) { this.kCle = (window.crypto && window.crypto.randomUUID) ? window.crypto.randomUUID() : (Date.now().toString(36) + Math.random().toString(36).slice(2) + Math.random().toString(36).slice(2)) }
                    try {
                        const r = await fetch(this.kr.route, {
                            method: 'POST', credentials: 'same-origin',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrf },
                            body: JSON.stringify({ de_pays: this.k.dePays, de_methode: this.k.deMoyen, de_tel: this.kNational('de'), vers_pays: this.k.versPays,
                                vers_methode: this.k.versMoyen, vers_tel: this.kNational('vers'), montant: this.kNombre(), otp: String(this.k.otp).trim(), envoi_prevu: this.k.prevu || null, cle: this.kCle }),
                        });
                        const j = await r.json().catch(() => ({}));
                        if (!r.ok || !j.ok) { if (r.status === 422) { this.kCle = '' } throw new Error(j.message && !j.errors ? j.message : ((j.errors && Object.values(j.errors)[0][0]) || 'Le transfert n’a pas pu être lancé. Réessayez.')) }
                        this.kCle = ''; this.kT = j; this.kVue = 'suivi'; this.kMenu = null;
                        this.kr.fait += this.kNombre();
                        this.kHistoriqueMettre(j); this.kRecentsMettre(j);
                        this.kMemoriser(); this.kSuivre();
                    } catch (e) {
                        if (window.toast) { window.toast(e.message, 'erreur') }
                    } finally {
                        this.kEnvoi = false;
                    }
                },
                kSuivre() {
                    clearInterval(this._kSuivi);
                    this._kSuivi = setInterval(() => this.kVerifier(), 3000);
                    this.kVerifier();
                },
                kVerifier() {
                    if (!this.kT || ['reussi', 'echoue', 'rendu'].includes(this.kT.statut)) { clearInterval(this._kSuivi); this.kOublier(); return }
                    // Programmé : on ne relit que toutes les 30 s (rien ne bouge avant l'heure).
                    if (this.kT.statut === 'programme' && this._kLu && Date.now() - this._kLu < 30000) { return }
                    this._kLu = Date.now();
                    if (this._kEnCours) { return }
                    this._kEnCours = true;
                    fetch(this.kr.routeEtat.replace('00000000-0000-0000-0000-000000000000', encodeURIComponent(this.kT.jeton)), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                        .then((r) => r.ok ? r.json() : null)
                        .then((j) => {
                            if (!j || !j.jeton) { return }
                            const avant = this.kT ? this.kT.statut : null;
                            this.kT = j; this.kHistoriqueMettre(j);
                            if (avant !== j.statut && ['reussi', 'rendu'].includes(j.statut) && navigator.vibrate) { navigator.vibrate(30) }
                            if (j.statut === 'echoue') { this.kr.fait = Math.max(0, this.kr.fait - j.montant) }
                        })
                        .catch(() => {})
                        .finally(() => { this._kEnCours = false });
                },
                kEtapes() {
                    const t = this.kT;
                    if (!t) { return [] }
                    const de = this.kNomMoyen(t.de_pays, t.de_methode), vers = this.kNomMoyen(t.vers_pays, t.vers_methode);
                    const e = t.etapes || {};
                    const texte = {
                        paiement: { en_cours: 'Validez le paiement sur votre téléphone…', fait: 'Payé · ' + this.money(t.montant), echoue: t.motif || 'Refusé ou annulé : rien n’a été prélevé.', attente: '' },
                        conversion: { attente: 'Après le paiement', en_cours: 'Conversion de votre argent en cours…', fait: 'Fait', programme: t.prevu ? 'Prévue ' + this.kQuand(t.prevu).toLowerCase() : 'Programmée' },
                        envoi: { attente: t.annule ? 'Annulé' : 'Après la conversion', en_cours: 'Envoi en cours…', operateur: 'Chez ' + vers + ' : le versement se termine.', fait: 'Reçu · ' + this.money(t.net), programme: t.prevu ? 'Part ' + this.kQuand(t.prevu).toLowerCase() : 'Programmé', rendu: (t.rendu ? this.money(t.rendu.montant) + ' rendus sur votre solde ' + this.kNomPays(t.rendu.pays) : 'Rendu sur votre solde') },
                    };
                    return [
                        { cle: 'paiement', etat: e.paiement || 'en_cours', titre: 'Paiement ' + de + ' · ' + this.kDial(t.de_pays) + ' ' + this.kTel(t.de_tel), texte: texte.paiement[e.paiement] || '', img: this.kImg(t.de_pays, t.de_methode) },
                        { cle: 'conversion', etat: t.statut === 'echoue' ? 'attente' : (e.conversion || 'attente'), titre: 'Conversion ' + de + ' → ' + vers, texte: texte.conversion[e.conversion] || '', img: null },
                        { cle: 'envoi', etat: t.statut === 'echoue' ? 'attente' : (e.envoi || 'attente'), titre: 'Envoi vers ' + this.kDial(t.vers_pays) + ' ' + this.kTel(t.vers_tel), texte: texte.envoi[e.envoi] || '', img: this.kImg(t.vers_pays, t.vers_methode) },
                    ];
                },
                kConsigne() {
                    const t = this.kT || {}, a = t.action || {}, n = this.kNomMoyen(t.de_pays, t.de_methode), m = this.money(t.montant);
                    if (a.liens && (a.liens.orange_money || a.liens.maxit)) { return 'Ouvrez Orange Money ou Max it et validez le paiement de ' + m + '. Revenez ensuite ici.' }
                    if (a.url) { return 'Touchez « Ouvrir ' + n + ' » et validez le paiement de ' + m + ' dans l’application. Revenez ensuite ici.' }
                    if (a.ussd) { return 'Composez ' + a.ussd + ' sur le ' + this.kDial(t.de_pays) + ' ' + this.kTel(t.de_tel) + ' et validez le paiement de ' + m + ' avec votre code secret.' }
                    return 'Une demande de paiement de ' + m + ' arrive sur le ' + this.kDial(t.de_pays) + ' ' + this.kTel(t.de_tel) + ' : validez-la avec votre code secret ' + n + '.';
                },
                kNouveau() {
                    const echec = this.kT && this.kT.statut === 'echoue';
                    this.kT = null; this.kVue = 'form'; this.kOublier();
                    if (!echec) { this.k.montant = ''; this.k.versTel = ''; this.k.otp = ''; this.k.touche = false; this.k.prevu = '' }
                },
                /* Un transfert programmé : l'envoyer tout de suite, ou l'annuler (rendu sur le solde). */
                async kAgir(quoi) {
                    if (!this.kT || this.kAction) { return }
                    if (quoi === 'annuler' && !window.confirm('Annuler l’envoi ? L’argent (moins les frais du paiement) sera rendu sur votre solde.')) { return }
                    this.kAction = true;
                    try {
                        const route = (quoi === 'annuler' ? this.kr.routeAnnuler : this.kr.routeMaintenant).replace('00000000-0000-0000-0000-000000000000', encodeURIComponent(this.kT.jeton));
                        const r = await fetch(route, { method: 'POST', credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrf } });
                        const j = await r.json().catch(() => ({}));
                        if (!r.ok || !j.jeton) { throw new Error(j.message || 'Action impossible. Réessayez.') }
                        this.kT = j; this.kHistoriqueMettre(j); this._kLu = 0; this.kSuivre();
                        if (window.toast) { window.toast(quoi === 'annuler' ? 'Envoi annulé : l’argent est sur votre solde.' : 'C’est parti : le transfert est en cours.', 'ok') }
                    } catch (e) {
                        if (window.toast) { window.toast(e.message, 'erreur') }
                    } finally {
                        this.kAction = false;
                    }
                },
                kRecentsMettre(j) {
                    const mettre = (cote, n) => {
                        const l = this.kr.recents[cote].filter((x) => !(x.pays === n.pays && x.tel === n.tel));
                        l.unshift(n); this.kr.recents[cote] = l.slice(0, 5);
                    };
                    mettre('de', { pays: j.de_pays, methode: j.de_methode, tel: j.de_tel });
                    mettre('vers', { pays: j.vers_pays, methode: j.vers_methode, tel: j.vers_tel });
                },
                kVoir(jeton) {
                    const h = this.kr.historique.find((x) => x.jeton === jeton);
                    if (!h) { return }
                    this.kT = Object.assign({ etapes: null, action: null }, this.kT && this.kT.jeton === jeton ? this.kT : {}, h);
                    this.kVue = 'suivi'; this.kSuivre();
                },
                kHistoriqueMettre(j) {
                    const h = { jeton: j.jeton, statut: j.statut, date: j.date, de_pays: j.de_pays, de_methode: j.de_methode, de_tel: j.de_tel,
                        vers_pays: j.vers_pays, vers_methode: j.vers_methode, vers_tel: j.vers_tel, montant: j.montant, frais: j.frais, net: j.net, prevu: j.prevu };
                    const i = this.kr.historique.findIndex((x) => x.jeton === j.jeton);
                    if (i >= 0) { this.kr.historique.splice(i, 1, h) } else { this.kr.historique.unshift(h) }
                },
                kHistoriqueLire() {
                    fetch(this.kr.routeHistorique, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                        .then((r) => r.ok ? r.json() : null).then((j) => { if (j && j.transferts) { this.kr.historique = j.transferts } }).catch(() => {});
                },
                kEnCours() { return this.kr.historique.some((h) => ['paiement', 'envoi', 'programme'].includes(h.statut)) },
                kNomPays(code) { const c = this.kr.pays.find((x) => x.code === code); return c ? c.name : code },
                kDial(code) { const c = this.kr.pays.find((x) => x.code === code); return c ? c.dial : '' },
                kTel(tel) { return String(tel || '').replace(/(\d{2})(?=\d)/g, '$1 ') },
                kNomMoyen(pays, code) { const c = this.kr.pays.find((x) => x.code === pays), m = c ? c.moyens.find((x) => x.code === code) : null; return m ? m.name : code },
                kImg(pays, code) { const c = this.kr.pays.find((x) => x.code === pays), m = c ? c.moyens.find((x) => x.code === code) : null; return m ? m.img : '' },
                kDate(iso) { try { return new Intl.DateTimeFormat('fr-FR', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }).format(new Date(iso)) } catch (_) { return '' } },
                kMemoriser() { try { if (this.kT) { localStorage.setItem('tchin_transfert_en_cours', JSON.stringify({ t: Date.now(), j: this.kT.jeton })) } } catch (_) {} },
                kOublier() { try { localStorage.removeItem('tchin_transfert_en_cours') } catch (_) {} },
                kReprendre(jeton) {
                    const h = this.kr.historique.find((x) => x.jeton === jeton);
                    if (!h) { this.kOublier(); return }
                    this.kOpen = true; this.kVoir(jeton);
                },

                /* ----- Retrait (wizard) ----- */
                minWithdraw: (opts && opts.minWithdraw) || 500,
                minSend: (opts && opts.minSend) || 100,
                minMove: (opts && opts.minMove) || 500,
                rOpen: false, rStep: 1, rFrom: '', rAmount: '', rRecv: '', rMethod: '', rPhone: '',
                /* ----- Multi-envoi (App\Services\EnvoisMultiples) -----
                   Comme un retrait : chaque ligne débite le montant saisi, les frais sont
                   pris dedans (TRON : + 1,1 TRX pour une adresse neuve). Argent : soldes
                   UEMOA réunis, par des transferts entre soldes (tarif de l'admin).
                   Le résumé affiche les chiffres du serveur (devis).
                   Pendant l'envoi, la fenêtre ne se ferme pas ; elle se ferme seule à la fin. */
                mr: Object.assign({ max: 50, pays: 'TG' }, (opts && opts.multi) || {}),
                mOpen: false, mMode: null, mStep: 1, mLignes: [], mEnvoi: false, mCle: '', mLot: null, mArriere: false, mDevis: null, mDevisEnCours: false, mCode: 'TRX',
                _mId: 0, _mSuivi: null, _mEnCours: false, _mMinuteurs: {}, _mProgres: 0, _mOrdre: null, _mTaux: null,
                openMulti() {
                    if (this.ecranDessus(ECRAN_MULTI)) { return false }
                    this.rp.ouvert = false;
                    this.reseauxLire();
                    this.mOpen = true; this.mMode = null; this.mStep = 1; this.mLignes = []; this.mLot = null; this.mCle = ''; this.mArriere = false;
                    clearInterval(this._mSuivi);
                },
                mFermer() {
                    if (this.rp.ouvert && this.rp.sorte === 'multi') { if (!this.rp.attente) { this.rp.ouvert = false } return }
                    if (this.mStep === 3 && this.mLot && this.mLot.statut !== 'termine' && !this.mArriere) {
                        if (window.toast) { window.toast('Patientez : l’envoi est en cours. La fenêtre se fermera toute seule.', 'info') }
                        return;
                    }
                    this.mOpen = false;
                },
                mChoisir(mode) {
                    this.mMode = mode; this.mStep = 1; this.mLignes = []; this.mCle = ''; this.mDevis = null;
                    if (mode === 'crypto') {
                        // USDT, TRON, BNB, SOL (2 oct. 2026) : la crypto d'abord, sauf s'il n'y en a qu'une.
                        this.mTauxLive();
                        const l = (this.xr.cryptos || []).filter((c) => this.xCryptoPossible(c));
                        if (l.length === 1) { this.mChoisirCrypto(l[0].code) } else { this.mStep = 0 }
                        return;
                    }
                    this.mAjouter(); this.mAjouter();
                },
                mChoisirCrypto(code) {
                    const c = (this.xr.cryptos || []).find((x) => x.code === code);
                    if (!c || !this.xCryptoPossible(c)) { return }
                    this.mCode = code; this.mStep = 1; this.mLignes = []; this.mCle = ''; this.mDevis = null;
                    this.mAjouter(); this.mAjouter();
                },
                mRetour() {
                    if (this.mMode === 'crypto' && (this.xr.cryptos || []).filter((c) => this.xCryptoPossible(c)).length > 1) { this.mStep = 0; return }
                    this.mMode = null;
                },
                /* La crypto du multi-envoi (comme le retrait : xr.cryptos). */
                mC() {
                    const l = this.xr.cryptos || [];
                    return l.find((c) => c.code === this.mCode) || l.find((c) => c.code === 'TRX') || { code: 'TRX', nom: 'TRON', reseau: 'TRON', famille: 'tron', solde: this.xr.solde, minimum: this.xr.minimum, recuMinimum: this.xr.recuMinimum, frais: this.xr.frais, fraisMinimum: this.xr.fraisMinimum, reseauFixe: this.xr.reseau, activation: this.xr.activation, placeholder: 'T…', xof: this.crypto.xofParTrx, logo: '' };
                },
                mAjouter() {
                    if (this.mLignes.length >= this.mr.max) { return }
                    this.mLignes.push(this.mMode === 'crypto'
                        ? { id: ++this._mId, adresse: '', montant: '', etat: '', activee: null, reseau: null, rente: 0 }
                        : { id: ++this._mId, pays: this.mr.pays, tel: '', montant: '', methode: null, choixPays: false, choixReseau: false });
                    this.$nextTick(() => { const b = this.$refs.mListe; if (b) { b.scrollTop = b.scrollHeight } });
                },
                mRetirer(l) {
                    this.mLignes = this.mLignes.filter((x) => x.id !== l.id);
                    if (!this.mLignes.length) { this.mAjouter() }
                },
                mNombre(l) {
                    const s = String(l.montant).replace(/\s/g, '').replace(',', '.');
                    const n = this.mMode === 'crypto' ? Number(s) : parseInt(s.replace(/\D/g, ''), 10);
                    return isFinite(n) && n > 0 ? n : 0;
                },
                mMontant(n) { return this.mMode === 'crypto' ? this.nb(Math.round(n * 1e6) / 1e6) + ' ' + this.mC().code : this.money(n) },
                /* L'adresse vérifiée par le serveur : valide ? (TRX : déjà activée ? USDT, BNB, SOL : le coût du réseau vers elle, et la rente Solana.) */
                mAdresseChangee(l) {
                    const a = String(l.adresse).trim(), c = this.mC(), code = c.code;
                    clearTimeout(this._mMinuteurs[l.id]);
                    const vide = () => { l.activee = null; l.reseau = null; l.rente = 0 };
                    if (a === '') { l.etat = ''; vide(); return }
                    const motif = ({ tron: 'T[1-9A-HJ-NP-Za-km-z]{33}', evm: '0x[0-9a-fA-F]{40}', sol: '[1-9A-HJ-NP-Za-km-z]{32,44}' })[c.famille || 'tron'];
                    const longueur = ({ tron: 34, evm: 42, sol: 44 })[c.famille || 'tron'];
                    if (!new RegExp('^' + motif + '$').test(a)) { l.etat = a.length >= longueur ? 'faux' : ''; vide(); return }
                    l.etat = 'verif';
                    this._mMinuteurs[l.id] = setTimeout(() => {
                        const q = code === 'TRX' ? '' : '&devise=' + encodeURIComponent(code) + '&montant=' + encodeURIComponent(this.mNombre(l) || c.minimum);
                        fetch(this.xr.routeAdresse + '?a=' + encodeURIComponent(a) + q, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                            .then((r) => r.ok ? r.json() : null)
                            .then((j) => {
                                if (String(l.adresse).trim() !== a || this.mC().code !== code) { return }
                                if (!j) { l.etat = code === 'TRX' ? 'ok' : 'reseau'; vide(); return }
                                if (!j.valide) {
                                    l.etat = 'faux'; vide();
                                    if (window.toast && j.interne) { window.toast('Cette adresse appartient à Tchin.', 'erreur') }
                                    if (window.toast && j.contrat) { window.toast('Cette adresse est un contrat, pas un portefeuille.', 'erreur') }
                                    return;
                                }
                                if (code !== 'TRX' && !(j.reseau > 0)) { l.etat = 'reseau'; vide(); return }
                                l.etat = 'ok'; l.activee = code === 'TRX' ? j.activee : null; l.reseau = code === 'TRX' ? null : j.reseau; l.rente = j.rente || 0;
                            })
                            .catch(() => { if (String(l.adresse).trim() === a) { l.etat = code === 'TRX' ? 'ok' : 'reseau' } });
                    }, 250);
                },
                /* Argent : le pays, le numéro, le réseau reconnu (ou choisi). */
                mPaysUemoa() { return this.wr.pays.filter((c) => c.zone === 'xof' && this.wPaysActif(c)) },
                mPays(l) { return this.wr.pays.find((c) => c.code === l.pays) || null },
                mNational(l) {
                    let d = String(l.tel).replace(/\D/g, '');
                    const c = this.mPays(l), plan = this.wr.numeros[l.pays];
                    const ind = String((c && c.dial) || '').replace(/\D/g, '');
                    if (ind && d.startsWith('00' + ind)) { d = d.slice(2 + ind.length) }
                    else if (ind && plan && d.startsWith(ind) && d.length > plan.longueur) { d = d.slice(ind.length) }
                    if (l.pays === 'BJ' && d.length === 8) { d = '01' + d }
                    return d;
                },
                /* « +229… » ou « 00229… » tapé : la ligne passe au Bénin toute seule. */
                mTelSaisie(l) {
                    const brut = String(l.tel).trim(), d = brut.replace(/\D/g, '');
                    if (!(brut.startsWith('+') || d.startsWith('00'))) { return }
                    const chiffres = d.startsWith('00') ? d.slice(2) : d;
                    const c = this.mPaysUemoa().find((x) => chiffres.startsWith(String(x.dial).replace(/\D/g, '')));
                    if (c && c.code !== l.pays) { l.pays = c.code; l.methode = null }
                },
                mMoyen(l) {
                    const c = this.mPays(l);
                    if (!c) { return null }
                    if (l.methode) { return c.moyens.find((m) => m.code === l.methode) || null }
                    const plan = this.wr.numeros[l.pays], d = this.mNational(l);
                    if (!plan || d.length !== plan.longueur) { return null }
                    for (const [code, o] of Object.entries(plan.operateurs || {})) {
                        if ((o.prefixes || []).some((x) => d.startsWith(x))) { return c.moyens.find((m) => m.code === code) || null }
                    }
                    return null;
                },
                mTelEtat(l) {
                    const plan = this.wr.numeros[l.pays], d = this.mNational(l);
                    if (!d) { return 'vide' }
                    if (!plan) { return d.length >= 6 ? 'ok' : 'court' }
                    if (d.length < plan.longueur) { return 'court' }
                    if (d.length > plan.longueur || (plan.fixes || []).some((x) => d.startsWith(x))) { return 'faux' }
                    const m = this.mMoyen(l);
                    if (!m || (plan.libres || []).includes(m.code)) { return 'ok' }
                    const op = (plan.operateurs || {})[m.code];
                    if (!op || (op.prefixes || []).some((x) => d.startsWith(x))) { return 'ok' }
                    return plan.portabilite ? 'ok' : 'faux';
                },
                /* Rouge : numéro faux, ou réseau qui ne verse pas. Sans texte (demandé). */
                mTelRouge(l) {
                    const e = this.mTelEtat(l), m = this.mMoyen(l), plan = this.wr.numeros[l.pays];
                    // Numéro complet sans réseau qui verse (ex. Orange CI coupé) : rouge, on touche la flèche pour en choisir un.
                    const complet = !!plan && this.mNational(l).length === plan.longueur;
                    return e === 'faux' || (e === 'ok' && ((!!m && !m.dispo) || (!m && complet)));
                },
                /* Les montants et les totaux. */
                /* Le montant saisi est débité ; le destinataire reçoit le reste, frais déduits. */
                mMin(l) { return this.mMode === 'crypto' ? this.mC().minimum : this.wr.min },
                mRecuMin(l) {
                    if (this.mMode === 'crypto') { return Math.max(this.mC().recuMinimum, l.rente || 0) }
                    const m = this.mMoyen(l);
                    return Math.max(this.wr.netMin, (m && m.min) || 0);
                },
                mMontantRouge(l) {
                    if (String(l.montant).trim() === '') { return false }
                    const n = this.mNombre(l);
                    if (n < this.mMin(l) || n > (this.mMode === 'crypto' ? 1000000 : this.wr.max)) { return true }
                    const connu = this.mMode === 'crypto' ? l.etat === 'ok' : !!this.mMoyen(l);
                    return connu && this.mRecuLigne(l) < this.mRecuMin(l);
                },
                /* Mobile Money : comme le serveur (EnvoisMultiples::planArgent). Chaque ligne prend
                   d'abord sur le solde du pays du numéro ; le manque, sur les plus gros autres soldes
                   (transfert entre soldes, mr.transfert %) ; puis les frais du réseau sur le reste. */
                mPlan() {
                    const reste = {}, pct = this.mr.transfert || 0, plan = {};
                    this.wr.pays.filter((c) => c.zone === 'xof' && c.solde > 0).forEach((c) => { reste[c.code] = c.solde });
                    const lignes = this.mLignes.map((l) => ({ l, n: this.mNombre(l), parts: {} }));
                    lignes.forEach((x) => { const p = Math.min(x.n, reste[x.l.pays] || 0); if (p > 0) { x.parts[x.l.pays] = p; reste[x.l.pays] -= p } });
                    lignes.forEach((x) => {
                        let manque = x.n - Object.values(x.parts).reduce((t, v) => t + v, 0);
                        while (manque > 0) {
                            const c = Object.keys(reste).filter((k) => reste[k] > 0).sort((a, b) => reste[b] - reste[a])[0];
                            if (!c) { break }
                            const p = Math.min(manque, reste[c]);
                            x.parts[c] = (x.parts[c] || 0) + p; reste[c] -= p; manque -= p;
                        }
                        let ft = 0;
                        Object.entries(x.parts).forEach(([c, v]) => { if (c !== x.l.pays) { ft += Math.ceil(v * pct / 100 - 1e-9) } });
                        const m = this.mMoyen(x.l), fr = m ? Math.ceil((x.n - ft) * m.frais - 1e-9) : 0;
                        plan[x.l.id] = ft + fr;
                    });
                    return plan;
                },
                mFraisLigne(l) {
                    const n = this.mNombre(l);
                    if (!n) { return 0 }
                    if (this.mMode === 'crypto') {
                        const c = this.mC();
                        if (c.code !== 'TRX') { return Math.round((Math.round(n * c.frais * 1e6) / 1e6 + (l.reseau || 0)) * 1e6) / 1e6 }
                        return Math.round((Math.max(Math.round(n * c.frais * 1e6) / 1e6, c.fraisMinimum || 0) + (c.reseauFixe || 0) + (l.etat === 'ok' && l.activee === false ? c.activation : 0)) * 1e6) / 1e6;
                    }
                    return this.mPlan()[l.id] || 0;
                },
                mRecuLigne(l) { const n = this.mNombre(l); return n ? Math.round((n - this.mFraisLigne(l)) * 1e6) / 1e6 : 0 },
                mNouvelles() { return this.mLignes.filter((l) => l.etat === 'ok' && l.activee === false).length },
                mTotal() { return Math.round(this.mLignes.reduce((t, l) => t + this.mNombre(l), 0) * 1e6) / 1e6 },
                mFrais() { return Math.round(this.mLignes.reduce((t, l) => t + this.mFraisLigne(l), 0) * 1e6) / 1e6 },
                mRecu() { return Math.max(0, Math.round((this.mTotal() - this.mFrais()) * 1e6) / 1e6) },
                mPaysDe(code) { return this.wr.pays.find((c) => c.code === code) || null },
                mDevisLigne(i) { return (this.mDevis && this.mDevis.lignes[i]) || { recu: 0, montant: 0 } },
                /* Le même montant dans la devise du marchand. Argent : seulement s'il n'a pas pris le
                   CFA ; TRON : sa devise, ou les francs CFA s'il a pris le CFA (cours du moment). */
                mConv(n) {
                    if (this.mMode === 'crypto') {
                        if (this.mC().code === 'TRX') { return this.crypto.xofParTrx && n ? this.cDevise(n) : '' }
                        const x = this.mC().xof || 0, t = this.crypto.taux[this.crypto.devise];
                        if (!n || !x) { return '' }
                        if (this.cCfa() || !t) { return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(n * x) + ' FCFA' }
                        return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: this.crypto.devise, currencyDisplay: 'narrowSymbol', maximumFractionDigits: 2 }).format(n * x * t);
                    }
                    return n ? this.aConversion(n) : '';
                },
                mDispo() { return this.wr.pays.filter((c) => c.zone === 'xof').reduce((t, c) => t + (c.solde || 0), 0) },
                mDispoMode() { return this.mMode === 'crypto' ? this.mC().solde : this.mDispo() },
                mCleLigne(l) { return this.mMode === 'crypto' ? (this.mC().famille === 'evm' ? String(l.adresse).trim().toLowerCase() : String(l.adresse).trim()) : l.pays + this.mNational(l) },
                mDoublon(l) { const k = this.mCleLigne(l); return k.length > 3 && this.mLignes.filter((x) => this.mCleLigne(x) === k).length > 1 },
                mLigneOk(l) {
                    const n = this.mNombre(l);
                    if (n < this.mMin(l) || this.mMontantRouge(l) || this.mDoublon(l) || this.mRecuLigne(l) < this.mRecuMin(l)) { return false }
                    if (this.mMode === 'crypto') { return l.etat === 'ok' }
                    const m = this.mMoyen(l);
                    return !!m && m.dispo && this.mTelEtat(l) === 'ok';
                },
                mPret() { return this.mLignes.length > 0 && this.mLignes.every((l) => this.mLigneOk(l)) && this.mTotal() <= this.mDispoMode() },
                /* Le résumé : le serveur calcule ce que reçoit chacun et les transferts entre soldes. */
                async mContinuer() {
                    if (!this.mPret() || this.mDevisEnCours) { return }
                    this.mLignes.forEach((l) => { l.choixPays = false; l.choixReseau = false });
                    this.mDevisEnCours = true;
                    try {
                        const r = await fetch(this.mr.routeDevis, {
                            method: 'POST', credentials: 'same-origin',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrf },
                            body: JSON.stringify({ genre: this.mMode, devise: this.mMode === 'crypto' ? this.mCode : null, lignes: this.mCharge() }),
                        });
                        const j = await r.json().catch(() => ({}));
                        if (!r.ok || !j.ok) { throw new Error(j.message && !j.errors ? j.message : ((j.errors && Object.values(j.errors)[0][0]) || 'Vérification impossible. Réessayez.')) }
                        this.mDevis = j;
                        this.mCle = (window.crypto && window.crypto.randomUUID) ? window.crypto.randomUUID() : (Date.now().toString(36) + Math.random().toString(36).slice(2) + Math.random().toString(36).slice(2));
                        this.mStep = 2;
                    } catch (e) {
                        if (window.toast) { window.toast(e.message, 'erreur') }
                    } finally {
                        this.mDevisEnCours = false;
                    }
                },
                mCharge() {
                    return this.mLignes.map((l) => this.mMode === 'crypto'
                        ? { adresse: String(l.adresse).trim(), montant: this.mNombre(l) }
                        : { pays: l.pays, methode: this.mMoyen(l).code, telephone: this.mNational(l), montant: this.mNombre(l) });
                },
                mLibelle(l) {
                    if (this.mMode === 'crypto') { return this.court(String(l.adresse).trim()) }
                    const c = this.mPays(l), m = this.mMoyen(l);
                    return (c ? c.dial + ' ' : '') + this.mNational(l) + (m ? ' · ' + m.name : '');
                },
                mLibelleSuivi(l) {
                    if (!this.mLot || this.mLot.genre === 'crypto') { return l.libelle }
                    const c = this.wr.pays.find((x) => x.code === l.pays), m = c ? c.moyens.find((x) => x.code === l.methode) : null;
                    return (c ? c.dial + ' ' : '') + l.libelle + (m ? ' · ' + m.name : '');
                },
                mResume() {
                    if (!this.mLot) { return '' }
                    const r = this.mLot.resultat || {}, n = this.mLot.nb;
                    if (this.mLot.statut === 'termine') {
                        return (r.reussis || 0) + ' envoyé' + ((r.reussis || 0) > 1 ? 's' : '') + (r.echoues ? ' · ' + r.echoues + ' remboursé' + (r.echoues > 1 ? 's' : '') : '') + (r.operateur ? ' · ' + r.operateur + ' chez l’opérateur' : '') + ' sur ' + n;
                    }
                    const faits = (this.mLot.lignes || []).filter((l) => l.statut !== 'attente' && l.statut !== 'en_cours').length;
                    return faits + ' / ' + n + ' · ne fermez pas cette fenêtre';
                },
                /* Avec le Tchin PIN (ou la biométrie) depuis le 2 oct. 2026 : appelé par le clavier (rpEnvoyer). */
                async mEnvoyer(conf) {
                    if (this.mEnvoi) { return { ok: false } }
                    this.mEnvoi = true;
                    const lignes = this.mCharge();
                    try {
                        const r = await fetch(this.mr.route, {
                            method: 'POST', credentials: 'same-origin',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrf },
                            body: JSON.stringify(Object.assign({ genre: this.mMode, devise: this.mMode === 'crypto' ? this.mCode : null, cle: this.mCle, lignes,
                                recu: this.mMode === 'crypto' && this.mDevis ? this.mDevis.recu : null }, conf || {})),
                        });
                        const j = await r.json().catch(() => ({}));
                        if (!r.ok || !j.ok) {
                            if (r.status === 422 && !j.pin) { this.mCle = ''; this.mStep = 1 }
                            return { ok: false, pin: !!j.pin, message: j.message && !j.errors ? j.message : ((j.errors && Object.values(j.errors)[0][0]) || 'L’envoi n’a pas pu être lancé. Réessayez.') };
                        }
                        this.mLot = j; this.mStep = 3; this.mArriere = false;
                        this.mMemoriser(); this.mSuivre(); this.mApres();
                        return { ok: true };
                    } catch (e) {
                        return { ok: false, message: 'Connexion impossible. Vérifiez votre connexion et réessayez.' };
                    } finally {
                        this.mEnvoi = false;
                    }
                },
                mSuivre() {
                    clearInterval(this._mSuivi);
                    this._mProgres = Date.now(); this._mOrdre = null;
                    this._mSuivi = setInterval(() => this.mVerifier(), 2500);
                },
                mVerifier() {
                    if (!this.mLot || this.mLot.statut === 'termine') { clearInterval(this._mSuivi); return }
                    if (this._mEnCours) { return }
                    this._mEnCours = true;
                    fetch(this.mr.routeEtat.replace('00000000-0000-0000-0000-000000000000', encodeURIComponent(this.mLot.jeton)), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                        .then((r) => { if (r.status === 404) { this.mOublier(); clearInterval(this._mSuivi); this.mArriere = true; return null } return r.ok ? r.json() : null })
                        .then((j) => { if (j) { this.mLot = j; this.mApres() } })
                        .catch(() => {})
                        .finally(() => { this._mEnCours = false });
                },
                /* Suit la ligne en cours (la fenêtre la garde en vue) ; à la fin, se ferme toute seule. */
                mApres() {
                    const l = (this.mLot.lignes || []).find((x) => x.statut === 'en_cours');
                    const ordre = l ? l.ordre : null;
                    if (ordre !== this._mOrdre) {
                        this._mOrdre = ordre; this._mProgres = Date.now();
                        this.$nextTick(() => { const b = this.$refs.mChaine, e = b && ordre ? b.querySelector('[data-ordre="' + ordre + '"]') : null; if (e) { e.scrollIntoView({ block: 'nearest', behavior: 'smooth' }) } });
                    } else if (Date.now() - this._mProgres > 180000) {
                        this.mArriere = true; // rien ne bouge depuis 3 minutes : on peut laisser finir en arrière-plan
                    }
                    if (this.mLot.statut === 'termine') {
                        clearInterval(this._mSuivi); this.mOublier();
                        if (navigator.vibrate) { navigator.vibrate(30) }
                        setTimeout(() => this.dActualiser(), 3000);
                    }
                },
                mMemoriser() { try { localStorage.setItem('tchin_lot_en_cours', JSON.stringify({ t: Date.now(), l: this.mLot })) } catch (_) {} },
                mOublier() { try { localStorage.removeItem('tchin_lot_en_cours') } catch (_) {} },
                mReprendre(x) { this.mOpen = true; this.mMode = x.l.genre; this.mCode = x.l.devise || 'TRX'; this.mStep = 3; this.mLot = x.l; this.mSuivre(); this.mVerifier() },
                mTauxLive() {
                    clearInterval(this._mTaux);
                    const lire = () => {
                        if (!this.mOpen || this.mMode !== 'crypto') { clearInterval(this._mTaux); return }
                        fetch(this.crypto.routeTaux, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                            .then((r) => r.ok ? r.json() : null)
                            .then((j) => { if (j && j.xofParTrx) { this.crypto.xofParTrx = j.xofParTrx; this.crypto.taux = j.taux || this.crypto.taux } if (j) { (this.xr.cryptos || []).forEach((c) => { const v = c.code === 'TRX' ? j.xofParTrx : (c.code === 'USDT' ? (j.xofParUsdt || (j.cryptos || {}).USDT) : (j.cryptos || {})[c.code]); if (v) { c.xof = v } }) } })
                            .catch(() => {});
                    };
                    lire();
                    this._mTaux = setInterval(lire, 30000);
                },
                openRetrait() {
                    if (this.retraitDansEcran()) { return false }
                    this.rFinArreter(); this.rp.ouvert = false;
                    this.reseauxLire(); this.rOpen = true; this.rMode = null; this.rStep = 1; this.rFrom = ''; this.rAmount = ''; this.rRecv = ''; this.rMethod = ''; this.rPhone = ''; this.xReset(); this.wReset();
                    return true;
                },
                /* Fermer la fenêtre : pas pendant la vérification du code, ni pendant la fin animée. */
                rFermer() { if (this.rp.attente || this.rFin) { return } this.rp.ouvert = false; this.rOpen = false },

                /* ----- Le Tchin PIN (ou la biométrie) avant chaque retrait (30 sept. 2026) -----
                   « Retirer » ouvre le clavier ; le serveur vérifie le code (ou la signature de
                   l'appareil sur CE retrait) avant de lancer quoi que ce soit. Pas encore de PIN :
                   il le crée (deux fois), et ce code confirme le retrait. */
                rpCfg: Object.assign({ defini: false, creer: '', uid: 0 }, (opts && opts.pinRetrait) || {}),
                rp: { ouvert: false, mode: 'saisir', etape: 1, code: '', premier: '', etat: '', attente: false, sorte: '', bio: false, parBio: false, message: '', secoue: false },
                rNouvelleCle() { return (window.crypto && window.crypto.randomUUID) ? window.crypto.randomUUID() : (Date.now().toString(36) + Math.random().toString(36).slice(2) + Math.random().toString(36).slice(2)) },
                rConfirmer(sorte) {
                    // Déplacer et le multi-envoi aussi (2 oct. 2026, demandé).
                    const pret = { argent: () => this.wPret() && !this.wEnvoi, crypto: () => this.xPret() && !this.xEnvoi,
                        deplacer: () => this.vPret() && !this.vEnvoi, multi: () => this.mStep === 2 && !!this.mDevis && !this.mEnvoi }[sorte];
                    if (!pret || !pret()) { return }
                    if (sorte === 'argent' && !this.wCle) { this.wCle = this.rNouvelleCle() }
                    if (sorte === 'crypto' && !this.xCle) { this.xCle = this.rNouvelleCle() }
                    if (sorte === 'deplacer' && !this.vCle) { this.vCle = this.rNouvelleCle() }
                    if (sorte === 'multi' && !this.mCle) { this.mCle = this.rNouvelleCle() }
                    const saisir = !!this.rpCfg.defini;
                    const bio = saisir && !!(window.tchinBio && window.tchinBio.cle(this.rpCfg.uid));
                    this.rp = { ouvert: true, mode: saisir ? 'saisir' : 'creer', etape: 1, code: '', premier: '', etat: '', attente: false, sorte, bio, parBio: false, message: '', secoue: false };
                    this.dPrecharger();
                    // Cet appareil a la biométrie : elle se propose d'elle-même (le clavier reste là).
                    if (bio) { setTimeout(() => this.rpBio(), 400) }
                },
                rpQuoi() { return { deplacer: 'le déplacement', multi: 'l’envoi' }[this.rp.sorte] || 'le retrait' },
                rpLibelle() { return { deplacer: 'Déplacer', multi: 'Multi-envoi' }[this.rp.sorte] || 'Retrait' },
                rpResume() {
                    if (this.rp.sorte === 'deplacer') { const de = this.vPays(this.vDe), vers = this.vPays(this.vVers); return this.money(this.vNombre()) + ' · ' + (de ? de.name : '') + ' → ' + (vers ? vers.name : '') }
                    if (this.rp.sorte === 'multi') { const n = this.mLignes.length; return n + ' destinataire' + (n > 1 ? 's' : '') + ' · ' + this.mMontant(this.mDevis ? this.mDevis.total : this.mTotal()) }
                    if (this.rp.sorte === 'argent') { const m = this.wMoyenChoisi(); return this.money(this.wNombre()) + ' · ' + ((m && m.name) || '') }
                    return this.xu(this.xNombre()) + ' · ' + this.court(String(this.xAdresse).trim());
                },
                /* Les champs du retrait : les mêmes pour le défi biométrique et pour le retrait. */
                rpCorps() {
                    if (this.rp.sorte === 'deplacer') { return { from: this.vDe, to: this.vVers, amount: this.vNombre(), cle: this.vCle } }
                    if (this.rp.sorte === 'multi') { return { genre: this.mMode, devise: this.mMode === 'crypto' ? this.mCode : null, cle: this.mCle, lignes: this.mCharge() } }
                    if (this.rp.sorte === 'argent') {
                        const m = this.wMoyenChoisi();
                        return { source: this.wSource.code, reception: this.wRecv.code, methode: m.code, telephone: this.wNational(), montant: this.wNombre(), cle: this.wCle };
                    }
                    return { devise: this.xC().code, montant: this.xNombre(), adresse: String(this.xAdresse).trim(), cle: this.xCle,
                        memo: this.xC().famille === 'ton' && String(this.xMemo || '').trim() ? String(this.xMemo).trim() : null };
                },
                async rpPoster(url, corps) {
                    const r = await fetch(url, {
                        method: 'POST', credentials: 'same-origin',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrf },
                        body: JSON.stringify(corps),
                    });
                    return { r, j: await r.json().catch(() => ({})) };
                },
                rpFaible(p) {
                    if (new Set(p.split('')).size === 1) { return true }
                    let monte = true, descend = true;
                    for (let i = 1; i < p.length; i++) {
                        monte = monte && Number(p[i]) === (Number(p[i - 1]) + 1) % 10;
                        descend = descend && Number(p[i]) === (Number(p[i - 1]) + 9) % 10;
                    }
                    return monte || descend;
                },
                rpTouche(k) {
                    const p = this.rp;
                    if (p.attente || p.etat) { return }
                    if (k === 'eff') { p.code = p.code.slice(0, -1); return }
                    if (p.code.length >= 6) { return }
                    p.code += k; p.message = '';
                    if (navigator.vibrate) { navigator.vibrate(8) }
                    if (p.code.length === 6) { setTimeout(() => this.rpComplet(), 180) }
                },
                rpRefuser(message, ensuite) {
                    const p = this.rp;
                    p.etat = 'erreur'; p.message = message; p.secoue = false;
                    this.$nextTick(() => { p.secoue = true });
                    if (navigator.vibrate) { navigator.vibrate([40, 40, 40]) }
                    setTimeout(() => { p.etat = ''; p.code = ''; p.secoue = false; if (ensuite) { ensuite() } }, 750);
                },
                async rpComplet() {
                    const p = this.rp;
                    if (p.mode === 'saisir') { return this.rpEnvoyer({ pin: p.code }) }
                    if (p.etape === 1) {
                        if (this.rpFaible(p.code)) { return this.rpRefuser('Trop facile à deviner : évitez les suites et les chiffres répétés.') }
                        p.premier = p.code; p.code = ''; p.etape = 2;
                        return;
                    }
                    if (p.code !== p.premier) { return this.rpRefuser('Les deux codes ne sont pas les mêmes. Recommencez.', () => { p.premier = ''; p.etape = 1 }) }
                    p.attente = true;
                    let res = null;
                    try { res = await this.rpPoster(this.rpCfg.creer, { pin: p.premier, confirmation: p.code }) } catch (_) {}
                    p.attente = false;
                    if (!res || !res.r.ok || !res.j.ok) {
                        return this.rpRefuser((res && res.j && res.j.message) || 'Connexion impossible. Réessayez.', () => { p.premier = ''; p.etape = 1 });
                    }
                    this.rpCfg.defini = true;
                    // Le code qu'il vient de choisir confirme ce retrait.
                    return this.rpEnvoyer({ pin: p.premier });
                },
                _rpBioEnCours: false,
                async rpBio() {
                    if (this._rpBioEnCours) { return }
                    this._rpBioEnCours = true;
                    try { return await this.rpBioFaire() } finally { this._rpBioEnCours = false }
                },
                async rpBioFaire() {
                    const p = this.rp;
                    if (!p.ouvert || !p.bio || p.attente || p.etat || p.mode !== 'saisir' || p.code.length) { return }
                    let d = null;
                    const route = { argent: this.wr.routeDefi, crypto: this.xr.routeDefi, deplacer: this.vRouteDefi, multi: this.mr.routeDefi }[p.sorte];
                    try { d = (await this.rpPoster(route, this.rpCorps())).j } catch (_) {}
                    if (!d || !d.ok || !d.options) { if (window.toast) { window.toast('La biométrie n’est pas disponible. Tapez votre Tchin PIN.', 'erreur') } return }
                    let signe = null;
                    try { signe = await window.tchinBio.confirmer(d.options) } catch (e) {
                        // Annulée (ou une autre demande en cours) : le clavier est là. Autre chose : on le dit.
                        if ((!e || ['NotAllowedError', 'AbortError', 'InvalidStateError'].indexOf(e.name) < 0) && window.toast) { window.toast('Biométrie impossible sur cet appareil. Tapez votre Tchin PIN.', 'erreur') }
                        return;
                    }
                    if (!this.rp.ouvert || this.rp.attente) { return }
                    p.parBio = true;
                    return this.rpEnvoyer({ pin: 'biometrie', bio: signe });
                },
                async rpEnvoyer(conf) {
                    const p = this.rp;
                    p.attente = true; p.message = '';
                    const res = (await ({ argent: () => this.wEnvoyer(conf), crypto: () => this.xEnvoyer(conf), deplacer: () => this.vEnvoyer(conf), multi: () => this.mEnvoyer(conf) }[p.sorte])()) || {};
                    p.attente = false;
                    if (res.ok) { p.etat = 'ok'; setTimeout(() => { this.rp.ouvert = false; this.rp.etat = '' }, 350); return }
                    if (res.pin) { return this.rpRefuser(res.message || 'Tchin PIN incorrect.') }
                    // Autre refus (solde, limite, réseau…) : le clavier se ferme, la raison s'affiche.
                    this.rp.ouvert = false;
                    if (res.message && window.toast) { window.toast(res.message, 'erreur') }
                },
                rpFermer() { if (!this.rp.attente) { this.rp.ouvert = false; this.rp.code = ''; this.rp.etat = '' } },
                /* Sur ordinateur : les chiffres du clavier, Retour arrière, Échap. */
                rpClavier(e) {
                    if (!this.rp.ouvert || e.ctrlKey || e.metaKey || e.altKey) { return }
                    const t = e.target;
                    if (t && (t.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(t.tagName || ''))) { return }
                    if (/^[0-9]$/.test(e.key)) { e.preventDefault(); this.rpTouche(e.key) }
                    else if (e.key === 'Backspace') { e.preventDefault(); this.rpTouche('eff') }
                    else if (e.key === 'Escape') { e.preventDefault(); this.rpFermer() }
                },

                /* ----- La fin d'un retrait réussi (30 sept. 2026) : l'animation du dépôt (envoi.json),
                   ce qui est parti, puis la page s'actualise (dans l'écran : la grande page). ----- */
                rFin: null, _rAnim: null,
                rFinir(f) {
                    this.rp.ouvert = false; this.rFin = f;
                    if (navigator.vibrate) { navigator.vibrate(30) }
                    this.$nextTick(() => this.rAnimer());
                    setTimeout(() => this.dActualiser(), 4700);
                },
                rAnimer() {
                    const el = this.$refs.rAnim;
                    if (!el) { return }
                    try { if (this._rAnim) { this._rAnim.destroy() } } catch (_) {}
                    this._rAnim = null; el.innerHTML = '';
                    this.dLottie().then((lottie) => {
                        if (!lottie || !this.rFin) { return }
                        this._rAnim = lottie.loadAnimation({ container: el, renderer: 'svg', loop: false, autoplay: true, path: ANIM_ENVOI });
                    }).catch(() => {});
                },
                rFinArreter() {
                    try { if (this._rAnim) { this._rAnim.destroy() } } catch (_) {}
                    this._rAnim = null; this.rFin = null;
                    if (this.$refs.rAnim) { this.$refs.rAnim.innerHTML = '' }
                },

                /* ----- Retrait Mobile Money (App\Services\RetraitsArgent) -----
                   Le solde → le pays où recevoir → le numéro (le réseau est reconnu par
                   ses premiers chiffres ; on peut en choisir un autre) et le montant.
                   Les frais sont PRIS DANS le montant. Le serveur fait le reste ; la
                   fenêtre suit, puis la page s'actualise (réussi ou non). */
                wr: Object.assign({ pays: [], min: 500, max: 1500000, netMin: 200, transfert: 0, numeros: {} }, (opts && opts.retraitArgent) || {}),
                wStep: 1, wSource: null, wRecv: null, wMoyen: null, wManuel: false, wChoix: false, wTel: '', wMontant: '',
                wTelTouche: false, wMontantTouche: false, wEnvoi: false, wCle: '', wRetrait: null, _wSuivi: null, _wEnCours: false, _wEcoute: false, wEnvol: false,
                wReset() {
                    this.wStep = 1; this.wSource = null; this.wRecv = null; this.wMoyen = null; this.wManuel = false; this.wChoix = false;
                    this.wTel = ''; this.wMontant = ''; this.wTelTouche = false; this.wMontantTouche = false; this.wEnvoi = false; this.wCle = ''; this.wRetrait = null; this.wEnvol = false;
                    clearInterval(this._wSuivi);
                },
                wDestinations(p) { const s = p || this.wSource; return s ? this.wr.pays.filter((c) => c.zone === s.zone) : [] },
                wPaysActif(c) { return (c.moyens || []).some((m) => m.dispo) },
                wSourceActive(p) { return p.solde >= this.wr.min && this.wDestinations(p).some((c) => this.wPaysActif(c)) },
                wChoisirSource(p) {
                    if (!this.wSourceActive(p)) { return }
                    this.wSource = p; this.wRecv = null; this.wMoyen = null; this.wManuel = false; this.wChoix = false;
                    const actifs = this.wDestinations(p).filter((c) => this.wPaysActif(c));
                    if (actifs.length === 1) { this.wChoisirRecv(actifs[0]) } else { this.wStep = 2 }
                },
                wChoisirRecv(c) {
                    if (!this.wPaysActif(c)) { return }
                    this.wRecv = c; this.wMoyen = null; this.wManuel = false; this.wChoix = false; this.wTelTouche = false;
                    // Le dernier numéro utilisé pour ce pays, gardé sur l'appareil.
                    try { this.wTel = localStorage.getItem('tchin_retrait_tel_' + c.code) || '' } catch (_) { this.wTel = '' }
                    this.wStep = 3;
                },
                wCroisee() { return !!(this.wSource && this.wRecv && this.wSource.code !== this.wRecv.code) },
                wPlan() { return this.wRecv ? this.wr.numeros[this.wRecv.code] : null },
                wNational() {
                    let d = String(this.wTel).replace(/\D/g, '');
                    const ind = String((this.wRecv && this.wRecv.dial) || '').replace(/\D/g, '');
                    const plan = this.wPlan();
                    if (ind && d.startsWith('00' + ind)) { d = d.slice(2 + ind.length) }
                    else if (ind && plan && d.startsWith(ind) && d.length > plan.longueur) { d = d.slice(ind.length) }
                    if (this.wRecv && this.wRecv.code === 'BJ' && d.length === 8) { d = '01' + d }
                    return d;
                },
                /* Le réseau d'après les premiers chiffres du numéro (plan de numérotation). */
                wDetecte() {
                    const plan = this.wPlan(), d = this.wNational();
                    if (!plan || d.length !== plan.longueur) { return null }
                    for (const [code, o] of Object.entries(plan.operateurs || {})) {
                        if ((o.prefixes || []).some((x) => d.startsWith(x))) {
                            return (this.wRecv.moyens || []).find((m) => m.code === code) || null;
                        }
                    }
                    return null;
                },
                wMoyenChoisi() { return this.wManuel && this.wMoyen ? this.wMoyen : this.wDetecte() },
                wChoisirMoyen(m) { if (!m.dispo) { return } this.wMoyen = m; this.wManuel = true; this.wChoix = false },
                /* vide · court · faux · ok */
                wTelEtat() {
                    const plan = this.wPlan(), d = this.wNational();
                    if (!d) { return 'vide' }
                    if (!plan) { return d.length >= 6 ? 'ok' : 'court' }
                    if (d.length < plan.longueur) { return 'court' }
                    if (d.length > plan.longueur || (plan.fixes || []).some((x) => d.startsWith(x))) { return 'faux' }
                    const m = this.wMoyenChoisi();
                    if (!m || (plan.libres || []).includes(m.code)) { return 'ok' }
                    const op = (plan.operateurs || {})[m.code];
                    if (!op || (op.prefixes || []).some((x) => d.startsWith(x))) { return 'ok' }
                    // Choisi à la main, pas le réseau du numéro : possible seulement là où les numéros se portent.
                    return plan.portabilite ? 'ok' : 'faux';
                },
                wTelRouge() {
                    const e = this.wTelEtat(), m = this.wMoyenChoisi();
                    return e === 'faux' || (this.wTelTouche && e === 'court') || (e === 'ok' && !!m && !m.dispo);
                },
                wLibelleTel() {
                    const m = this.wMoyenChoisi();
                    if (!m) { return this.wTelEtat() === 'ok' ? 'Touchez le logo pour choisir le réseau' : 'Numéro qui reçoit' }
                    if (!m.dispo) { return m.name + ' : retraits interrompus' }
                    return this.wManuel ? 'Numéro ' + m.name : 'Numéro ' + m.name + ' reconnu';
                },
                wNombre() { const n = parseInt(String(this.wMontant).replace(/\D/g, ''), 10); return isFinite(n) ? n : 0 },
                wMax() { this.wMontant = String(Math.min(this.wSource ? this.wSource.solde : 0, this.wr.max)); this.wMontantTouche = true },
                /* Comme le serveur (RetraitsArgent::demander) : vers un autre pays, le transfert entre
                   soldes d'abord (tarif de l'admin), puis les frais du réseau sur le reste. */
                wFraisTransfert() { return this.wCroisee() ? Math.ceil(this.wNombre() * (this.wr.transfert || 0) / 100 - 1e-9) : 0 },
                wFrais() { const m = this.wMoyenChoisi(); return m ? Math.ceil((this.wNombre() - this.wFraisTransfert()) * m.frais - 1e-9) : 0 },
                wNet() { return this.wNombre() - this.wFraisTransfert() - this.wFrais() },
                wValideMontant() { const n = this.wNombre(); return !!this.wSource && n >= this.wr.min && n <= Math.min(this.wSource.solde, this.wr.max) },
                /* Ce que le numéro doit recevoir au moins : 200 F, ou plus selon le réseau (Djamo, Orange Mali : 500 F). */
                wNetMin() { const m = this.wMoyenChoisi(); return Math.max(this.wr.netMin, (m && m.min) || 0) },
                wMontantRouge() {
                    if (String(this.wMontant).trim() === '') { return false }
                    const n = this.wNombre();
                    return (!!this.wSource && n > this.wSource.solde) || n > this.wr.max || (this.wMontantTouche && n < this.wr.min)
                        || (this.wValideMontant() && !!this.wMoyenChoisi() && this.wNet() < this.wNetMin());
                },
                wPret() {
                    const m = this.wMoyenChoisi();
                    return !!(this.wSource && this.wRecv && m && m.dispo && this.wTelEtat() === 'ok' && this.wValideMontant() && this.wNet() >= this.wNetMin());
                },
                /* Envoie le retrait avec sa confirmation (Tchin PIN ou biométrie, rConfirmer) ;
                   renvoie { ok } ou { ok: false, pin, message } au clavier. */
                async wEnvoyer(conf) {
                    if (!this.wPret() || this.wEnvoi) { return { ok: false } }
                    this.wEnvoi = true;
                    // Une clé par demande : un double appui, ou un réseau qui coupe, n'envoie jamais deux fois.
                    if (!this.wCle) { this.wCle = this.rNouvelleCle() }
                    const m = this.wMoyenChoisi();
                    try {
                        const r = await fetch(this.wr.route, {
                            method: 'POST', credentials: 'same-origin',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrf },
                            body: JSON.stringify(Object.assign({ source: this.wSource.code, reception: this.wRecv.code, methode: m.code, telephone: this.wNational(), montant: this.wNombre(), cle: this.wCle }, conf || {})),
                        });
                        const j = await r.json().catch(() => ({}));
                        if (!r.ok || !j.ok) {
                            if (r.status === 422 && !j.pin) { this.wCle = '' }
                            return { ok: false, pin: !!j.pin, message: j.message && !j.errors ? j.message : ((j.errors && Object.values(j.errors)[0][0]) || 'Le retrait n’a pas pu être lancé. Réessayez.') };
                        }
                        try { localStorage.setItem('tchin_retrait_tel_' + this.wRecv.code, String(this.wTel).trim()) } catch (_) {}
                        this.wRetrait = Object.assign({}, j, { img: m.img, reseau: m.name, dial: this.wRecv.dial, source: this.wSource.name, recv: this.wRecv.name });
                        this.wStep = 4; this.wCle = '';
                        this.wMemoriser(); this.wSuivre(); this.wApres(j);
                        return { ok: true };
                    } catch (e) {
                        return { ok: false, message: 'Connexion impossible. Vérifiez votre connexion et réessayez.' };
                    } finally {
                        this.wEnvoi = false;
                    }
                },
                wMessage() {
                    const w = this.wRetrait || {};
                    if (w.attente) { return (w.reseau || 'L’opérateur') + ' traite le versement. Vous pouvez fermer : vous serez prévenu dès qu’il est terminé.' }
                    if (w.etape === 'transfert') { return 'Nous déplaçons l’argent de votre solde ' + (w.source || '') + ' vers ' + (w.recv || '') + ', puis ' + (w.reseau || 'l’opérateur') + ' crédite le numéro.' }
                    return (w.reseau || 'L’opérateur') + ' crédite le numéro. En général, moins d’une minute.';
                },
                wApres(j) {
                    if (j.statut === 'reussi') {
                        clearInterval(this._wSuivi); this.wOublier();
                        const w = this.wRetrait || {};
                        this.rFinir({ sous: (w.reseau || 'Mobile Money') + ' · ' + (w.dial || '') + ' ' + (w.telephone || ''), envoye: this.money(w.net), retire: this.money(w.montant) });
                    } else if (j.statut === 'echoue') {
                        clearInterval(this._wSuivi); this.wOublier();
                        setTimeout(() => window.location.reload(), 4500);
                    }
                },
                wSuivre() {
                    clearInterval(this._wSuivi);
                    this._wSuivi = setInterval(() => this.wVerifier(), 3000);
                    if (!this._wEcoute) {
                        this._wEcoute = true;
                        document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'visible') { this.wVerifier() } });
                    }
                },
                wVerifier() {
                    if (!this.rOpen || this.rMode !== 'argent' || this.wStep !== 4 || !this.wRetrait || this.wRetrait.statut !== 'en_cours') { clearInterval(this._wSuivi); return }
                    if (this._wEnCours) { return }
                    this._wEnCours = true;
                    fetch(this.wr.routeEtat.replace('00000000-0000-0000-0000-000000000000', encodeURIComponent(this.wRetrait.jeton)), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                        .then((r) => { if (r.status === 404) { this.wOublier(); clearInterval(this._wSuivi); return null } return r.ok ? r.json() : null })
                        .then((j) => {
                            if (!j || !this.wRetrait) { return }
                            this.wRetrait = Object.assign({}, this.wRetrait, j); this.wMemoriser(); this.wApres(j);
                        })
                        .catch(() => {})
                        .finally(() => { this._wEnCours = false });
                },
                wMemoriser() { try { if (this.wRetrait && this.wRetrait.statut === 'en_cours') { localStorage.setItem('tchin_retrait_en_cours', JSON.stringify({ t: Date.now(), r: this.wRetrait })) } } catch (_) {} },
                wOublier() { try { localStorage.removeItem('tchin_retrait_en_cours') } catch (_) {} },
                wReprendre(x) { if (this.retraitDansEcran()) { return } this.rOpen = true; this.rMode = 'argent'; this.wStep = 4; this.wRetrait = x.r; this.wSuivre(); this.wVerifier() },
                /* ----- Retrait en TRON (App\Services\RetraitsCrypto) -----
                   Il dit combien de TRX il retire de son solde ; les frais sont pris
                   DEDANS ; une adresse jamais activée coûte 1,1 TRX de plus (réseau).
                   Tchin signe et envoie tout seul ; la fenêtre suit jusqu'au bloc. */
                xr: Object.assign({ actif: false, cryptos: [], solde: 0, minimum: 5, recuMinimum: 1, frais: 0.01, fraisMinimum: 0, reseau: 0.2814, activation: 1.155, recentes: [] }, (opts && opts.retraitCrypto) || {}),
                rMode: null, xStep: 1, xCode: 'TRX', xMontant: '', xAdresse: '', xMemo: '', xTouche: false, xAdr: { etat: '', activee: null, reseau: null, rente: 0 }, xEnvoi: false,
                xCle: '', xRetrait: null, xInjecte: '', xEnvol: false,
                _xAdrMinuteur: null, _xAdrJeton: 0, _xSuivi: null, _xEnCours: false, _xTaux: null,
                /* ----- Les 4 cryptos (2 oct. 2026) : USDT, TRX, BNB, SOL ----- */
                xC() {
                    const l = this.xr.cryptos || [];
                    return l.find((c) => c.code === this.xCode) || l.find((c) => c.code === 'TRX') || { code: 'TRX', nom: 'TRON', reseau: 'TRON', famille: 'tron', solde: this.xr.solde, minimum: this.xr.minimum, recuMinimum: this.xr.recuMinimum, frais: this.xr.frais, fraisMinimum: this.xr.fraisMinimum, reseauFixe: this.xr.reseau, activation: this.xr.activation, placeholder: 'T…', explorateur: 'Tronscan', xof: this.crypto.xofParTrx, recentes: this.xr.recentes, logo: '', actif: this.xr.actif };
                },
                xCryptosOuvertes() { return (this.xr.cryptos || []).filter((c) => c.actif) },
                xCryptoPossible(c) { return !!c.actif && c.solde >= c.minimum },
                xu(n) { return this.nb(n) + ' ' + this.xC().code },
                xFcfa(n) { return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(n * (this.xC().xof || 0)) + ' FCFA' },
                xDevise(n) {
                    const t = this.crypto.taux[this.crypto.devise];
                    if (this.cCfa() || !t) { return this.xFcfa(n) }
                    return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: this.crypto.devise, currencyDisplay: 'narrowSymbol', maximumFractionDigits: 2 }).format(n * (this.xC().xof || 0) * t);
                },
                /* Le bouton « Crypto » : le choix de la crypto, ou directement la seule ouverte. */
                xOuvrir() {
                    const l = this.xCryptosOuvertes();
                    if (!l.length) { return }
                    this.rMode = 'crypto'; this.xTauxLive();
                    if (l.length === 1) { this.xChoisirCrypto(l[0].code) } else { this.xStep = 0 }
                },
                xChoisirCrypto(code) {
                    const c = (this.xr.cryptos || []).find((x) => x.code === code);
                    if (!c || !this.xCryptoPossible(c)) { return }
                    this.xCode = code; this.xMontant = ''; this.xAdresse = ''; this.xMemo = ''; this.xTouche = false;
                    this.xAdr = { etat: '', activee: null, reseau: null, rente: 0 }; this._xAdrJeton++;
                    this.xStep = 1; this.xDetecterPortefeuille();
                },
                xRetourChoix() { if (this.xCryptosOuvertes().length > 1) { this.xStep = 0 } else { this.rMode = null } },
                xReset() {
                    this.xStep = 1; this.xCode = 'TRX'; this.xMontant = ''; this.xAdresse = ''; this.xMemo = ''; this.xTouche = false; this.xAdr = { etat: '', activee: null, reseau: null, rente: 0 };
                    this.xEnvoi = false; this.xRetrait = null; this.xEnvol = false; clearInterval(this._xSuivi);
                },
                xNombre() { const n = Number(String(this.xMontant).replace(/\s/g, '').replace(',', '.')); return isFinite(n) ? n : 0 },
                xMax() { this.xMontant = String(this.xC().solde); this.xTouche = true },
                xFrais() { return Math.round(Math.max(this.xNombre() * this.xC().frais, this.xC().fraisMinimum || 0) * 1e6) / 1e6 },
                xActivation() { return this.xC().code === 'TRX' && this.xAdr.etat === 'ok' && this.xAdr.activee === false ? (this.xC().activation || 0) : 0 },
                // Le réseau + 5 % : fixe pour le TRX (0,2814), sinon le devis de l'adresse (mesuré par le serveur).
                xReseau() { return this.xC().code === 'TRX' ? (this.xC().reseauFixe || 0) : (this.xAdr.reseau || 0) },
                xReseauConnu() { return this.xC().code === 'TRX' || this.xAdr.reseau > 0 },
                xRente() { return this.xAdr.rente || 0 },
                xRecu() { return Math.round((this.xNombre() - this.xFrais() - this.xReseau() - this.xActivation()) * 1e6) / 1e6 },
                xValideMontant() { const n = this.xNombre(); return n >= this.xC().minimum && n <= this.xC().solde },
                xMontantRouge() {
                    if (String(this.xMontant).trim() === '') { return false }
                    const n = this.xNombre();
                    return n > this.xC().solde || (this.xTouche && n < this.xC().minimum)
                        || (this.xValideMontant() && this.xReseauConnu() && this.xRecu() < Math.max(this.xC().recuMinimum, this.xRente()));
                },
                xAdresseRouge() { return this.xAdr.etat === 'faux' },
                xPret() { return this.xValideMontant() && this.xAdr.etat === 'ok' && this.xReseauConnu() && this.xRecu() >= Math.max(this.xC().recuMinimum, this.xRente()) },
                /* La forme d'une adresse du réseau de la crypto choisie. */
                xMotif() { return ({ tron: 'T[1-9A-HJ-NP-Za-km-z]{33}', evm: '0x[0-9a-fA-F]{40}', sol: '[1-9A-HJ-NP-Za-km-z]{32,44}' })[this.xC().famille || 'tron'] },
                xExtraire(t) { const m = String(t || '').match(new RegExp(this.xMotif())); return m ? m[0] : '' },
                /* L'adresse : forme vérifiée ici, puis le serveur dit si elle est valide et déjà activée. */
                xAdresseChangee() {
                    const a = String(this.xAdresse).trim();
                    clearTimeout(this._xAdrMinuteur); this._xAdrJeton++;
                    if (a === '') { this.xAdr = { etat: '', activee: null, reseau: null, rente: 0 }; return }
                    const longueur = ({ tron: 34, evm: 42, sol: 44 })[this.xC().famille || 'tron'];
                    if (!new RegExp('^' + this.xMotif() + '$').test(a)) { this.xAdr = { etat: a.length >= longueur ? 'faux' : '', activee: null, reseau: null, rente: 0 }; return }
                    this.xAdr = { etat: 'verif', activee: null, reseau: null, rente: 0 };
                    this._xAdrMinuteur = setTimeout(() => this.xVerifierAdresse(a), 250);
                },
                xVerifierAdresse(a) {
                    const jeton = ++this._xAdrJeton;
                    const code = this.xC().code;
                    // USDT, BNB, SOL : le serveur mesure aussi le coût du réseau vers CETTE adresse (le devis).
                    const q = code === 'TRX' ? '' : '&devise=' + encodeURIComponent(code) + '&montant=' + encodeURIComponent(this.xNombre() || this.xC().minimum);
                    fetch(this.xr.routeAdresse + '?a=' + encodeURIComponent(a) + q, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                        .then((r) => r.ok ? r.json() : null)
                        .then((j) => {
                            if (jeton !== this._xAdrJeton || String(this.xAdresse).trim() !== a || this.xC().code !== code) { return }
                            if (!j) { this.xAdr = { etat: code === 'TRX' ? 'ok' : 'reseau', activee: null, reseau: null, rente: 0 }; return } // TRX : le serveur tranchera à l'envoi
                            if (!j.valide) {
                                this.xAdr = { etat: 'faux', activee: null, reseau: null, rente: 0 };
                                if (window.toast) {
                                    if (j.interne) { window.toast('Cette adresse appartient à Tchin : indiquez celle de votre portefeuille.', 'erreur') }
                                    else if (j.contrat) { window.toast('Cette adresse est un contrat, pas un portefeuille : indiquez l’adresse de votre portefeuille BNB.', 'erreur') }
                                }
                                return;
                            }
                            if (code !== 'TRX' && !(j.reseau > 0)) { this.xAdr = { etat: 'reseau', activee: null, reseau: null, rente: 0 }; return }
                            this.xAdr = { etat: 'ok', activee: j.activee === undefined ? null : j.activee, reseau: code === 'TRX' ? null : j.reseau, rente: j.rente || 0 };
                        })
                        .catch(() => { if (jeton === this._xAdrJeton) { this.xAdr = { etat: code === 'TRX' ? 'ok' : 'reseau', activee: null, reseau: null, rente: 0 } } });
                },
                xChoisirAdresse(a) { this.xAdresse = a; this.xAdresseChangee() },
                async xColler() {
                    try {
                        const a = this.xExtraire(await navigator.clipboard.readText());
                        if (a) { this.xChoisirAdresse(a) } else if (window.toast) { window.toast('Aucune adresse ' + this.xC().reseau + ' dans le presse-papiers.', 'info') }
                    } catch (_) {
                        if (window.toast) { window.toast('Collez l’adresse dans la case : appui long, puis Coller.', 'info') }
                    }
                },
                /* Dans le navigateur de TronLink, OKX, Bitget… (ou une extension sur ordinateur) : son adresse, sans rien taper. */
                xDetecterPortefeuille() {
                    let a = '';
                    try {
                        const f = this.xC().famille || 'tron';
                        if (f === 'tron') {
                            const w = window.tronWeb || (window.tronLink && window.tronLink.tronWeb) || (window.okxwallet && window.okxwallet.tronLink && window.okxwallet.tronLink.tronWeb) || (window.bitkeep && window.bitkeep.tronWeb);
                            a = (w && w.defaultAddress && w.defaultAddress.base58) || '';
                        } else if (f === 'evm') {
                            a = (window.ethereum && window.ethereum.selectedAddress) || '';
                        } else {
                            const s = (window.phantom && window.phantom.solana) || window.solana;
                            a = (s && s.publicKey && s.publicKey.toString()) || '';
                        }
                    } catch (_) {}
                    this.xInjecte = (a && new RegExp('^' + this.xMotif() + '$').test(a)) ? a : '';
                },
                xRaccourcis() {
                    const l = this.xInjecte ? [{ nom: 'Mon portefeuille', adresse: this.xInjecte }] : [];
                    (this.xC().recentes || []).forEach((a) => { if (a !== this.xInjecte) { l.push({ nom: 'Déjà utilisée', adresse: a }) } });
                    return l;
                },
                court(a) { return a ? String(a).slice(0, 6) + '…' + String(a).slice(-4) : '' },
                /* Le cours en direct, comme au dépôt : toutes les 30 s tant que la fenêtre est ouverte. */
                xTauxLive() {
                    clearInterval(this._xTaux);
                    const lire = () => {
                        if (!this.rOpen || this.rMode !== 'crypto') { clearInterval(this._xTaux); return }
                        fetch(this.crypto.routeTaux, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                            .then((r) => r.ok ? r.json() : null)
                            .then((j) => {
                                if (!j) { return }
                                if (j.xofParTrx) { this.crypto.xofParTrx = j.xofParTrx; this.crypto.taux = j.taux || this.crypto.taux }
                                // Le cours de chaque crypto du retrait.
                                (this.xr.cryptos || []).forEach((c) => {
                                    const v = c.code === 'TRX' ? j.xofParTrx : (c.code === 'USDT' ? (j.xofParUsdt || (j.cryptos || {}).USDT) : (j.cryptos || {})[c.code]);
                                    if (v) { c.xof = v }
                                });
                            })
                            .catch(() => {});
                    };
                    lire();
                    this._xTaux = setInterval(lire, 30000);
                },
                xContinuer() {
                    if (!this.xPret()) { this.xTouche = true; return }
                    // Une clé par demande : un double appui n'envoie jamais deux fois.
                    this.xCle = (window.crypto && window.crypto.randomUUID) ? window.crypto.randomUUID() : (Date.now().toString(36) + Math.random().toString(36).slice(2) + Math.random().toString(36).slice(2));
                    this.xStep = 2;
                },
                /* Envoie le retrait avec sa confirmation (Tchin PIN ou biométrie, rConfirmer) ;
                   renvoie { ok } ou { ok: false, pin, message } au clavier. */
                async xEnvoyer(conf) {
                    if (!this.xPret() || this.xEnvoi) { return { ok: false } }
                    this.xEnvoi = true;
                    try {
                        const r = await fetch(this.xr.route, {
                            method: 'POST', credentials: 'same-origin',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrf },
                            // USDT, BNB, SOL : le devis du réseau qu'il a vu part avec (il reçoit exactement ce qui était affiché).
                            body: JSON.stringify(Object.assign({ devise: this.xC().code, montant: this.xNombre(), adresse: String(this.xAdresse).trim(), cle: this.xCle },
                                this.xC().code === 'TRX' ? {} : { reseau: this.xAdr.reseau }, conf || {})),
                        });
                        const j = await r.json().catch(() => ({}));
                        if (!r.ok || !j.ok) { return { ok: false, pin: !!j.pin, message: j.message && !j.errors ? j.message : ((j.errors && Object.values(j.errors)[0][0]) || 'Le retrait n’a pas pu être lancé. Réessayez.') } }
                        this.xRetrait = j; this.xStep = 3;
                        this.xMemoriser(); this.xSuivre(); this.xApres(j);
                        return { ok: true };
                    } catch (e) {
                        return { ok: false, message: 'Connexion impossible. Vérifiez votre connexion et réessayez.' };
                    } finally {
                        this.xEnvoi = false;
                    }
                },
                xApres(j) {
                    if (j.statut === 'confirme') {
                        clearInterval(this._xSuivi); this.xOublier();
                        const x = this.xRetrait || {};
                        this.rFinir({ sous: this.xC().nom + ' · ' + this.court(x.adresse), envoye: this.xu(x.envoye), retire: this.xu(x.montant) });
                    } else if (j.statut === 'echoue') {
                        clearInterval(this._xSuivi); this.xOublier();
                    }
                },
                xSuivre() { clearInterval(this._xSuivi); this._xSuivi = setInterval(() => this.xVerifier(), 3000) },
                xVerifier() {
                    if (!this.rOpen || this.rMode !== 'crypto' || this.xStep !== 3 || !this.xRetrait || !['attente', 'envoye'].includes(this.xRetrait.statut)) { clearInterval(this._xSuivi); return }
                    if (this._xEnCours) { return }
                    this._xEnCours = true;
                    fetch(this.xr.routeEtat.replace('00000000-0000-0000-0000-000000000000', encodeURIComponent(this.xRetrait.jeton)), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                        .then((r) => { if (r.status === 404) { this.xOublier(); clearInterval(this._xSuivi); return null } return r.ok ? r.json() : null })
                        .then((j) => {
                            if (!j || !this.xRetrait) { return }
                            this.xRetrait = Object.assign({}, this.xRetrait, j); this.xApres(j);
                        })
                        .catch(() => {})
                        .finally(() => { this._xEnCours = false });
                },
                xMemoriser() { try { localStorage.setItem('tchin_retrait_crypto_en_cours', JSON.stringify({ t: Date.now(), r: this.xRetrait })) } catch (_) {} },
                xOublier() { try { localStorage.removeItem('tchin_retrait_crypto_en_cours') } catch (_) {} },
                xReprendre(x) { if (this.retraitDansEcran()) { return } this.xCode = (x.r && x.r.devise) || 'TRX'; this.rOpen = true; this.rMode = 'crypto'; this.xStep = 3; this.xRetrait = x.r; this.xSuivre(); this.xVerifier() },
                rFromObj() { return this.countries.find(x => x.code === this.rFrom) || null; },
                rRecvObj() { return this.countries.find(x => x.code === this.rRecv) || null; },
                rSrcBalance() { const c = this.rFromObj(); return c ? c.balance : 0; },
                // Pays de réception : même zone monétaire que le solde source.
                // Solde Cameroun (XAF) -> Cameroun uniquement ; soldes UEMOA (XOF) -> jamais le Cameroun.
                rRecvList() { const z = this.rFromZone(); return this.dOrder().filter(c => c.zone === z); },
                // 2 pilules par ligne ; si le nombre est impair, la dernière prend
                // toute la largeur (un pays seul ne reste pas sur une demi-ligne).
                pairSpan(i, n) { return (i === n - 1 && n % 2 === 1) ? 'col-span-6' : 'col-span-3'; },                // Pilules : 3 sur la 1re ligne, puis 2 par ligne. S'adapte aux listes courtes.
                rSpan(i, n) {
                    if (n === 1) return 'col-span-6';
                    if (n === 2) return 'col-span-3';
                    return i < 3 ? 'col-span-2' : 'col-span-3';
                },
                rFromZone() { const c = this.countries.find(x => x.code === this.rFrom); return c ? c.zone : ''; },
                rFee() { return Math.round((Number(this.rAmount) || 0) * this.feeWithdraw); },
                rNet() { return (Number(this.rAmount) || 0) - this.rFee(); },
                rMethods() { return this.methods[this.rRecv] || []; },
                rDial() { const c = this.countries.find(x => x.code === this.rRecv); return c ? c.dial : ''; },
                rStepValid() {
                    if (this.rStep === 1) return !!this.rFrom && this.rSrcBalance() >= this.minWithdraw;
                    if (this.rStep === 2) { const a = Number(this.rAmount) || 0; return a >= this.minWithdraw && a <= this.rSrcBalance(); }
                    if (this.rStep === 3) return !!this.rRecv;
                    if (this.rStep === 4) return !!this.rMethod;
                    if (this.rStep === 5) return (this.rPhone || '').trim().length >= 6;
                    return false;
                },
                rNext() { if (this.rStepValid() && this.rStep < 5) this.rStep++; },
                rPrev() { if (this.rStep > 1) this.rStep--; },

                /* ----- Dépôt / recharge (wizard) ----- */
                dOpen: false, dStep: 1, dCountry: '', dAmount: '', dMethod: '', dPhone: '', dOtp: '',
                openDepot() {
                    if (this.depotDansEcran()) { return false }
                    this.reseauxLire();
                    this.dFin = null; this.dAnimArreter();
                    this.dOpen = true; this.dStep = 1; this.dCountry = ''; this.dAmount = ''; this.dMethod = ''; this.dPhone = ''; this.dOtp = '';
                    // Le choix Argent / Crypto d'abord (seulement si la crypto est ouverte).
                    this.dMode = null;
                    this.cStep = 0; this.cMontant = ''; this.cDepot = null; this.cEtat = 'attente'; this.cErreur = ''; this.cCopie = ''; this.cQrVu = false; this.cAutres = false; this.cTouche = false;
                    clearInterval(this._cSuivi);
                    this.wcAnnuler();
                    // Argent : toujours depuis le choix du pays.
                    this.aStep = 1; this.aDest = null; this.aSource = null; this.aMoyen = null; this.aTel = ''; this.aOtp = ''; this.aMontant = '';
                    this.aErreur = ''; this.aPaiement = null; this.aEtat = ''; this.aTic = 0; this.aTelTouche = false; this.aMontantTouche = false;
                    this.aCodeSms = ''; this.aConfirme = false; this.aConfirmEnvoi = false; this.aConfirmErreur = '';
                    clearInterval(this._aSuivi);
                    return true;
                },

                /* ----- La fin d'un dépôt réussi (29 sept. 2026) -----
                   L'animation d'envoi, le montant arrivé, les Tchin du cashback ; puis la
                   page s'actualise. Dans l'écran de droite, c'est la grande page qui se
                   recharge (le nouveau solde) et l'écran revient à ses notifications. */
                dFin: null, _dAnim: null, _dEcran: false, _dFermeParEcran: false,
                dFinir(f) {
                    this.dFin = f; this.dMode = 'fin';
                    if (navigator.vibrate) { navigator.vibrate(30) }
                    this.$nextTick(() => this.dAnimer());
                    setTimeout(() => this.dActualiser(), 4700);
                },
                /* Le lecteur d'animations (lottie_light, hébergé) : chargé une fois, au besoin. */
                dLottie() {
                    if (window.lottie) { return Promise.resolve(window.lottie) }
                    if (!window._tchinLottie) {
                        window._tchinLottie = new Promise((ok, ko) => {
                            const sc = document.createElement('script');
                            sc.src = LOTTIE_JS; sc.async = true;
                            sc.onload = () => ok(window.lottie); sc.onerror = () => { window._tchinLottie = null; ko(new Error('lottie')) };
                            document.head.appendChild(sc);
                        });
                    }
                    return window._tchinLottie;
                },
                /* Dès qu'un paiement part : le lecteur et l'animation se chargent en silence. */
                dPrecharger() {
                    this.dLottie().catch(() => {});
                    try { fetch(ANIM_ENVOI, { credentials: 'same-origin' }).catch(() => {}) } catch (_) {}
                },
                dAnimer() {
                    const el = this.$refs.dAnim;
                    if (!el) { return }
                    this.dAnimArreter();
                    this.dLottie().then((lottie) => {
                        if (!lottie || this.dMode !== 'fin') { return }
                        this._dAnim = lottie.loadAnimation({ container: el, renderer: 'svg', loop: false, autoplay: true, path: ANIM_ENVOI });
                    }).catch(() => {});
                },
                dAnimArreter() {
                    try { if (this._dAnim) { this._dAnim.destroy() } } catch (_) {}
                    this._dAnim = null;
                    if (this.$refs.dAnim) { this.$refs.dAnim.innerHTML = '' }
                },
                dActualiser() {
                    if (this.dansEcran()) {
                        try { window.top.location.reload(); return } catch (_) {}
                    }
                    window.location.reload();
                },

                /* ----- Recharge Mobile Money (DepositController) -----
                   Le solde à recharger → le pays d'où il paie (même zone) → le réseau
                   → numéro + montant. Le montant est ce qui ARRIVE sur le solde ; les
                   frais (ses frais personnalisés, sinon ceux du réseau) et, depuis un
                   autre pays, ceux du transfert entre soldes s'y ajoutent. Une fois
                   lancé, la fenêtre dit quoi faire selon le réseau et suit le
                   paiement ; réussi, la page s'actualise d'elle-même. */
                argent: Object.assign({ pays: [], min: 200, max: 1500000, devise: 'XOF', taux: {}, route: '', routeEtat: '', transfert: 0, numeros: {} }, (opts && opts.argent) || {}),
                aStep: 1, aDest: null, aSource: null, aMoyen: null, aTel: '', aOtp: '', aMontant: '', aEnvoi: false, aErreur: '',
                aPaiement: null, aEtat: '', aNet: 0, aRapide: false, aTic: 0, aTelTouche: false, aMontantTouche: false, _aSuivi: null, _aEnCours: false, _aEcoute: false,
                aCodeSms: '', aConfirme: false, aConfirmEnvoi: false, aConfirmErreur: '',
                /* Un solde se recharge depuis un pays de sa zone (UEMOA ou CEMAC) qui a un réseau. */
                /* Un pays d'où l'on paie : au moins un réseau actif ET disponible (pas interrompu). */
                aPaysActif(p) { return (p.moyens || []).some((m) => m.dispo) },
                aZoneOuverte(p) { return this.argent.pays.some((x) => x.zone === p.zone && this.aPaysActif(x)) },
                aSources() {
                    if (!this.aDest) { return [] }
                    const d = this.aDest;
                    return [d, ...this.argent.pays.filter((x) => x.code !== d.code && x.zone === d.zone)];
                },
                aChoisirDest(p) {
                    if (!this.aZoneOuverte(p)) { return }
                    this.aDest = p; this.aSource = null; this.aMoyen = null;
                    const sources = this.aSources();
                    // Un seul pays possible (le Cameroun) : pas de question.
                    if (sources.length === 1 && this.aPaysActif(sources[0])) { this.aChoisirSource(sources[0]) } else { this.aStep = 2 }
                },
                aChoisirSource(p) { if (!this.aPaysActif(p)) { return } this.aSource = p; this.aMoyen = null; this.aStep = 3 },
                aChoisirMoyen(m) {
                    if (!m.dispo) { return }
                    this.aMoyen = m; this.aOtp = ''; this.aErreur = ''; this.aTelTouche = false; this.aMontantTouche = false;
                    try { this.aTel = localStorage.getItem('tchin_depot_tel_' + this.aSource.code + '_' + m.code) || '' } catch (_) { this.aTel = '' }
                    this.aStep = 4;
                },
                /* Il touche le logo proposé dans le numéro : on paie avec ce réseau (numéro et montant gardés). */
                aChangerReseau(m) { if (!m || !m.dispo) { return } this.aMoyen = m; this.aOtp = ''; this.aErreur = '' },
                aCroisee() { return !!(this.aDest && this.aSource && this.aDest.code !== this.aSource.code) },
                aNombre() { const n = parseInt(String(this.aMontant).replace(/\D/g, ''), 10); return isFinite(n) ? n : 0 },
                aValideMontant() { const n = this.aNombre(); return n >= this.argent.min && n <= this.argent.max },
                // Comme le serveur (DepositController) : arrondis au franc supérieur.
                aFraisTransfert() { return this.aCroisee() ? Math.ceil(this.aNombre() * (this.argent.transfert || 0) / 100 - 1e-9) : 0 },
                aFraisBrut() { return this.aMoyen ? Math.ceil((this.aNombre() + this.aFraisTransfert()) * this.aMoyen.frais - 1e-9) : 0 },
                /* La réduction du jour sur la recharge (Promo, comme DepositController) : prise sur les frais. */
                aRemise() {
                    if (this.promoDepot !== 'argent' || !this.aMoyen) { return 0 }
                    const f = this.aFraisBrut(), r = Math.floor((this.aNombre() + this.aFraisTransfert() + f) * this.promoTaux);
                    return r > 0 && f >= 2 * r ? r : 0;
                },
                aFrais() { return this.aFraisBrut() - this.aRemise() },
                aTotal() { return this.aNombre() + this.aFraisTransfert() + this.aFrais() },
                /* Le numéro sans l'indicatif, ni espaces, ni « 00 » (Bénin : « 01 » devant un ancien numéro à 8 chiffres). */
                aNational() {
                    let d = String(this.aTel).replace(/\D/g, '');
                    const ind = String((this.aSource && this.aSource.dial) || '').replace(/\D/g, '');
                    const plan = this.aSource ? this.argent.numeros[this.aSource.code] : null;
                    if (ind && d.startsWith('00' + ind)) { d = d.slice(2 + ind.length) }
                    else if (ind && plan && d.startsWith(ind) && d.length > plan.longueur) { d = d.slice(ind.length) }
                    if (this.aSource && this.aSource.code === 'BJ' && d.length === 8) { d = '01' + d }
                    return d;
                },
                /* Bien un numéro du réseau choisi ? Comme le serveur (App\Support\NumerosMobile) :
                   ok false = refusé (longueur, fixe, autre opérateur sans portabilité),
                   null = on ne peut pas l'affirmer, true = bon. `suggestion` : le réseau
                   de ce pays auquel le numéro appartient (son logo s'affiche dans la case). */
                aTelEtat() {
                    const vide = { ok: null, suggestion: null };
                    const d = this.aNational();
                    const plan = this.aSource ? this.argent.numeros[this.aSource.code] : null;
                    const m = this.aMoyen;
                    if (!d || !plan || !m) { return vide }
                    if (d.length < plan.longueur) { return vide }
                    if (d.length > plan.longueur) { return { ok: false, suggestion: null } }
                    const commence = (liste) => (liste || []).some((x) => d.startsWith(x));
                    if (commence(plan.fixes)) { return { ok: false, suggestion: null } }
                    if ((plan.libres || []).includes(m.code)) { return { ok: true, suggestion: null } }
                    const op = (plan.operateurs || {})[m.code];
                    if (!op) { return vide }
                    if (commence(op.prefixes)) { return { ok: true, suggestion: null } }
                    const ok = plan.portabilite ? null : false;
                    for (const [code, o] of Object.entries(plan.operateurs || {})) {
                        if (code !== m.code && o.nom !== op.nom && commence(o.prefixes)) {
                            const autre = (this.aSource.moyens || []).find((x) => x.code === code && x.dispo) || null;
                            return { ok, suggestion: autre };
                        }
                    }
                    for (const liste of Object.values(plan.autres || {})) {
                        if (commence(liste)) { return { ok, suggestion: null } }
                    }
                    return vide;
                },
                aTelComplet() {
                    const plan = this.aSource ? this.argent.numeros[this.aSource.code] : null;
                    const n = this.aNational().length;
                    return plan ? n === plan.longueur : n >= 6;
                },
                /* La case du numéro en rouge (sans texte) : sûrement faux, ou incomplet une fois quittée. */
                aTelRouge() {
                    if (!String(this.aTel).trim()) { return false }
                    return this.aTelEtat().ok === false || (this.aTelTouche && !this.aTelComplet());
                },
                aMontantRouge() {
                    if (!String(this.aMontant).trim()) { return false }
                    const n = this.aNombre();
                    return n > this.argent.max || (this.aMontantTouche && n < this.argent.min);
                },
                aPret() {
                    if (!this.aMoyen || !this.aValideMontant() || this.aTelEtat().ok === false || !this.aTelComplet()) { return false }
                    return this.aMoyen.flow !== 'otp' || String(this.aOtp).trim().length >= 4;
                },
                /* Le total dans la devise choisie sur l'accueil, s'il n'a pas pris le CFA. */
                aConversion(n) {
                    const d = this.argent.devise, t = this.argent.taux[d];
                    if (d === 'XOF' || d === 'XAF' || !t) { return '' }
                    return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: d, currencyDisplay: 'narrowSymbol', maximumFractionDigits: 2 }).format(n * t);
                },
                async aPayer() {
                    if (!this.aPret() || this.aEnvoi) { return }
                    this.aEnvoi = true; this.aErreur = '';
                    try {
                        const r = await fetch(this.argent.route, {
                            method: 'POST', credentials: 'same-origin',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrf },
                            body: JSON.stringify({ country: this.aSource.code, destination: this.aDest.code, method: this.aMoyen.code, phone: this.aNational(), amount: this.aNombre(), otp: String(this.aOtp).trim() }),
                        });
                        const j = await r.json().catch(() => ({}));
                        if (!r.ok || !j.ok) { throw new Error(j.message && !j.errors ? j.message : ((j.errors && Object.values(j.errors)[0][0]) || 'Le paiement n’a pas pu être lancé. Réessayez.')) }
                        try { localStorage.setItem('tchin_depot_tel_' + this.aSource.code + '_' + this.aMoyen.code, String(this.aTel).trim()) } catch (_) {}
                        this.aPaiement = j; this.aEtat = 'attente'; this.aTic = 0; this.aStep = 5;
                        this.dPrecharger();
                        this.aCodeSms = ''; this.aConfirme = false; this.aConfirmErreur = '';
                        this.aMemoriser();
                        this.aSuivre();
                    } catch (e) {
                        this.aErreur = e.message;
                    } finally {
                        this.aEnvoi = false;
                    }
                },
                /* Le code « avant » (Orange CI, Burkina) ; au Burkina il contient le montant exact. */
                aOtpUssd() {
                    const u = this.aMoyen && this.aMoyen.ussd;
                    if (!u) { return '' }
                    if (u.includes('{montant}')) { return this.aValideMontant() ? u.replace('{montant}', String(this.aTotal())) : '' }
                    return u;
                },
                aOtpConsigne() {
                    const m = this.aMoyen || {};
                    if ((m.ussd || '').includes('{montant}') && !this.aValideMontant()) { return 'Saisissez d’abord le montant : le code à composer le contient.' }
                    if (m.code === 'orange-money-ci') { return 'Composez le code, choisissez l’option 2 : Orange Money vous envoie un code par SMS. Saisissez-le ci-dessous.' }
                    if (m.ussd) { return 'Composez le code : ' + (m.name || 'l’opérateur') + ' vous envoie un code par SMS. Saisissez-le ci-dessous.' }
                    return m.hint || 'Obtenez votre code de paiement auprès de votre opérateur, puis saisissez-le ci-dessous.';
                },
                /* Un code USSD en lien : le téléphone ouvre le composeur, déjà rempli. */
                aTelLien(code) { return code ? 'tel:' + String(code).replace(/#/g, '%23') : '#' },
                aLiensOm() { const l = this.aPaiement && this.aPaiement.liens; return !!(l && (l.orange_money || l.maxit)) },
                aMessage() {
                    const n = this.aMoyen ? this.aMoyen.name : 'votre opérateur';
                    const p = this.aPaiement || {};
                    const t = this.aPaiement ? this.money(this.aPaiement.total) : '';
                    const tel = (((this.aSource && this.aSource.dial) || '') + ' ' + String(this.aTel).trim()).trim();
                    if (this.aLiensOm()) {
                        return 'Ouvrez Orange Money ou Max it et validez le paiement de ' + t + '. Revenez ensuite ici : la page s’actualise toute seule.';
                    }
                    if (p.url) {
                        return 'Touchez « Ouvrir ' + n + ' » et validez le paiement de ' + t + ' dans l’application. Revenez ensuite ici : la page s’actualise toute seule.';
                    }
                    if (p.confirmation) {
                        return this.aConfirme ? 'Code envoyé à ' + n + ' : validation du paiement de ' + t + '…'
                            : n + ' vous envoie un code par SMS au ' + tel + '. Saisissez-le ci-dessous pour valider le paiement de ' + t + '.';
                    }
                    if (p.ussd) {
                        return 'Pour finaliser le paiement de ' + t + ', composez ' + p.ussd + ' sur le téléphone du ' + tel + ' et validez avec votre code secret ' + n + '.';
                    }
                    if (this.aMoyen && this.aMoyen.flow === 'otp') {
                        return 'Votre code a été transmis à ' + n + '. Le paiement de ' + t + ' est en cours de validation : cela prend quelques secondes.';
                    }
                    return 'Une demande de paiement de ' + t + ' a été envoyée au ' + tel + ' : une fenêtre ou un SMS arrive sur ce téléphone. Validez avec votre code secret ' + n + '. Si rien n’arrive, vérifiez le numéro et le solde de ce compte ' + n + '.';
                },
                /* Wizall : renvoyer le code reçu par SMS. */
                async aConfirmer() {
                    if (this.aConfirmEnvoi || !this.aPaiement) { return }
                    this.aConfirmEnvoi = true; this.aConfirmErreur = '';
                    try {
                        const r = await fetch(this.argent.routeConfirmer.replace('__T__', encodeURIComponent(this.aPaiement.token)), {
                            method: 'POST', credentials: 'same-origin',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrf },
                            body: JSON.stringify({ code: String(this.aCodeSms).trim() }),
                        });
                        const j = await r.json().catch(() => ({}));
                        if (!r.ok || !j.ok) { throw new Error(j.message || 'Code refusé. Réessayez.') }
                        this.aConfirme = true;
                        this.aVerifier();
                    } catch (e) {
                        this.aConfirmErreur = e.message;
                        window.toast && window.toast(e.message, 'erreur');
                    } finally {
                        this.aConfirmEnvoi = false;
                    }
                },
                /* Reprise après un rechargement de la page. */
                aMemoriser() {
                    try { localStorage.setItem('tchin_recharge_en_cours', JSON.stringify({ t: Date.now(), p: this.aPaiement, dest: this.aDest.code, source: this.aSource.code, moyen: this.aMoyen.code, tel: this.aTel })) } catch (_) {}
                },
                aOublier() { try { localStorage.removeItem('tchin_recharge_en_cours') } catch (_) {} },
                aReprendre(r) {
                    const dest = this.argent.pays.find((x) => x.code === r.dest);
                    const src = this.argent.pays.find((x) => x.code === r.source);
                    const m = src ? (src.moyens || []).find((x) => x.code === r.moyen) : null;
                    if (!dest || !src || !m || !r.p || !r.p.token) { this.aOublier(); return }
                    if (this.openDepot() === false) { return }
                    this.dMode = 'argent'; this.aDest = dest; this.aSource = src; this.aMoyen = m; this.aTel = r.tel || '';
                    this.aPaiement = r.p; this.aEtat = 'attente'; this.aStep = 5; this.aTic = Math.floor((Date.now() - r.t) / 4000);
                    this.aSuivre();
                    this.aVerifier();
                },
                aSuivre() {
                    clearInterval(this._aSuivi);
                    this._aSuivi = setInterval(() => { this.aTic++; this.aVerifier() }, 4000);
                    if (!this._aEcoute) {
                        this._aEcoute = true;
                        // Il revient de son application Mobile Money : on regarde tout de suite.
                        document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'visible') { this.aVerifier() } });
                        window.addEventListener('focus', () => this.aVerifier());
                    }
                },
                aVerifier() {
                    if (!this.dOpen || this.dMode !== 'argent' || !this.aPaiement || this.aEtat !== 'attente') { clearInterval(this._aSuivi); return }
                    if (this._aEnCours) { return }
                    this._aEnCours = true;
                    fetch(this.argent.routeEtat.replace('__T__', encodeURIComponent(this.aPaiement.token)), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                        .then((r) => { if (r.status === 404) { this.aOublier(); this.aEtat = ''; this.dOpen = false; return null } return r.ok ? r.json() : null })
                        .then((j) => {
                            if (!j || this.aEtat !== 'attente') { return }
                            // Payé depuis un autre pays : réussi une fois l'argent arrivé sur le bon solde
                            // (le transfert suit en quelques secondes ; après 2 minutes, on n'attend plus).
                            if (j.statut === 'completed' && (j.transfere || this.aTic > 30)) {
                                this.aNet = j.net; this.aEtat = 'reussi'; clearInterval(this._aSuivi); this.aOublier();
                                this.dFinir({
                                    sous: (this.aMoyen ? this.aMoyen.name : '') + (this.aSource ? ' · ' + this.aSource.name : ''),
                                    solde: 'Solde ' + (this.aDest ? this.aDest.name : ''),
                                    montant: this.money(j.net),
                                    paye: this.aPaiement ? this.money(this.aPaiement.total) : '',
                                    cashback: j.cashback || 0,
                                });
                            } else if (j.statut === 'failed' || j.statut === 'cancelled') {
                                this.aRapide = !!j.rapide; this.aEtat = 'echoue'; clearInterval(this._aSuivi); this.aOublier();
                            }
                        })
                        .catch(() => {})
                        .finally(() => { this._aEnCours = false });
                },

                /* ----- Dépôt en TRON (App\Services\DepotsCrypto) -----
                   Il dit combien il veut SUR son solde ; les frais s'y ajoutent ; le
                   serveur crée une adresse neuve ; la fenêtre guette l'arrivée. */
                crypto: Object.assign({ actif: false, minimum: 5, fraisMinimum: 0.5, deblocage: 0, frais: 0.02, xofParTrx: null, devise: 'XOF', symbole: 'CFA', taux: {}, portefeuilles: [], wcProjet: '' }, (opts && opts.crypto) || {}),
                cQrVu: false, cAutres: false, cTouche: false,
                wc: { etat: '', p: null, nom: '', logo: '', lien: '', ouvrir: '', erreur: '', qr: false },
                _wcJeton: 0,
                dMode: null, cStep: 1, cMontant: '', cDepot: null, cEtat: 'attente', cCredite: 0, cErreur: '', cEnvoi: false, cCopie: '',
                _cSuivi: null, _cTaux: null, _cEcoute: false, _cEnCours: false,
                /* La crypto déposée (29 sept. 2026) : USDT (TRC-20) ou TRX, sur la même adresse. */
                cCode: 'USDT',
                cCrypto() {
                    const l = this.crypto.cryptos || [];
                    return l.find((c) => c.code === this.cCode) || l.find((c) => c.code === 'TRX')
                        || { code: 'TRX', nom: 'TRON', titre: 'Combien de TRON ?', envoyez: 'Envoyez vos TRON', logo: this.crypto.logo, minimum: this.crypto.minimum, frais: this.crypto.frais, fraisMinimum: this.crypto.fraisMinimum, xof: this.crypto.xofParTrx, trust: 'c195', consigne: 'Seulement des TRX, sur le réseau TRON.' };
                },
                cChoisir(code) { this.cCode = code; this.cMontant = ''; this.cTouche = false; this.cErreur = ''; this.cStep = 1; this.cTauxLive() },
                /* Les portefeuilles de la crypto choisie (TRON : la liste d'origine). */
                cPortefeuilles() { return this.cCrypto().portefeuilles || this.crypto.portefeuilles || [] },
                // Le déblocage d'adresse (1,1 TRX) ne concerne que le premier virement de TRX.
                cDeblocage() { return this.cCode === 'TRX' ? (this.crypto.deblocage || 0) : 0 },
                cu(n) { return this.nb(n) + ' ' + this.cCode },
                cNombre() { const n = Number(String(this.cMontant).replace(/\s/g, '').replace(',', '.')); return isFinite(n) ? n : 0 },
                cValide() { const n = this.cNombre(); return n >= this.cCrypto().minimum && n <= 1000000 },
                cFrais() { return Math.round(Math.max(this.cNombre() * this.cCrypto().frais, this.cCrypto().fraisMinimum || 0) * 1e6) / 1e6 },
                cTotal() { return Math.round((this.cNombre() + this.cFrais()) * 1e6) / 1e6 },
                // Ce qui sort de son portefeuille : à envoyer + le déblocage (1er dépôt de TRX, pris par le réseau).
                cPaye() { return Math.round((this.cTotal() + this.cDeblocage()) * 1e6) / 1e6 },
                nb(n) { return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 6 }).format(n) },
                trx(n) { return this.nb(n) + ' TRX' },
                cCfa() { return this.crypto.devise === 'XOF' || this.crypto.devise === 'XAF' },
                /* Les conversions du DÉPÔT, au cours de la crypto choisie (cFcfa / cDevise restent
                   au cours du TRX : le retrait et le multi-envoi s'en servent). */
                cFcfaD(n) { return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(n * (this.cCrypto().xof || 0)) + ' FCFA' },
                cDeviseD(n) {
                    const t = this.crypto.taux[this.crypto.devise];
                    if (this.cCfa() || !t) { return this.cFcfaD(n) }
                    return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: this.crypto.devise, currencyDisplay: 'narrowSymbol', maximumFractionDigits: 2 }).format(n * (this.cCrypto().xof || 0) * t);
                },
                cFcfa(n) { return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(n * (this.crypto.xofParTrx || 0)) + ' FCFA' },
                cDevise(n) {
                    const t = this.crypto.taux[this.crypto.devise];
                    if (this.cCfa() || !t) { return this.cFcfa(n) }
                    return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: this.crypto.devise, currencyDisplay: 'narrowSymbol', maximumFractionDigits: 2 }).format(n * this.crypto.xofParTrx * t);
                },
                /* Le cours en direct : redemandé toutes les 30 s tant que l'écran du montant est ouvert. */
                cTauxLive() {
                    clearInterval(this._cTaux);
                    const lire = () => {
                        if (!this.dOpen || this.dMode !== 'crypto' || this.cStep !== 1) { clearInterval(this._cTaux); return }
                        fetch(this.crypto.routeTaux, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                            .then((r) => r.ok ? r.json() : null)
                            .then((j) => {
                                if (!j) { return }
                                if (j.xofParTrx) { this.crypto.xofParTrx = j.xofParTrx }
                                (this.crypto.cryptos || []).forEach((c) => { const x = c.code === 'USDT' ? j.xofParUsdt : (c.code === 'TRX' ? j.xofParTrx : (j.cryptos || {})[c.code]); if (x) { c.xof = x } });
                                this.crypto.taux = j.taux || this.crypto.taux;
                            })
                            .catch(() => {});
                    };
                    lire();
                    this._cTaux = setInterval(lire, 30000);
                },
                async cCreer() {
                    if (!this.cValide() || this.cEnvoi) { return }
                    this.cEnvoi = true; this.cErreur = '';
                    try {
                        const r = await fetch(this.crypto.route, {
                            method: 'POST', credentials: 'same-origin',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrf },
                            body: JSON.stringify({ montant: this.cNombre(), devise: this.cCode }),
                        });
                        const j = await r.json().catch(() => ({}));
                        if (!r.ok || !j.ok) { throw new Error(j.message || (j.errors && Object.values(j.errors)[0][0]) || 'Le dépôt n’a pas pu être préparé. Réessayez.') }
                        this.wcAnnuler();
                        this.cDepot = j;
                        this.cEtat = 'attente';
                        this.cQrVu = false; this.cAutres = false;
                        this.cStep = 2;
                        clearInterval(this._cTaux);
                        // Nouvelle adresse : l'ancien QR code s'efface (il se redessine à la demande).
                        this.$nextTick(() => { if (this.$refs.cQr) { this.$refs.cQr.innerHTML = ''; delete this.$refs.cQr.dataset.texte } });
                        this.cSuivre();
                        this.dPrecharger();
                        this.cJournal('ecran', (this.cMobile() ? 'téléphone' : 'ordinateur') + ' · ' + this.cApercu());
                        // Sur ordinateur, WalletConnect (QR code) se prépare en silence.
                        if (this.crypto.wcProjet && !this.cMobile()) { this.wcLien().catch(() => {}) }
                    } catch (e) {
                        this.cErreur = e.message;
                    } finally {
                        this.cEnvoi = false;
                    }
                },
                /* Toutes les 5 s : les TRON sont-ils arrivés ? (s'arrête quand la fenêtre se ferme) */
                cSuivre() {
                    clearInterval(this._cSuivi);
                    this._cSuivi = setInterval(() => this.cVerifier(), 4000);
                    if (!this._cEcoute) {
                        this._cEcoute = true;
                        // Il revient de son portefeuille : on regarde tout de suite.
                        document.addEventListener('visibilitychange', () => {
                            if (document.visibilityState === 'visible' && this.dOpen && this.cDepot) { this.cJournal('retour', this.cEtat); this.cVerifier() }
                        });
                        window.addEventListener('focus', () => this.cVerifier());
                    }
                },
                /* Le serveur vérifie la blockchain à la demande : « detecte » dès que le
                   paiement est vu, « recu » dès qu'il est dans un bloc (quelques secondes). */
                cVerifier() {
                    if (!this.dOpen || !this.cDepot || this.cEtat === 'recu') { clearInterval(this._cSuivi); return }
                    if (this._cEnCours) { return }
                    this._cEnCours = true;
                    fetch(this.cDepot.etat, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                        .then((r) => r.ok ? r.json() : null)
                        .then((j) => {
                            if (!j) { return }
                            if (j.statut === 'recu') {
                                this.cCredite = j.credite; this.cEtat = 'recu'; this.wcAnnuler(); clearInterval(this._cSuivi); this.cOublier();
                                this.dFinir({ sous: ({ USDT: 'Dépôt en USDT (TRC-20)', BNB: 'Dépôt en BNB (BNB Chain)', SOL: 'Dépôt en SOL (Solana)' })[this.cCode] || 'Dépôt en TRON (TRX)', solde: 'Solde crypto', montant: this.cu(j.credite), paye: '', cashback: j.cashback || 0 });
                            } else if (j.statut === 'detecte') {
                                this.cEtat = 'detecte';
                            } else if (j.statut === 'remplace' || j.statut === 'expire') {
                                // Demande clôturée (expirée, remplacée, ou fermée par l'équipe) : la fenêtre se ferme.
                                this.cOublier(); this.wcAnnuler(); clearInterval(this._cSuivi); this.dOpen = false;
                                if (window.toast) { window.toast('Cette demande de dépôt est clôturée. Rien n’a été reçu.', 'info') }
                            }
                        })
                        .catch(() => {})
                        .finally(() => { this._cEnCours = false });
                },
                cCopier(texte, quoi) {
                    navigator.clipboard.writeText(texte)
                        .then(() => { this.cCopie = quoi; window.toast && window.toast(quoi === 'adresse' ? 'Adresse copiée' : (quoi === 'lien' ? 'Lien copié' : 'Montant copié'), 'ok'); setTimeout(() => { if (this.cCopie === quoi) { this.cCopie = '' } }, 1800) })
                        .catch(() => window.toast && window.toast(texte, 'info'));
                },
                cQrBasculer() {
                    this.cQrVu = !this.cQrVu;
                    if (this.cQrVu) { this.cQrDessiner() }
                },
                /* Ce que le QR code contient : le lien de paiement standard, montant rempli (BNB : EIP-681,
                   SOL : Solana Pay), que tout portefeuille lit ; pour TRON et l'USDT, l'adresse. */
                cQrTexte() {
                    if (this.cCrypto().famille === 'ton') { return this.cDepot.lienTon || this.cDepot.adresse }
                    return ['evm', 'sol'].includes(this.cCrypto().famille) ? this.cUri() : this.cDepot.adresse;
                },
                cQrDessiner() {
                    if (this.$refs.cQr && window.qrDessine && this.$refs.cQr.dataset.texte !== this.cQrTexte()) {
                        this.$refs.cQr.dataset.texte = this.cQrTexte();
                        this.$refs.cQr.innerHTML = qrDessine(this.cQrTexte(), this.cCrypto().logo, { niveau: 'Q', rayon: 0.5, reserve: 0.2 });
                    }
                },
                /* « Autre appli », ou un portefeuille choisi sur ordinateur : le QR code à scanner (17 oct. 2026). */
                cQrMontrer() {
                    this.cQrVu = true;
                    this.$nextTick(() => this.cQrDessiner());
                    window.toast && window.toast('Scannez ce QR code avec votre portefeuille', 'info');
                },
                cMobile() { return /Android|iPhone|iPad|iPod/i.test(navigator.userAgent) || (/Macintosh/.test(navigator.userAgent) && navigator.maxTouchPoints > 1) },
                async cPost(url, corps) {
                    const r = await fetch(url, {
                        method: 'POST', credentials: 'same-origin',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrf },
                        body: JSON.stringify(corps),
                    });
                    const j = await r.json().catch(() => ({}));
                    if (!r.ok || !j.ok) { throw new Error(j.message || 'Une erreur est survenue. Réessayez.') }
                    return j;
                },
                /* Le fournisseur TRON déjà dans CETTE page : extension sur ordinateur, ou
                   Tchin ouvert dans le navigateur d'un portefeuille. Les TronLink récents
                   se présentent en window.tron (norme TIP-1193, eth_requestAccounts) ;
                   les anciens et les autres en tronLink / tronWeb (tron_requestAccounts). */
                cFournisseur() {
                    const w = window;
                    if (w.tron && w.tron.isTronLink) { return { p: w.tron, nouveau: true, nom: 'tron' } }
                    if (w.okxwallet && w.okxwallet.tronLink) { return { p: w.okxwallet.tronLink, nom: 'okx' } }
                    if (w.bitkeep && w.bitkeep.tronLink) { return { p: w.bitkeep.tronLink, nom: 'bitget' } }
                    if (w.tronLink) { return { p: w.tronLink, nom: 'tronLink' } }
                    if (w.tronWeb) { return { p: { tronWeb: w.tronWeb }, nom: 'tronWeb' } }
                    return null;
                },
                cAdresseTron(f) { const t = (f.p && f.p.tronWeb) || window.tronWeb; return (t && t.defaultAddress && t.defaultAddress.base58) || '' },
                cApercu() { const w = window; return ['tron:' + !!w.tron, 'tronLink:' + !!w.tronLink, 'tronWeb:' + !!w.tronWeb, 'okx:' + !!w.okxwallet, 'bitkeep:' + !!w.bitkeep].join(' ') },
                /* Le journal du paiement (storage/logs/depots-crypto.log) : pour savoir
                   où ça bloque quand un client n'arrive pas à payer. */
                cJournal(etape, detail) {
                    try {
                        if (!this.cDepot || !this.cDepot.journal) { return }
                        const d = new FormData();
                        d.append('_token', this.csrf); d.append('source', 'accueil'); d.append('etape', etape); d.append('detail', String(detail || '').slice(0, 400));
                        fetch(this.cDepot.journal, { method: 'POST', body: d, credentials: 'same-origin', keepalive: true }).catch(() => {});
                    } catch (_) {}
                },
                cCourt(a) { a = String(a || ''); return a.length > 14 ? a.slice(0, 6) + '…' + a.slice(-6) : a },
                /* Le navigateur du client, pour l'y ramener après son portefeuille (29 sept.
                   2026) : ajouté au lien de la page de paiement (« nav »). Inconnu (ou
                   Safari) : son navigateur par défaut. */
                cNav() {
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
                /* La page de paiement du dépôt, avec le navigateur où revenir. */
                cLienPaiement(p) {
                    const u = new URL(this.cDepot.payer, window.location.origin);
                    const nav = this.cMobile() ? this.cNav() : '';
                    if (nav) { u.searchParams.set('nav', nav) }
                    if (p && p.cle === 'trust') { u.searchParams.set('w', 'trust') }
                    return u.toString();
                },
                /* Le lien qui ouvre la page de paiement du dépôt DANS le navigateur du
                   portefeuille (liens officiels de chaque portefeuille). */
                cLienDapp(cle, url) {
                    const u = encodeURIComponent(url);
                    return ({
                        tronlink: 'tronlinkoutside://pull.activity?param=' + encodeURIComponent(JSON.stringify({ url, action: 'open', protocol: 'TronLink', version: '1.0' })),
                        tokenpocket: 'tpdapp://open?params=' + encodeURIComponent(JSON.stringify({ url, chain: 'Tron', blockchain: 'Tron', action: 'open', protocol: 'TokenPocket', version: '1.0', source: 'Tchin' })),
                        bitget: 'https://bkcode.vip?action=dapp&url=' + u,
                        okx: 'okx://wallet/dapp/url?dappUrl=' + u,
                        imtoken: 'imtokenv2://navigate/DappView?url=' + u,
                    })[cle] || '';
                },
                /* « Autre » : les autres portefeuilles, et « Autre appli » (WalletConnect). */
                cAutresBasculer() {
                    this.cAutres = !this.cAutres;
                    if (this.cAutres && this.crypto.wcProjet && this.cCrypto().famille === 'tron') { this.wcLien().catch(() => {}) }
                },
                /* Il touche un portefeuille (null = « Autre appli », par WalletConnect). */
                cMemoriser() { try { localStorage.setItem('tchin_crypto_en_cours', JSON.stringify({ t: Date.now(), d: this.cDepot })) } catch (_) {} },
                cOublier() { try { localStorage.removeItem('tchin_crypto_en_cours') } catch (_) {} },
                cReprendre(c) {
                    if (!c || !c.d || !c.d.etat) { this.cOublier(); return }
                    if (this.openDepot() === false) { return }
                    this.dMode = 'crypto'; this.cDepot = c.d; this.cCode = (c.d && c.d.devise) || 'TRX'; this.cEtat = 'attente'; this.cStep = 2;
                    this.cSuivre();
                    this.cVerifier();
                },
                cPortefeuille(p) {
                    if (!this.cDepot) { return }
                    // TON : le lien ton://transfer (montant et commentaire remplis) sur téléphone, le QR code sur ordinateur.
                    if (this.cCrypto().famille === 'ton') {
                        this.cMemoriser();
                        if (!this.cMobile()) { return this.cQrMontrer() }
                        window.location.href = this.cDepot.lienTon;
                        return;
                    }
                    if (this.cCrypto().famille !== 'tron') { return this.cPortefeuilleChaine(p) }
                    this.cMemoriser();
                    const mobile = this.cMobile();
                    const f = this.cFournisseur();
                    this.cJournal('choix', (p ? p.cle : 'autre-appli') + ' · ' + (mobile ? 'téléphone' : 'ordinateur') + ' · ' + (f ? f.nom : 'aucun'));
                    if (!p) { return this.cQrMontrer() }
                    // Le portefeuille est déjà dans la page : on paie ici.
                    if (f) { return this.cPayerIci(f, p) }
                    if (!mobile) {
                        // Sur ordinateur : un QR code à scanner avec l'appli du téléphone.
                        return this.cQrMontrer();
                    }
                    this.wcAnnuler();
                    // Trust Wallet : son écran d'envoi s'ouvre déjà rempli (lien officiel ; TRX = c195,
                    // USDT TRC-20 = c195_t + son contrat).
                    if (p.voie === 'envoi') {
                        window.location.href = 'https://link.trustwallet.com/send?asset=' + encodeURIComponent(this.cCrypto().trust || 'c195') + '&address=' + encodeURIComponent(this.cDepot.adresse) + '&amount=' + encodeURIComponent(String(this.cDepot.total));
                        return;
                    }
                    // Les autres : la page de paiement s'ouvre dans LEUR navigateur ; il n'a qu'à valider.
                    window.location.href = this.cLienDapp(p.cle, this.cLienPaiement(p));
                },
                /* ----- BNB (BNB Chain) et SOL (Solana), 29 sept. 2026 -----
                   Portefeuille dans la page (extension sur ordinateur, ou Tchin ouvert dans
                   le navigateur du portefeuille) : on paie ici. Sinon, sur téléphone :
                   « dapp » ouvre la page de paiement dans son navigateur (elle paie et
                   ramène sur Chrome) ; « envoi » = l'écran d'envoi de Trust Wallet, rempli ;
                   « pay » = Solana Pay (le portefeuille demande la transaction à Tchin) ;
                   « Autre appli » = le lien standard (EIP-681, Solana Pay), déjà rempli. */
                cFournisseurChaine() {
                    const w = window;
                    if (this.cCrypto().famille === 'evm') {
                        const e = (w.okxwallet && w.okxwallet.request ? w.okxwallet : null) || (w.bitkeep && w.bitkeep.ethereum) || w.ethereum;
                        return e && e.request ? { p: e, nom: e.isMetaMask ? 'metamask' : 'ethereum' } : null;
                    }
                    const s = (w.phantom && w.phantom.solana) || (w.solana && w.solana.isPhantom ? w.solana : null);
                    return s && s.request ? { p: s, nom: 'phantom' } : null;
                },
                cUri() {
                    const d = this.cDepot;
                    return this.cCrypto().famille === 'evm'
                        ? 'ethereum:' + d.adresse + '@56?value=' + d.wei
                        : 'solana:' + d.adresse + '?amount=' + d.total + '&label=Tchin&message=' + encodeURIComponent('Dépôt Tchin');
                },
                cLienDappChaine(cle, url) {
                    const u = encodeURIComponent(url), ref = encodeURIComponent(window.location.origin);
                    const chaine = this.cCrypto().famille === 'evm' ? 'BSC' : 'Solana';
                    return ({
                        metamask: 'https://metamask.app.link/dapp/' + url.replace(/^https?:\/\//, ''),
                        phantom: 'https://phantom.app/ul/browse/' + u + '?ref=' + ref,
                        okx: 'okx://wallet/dapp/url?dappUrl=' + u,
                        bitget: 'https://bkcode.vip?action=dapp&url=' + u,
                        tokenpocket: 'tpdapp://open?params=' + encodeURIComponent(JSON.stringify({ url, chain: chaine, blockchain: chaine, action: 'open', protocol: 'TokenPocket', version: '1.0', source: 'Tchin' })),
                        trust: 'https://link.trustwallet.com/open_url?coin_id=' + (this.cCrypto().famille === 'evm' ? '20000714' : '501') + '&url=' + u,
                    })[cle] || '';
                },
                cPortefeuilleChaine(p) {
                    this.cMemoriser();
                    const mobile = this.cMobile();
                    const f = this.cFournisseurChaine();
                    this.cJournal('choix', (p ? p.cle : 'autre-appli') + ' · ' + (mobile ? 'téléphone' : 'ordinateur') + ' · ' + (f ? f.nom : 'aucun'));
                    if (f && (!p || p.voie === 'dapp' || !mobile)) { return this.cPayerIciChaine(f, p) }
                    if (!mobile) { return this.cQrMontrer() }
                    this.wcAnnuler();
                    if (!p) { window.location.href = this.cUri(); return }
                    if (p.voie === 'envoi') {
                        window.location.href = 'https://link.trustwallet.com/send?asset=' + encodeURIComponent(this.cCrypto().trust) + '&address=' + encodeURIComponent(this.cDepot.adresse) + '&amount=' + encodeURIComponent(String(this.cDepot.total));
                        return;
                    }
                    if (p.voie === 'pay') { window.location.href = 'solana:' + encodeURIComponent(this.cDepot.solanaPay); return }
                    window.location.href = this.cLienDappChaine(p.cle, this.cLienPaiement(p));
                },
                async cPayerIciChaine(f, p) {
                    const jeton = ++this._wcJeton;
                    this.wc = { etat: 'connexion', p, nom: p ? p.nom : 'votre portefeuille', logo: p ? p.logo : '', lien: '', ouvrir: '', erreur: '', qr: false };
                    try {
                        if (this.cCrypto().famille === 'evm') {
                            const e = f.p;
                            const comptes = await e.request({ method: 'eth_requestAccounts' });
                            const de = (comptes && comptes[0]) || '';
                            if (!de) { throw new Error('Déverrouillez votre portefeuille, puis réessayez.') }
                            try {
                                await e.request({ method: 'wallet_switchEthereumChain', params: [{ chainId: '0x38' }] });
                            } catch (x) {
                                if (!x || x.code !== 4902) { throw x }
                                await e.request({ method: 'wallet_addEthereumChain', params: [{ chainId: '0x38', chainName: 'BNB Smart Chain', nativeCurrency: { name: 'BNB', symbol: 'BNB', decimals: 18 }, rpcUrls: ['https://bsc-dataseed.binance.org'], blockExplorerUrls: ['https://bscscan.com'] }] });
                            }
                            if (jeton !== this._wcJeton) { return }
                            this.wc.etat = 'signature';
                            const hash = await e.request({ method: 'eth_sendTransaction', params: [{ from: de, to: this.cDepot.adresse, value: '0x' + BigInt(this.cDepot.wei).toString(16) }] });
                            this.cJournal('ici-envoi', String(hash || '').slice(0, 100));
                        } else {
                            const s = f.p;
                            const r = await s.connect();
                            const de = (r && r.publicKey ? r.publicKey.toString() : (s.publicKey ? s.publicKey.toString() : ''));
                            if (!de) { throw new Error('Déverrouillez votre portefeuille, puis réessayez.') }
                            if (jeton !== this._wcJeton) { return }
                            this.wc.etat = 'preparation';
                            const m = await this.cPost(this.cDepot.messageSol, { de });
                            this.wc.etat = 'signature';
                            const res = await s.request({ method: 'signAndSendTransaction', params: { message: m.message } });
                            this.cJournal('ici-envoi', JSON.stringify(res || null).slice(0, 200));
                        }
                        if (jeton !== this._wcJeton) { return }
                        this.wc.etat = 'envoye';
                    } catch (e) {
                        this.wcErreur(e, jeton);
                    }
                },

                /* Le portefeuille est dans la page : connexion, puis il valide le virement. */
                async cPayerIci(f, p) {
                    const jeton = ++this._wcJeton;
                    this.wc = { etat: 'connexion', p, nom: p ? p.nom : 'votre portefeuille', logo: p ? p.logo : '', lien: '', ouvrir: '', erreur: '', qr: false };
                    try {
                        if (!this.cAdresseTron(f)) {
                            if (f.nouveau) {
                                await f.p.request({ method: 'eth_requestAccounts' });
                            } else if (f.p.request) {
                                const r = await f.p.request({ method: 'tron_requestAccounts' });
                                if (r && r.code === 4001) { throw new Error('Connexion refusée dans le portefeuille.') }
                            }
                        }
                        for (let t = 0; t < 5000 && !this.cAdresseTron(f); t += 250) { await new Promise((ok) => setTimeout(ok, 250)) }
                        if (!this.cAdresseTron(f)) { throw new Error('Déverrouillez votre portefeuille, puis réessayez.') }
                        if (jeton !== this._wcJeton) { return }
                        this.wc.etat = 'signature';
                        const tw = (f.p && f.p.tronWeb) || window.tronWeb;
                        // L'USDT : l'appel « transfer » du contrat officiel (6 décimales, plafond de frais 100 TRX).
                        const res = this.cCode === 'USDT'
                            ? await (await tw.contract().at(USDT_TRON)).transfer(this.cDepot.adresse, String(Math.round(this.cDepot.total * 1e6))).send({ feeLimit: 100000000 })
                            : await tw.trx.sendTransaction(this.cDepot.adresse, Math.round(this.cDepot.total * 1e6));
                        this.cJournal('ici-envoi', JSON.stringify(res || null).slice(0, 300));
                        if (jeton !== this._wcJeton) { return }
                        if (!(res && (typeof res === 'string' || res.result || res.txid))) { throw new Error((res && res.code) ? 'Le portefeuille a refusé : ' + res.code : 'Le virement n’est pas parti.') }
                        this.wc.etat = 'envoye';
                    } catch (e) {
                        this.wcErreur(e, jeton);
                    }
                },

                /* ----- WalletConnect (Trust Wallet et « Autre ») : le protocole seul.
                   1. le lien de connexion est préparé dès l'écran ouvert ; 2. il
                   accepte dans son portefeuille ; 3. le serveur prépare le virement
                   exact ; 4. il le valide ; 5. le serveur le diffuse. Le client
                   WalletConnect vit hors d'Alpine (wcHors) : pas de proxy autour. */
                async wcClient() {
                    if (wcHors.client) { return wcHors.client }
                    if (!window.TchinWC) {
                        await new Promise((ok, ko) => {
                            const s = document.createElement('script');
                            s.src = this.crypto.wcScript; s.onload = ok;
                            s.onerror = () => ko(new Error('La connexion aux portefeuilles n’a pas pu se charger. Vérifiez votre connexion.'));
                            document.head.appendChild(s);
                        });
                    }
                    if (!wcHors.client) {
                        wcHors.client = await window.TchinWC.SignClient.init({
                            projectId: this.crypto.wcProjet,
                            // redirect : après la signature, les portefeuilles qui le savent ramènent sur Tchin.
                            metadata: { name: 'Tchin', description: 'Dépôt en crypto sur Tchin', url: window.location.origin, icons: [this.crypto.icone], redirect: { universal: window.location.origin + '/tableau-de-bord' } },
                        });
                    }
                    return wcHors.client;
                },
                /* Un lien de connexion neuf (valable 5 minutes), gardé prêt. */
                async wcLien() {
                    if (wcHors.uri && wcHors.expire > Date.now() + 30000) { return wcHors.uri }
                    if (wcHors.enCours) { return wcHors.enCours }
                    wcHors.enCours = (async () => {
                        const client = await this.wcClient();
                        const { uri, approval } = await client.connect({
                            requiredNamespaces: { tron: { chains: [WC_TRON], methods: ['tron_signTransaction', 'tron_signMessage'], events: [] } },
                        });
                        wcHors.uri = uri; wcHors.expire = Date.now() + 5 * 60 * 1000;
                        wcHors.approbation = approval();
                        wcHors.approbation.catch(() => {});
                        return uri;
                    })();
                    try { return await wcHors.enCours } finally { wcHors.enCours = null }
                },
                wcLancer(p) {
                    const jeton = ++this._wcJeton;
                    this.wc = { etat: 'lien', p, nom: p ? p.nom : 'votre portefeuille', logo: p ? p.logo : '', lien: '', ouvrir: '', erreur: '', qr: false };
                    const bureau = !this.cMobile();
                    const suite = (uri, approbation) => {
                        wcHors.uri = null; // un lien ne sert qu'une fois
                        this.wc.lien = p && p.cle === 'trust' ? 'https://link.trustwallet.com/wc?uri=' + encodeURIComponent(uri) : uri;
                        this.wc.etat = 'connexion';
                        this.cJournal('wc-lien', bureau ? 'qr' : 'ouvre ' + (p ? p.cle : 'autre-appli'));
                        if (bureau) {
                            // Sur ordinateur : il scanne le QR code avec le portefeuille de son téléphone.
                            this.wc.qr = true;
                            this.$nextTick(() => { if (this.$refs.wcQr && window.qrDessine) { this.$refs.wcQr.innerHTML = qrDessine(uri, this.crypto.logo, { niveau: 'Q', rayon: 0.5, reserve: 0.2 }) } });
                        } else {
                            window.location.href = this.wc.lien;
                        }
                        this.wcAttendre(approbation, jeton);
                    };
                    // Lien déjà prêt : on part tout de suite, dans le geste (le téléphone ouvre l'appli).
                    if (wcHors.uri && wcHors.expire > Date.now() + 30000) { return suite(wcHors.uri, wcHors.approbation) }
                    this.wcLien().then((uri) => { if (jeton === this._wcJeton) { suite(uri, wcHors.approbation) } }).catch((e) => this.wcErreur(e, jeton));
                },
                async wcAttendre(approbation, jeton) {
                    try {
                        const session = await approbation;
                        if (jeton !== this._wcJeton || !this.dOpen || !this.cDepot) { return }
                        const compte = (((session.namespaces || {}).tron || {}).accounts || [])[0] || '';
                        const de = compte.split(':')[2] || '';
                        this.cJournal('wc-approuve', ((session.peer && session.peer.metadata && session.peer.metadata.name) || '?') + ' · ' + compte + ' · v=' + ((session.sessionProperties && session.sessionProperties.tron_method_version) || '-'));
                        if (!de) { throw new Error('Ce portefeuille n’a pas donné d’adresse TRON.') }
                        const pair = (session.peer && session.peer.metadata) || {};
                        if (!this.wc.p) { this.wc.nom = pair.name || 'votre portefeuille'; this.wc.logo = (pair.icons || [])[0] || '' }
                        this.wc.ouvrir = this.wc.p && this.wc.p.cle === 'trust' ? 'trust://' : ((pair.redirect && (pair.redirect.native || pair.redirect.universal)) || '');
                        this.wc.qr = false;
                        this.wc.etat = 'preparation';
                        const prep = await this.cPost(this.cDepot.preparer, { de });
                        if (jeton !== this._wcJeton) { return }
                        const tx = prep.tx;
                        const v1 = session.sessionProperties && session.sessionProperties.tron_method_version === 'v1';
                        this.wc.etat = 'signature';
                        this.cJournal('wc-signature', v1 ? 'v1' : 'ancienne');
                        const rep = await wcHors.client.request({
                            topic: session.topic, chainId: WC_TRON,
                            request: { method: 'tron_signTransaction', params: v1 ? { address: de, transaction: tx } : { address: de, transaction: { transaction: tx } } },
                        });
                        if (jeton !== this._wcJeton) { return }
                        // Selon les portefeuilles : la transaction signée, { result: … }, ou la signature seule.
                        let signe = rep && rep.result ? rep.result : rep;
                        if (typeof signe === 'string') { signe = Object.assign({}, tx, { signature: [signe] }) }
                        else if (signe && typeof signe.signature === 'string') { signe = Object.assign({}, tx, signe, { signature: [signe.signature] }) }
                        else if (signe && !signe.raw_data) { signe = Object.assign({}, tx, signe) }
                        if (!signe || !signe.signature || !signe.signature.length) { throw new Error('Le portefeuille n’a pas signé le virement.') }
                        this.wc.etat = 'envoi';
                        await this.cPost(this.cDepot.diffuser, { tx: signe });
                        if (jeton !== this._wcJeton) { return }
                        this.wc.etat = 'envoye';
                        this.cJournal('wc-diffuse', signe.txID || '');
                        wcHors.client.disconnect({ topic: session.topic, reason: { code: 6000, message: 'Dépôt terminé' } }).catch(() => {});
                    } catch (e) {
                        this.wcErreur(e, jeton);
                    }
                },
                wcTexte() {
                    const n = this.wc.nom;
                    return ({
                        lien: 'Connexion à ' + n + '…',
                        connexion: this.wc.qr ? 'Scannez ce QR code avec ' + (this.wc.p ? n : 'le portefeuille de votre téléphone') + '.' : 'Acceptez la connexion dans ' + n + ', puis revenez ici.',
                        preparation: 'Préparation du virement…',
                        signature: 'Validez le virement de ' + (this.cDepot ? this.cu(this.cDepot.total) : '') + ' dans ' + n + '.',
                        envoi: 'Envoi au réseau TRON…',
                        envoye: 'Virement envoyé. Votre solde est crédité dans quelques secondes.',
                        erreur: this.wc.erreur,
                    })[this.wc.etat] || '';
                },
                wcOuvrir() {
                    const l = this.wc.etat === 'signature' ? this.wc.ouvrir : this.wc.lien;
                    if (l) { window.location.href = l }
                },
                wcErreur(e, jeton) {
                    if (jeton !== this._wcJeton) { return }
                    const m = String((e && (e.message || e.msg)) || e || '');
                    this.cJournal('erreur', ((e && e.code) ? e.code + ' ' : '') + m);
                    this.wc.etat = 'erreur';
                    this.wc.erreur = /reject|cancel|denied|declined|refus/i.test(m) ? 'Refusé dans le portefeuille. Vous pouvez réessayer.'
                        : /expir/i.test(m) ? 'Le délai est passé. Réessayez.'
                        : (m || 'Le paiement n’a pas abouti. Réessayez.');
                },
                wcAnnuler() {
                    this._wcJeton++;
                    this.wc = { etat: '', p: null, nom: '', logo: '', lien: '', ouvrir: '', erreur: '', qr: false };
                },
                // Ordre d'affichage des pays au dépôt : Togo, Bénin, Mali d'abord.
                dOrder() {
                    const first = ['TG', 'BJ', 'ML'];
                    const head = first.map(c => this.countries.find(x => x.code === c)).filter(Boolean);
                    const tail = this.countries.filter(x => !first.includes(x.code));
                    return [...head, ...tail];
                },
                dCountryObj() { return this.countries.find(c => c.code === this.dCountry) || null; },
                dMethods() { return this.methods[this.dCountry] || []; },
                dMethodObj() { return this.dMethods().find(m => m.code === this.dMethod) || null; },
                dFlow() { const m = this.dMethodObj(); return m ? (m.flow || 'push') : ''; },
                dNeedsOtp() { return this.dFlow() === 'otp'; },
                dHint() { const m = this.dMethodObj(); return (m && m.hint) || 'Composez le code USSD de votre opérateur pour obtenir votre code de validation.'; },
                dRate() { return this.depositRates[this.dCountry] || 0; },
                dFee() { return Math.round((Number(this.dAmount) || 0) * this.dRate()); },
                dNet() { return (Number(this.dAmount) || 0) - this.dFee(); },
                dDial() { const c = this.countries.find(x => x.code === this.dCountry); return c ? c.dial : ''; },
                dStepValid() {
                    if (this.dStep === 1) return !!this.dCountry;
                    if (this.dStep === 2) return (Number(this.dAmount) || 0) >= 200;
                    if (this.dStep === 3) return !!this.dMethod;
                    if (this.dStep === 4) return (this.dPhone || '').trim().length >= 6 && (!this.dNeedsOtp() || (this.dOtp || '').trim().length >= 3);
                    return false;
                },
                dNext() { if (this.dStepValid() && this.dStep < 4) this.dStep++; },
                dPrev() { if (this.dStep > 1) this.dStep--; },

                /* ----- Envoi à un utilisateur Tchin (même pays, wizard) ----- */
                sOpen: false, sStep: 1, sCountry: '', sQuery: '', sName: '', sHint: '', sAmount: '', sVerifying: false, sErr: '',
                openSend() { this.sOpen = true; this.sStep = 1; this.sCountry = ''; this.sQuery = ''; this.sName = ''; this.sHint = ''; this.sAmount = ''; this.sVerifying = false; this.sErr = ''; },
                sCountryObj() { return this.countries.find(x => x.code === this.sCountry) || null; },
                sSrcBalance() { const c = this.sCountryObj(); return c ? c.balance : 0; },
                sFee() { return Math.round((Number(this.sAmount) || 0) * this.feeUserSend); },
                sNet() { return (Number(this.sAmount) || 0) - this.sFee(); },
                // Un email complet, ou un numéro d'au moins 8 chiffres.
                sValidQuery() {
                    const q = (this.sQuery || '').trim();
                    if (q.includes('@')) return /^\S+@\S+\.\S+$/.test(q);
                    return q.replace(/\D+/g, '').length >= 8;
                },
                async sVerify() {
                    if (!this.sValidQuery() || this.sVerifying) return;
                    this.sErr = ''; this.sName = ''; this.sHint = ''; this.sVerifying = true;
                    try {
                        const r = await fetch('{{ route('user.transfer.lookup') }}', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrf },
                            body: JSON.stringify({ identifier: this.sQuery.trim() }),
                        });
                        const d = await r.json();
                        if (d.ok) { this.sName = d.name; this.sHint = d.hint || ''; this.sStep = 3; }
                        else { this.sErr = d.message || 'Destinataire introuvable.'; }
                    } catch (e) { this.sErr = 'Vérification impossible. Réessayez.'; }
                    this.sVerifying = false;
                },
                sStepValid() {
                    if (this.sStep === 1) return !!this.sCountry && this.sSrcBalance() >= this.minSend;
                    if (this.sStep === 2) return this.sValidQuery();
                    if (this.sStep === 3) { const a = Number(this.sAmount) || 0; return a >= this.minSend && a <= this.sSrcBalance(); }
                    return false;
                },
                sNext() { if (this.sStep === 1 && this.sStepValid()) this.sStep = 2; },
                sPrev() { if (this.sStep > 1) this.sStep--; },
                sPrev() { if (this.sStep > 1) { this.sStep--; this.sErr = ''; } },
            }
        }
    </script>
{{-- Le TPE des comptes Business : la feuille du montant et la caméra (20 oct. 2026). --}}
@if ($business)
    <x-tpe-visage />
@endif
</x-layouts.app>
