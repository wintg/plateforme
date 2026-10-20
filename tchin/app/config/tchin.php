<?php

return [

    // Identité
    'name'        => 'Tchin',
    'tagline'     => 'Encaissez par Mobile Money en Afrique de l’Ouest.',
    'description' => 'Tchin permet à tout commerçant d’encaisser par Mobile Money (Yas, Moov, MTN MoMo, Celtiis, Orange Money) au Togo, au Bénin et au Burkina Faso, avec une seule intégration.',
    'keywords'    => 'mobile money, paiement, Yas, Moov, MTN MoMo, Celtiis, Orange Money, Togo, Bénin, Burkina Faso, UEMOA, FCFA, fintech, lien de paiement, checkout',

    /*
     * La racine réellement servie par le serveur web.
     *
     * Ce n'est PAS `public_path()` : ici le vhost pointe sur `public_html`, à
     * côté de l'application, et `public/` ne garde que le point d'entrée. Tout
     * code qui doit LIRE un fichier public (sa date, sa taille) passe par ici.
     */
    'racine_web' => env('WEB_ROOT', dirname(base_path()).'/public_html'),

    // URLs
    'url'      => 'https://tchin.tech',
    'docs_url' => 'https://doc.wintg.group',
    'demo_url' => 'https://demo.tchin.tech',
    'locale'   => 'fr_FR',

    // Vérification Google Search Console (jeton de la balise meta)
    'google_verification' => 'ZuJtAwxbYVb32uah1v9CAZz0G3nzd8kXB2i-B4r0j7E',

    // Logo & favicon : null = défaut (seront gérés depuis la partie admin plus tard)
    'logo'     => null,
    'favicon'  => null,

    // Chaine WhatsApp officielle. La valeur peut etre surchargee depuis
    // l'admin (table `settings`) ; celle-ci sert de repli.
    'whatsapp_url' => 'https://whatsapp.com/channel/0029Vb8EophD38CJXvb6Un45',

    // Contact direct WhatsApp.
    // `whatsapp` et `whatsapp_display` restent la ligne principale : les pages
    // légales, la vérification et le référencement les lisent. La page Contact
    // affiche toutes les lignes.
    'contact' => [
        'whatsapp'         => '22871230758',
        'whatsapp_display' => '+228 71 23 07 58',
        'whatsapp_lignes'  => [
            ['numero' => '22871230758', 'affiche' => '+228 71 23 07 58'],
            ['numero' => '22893786694', 'affiche' => '+228 93 78 66 94'],
        ],
        // Annoncée sur la page Contact. Tant que la boîte n'existe pas, le
        // serveur refuse les messages (fourre-tout du domaine en :fail:).
        'email'            => 'contact@tchin.tech',
    ],

    // Navigation publique (partagée par les layouts)
    /*
     * Les réseaux cités en pied de page.
     *
     * L'adresse de chacun vit dans les réglages, pas ici : elle se modifie
     * depuis l'administration (« Réseaux sociaux »), sans redéploiement. Une
     * adresse vide fait disparaître son icône — mieux vaut quatre logos qui
     * mènent quelque part que cinq dont un tombe dans le vide.
     *
     * WhatsApp garde la clé « whatsapp_url » qu'il avait déjà : elle sert
     * aussi à la page d'accueil.
     */
    'socials' => [
        ['cle' => 'whatsapp_url',     'nom' => 'WhatsApp',  'path' => 'M.057 24l1.687-6.163a11.867 11.867 0 0 1-1.587-5.945C.16 5.335 5.495 0 12.05 0a11.82 11.82 0 0 1 8.413 3.488 11.82 11.82 0 0 1 3.48 8.414c-.003 6.557-5.338 11.892-11.893 11.892a11.9 11.9 0 0 1-5.688-1.448L.057 24zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884a9.86 9.86 0 0 0 1.51 5.26l-.999 3.648 3.978-1.207zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01a1.1 1.1 0 0 0-.792.372c-.272.297-1.04 1.016-1.04 2.479s1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.247-.694.247-1.289.173-1.413z'],
        ['cle' => 'social_telegram',  'nom' => 'Telegram',  'path' => 'M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0a12 12 0 0 0-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.48.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z'],
        ['cle' => 'social_instagram', 'nom' => 'Instagram', 'path' => 'M12 0C8.74 0 8.333.015 7.053.072 5.775.132 4.905.333 4.14.63c-.789.306-1.459.717-2.126 1.384S.935 3.35.63 4.14C.333 4.905.131 5.775.072 7.053.012 8.333 0 8.74 0 12s.015 3.667.072 4.947c.06 1.277.261 2.148.558 2.913.306.788.717 1.459 1.384 2.126.667.666 1.336 1.079 2.126 1.384.766.296 1.636.499 2.913.558C8.333 23.988 8.74 24 12 24s3.667-.015 4.947-.072c1.277-.06 2.148-.262 2.913-.558.788-.306 1.459-.718 2.126-1.384.666-.667 1.079-1.335 1.384-2.126.296-.765.499-1.636.558-2.913.06-1.28.072-1.687.072-4.947s-.015-3.667-.072-4.947c-.06-1.277-.262-2.149-.558-2.913-.306-.789-.718-1.459-1.384-2.126C21.319 1.347 20.651.935 19.86.63c-.765-.297-1.636-.499-2.913-.558C15.667.012 15.26 0 12 0zm0 2.16c3.203 0 3.585.016 4.85.071 1.17.055 1.805.249 2.227.415.562.217.96.477 1.382.896.419.42.679.819.896 1.381.164.422.36 1.057.413 2.227.057 1.266.07 1.646.07 4.85s-.015 3.585-.074 4.85c-.061 1.17-.256 1.805-.421 2.227-.224.562-.479.96-.899 1.382-.419.419-.824.679-1.38.896-.42.164-1.065.36-2.235.413-1.274.057-1.649.07-4.859.07-3.211 0-3.586-.015-4.859-.074-1.171-.061-1.816-.256-2.236-.421-.569-.224-.96-.479-1.379-.899-.421-.419-.69-.824-.9-1.38-.165-.42-.359-1.065-.42-2.235-.045-1.26-.061-1.649-.061-4.844 0-3.196.016-3.586.061-4.861.061-1.17.255-1.814.42-2.234.21-.57.479-.96.9-1.381.419-.419.81-.689 1.379-.898.42-.166 1.051-.361 2.221-.421 1.275-.045 1.65-.06 4.859-.06l.045.03zm0 3.678a6.162 6.162 0 1 0 0 12.324 6.162 6.162 0 1 0 0-12.324zM12 16c-2.21 0-4-1.79-4-4s1.79-4 4-4 4 1.79 4 4-1.79 4-4 4zm7.846-10.405a1.441 1.441 0 0 1-2.88 0 1.44 1.44 0 0 1 2.88 0z'],
        ['cle' => 'social_facebook',  'nom' => 'Facebook',  'path' => 'M9.101 23.691v-7.98H6.627v-3.667h2.474v-1.58c0-4.085 1.848-5.978 5.858-5.978.401 0 .955.042 1.468.103a8.68 8.68 0 0 1 1.141.195v3.325a8.623 8.623 0 0 0-.653-.036 26.805 26.805 0 0 0-.733-.009c-.707 0-1.259.096-1.675.309a1.686 1.686 0 0 0-.679.622c-.258.42-.374.995-.374 1.752v1.297h3.919l-.386 2.103-.287 1.564h-3.246v8.245C19.396 23.238 24 18.179 24 12.044c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.628 3.874 10.35 9.101 11.647z'],
        ['cle' => 'social_youtube',   'nom' => 'YouTube',   'path' => 'M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z'],
    ],

    // Le groupe derrière Tchin, cité en pied de page, et ses sites voisins.
    'wintg' => [
        'name'   => 'WINTG',
        'url'    => 'https://wintg.group',
        'statut' => 'https://statut.wintg.group',
        'event'  => 'https://event.wintg.group',
        'job'    => 'https://job.wintg.group',
    ],

    // Le discours marchand d'abord — ce que c'est, ce que ça coûte — puis le
    // support, puis Transfert, qui est l'outil à part : le seul utilisable
    // sans compte.
    'nav' => [
        ['label' => 'Tarifs',          'route' => 'tarifs'],
        ['label' => 'Partenaires',     'route' => 'partenaires'],
        ['label' => 'Contact',         'route' => 'contact'],
        ['label' => 'Transfert',       'route' => 'envoi'],
    ],

    // Données métier réutilisables
    // La banque s'ouvre à tous quand la néobanque est activée dans
    // l'administration (« Néobanque »). Ce drapeau n'est plus qu'une porte de
    // secours : vrai, il l'ouvre aussi. Fermée, ses pages et ses routes
    // répondent 404, seule la feuille de présentation s'affiche.
    'bank_open' => false,

    /*
     * Ceux qui entrent dans la banque avant tout le monde.
     *
     * Adresses e-mail, en minuscules. Ils voient exactement ce que verront les
     * autres à l'ouverture — vrai contrat, vrais soldes, vrais intérêts — pour
     * que ce qui sera livré ait déjà servi. Vider la liste referme la porte ;
     * passer 'bank_open' à true la rend inutile.
     */
    'bank_testers' => [
        'affi.win.tg@gmail.com',
    ],

    // Taux de départ de l'épargne, en proportion annuelle (3 % = 0.03). Le taux
    // appliqué se règle dans l'administration (« Néobanque »).
    'savings_rate' => 0.03,

    'operators' => ['Yas', 'Moov Money', 'MTN MoMo', 'Celtiis', 'Orange Money'],
    // Les pays où Tchin travaille (28 sept. 2026) : voir aussi operators.actifs.
    'countries' => ['Togo', 'Bénin', 'Burkina Faso'],

    // Tarifs affichés (têtes de gondole — les grilles détaillées sont dans 'fees')
    'pricing' => [
        'deposit'      => 'dès 3,5 %',
        'withdraw'     => 'dès 1,9 %',
        'withdraw_min' => '500 FCFA',
        'transfer'     => '1,5 %',
    ],

    /*
     | Grille de frais Tchin (commission facturée au marchand), par palier de VOLUME MENSUEL.
     | Chaque palier = [plafond_exclusif (null = au-delà), taux].
     | Groupes ENCAISSEMENT  : A = Bénin · B = SN/CM/CI/BF/TG
     | Groupes RETRAIT       : A = Bénin · B1 = BF/CI/TG/ML · B2 = SN/CM
     */
    'fees' => [
        'payin' => [
            'A' => [[10_000_000, 0.035], [500_000_000, 0.030], [null, 0.025]],
            'B' => [[10_000_000, 0.040], [500_000_000, 0.036], [null, 0.034]],
        ],
        'payout' => [
            'A'  => [[10_000_000, 0.028], [100_000_000, 0.025], [null, 0.019]],
            'B1' => [[10_000_000, 0.034], [100_000_000, 0.031], [null, 0.027]],
            'B2' => [[10_000_000, 0.034], [100_000_000, 0.032], [null, 0.031]],
        ],
    ],

    // Email professionnel (plan unique)
    'email_plan' => [
        'price'   => '1 500 FCFA',
        'period'  => '/mois',
        'storage' => '5 Go',
        'aliases' => '2 alias',
    ],

    /*
     | Abonnements : francs ajoutés au TOUT PREMIER paiement pour vérifier que le
     | numéro et l'opérateur répondent vraiment. Cette somme revient à Tchin ;
     | elle n'est pas remboursée (aucun remboursement n'est géré).
     */
    'subscription_setup_fee' => 10,

    // Frais de transfert entre soldes pays (1,5%)
    'transfer_fee' => 0.015,

    // Clé du sceau des transactions (App\Support\Sceau) : HMAC-SHA256. Ne jamais
    // la changer ni la perdre (voir la classe).
    'cle_sceau' => env('TCHIN_CLE_SCEAU'),

    // Frais d'envoi à un autre utilisateur Tchin, même pays (0 = gratuit)
    'user_transfer_fee' => 0,

    // Frais de retrait (3,5%)
    'withdraw_fee' => 0.035,

    /*
     | Envoi d'argent public (page /envoi) : d'un mobile money vers un autre,
     | sans compte Tchin. Le coût reel PayDunya (encaissement + decaissement)
     | tourne autour de 4,25 % selon le pays et le palier de volume ; on facture
     | toujours 6 %, la marge s'ajuste d'elle-meme.
     |
     | Les deux plafonds sont des garde-fous anti-fraude, pas des limites
     | techniques : un montant maximum par operation, et un nombre d'envois par
     | jour et par NUMERO EXPEDITEUR.
     */
    /*
     | Identite legale de l'editeur.
     |
     | Le bloc d'identite N'EST PLUS AFFICHE sur /legal : la page renvoie vers le
     | canal de contact. Ces cles restent ici, pretes a etre renseignees lors de
     | la revision d'octobre 2026 ; il faudra alors remettre le tableau dans
     | resources/views/pages/legal.blade.php, section « Editeur du service ».
     */
    'legal' => [
        'raison_sociale' => null,
        'forme'          => null,
        'rccm'           => null,
        'siege'          => null,
        'directeur'      => null,
        'hebergeur'      => null,
        'version'        => '2.0',
        'updated_at'     => 'septembre 2026',
    ],

    'envoi' => [
        'frais'    => 0.06,
        'min'      => 500,
        'max'      => 100_000,
        'par_jour' => 2,
    ],

    // Clés API du site de démonstration (compte réel — live)
    'demo_pk' => env('DEMO_API_PK', ''),
    'demo_sk' => env('DEMO_API_SK', ''),

    // Pays en zone FCFA CEMAC (XAF) — le reste est en FCFA UEMOA (XOF).
    // PayDunya ne peut PAS transférer entre ces deux zones monétaires : on bloque
    // donc les transferts/retraits inter-zones (ex. Bénin ↔ Cameroun).
    'xaf_countries' => ['CM'],

    // Comptes PayDunya (plateforme) par pays — pour le transfert compte-à-compte réel
    'paydunya_accounts' => [
        'TG' => 'BTG1565157235',
        'ML' => 'BML0405840473',
        'SN' => 'BSN2543018688',
        'CM' => 'BCM7897890475',
        'BF' => 'BBF0528892087',
        'BJ' => 'BBJ2680925228',
        'CI' => 'BCI4831134956', // 2e compte CI dispo : BCI6651632809
    ],


    // Liste des fonctionnalités (page /fonctionnalites + pages détail /fonctionnalites/{slug})
    /*
    |--------------------------------------------------------------------------
    | Fonctionnalités
    |--------------------------------------------------------------------------
    |
    | Une entrée = une carte sur /fonctionnalites + sa page de détail.
    | 'soon'  : la carte n'est pas cliquable, la page annonce l'ouverture.
    | 'new'   : badge « Nouveau », affiché jusqu'à 'features_new_until'.
    | 'banque': offre de la néobanque — n'apparaît que si elle est activée
    |           dans l'administration.
    | Dans 'chiffres', {encaissement} et {decaissement} prennent les tarifs
    | publiés sur la page Tarifs.
    |
    */

    'features_new_until' => '2026-08-30 23:59:59',

    'features' => [

        'encaissement' => [
            't' => 'Paiement par Mobile Money', 'tag' => 'Encaissement', 'i' => 'in', 'nav' => 'Encaissement',
            'd' => "Encaissez par Orange Money, MTN, Moov, Wave, Free Money… dans 7 pays.",
            'accroche' => "Recevez l'argent de vos clients par Mobile Money, dans sept pays, sans matériel et sans ouvrir un compte marchand chez chaque opérateur. L'argent arrive sur votre solde Tchin, et vous en disposez comme vous voulez.",
            'chiffres' => [['7', 'pays couverts'], ['{encaissement}', 'de frais'], ['0 F', "à l'ouverture"]],
            'points' => [
                ['Tous les opérateurs, une seule intégration', "Orange Money, MTN MoMo, Moov Money, Wave, Free Money, Expresso, Wizall, Djamo. Un seul interlocuteur : nous."],
                ['Le client paie comme il en a l’habitude', "Confirmation sur son téléphone, code USSD ou passage par une application : chaque opérateur garde sa façon de faire, et nous guidons le client à chaque étape."],
                ['Un solde par pays', "Vous voyez ce qui rentre, d’où et à quelle heure. Chaque pays garde sa monnaie et son solde."],
                ['Vous êtes prévenu', "Sur votre tableau de bord et, si vous le voulez, sur votre serveur."],
            ],
            'etapes' => [
                ['Vous demandez le paiement', "Depuis un lien, votre boutique ou notre API."],
                ['Le client valide', "Sur son téléphone, en quelques secondes."],
                ['Votre solde est crédité', "Dès que l’opérateur nous confirme l’opération."],
            ],
            'pays' => true,
            'doc'  => ['doc.encaissement', "Documentation : encaisser"],
        ],

        'decaissement' => [
            't' => 'Décaissement par Mobile Money', 'tag' => 'Décaissement', 'i' => 'out', 'nav' => 'Décaissement',
            'd' => "Reversez vos fonds vers un compte Mobile Money, à la demande.",
            'accroche' => "Sortez votre argent quand vous le décidez, vers le numéro Mobile Money de votre choix. À la main depuis votre tableau de bord, ou automatiquement depuis votre application.",
            'chiffres' => [['{decaissement}', 'de frais'], ['500 FCFA', 'minimum'], ['7', 'pays']],
            'points' => [
                ['Vers le numéro de votre choix', "Le vôtre, celui d’un fournisseur, celui d’un employé."],
                ['Deux façons de faire', "Un retrait à la main depuis le tableau de bord, ou un décaissement par API pour payer plusieurs personnes depuis votre application."],
                ['Les frais annoncés avant', "Depuis le tableau de bord, les frais sont pris dans le montant saisi. Par API, ils s’ajoutent : votre destinataire reçoit exactement la somme demandée."],
                ['Chaque monnaie chez elle', "Un solde se retire dans son espace monétaire. Le Cameroun ne se mélange pas aux pays UEMOA."],
            ],
            'etapes' => [
                ['Choisissez le solde', "Et le pays de réception."],
                ['Indiquez le montant et le numéro', "Le calcul s’affiche avant que vous validiez."],
                ['L’argent part', "Et l’opération apparaît dans vos transactions."],
            ],
            'pays' => true,
            'doc'  => ['doc.retrait', "Documentation : décaisser"],
        ],

        'liens' => [
            't' => 'Liens de paiement', 'tag' => 'Sans site web', 'i' => 'link', 'nav' => 'Liens de paiement',
            'd' => "Générez un lien, partagez-le, encaissez — sans site web.",
            'accroche' => "Créez un lien, partagez-le sur WhatsApp, en story ou en boutique. Le client paie depuis son téléphone, vous êtes crédité. Aucun site, aucune ligne de code.",
            'chiffres' => [['0', 'ligne de code'], ['2 min', 'pour créer un lien'], ['7', 'pays']],
            'points' => [
                ['Une page de paiement soignée', "Titre, description et image : votre produit s’affiche proprement, sur téléphone comme sur ordinateur."],
                ['Montant fixe ou libre', "Vendez un article à prix fixe, ou laissez le client saisir ce qu’il donne."],
                ['Un lien qui sert autant que vous voulez', "Pour une commande précise, ou en permanence pour votre boutique."],
                ['Vous suivez chaque paiement', "Qui a payé, quand, et par quel opérateur."],
            ],
            'etapes' => [
                ['Créez le lien', "Un titre, un montant, une image si vous voulez."],
                ['Partagez-le', "WhatsApp, Facebook, SMS, QR code en boutique."],
                ['Encaissez', "Votre solde est crédité à chaque paiement."],
            ],
            'pays' => true,
        ],

        'abonnements' => [
            't' => 'Abonnements récurrents', 'tag' => 'Récurrent', 'i' => 'repeat', 'nav' => 'Abonnements',
            'd' => "Facturez vos clients automatiquement, chaque mois.",
            'accroche' => "Facturez vos clients automatiquement — chaque mois, chaque trimestre, chaque semestre ou chaque année — sans avoir à leur redemander quoi que ce soit.",
            'chiffres' => [['4', 'périodicités'], ['+10 F', 'une seule fois'], ['3 jours', 'de délai']],
            'points' => [
                ['Le moyen de paiement est enregistré une fois', "Au premier paiement, majoré de 10 FCFA, nous vérifions le numéro et l’enregistrons. Toutes les échéances suivantes sont au montant exact."],
                ['Le prélèvement se fait tout seul', "À chaque échéance, nous demandons le paiement et prévenons votre serveur du résultat."],
                ['Trois jours pour régulariser', "Si une échéance échoue, le client dispose de trois jours. Votre application voit l’état exact par l’API."],
                ['Un rappel avant l’échéance', "Si vous le souhaitez, nous écrivons à votre client trois jours avant chaque prélèvement."],
            ],
            'etapes' => [
                ['Le client souscrit', "Il paie une première fois et son numéro est enregistré."],
                ['Nous prélevons à l’échéance', "Automatiquement, à la périodicité choisie."],
                ['Votre serveur est prévenu', "Réussite ou échec, vous savez toujours où vous en êtes."],
            ],
            'note' => "Le prélèvement automatique n’est possible qu’avec les opérateurs qui envoient une demande de confirmation sur le téléphone. La liste exacte, pays par pays, est dans la documentation.",
            'doc'  => ['doc.abonnements', "Documentation : abonnements"],
        ],

        'api' => [
            't' => 'API & Webhooks', 'tag' => 'Développeurs', 'i' => 'api', 'nav' => 'API et webhooks',
            'd' => "Intégrez les paiements dans votre app avec une API claire.",
            'accroche' => "Une API REST, des webhooks signés, et deux façons d’encaisser : en envoyant le client sur notre page, ou en gardant tout chez vous.",
            'chiffres' => [['REST', 'et JSON'], ['HMAC-SHA256', 'signatures'], ['5 min', 'de réconciliation']],
            'points' => [
                ['Avec ou sans redirection', "Envoyez le client sur notre page de paiement, ou gardez-le sur votre site et pilotez tout par l’API."],
                ['Des webhooks signés', "Chaque notification porte une signature HMAC-SHA256 et un horodatage : vous vérifiez que c’est bien nous qui écrivons."],
                ['Rien ne se perd', "Un service relit toutes les cinq minutes les paiements restés en attente, corrige leur statut et renotifie votre serveur."],
                ['Un espace de test dans la documentation', "Essayez chaque appel avec vos propres clés, sans écrire une ligne."],
            ],
            'etapes' => [
                ['Créez vos clés', "Depuis votre tableau de bord, en mode test puis en réel."],
                ['Appelez l’API', "Un paiement, un décaissement, un abonnement."],
                ['Recevez le webhook', "Vérifiez la signature, et le tour est joué."],
            ],
            'doc' => ['doc', "Voir la documentation"],
        ],

        'parrainage' => [
            't' => 'Parrainage', 'tag' => 'Récompenses', 'i' => 'gift', 'new' => true, 'nav' => 'Parrainage',
            'd' => "Invitez vos proches sur Tchin et recevez des récompenses.",
            'accroche' => "Invitez d’autres marchands sur Tchin, et touchez une part de nos frais sur leurs opérations — à vie.",
            'chiffres' => [['1/3', 'de notre marge'], ['0 F', 'pour transférer vos gains'], ['à vie', 'sans limite']],
            'points' => [
                ['Vous touchez une part, à vie', "Un tiers de notre marge sur leurs encaissements, leurs recharges et leurs retraits. Sans limite de durée."],
                ['Vos gains vous appartiennent', "Transférez-les sur l’un de vos soldes sans aucun frais, ou retirez-les sur un numéro Mobile Money."],
                ['Tout est visible', "Vos filleuls, ce que chacun vous a rapporté, et le détail de chaque commission."],
            ],
            'etapes' => [
                ['Partagez votre code', "Un lien à envoyer, rien de plus."],
                ['Ils ouvrent leur compte', "Et commencent à encaisser avec Tchin."],
                ['Vous êtes payé', "À chaque opération qu’ils font, sans rien avoir à faire."],
            ],
        ],

        /* ---------------------------------------------------------------
         | La banque. Ces quatre modules n'ont PAS de 'soon' : c'est
         | l'interrupteur « Néobanque » qui décide. Allumé, leurs pages
         | s'ouvrent et le menu les rend cliquables ; éteint, elles
         | répondent 404 et le menu les grise en « bientôt ».
         |
         | Les taux ne sont pas écrits ici : {epargne} et {pret} prennent
         | ceux de l'administration. Le jour du lancement, il n'y a rien à
         | coder — seulement un interrupteur à basculer.
         */

        'epargne' => [
            't' => 'Épargne rémunérée', 'tag' => 'Épargne', 'i' => 'save', 'banque' => true,
            'nav' => 'Épargne',
            'd' => "Placez ce dont vous n’avez pas besoin tout de suite, et retirez quand vous voulez.",
            'accroche' => "Sur votre solde, votre argent dort. Placé sur votre épargne Tchin, il rapporte {epargne} par an — et il reste à vous : vous le reprenez quand vous voulez, sans préavis ni pénalité.",
            'chiffres' => [['{epargne}', 'par an'], ['500 F', 'pour commencer'], ['0 F', 'de frais']],
            'points' => [
                ['Les intérêts courent chaque jour', "Chaque soir, votre épargne gagne un trois-cent-soixante-cinquième du taux annuel. Ce que vous déposez aujourd’hui rapporte dès ce soir, et cesse de rapporter le jour où vous le reprenez."],
                ['Versés le premier du mois', "Ce qui a couru pendant le mois devient de l’argent sur votre épargne le 1er du mois suivant. Les centimes, eux, continuent de courir : rien ne se perd en route."],
                ['Disponible à tout moment', "Aucune date d’anniversaire, aucun blocage. C’est le coffre qui bloque, pas l’épargne."],
                ['Une épargne par pays', "Chaque solde pays a la sienne, dans sa propre monnaie."],
            ],
            'etapes' => [
                ['Placez une somme', "À partir de 500 F, depuis l’espace Banque de votre tableau de bord."],
                ['Elle travaille toute seule', "Vous suivez jour après jour les intérêts courus."],
                ['Vous la reprenez quand vous voulez', "Elle revient sur votre solde, immédiatement."],
            ],
        ],

        'prets' => [
            't' => 'Prêts', 'tag' => 'Crédit', 'i' => 'loan', 'banque' => true,
            'nav' => 'Prêts',
            'd' => "Empruntez sur votre activité, avec un intérêt clair et rien d’autre à côté.",
            'accroche' => "Ce que vous pouvez emprunter dépend de ce que vous encaissez réellement chez Tchin. Pas de dossier à monter, pas de garant à trouver : votre activité parle pour vous.",
            'chiffres' => [['{pret}', 'par mois'], ['0 F', 'de dossier'], ['sans', 'garant']],
            'points' => [
                ['Votre activité tient lieu de dossier', "Nous voyons vos encaissements : c’est sur eux que se calcule ce que vous pouvez emprunter, et rien d’autre n’est demandé."],
                ['Un intérêt, et c’est tout', "{pret} par mois. Aucun frais de dossier, aucune assurance obligatoire, aucun frais caché."],
                ['Vous savez avant de demander', "Le montant possible et le coût s’affichent dans l’espace Banque, avant toute demande."],
            ],
            'etapes' => [
                ['Encaissez avec Tchin', "C’est votre activité qui ouvre le droit."],
                ['Demandez le montant', "Depuis l’espace Banque, en quelques secondes."],
                ['Remboursez', "Selon l’échéancier affiché au moment de la demande."],
            ],
            'note' => "Le prêt est proposé selon votre activité : demander n’est pas obtenir, et le montant possible varie d’un mois à l’autre.",
        ],

        'coffre-fort' => [
            't' => 'Coffre-fort', 'tag' => 'Mise de côté', 'i' => 'vault', 'banque' => true,
            'nav' => 'Coffre-fort',
            'd' => "Bloquez une somme et n’y touchez plus : elle n’est qu’à vous.",
            'accroche' => "Un coffre qui n’est qu’à vous : vous y bloquez une somme, et vous n’y touchez plus. Chaque opération y est scellée à la précédente, comme les maillons d’une chaîne — rien ne s’y modifie après coup.",
            'chiffres' => [['100 %', 'à vous seul'], ['scellé', 'maillon par maillon'], ['0 F', 'de frais']],
            'points' => [
                ['À l’abri de la semaine', "Ce qui entre au coffre quitte votre solde : il ne part plus dans une dépense qui n’était pas prévue."],
                ['Une chaîne qu’on ne réécrit pas', "Chaque mouvement est scellé au précédent. L’historique se lit, il ne se retouche pas."],
                ['Vous décidez de l’ouverture', "Le coffre bloque parce que vous l’avez voulu, et c’est vous qui le rouvrez."],
            ],
            'etapes' => [
                ['Choisissez la somme', "Depuis l’espace Banque, sur le solde de votre choix."],
                ['Elle est scellée', "Elle sort de votre solde et entre au coffre."],
                ['Vous rouvrez quand c’est le moment', "L’argent revient sur votre solde."],
            ],
        ],

        'depenses' => [
            't' => 'Gestion des dépenses', 'tag' => 'Budget', 'i' => 'chart', 'banque' => true,
            'nav' => 'Gestion des dépenses',
            'd' => "Vos entrées et vos sorties, classées toutes seules.",
            'accroche' => "Sachez où part chaque franc. Vos entrées et vos sorties sont classées toutes seules, de quoi voir ce qui coûte vraiment — sans tenir un cahier.",
            'chiffres' => [['Auto', 'classement'], ['7', 'pays'], ['0 F', 'de frais']],
            'points' => [
                ['Classé sans rien saisir', "Chaque opération de votre compte trouve sa catégorie toute seule."],
                ['Le mois d’un coup d’œil', "Ce qui est entré, ce qui est sorti, et où c’est parti."],
                ['Chaque pays à part', "Les monnaies ne se mélangent pas, les dépenses non plus."],
            ],
            'etapes' => [
                ['Encaissez et payez normalement', "Rien à faire de plus."],
                ['Tout se range', "Les catégories se posent au fil des opérations."],
                ['Vous lisez', "Et vous décidez de ce qui doit changer."],
            ],
        ],

        /* ---------------------------------------------------------------
         | Les modules annoncés dans le méga-menu et pas encore construits.
         | Ils portent 'soon' : leur carte n'est pas cliquable ailleurs, et
         | leur page annonce l'ouverture. Rien n'y est promis de plus que
         | leur nom — le détail s'écrira quand le module existera.
         */

        'qr' => [
            't' => 'Paiement par QR code', 'tag' => 'En boutique', 'i' => 'qr',
            'nav' => 'Paiement par QR code',
            'd' => "Affichez votre QR code, le client scanne et paie. Ouvert à tous les comptes.",
            'accroche' => "Un code affiché sur votre comptoir, sur une affiche ou sur votre écran. Le client le scanne avec son téléphone, choisit son réseau et paie — vous n’avez rien à saisir, rien à brancher.",
        ],

        'push' => [
            't' => 'Envoi de paiements en masse', 'tag' => 'Comptes business', 'i' => 'mass',
            'soon' => true, 'business' => true,
            'nav' => 'Envoi en masse',
            'd' => "Payez des centaines de destinataires en une fois. Réservé aux comptes business.",
        ],

        'letou' => [
            't' => 'Letou', 'tag' => 'Assistant', 'i' => 'letou',
            'nav' => 'Letou',
            'd' => "L’assistant du groupe, qui répond avec vos chiffres à vous.",
            'accroche' => "Letou lit votre compte : vos encaissements, vos soldes, vos liens de paiement. Vous lui posez la question en français, il répond avec vos chiffres à vous — pas avec une moyenne.",
            'chiffres' => [['en français', 'et rien d’autre'], ['vos', 'chiffres'], ['0 F', 'en plus']],
            'points' => [
                ['Il répond sur votre compte', "Combien j’ai encaissé cette semaine, quel réseau me fait échouer, quel lien rapporte le plus : la réponse sort de vos opérations."],
                ['Il prépare, vous validez', "Un résumé de journée, une relance à envoyer : il l’écrit, vous décidez."],
                ['Le même assistant pour tout le groupe', "Letou sert déjà les boutiques Kiakou. Chez Tchin, il regarde vos paiements."],
            ],
            'etapes' => [
                ['Posez votre question', "En français, comme à quelqu’un."],
                ['Il cherche dans votre compte', "Vos transactions, vos soldes, vos liens."],
                ['Il répond, chiffres à l’appui', "Et vous dit d’où vient chaque chiffre."],
            ],
        ],

        /* ---------------------------------------------------------------
         | Le transfert existe déjà : entre comptes Tchin, entre vos soldes
         | pays, et l'outil public pour envoyer sans compte.
         */

        'transfert' => [
            't' => 'Transfert', 'tag' => 'Entre comptes', 'i' => 'transfer', 'nav' => 'Transfert',
            'd' => "Envoyez vers un autre compte Tchin, ou d’un de vos soldes pays à un autre.",
            'accroche' => "L’argent qui reste chez Tchin se déplace sans passer par un opérateur : vers le compte d’un autre marchand, ou d’un de vos soldes pays à un autre.",
            'chiffres' => [['0 F', 'vers un compte Tchin'], ['7', 'pays'], ['immédiat', 'sur le solde']],
            'points' => [
                ['Vers un autre compte Tchin', "Le destinataire est reconnu à son identifiant, et son solde est crédité tout de suite. Aucun frais n’est prélevé."],
                ['Entre vos propres soldes', "Chaque pays a son solde : vous déplacez ce qu’il faut, quand il le faut. Le tarif appliqué est celui de la page Tarifs."],
                ['Sans opérateur au milieu', "Rien ne sort du réseau Tchin : pas d’attente de confirmation, pas d’échec de réseau."],
                ['À quelqu’un qui n’a pas de compte', "L’outil Transfert du site envoie de l’argent d’un numéro Mobile Money à un autre, sans ouvrir de compte."],
            ],
            'etapes' => [
                ['Choisissez d’où part l’argent', "Le solde pays à débiter."],
                ['Indiquez la destination', "Un autre compte Tchin, ou l’un de vos soldes."],
                ['C’est fait', "Le solde est crédité, l’opération apparaît dans vos transactions."],
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Plateformes du groupe
    |--------------------------------------------------------------------------
    | Kiakou et les autres sites du groupe n'ont pas de comptes à eux : leurs
    | utilisateurs sont des comptes Tchin. La clé partagée protège les appels
    | de serveur à serveur ; la liste d'hôtes dit vers qui /sso accepte de
    | renvoyer un jeton de session.
    */
    'partner_key' => env('PARTNER_KEY'),

    'partner_hosts' => array_filter(explode(',', (string) env('PARTNER_HOSTS', 'kiakou.com'))),

    // letou sert les images de ses e-mails (kit letou v2.0) : voir App\Mail\LetouOtpMail.
    'letou_url' => env('LETOU_URL', 'https://xn--ltou-5oa.dev'),

];
