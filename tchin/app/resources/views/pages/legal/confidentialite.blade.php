{{-- Document 03 : Politique de confidentialité (v4, 23 oct. 2026). --}}
@php
    $traitements = [
        ['Compte et relation', 'Nom et prénoms, nom d’entreprise, Tchin ID, adresse électronique, téléphone, pays, photo de profil, préférences (devise, fuseau horaire, notifications).', 'Créer et gérer votre Compte, vous identifier, vous écrire au sujet du service, assurer le support.', 'Exécution du Contrat', 'Durée du Compte, puis 10 ans après sa clôture pour les éléments exigés par la loi'],
        ['Vérification d’identité', 'Photographies de la pièce d’identité, données lues sur la pièce (nom, date de naissance, numéro, dates de validité), selfie et contrôle de présence, résultat de l’analyse.', 'Satisfaire nos obligations de vigilance, prévenir la fraude et l’usurpation d’identité, empêcher les comptes multiples.', 'Obligation légale', '10 ans après la fin de la relation'],
        ['Paiement par visage', 'Gabarit numérique du visage calculé à partir des photos d’enregistrement, photos d’enregistrement, photos prises à la caisse.', 'Vous reconnaître lorsque vous choisissez de payer avec votre visage, et empêcher qu’un même visage serve à deux comptes.', 'Consentement explicite', 'Jusqu’à la désactivation ou la suppression ; photos de caisse effacées après l’analyse'],
        ['Opérations', 'Montants, dates, moyens et réseaux, numéros de téléphone, adresses et identifiants de transactions crypto, contreparties, statuts, frais, références.', 'Exécuter vos Opérations, tenir votre historique et notre comptabilité, répondre aux autorités.', 'Exécution du Contrat et obligation légale', '10 ans après l’Opération'],
        ['Clients des Marchands', 'Nom, numéro Mobile Money, adresse électronique, réponses aux formulaires de paiement, adresse crypto d’envoi.', 'Exécuter le paiement demandé par le Marchand et lui transmettre les informations prévues par son formulaire.', 'Exécution du paiement et obligation légale', '10 ans après le paiement ; réponses de formulaire : durée fixée par le Marchand'],
        ['Sécurité et prévention de la fraude', 'Adresse IP, type d’appareil et de navigateur, journaux de connexion, Tchin PIN sous forme chiffrée irréversible, clé publique de la biométrie de l’appareil, scores et alertes de risque.', 'Protéger votre Compte, détecter la fraude et les accès non autorisés, garantir l’intégrité des soldes.', 'Intérêt légitime et obligation légale', 'Journaux : 12 mois ; autres données : durée du Compte'],
        ['Letou', 'Messages, pièces jointes, transcriptions de la voix, éléments mémorisés à votre demande, agents et tâches programmées, avis sur les réponses.', 'Faire fonctionner l’assistant à votre demande et améliorer ses connaissances générales, sans donnée personnelle.', 'Exécution du Contrat', 'Jusqu’à la suppression de la discussion ou du Compte ; pièces non envoyées : 24 heures'],
        ['Assistants d’IA connectés', 'Le nom de l’assistant que vous avez autorisé, l’empreinte de ses jetons d’accès, les informations de votre Compte qu’il demande pendant que vous l’utilisez (soldes, opérations, liens, ventes, relevés), les demandes d’Opération qu’il prépare et leur suite.', 'Faire fonctionner l’assistant (ChatGPT, Claude ou un autre) que vous avez vous-même connecté à votre Compte, à votre demande et dans les limites que vous avez autorisées.', 'Exécution du Contrat (votre autorisation)', 'Jetons : 30 jours au plus, ou jusqu’à ce que vous coupiez l’accès ; relevés PDF : 24 heures ; demandes préparées : comme les Opérations'],
        ['Communication', 'Abonnement du navigateur aux notifications, choix par type d’avis, numéro inscrit à la lettre d’information WhatsApp.', 'Vous prévenir des événements de votre Compte et, si vous l’avez demandé, des nouveautés.', 'Consentement', 'Jusqu’au retrait du consentement'],
        ['Mesure d’audience et publicité', 'Pages consultées, durée et parcours de visite, identifiants de cookies et de pixels, appareil, provenance (campagne publicitaire), inscription réalisée après une publicité.', 'Mesurer l’audience du site, vous présenter nos publicités sur les réseaux sociaux et les moteurs de recherche, mesurer l’efficacité de nos campagnes.', 'Consentement (bandeau cookies)', '13 mois au plus ; choix conservé 6 mois'],
    ];
@endphp

<article id="confidentialite-1">
    <h3><span>3.1</span>Notre engagement</h3>
    <p>La confiance est au cœur d’un service de paiement. Wintg s’engage à traiter vos données personnelles de manière licite, loyale et transparente, à ne collecter que ce qui est nécessaire, à les protéger et à ne jamais les vendre. La présente politique explique quelles données nous traitons, pourquoi, sur quel fondement, avec qui nous les partageons, combien de temps nous les gardons et comment exercer vos droits.</p>
    <p>Elle s’applique à toutes les données traitées par Tchin, sur le site, les applications, les API, les pages de paiement et l’assistant Letou.</p>
</article>

<article id="confidentialite-2">
    <h3><span>3.2</span>Responsable du traitement et cadre légal</h3>
    <p>Le responsable du traitement est Wintg, dont les coordonnées figurent dans les mentions légales (document 08). Pour les données de leurs propres clients collectées par un formulaire de paiement ou par l’API de vérification d’identité, les Marchands sont responsables de traitement et Wintg agit pour leur compte, comme sous-traitant.</p>
    <p>Nous appliquons la loi togolaise n° 2019-014 du 29 octobre 2019 relative à la protection des données à caractère personnel, ainsi que les lois équivalentes des pays où Tchin est proposé, notamment au Bénin le Code du numérique (loi n° 2017-20 du 20 avril 2018) et au Burkina Faso la loi n° 001-2021/AN du 30 mars 2021 portant protection des personnes à l’égard du traitement des données à caractère personnel.</p>
</article>

<article id="confidentialite-3">
    <h3><span>3.3</span>Données traitées, finalités, fondements et durées</h3>
    <p>Pour chaque usage, voici les données concernées, la raison du traitement, son fondement juridique et la durée de conservation.</p>
    <div class="lg-tableau">
        @foreach ($traitements as [$titre, $donnees, $pourquoi, $base, $duree])
            <div>
                <strong>{{ $titre }}</strong>
                <dl>
                    <dt>Données</dt><dd>{{ $donnees }}</dd>
                    <dt>Finalité</dt><dd>{{ $pourquoi }}</dd>
                    <dt>Fondement</dt><dd>{{ $base }}</dd>
                    <dt>Durée</dt><dd>{{ $duree }}</dd>
                </dl>
            </div>
        @endforeach
    </div>
</article>

<article id="confidentialite-4">
    <h3><span>3.4</span>Comment nous obtenons vos données</h3>
    <ul>
        <li><strong>Directement auprès de vous</strong>, lorsque vous créez votre Compte, faites vérifier votre identité, réalisez une Opération ou nous écrivez.</li>
        <li><strong>Automatiquement</strong>, lorsque vous utilisez la Plateforme (journaux techniques, appareil, adresse IP).</li>
        <li><strong>Auprès de nos Prestataires</strong>, qui nous transmettent le statut et les références de vos Opérations.</li>
        <li><strong>Auprès d’un Marchand ou d’un autre Utilisateur</strong>, lorsqu’il saisit votre numéro, votre Tchin ID ou vos coordonnées pour vous payer ou vous faire payer.</li>
        <li><strong>Auprès des autorités</strong>, lorsqu’elles nous adressent une réquisition ou une mesure de gel.</li>
    </ul>
</article>

<article id="confidentialite-5">
    <h3><span>3.5</span>Données biométriques</h3>
    <p>Le visage est une donnée sensible. Nous le traitons dans deux cas seulement&nbsp;: la vérification d’identité (comparaison du selfie à la photo de la pièce), imposée par la loi, et le paiement par visage, que vous activez librement.</p>
    <ul>
        <li>Nous conservons un gabarit numérique, et non une image exploitable à d’autres fins. Il ne sert qu’à ces deux usages et n’est jamais cédé ni utilisé pour de la publicité.</li>
        <li>La biométrie de votre appareil (empreinte, reconnaissance faciale du téléphone) reste dans votre appareil&nbsp;: nous ne recevons qu’une clé publique qui prouve votre présence.</li>
        <li>Vos photos d’identité et votre visage restent sur nos serveurs et ne sont pas transmis à nos fournisseurs d’intelligence artificielle.</li>
    </ul>
</article>

<article id="confidentialite-6">
    <h3><span>3.6</span>Destinataires</h3>
    <p>Vos données ne sont accessibles qu’aux membres de l’équipe Wintg qui en ont besoin pour leur mission (support, conformité, technique), tenus à la confidentialité. Nous les communiquons, pour le strict nécessaire, à&nbsp;:</p>
    <ul>
        <li>notre agrégateur de paiement et les opérateurs Mobile Money, pour exécuter vos Opérations&nbsp;;</li>
        <li>les réseaux blockchain (TRON, BNB Smart Chain, Solana, TON), sur lesquels les transactions sont publiques par nature&nbsp;;</li>
        <li>notre hébergeur, Hostinger International Ltd. (Chypre, Union européenne)&nbsp;;</li>
        <li>OpenAI, qui produit les réponses de Letou et transcrit la voix dans le cadre de son offre professionnelle&nbsp;;</li>
        <li>l’assistant d’intelligence artificielle que vous avez vous-même connecté à votre Compte (ChatGPT d’OpenAI, Claude d’Anthropic ou un autre), pour les seules informations qu’il demande pendant que vous l’utilisez ; son éditeur les traite selon ses propres conditions&nbsp;;</li>
        <li>les services de notification des navigateurs (Google, Apple, Mozilla, Microsoft), pour les avis que vous avez acceptés&nbsp;;</li>
        <li>le Marchand que vous payez, pour les informations nécessaires à votre achat&nbsp;;</li>
        <li>les autorités habilitées (cellules nationales de traitement des informations financières, autorités judiciaires, régulateurs), lorsque la loi l’impose.</li>
    </ul>
    <p>Nos prestataires sont liés par des engagements de confidentialité et de sécurité et ne peuvent utiliser vos données que pour le service rendu à Wintg.</p>
</article>

<article id="confidentialite-7">
    <h3><span>3.7</span>Transferts hors du pays</h3>
    <p>Certains prestataires traitent des données hors du Togo (dans l’Union européenne et aux États-Unis notamment). Ces transferts sont limités au nécessaire et entourés de garanties&nbsp;: choix de prestataires offrant un niveau de protection reconnu, engagements contractuels, chiffrement des échanges. Lorsque la loi l’exige, nous accomplissons les formalités préalables auprès de l’autorité de protection compétente.</p>
</article>

<article id="confidentialite-8">
    <h3><span>3.8</span>Décisions automatisées</h3>
    <p>La vérification d’identité et la détection de la fraude reposent sur des traitements automatisés qui peuvent conduire à refuser une vérification ou à bloquer temporairement une Opération. Vous pouvez à tout moment demander qu’une telle décision soit réexaminée par une personne, présenter vos observations et en contester le résultat.</p>
</article>

<article id="confidentialite-9">
    <h3><span>3.9</span>Sécurité des données</h3>
    <p>Nous protégeons vos données par des mesures techniques et organisationnelles adaptées&nbsp;: chiffrement des échanges, stockage des documents d’identité hors de la partie publique, chiffrement irréversible du Tchin PIN, scellement électronique des Opérations, contrôle des accès internes, journalisation et sauvegardes. Ces mesures sont détaillées dans la politique de sécurité des transactions (document 06).</p>
    <p>En cas de violation de données susceptible de présenter un risque pour vos droits, nous la notifions à l’autorité de protection compétente et, lorsque le risque est élevé, aux personnes concernées, dans les délais prévus par la loi.</p>
</article>

<article id="confidentialite-10">
    <h3><span>3.10</span>Cookies et traceurs</h3>
    <p>Un cookie est un petit fichier déposé sur votre appareil lors de la visite d’un site. Tchin utilise trois familles de cookies et de traceurs&nbsp;:</p>
    <div class="lg-tableau">
        <div><strong>Nécessaires</strong><p>Le cookie de session, qui vous garde connecté au plus un mois, le cookie de protection des formulaires contre les envois frauduleux, et le cookie qui retient votre choix sur les cookies. Ils sont indispensables au fonctionnement et à la sécurité du site et ne requièrent pas votre consentement.</p></div>
        <div><strong>Mesure d’audience</strong><p>Des outils de mesure (par exemple Google Analytics) qui nous indiquent, de façon statistique, les pages consultées, la durée des visites et le parcours sur le site, pour l’améliorer. Ils ne sont déposés qu’avec votre accord.</p></div>
        <div><strong>Publicité</strong><p>Des cookies et pixels publicitaires (par exemple le pixel Meta pour Facebook et Instagram, et Google Ads) qui nous permettent de vous présenter des publicités pour Tchin sur d’autres sites et réseaux sociaux, de mesurer l’efficacité de nos campagnes (par exemple le nombre d’inscriptions qu’elles apportent) et de toucher des personnes aux centres d’intérêt proches. Les sociétés concernées peuvent rapprocher ces informations des données dont elles disposent sur vous, selon leurs propres politiques. Ils ne sont déposés qu’avec votre accord.</p></div>
    </div>
    <p>Lors de votre première visite, un bandeau vous permet de <strong>tout accepter</strong>, de <strong>tout refuser</strong> ou de <strong>choisir famille par famille</strong>. Refuser est aussi simple qu’accepter et n’empêche pas d’utiliser le site. Votre choix est conservé six (6) mois, puis vous est redemandé. Les cookies de mesure et de publicité ont une durée de vie de treize (13) mois au plus.</p>
    <p>Vous pouvez modifier votre choix à tout moment grâce au lien <a href="#cookies">Gérer les cookies</a>, présent en bas de chaque page, ou en supprimant les cookies depuis les réglages de votre navigateur. Votre navigateur garde aussi quelques préférences locales (devise affichée, onglet ouvert) qui ne nous sont pas transmises. L’espace connecté, les pages de paiement et l’assistant Letou n’utilisent aucun cookie publicitaire.</p>
</article>

<article id="confidentialite-11">
    <h3><span>3.11</span>Vos droits</h3>
    <p>Vous disposez des droits suivants sur vos données&nbsp;:</p>
    <ul>
        <li><strong>Accès</strong>&nbsp;: obtenir la confirmation que nous traitons vos données et en recevoir une copie&nbsp;;</li>
        <li><strong>Rectification</strong>&nbsp;: faire corriger des données inexactes ou incomplètes&nbsp;;</li>
        <li><strong>Effacement</strong>&nbsp;: obtenir la suppression de vos données, sauf lorsque la loi nous oblige à les conserver&nbsp;;</li>
        <li><strong>Opposition</strong>&nbsp;: vous opposer à un traitement fondé sur notre intérêt légitime, pour des raisons tenant à votre situation&nbsp;;</li>
        <li><strong>Limitation</strong>&nbsp;: demander le gel temporaire d’un traitement pendant l’examen d’une contestation&nbsp;;</li>
        <li><strong>Retrait du consentement</strong>&nbsp;: à tout moment, pour le paiement par visage, les notifications et la lettre d’information, sans effet sur les traitements passés&nbsp;;</li>
        <li><strong>Portabilité</strong>&nbsp;: recevoir les données que vous nous avez fournies dans un format structuré et lisible.</li>
    </ul>
    <p>Pour exercer ces droits, écrivez à <a href="mailto:{{ $mail }}">{{ $mail }}</a> avec l’objet « Données personnelles ». Nous pouvons vous demander de justifier de votre identité. Nous répondons dans un délai d’un (1) mois, prolongeable de deux mois pour une demande complexe, en vous en informant. Si vous estimez que vos droits ne sont pas respectés, vous pouvez saisir l’Instance de protection des données à caractère personnel (IPDCP) du Togo ou l’autorité compétente de votre pays.</p>
</article>

<article id="confidentialite-12">
    <h3><span>3.12</span>Mineurs</h3>
    <p>Tchin n’est pas destiné aux personnes de moins de quatorze (14) ans. Nous ne collectons pas sciemment leurs données. Si nous apprenons qu’un Compte a été ouvert par une personne de moins de quatorze ans, nous le clôturons et effaçons les données qui ne sont pas soumises à une obligation de conservation.</p>
</article>

<article id="confidentialite-13">
    <h3><span>3.13</span>Évolution de la politique</h3>
    <p>Nous pouvons modifier la présente politique pour refléter l’évolution de nos services ou de la loi. La version en vigueur est toujours celle publiée sur cette page, avec sa date. Toute modification importante vous est annoncée à l’avance par courriel ou notification.</p>
</article>

<article id="confidentialite-14">
    <h3><span>3.14</span>Assistants d’intelligence artificielle connectés</h3>
    <p>Vous pouvez connecter votre Compte à un assistant d’intelligence artificielle (ChatGPT, Claude ou un autre) par le serveur de Tchin pour ces assistants (<code>tchin.tech/mcp</code>). La connexion se fait sur tchin.tech&nbsp;: vous vous identifiez, vous lisez ce que l’assistant pourra faire, vous pouvez le limiter à la lecture, et vous autorisez avec votre Tchin PIN.</p>
    <ul>
        <li><strong>Ce que l’assistant reçoit.</strong> Seulement ce qu’il demande pendant que vous l’utilisez&nbsp;: votre nom et votre Tchin ID, vos soldes, vos opérations, vos liens de paiement, vos ventes, vos abonnements et vos relevés. Les numéros de téléphone de vos clients lui sont transmis masqués, et leurs adresses électroniques ne lui sont pas transmises.</li>
        <li><strong>Ce qu’il ne reçoit jamais.</strong> Votre Tchin PIN, vos codes de connexion, vos clés secrètes d’API, vos données biométriques ni vos documents d’identité.</li>
        <li><strong>L’argent.</strong> Un assistant ne fait sortir aucun argent de lui-même&nbsp;: il prépare au plus une demande, que vous vérifiez et confirmez sur tchin.tech avec votre Tchin PIN.</li>
        <li><strong>Les relevés PDF</strong> qu’il prépare ne s’ouvrent qu’à vous, connecté à Tchin, et sont effacés de nos serveurs au bout de 24 heures.</li>
        <li><strong>La durée.</strong> L’accès de l’assistant dure 30 jours au plus sans usage. Vous le coupez à tout moment dans Tchin, page API, rubrique Serveur MCP. Nous ne gardons que l’empreinte des jetons d’accès.</li>
        <li><strong>L’éditeur de l’assistant</strong> traite ce qu’il reçoit selon ses propres conditions et sa propre politique de confidentialité, que nous vous invitons à lire.</li>
    </ul>
</article>
