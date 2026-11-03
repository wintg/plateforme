{{-- Document 06 : Politique de sécurité des transactions (v4, 23 oct. 2026). --}}
<article id="securite-1">
    <h3><span>6.1</span>Objectif</h3>
    <p>La présente politique décrit les mesures qui protègent chaque Opération réalisée sur Tchin, depuis votre connexion jusqu’à l’arrivée de l’argent, ainsi que les bons réflexes attendus de chaque Utilisateur. La sécurité repose sur une règle simple&nbsp;: <strong>aucun argent ne sort d’un Compte sans l’accord de son titulaire</strong>.</p>
</article>

<article id="securite-2">
    <h3><span>6.2</span>Connexion et sessions</h3>
    <ul>
        <li>La connexion se fait uniquement par un code à usage unique envoyé à votre adresse électronique, depuis une boîte d’envoi dédiée. Aucun code n’est envoyé par SMS.</li>
        <li>Une connexion reste ouverte au plus un (1) mois sur un même appareil. À son terme, vous êtes automatiquement déconnecté, même si vous êtes actif, et une nouvelle connexion par code est exigée.</li>
        <li>Les tentatives répétées sont limitées et ralenties automatiquement pour empêcher les essais en série.</li>
    </ul>
</article>

<article id="securite-3">
    <h3><span>6.3</span>Confirmation de chaque sortie d’argent</h3>
    <p>Tout retrait, envoi, déplacement entre soldes, lien de retrait réel, paiement par visage ou retrait de crypto-actif doit être confirmé par&nbsp;:</p>
    <ul>
        <li>votre <strong>Tchin PIN</strong>, code personnel à six chiffres, conservé par nous sous une forme chiffrée irréversible. Après cinq (5) erreurs, il est bloqué pendant quinze (15) minutes&nbsp;;</li>
        <li>ou la <strong>biométrie de votre appareil</strong> (empreinte digitale, reconnaissance faciale), selon la norme d’authentification forte du web (WebAuthn). Votre empreinte ne quitte jamais votre appareil&nbsp;: nous ne recevons qu’une preuve signée, propre à l’Opération.</li>
    </ul>
    <p>Les actions proposées par l’assistant Letou ou par vos agents suivent exactement les mêmes règles.</p>
</article>

<article id="securite-4">
    <h3><span>6.4</span>Intégrité des Opérations et des soldes</h3>
    <ul>
        <li>Chaque Opération est <strong>scellée électroniquement</strong> au moment de son enregistrement. Toute modification ultérieure non autorisée est détectée.</li>
        <li>Un contrôle automatique et régulier vérifie que chaque Solde correspond exactement à l’historique de ses Opérations. En cas d’anomalie, les sorties d’argent du Compte concerné sont bloquées jusqu’à l’analyse.</li>
        <li>Chaque confirmation de paiement reçue d’un Prestataire est vérifiée directement auprès de lui avant de créditer un Solde. Une notification falsifiée ne peut donc pas créer d’argent.</li>
        <li>Une même Opération ne peut être exécutée qu’une fois, même si la demande est envoyée plusieurs fois.</li>
    </ul>
</article>

<article id="securite-5">
    <h3><span>6.5</span>Plafonds et contrôles de risque</h3>
    <p>Des plafonds s’appliquent par Opération et par période (par exemple, retraits Mobile Money de {{ $retMin }} à {{ $retMax }} par Opération, et plafond glissant sur vingt-quatre heures pour les retraits de crypto-actifs). Ils sont adaptés au niveau de vérification et au profil de risque de chaque Utilisateur. Une Opération inhabituelle peut être retardée pour vérification, et nous pouvons vous contacter pour la confirmer.</p>
</article>

<article id="securite-6">
    <h3><span>6.6</span>Protection des données de paiement</h3>
    <ul>
        <li>Toutes les communications passent par une connexion chiffrée (HTTPS).</li>
        <li>Tchin ne stocke aucun code secret Mobile Money&nbsp;: la validation du paiement se fait toujours sur votre téléphone, auprès de votre opérateur.</li>
        <li>Les clés privées des portefeuilles crypto de la Plateforme sont conservées chiffrées et ne sont jamais exposées aux navigateurs.</li>
        <li>Les documents d’identité et les gabarits de visage sont rangés hors de la partie publique des serveurs.</li>
    </ul>
</article>

<article id="securite-7">
    <h3><span>6.7</span>Sécurité des intégrations</h3>
    <ul>
        <li>Les clés d’API sont distinctes pour le mode test et le mode réel, et peuvent être renouvelées à tout moment.</li>
        <li>Chaque webhook est signé&nbsp;: le Marchand doit vérifier la signature et le statut du paiement auprès de l’API avant de livrer.</li>
        <li>Les pages de paiement et la fenêtre de paiement intégrée sont servies par Tchin&nbsp;: le Marchand ne voit jamais les codes de ses Clients.</li>
    </ul>
</article>

<article id="securite-8">
    <h3><span>6.8</span>Surveillance et disponibilité</h3>
    <p>L’état des réseaux de paiement est sondé en continu&nbsp;: un réseau indisponible est grisé sur la Plateforme pour éviter les Opérations vouées à l’échec. L’état général du service est publié sur <a href="https://statut.wintg.group/tchin/" target="_blank" rel="noopener">statut.wintg.group</a>. Les serveurs sont sauvegardés régulièrement et leurs accès sont réservés à des personnes habilitées.</p>
</article>

<article id="securite-9">
    <h3><span>6.9</span>Vos bons réflexes</h3>
    <ul>
        <li>Ne communiquez jamais votre Tchin PIN, un code de connexion reçu par courriel ou vos clés secrètes, et protégez l’accès à votre boîte électronique.</li>
        <li>Vérifiez l’adresse du site ({{ $hote }}) avant de vous connecter, et méfiez-vous des liens reçus par message.</li>
        <li>Vérifiez le nom du bénéficiaire, le numéro et le réseau avant chaque confirmation.</li>
        <li>Activez les notifications pour être averti de chaque mouvement.</li>
        <li>Verrouillez votre téléphone et maintenez-le à jour.</li>
    </ul>
</article>

<article id="securite-10">
    <h3><span>6.10</span>Signaler un incident</h3>
    <p>En cas de perte de votre téléphone, d’Opération que vous ne reconnaissez pas ou de message suspect se réclamant de Tchin, prévenez-nous immédiatement par WhatsApp au <a href="{{ $waUrl }}" target="_blank" rel="noopener">{{ $waDisp }}</a>, disponible vingt-quatre heures sur vingt-quatre. Nous bloquons les sorties de votre Compte le temps de vérifier. Les chercheurs en sécurité qui découvrent une faille peuvent nous la signaler de manière responsable à <a href="mailto:{{ $mail }}">{{ $mail }}</a>, sans l’exploiter ni la divulguer avant sa correction.</p>
</article>
