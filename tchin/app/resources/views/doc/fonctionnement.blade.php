@php
    $taux  = rtrim(rtrim(number_format(\App\Support\Tarifs::transfertSoldes(), 2, ',', ' '), '0'), ',');

$catalogue = <<<'TXT'
curl -H "TCHIN-PUBLIC-KEY: tchin_pk_xxxxxxxx" \
     -H "TCHIN-PRIVATE-KEY: tchin_sk_xxxxxxxx" \
  https://tchin.tech/api/v1/methods
TXT;

$deuxCanaux = <<<'TXT'
{
  "code": "orange-money-burkina",
  "name": "Orange Money",

  "available":        true,    // vos clients PEUVENT payer avec ce réseau
  "payout_available": false    // mais vous NE POUVEZ PAS y envoyer d'argent
}
TXT;

$renfort = <<<'TXT'
{
  "success": true,
  "disburse_token": "dsb_7f21ac93",
  "country": "TG",
  "amount":  10000,
  "fee":     340,
  "debited": 10340,

  // Présents seulement si nous avons puisé dans vos autres soldes.
  "rebalanced":    ["BJ → TG : 6 000 FCFA"],
  "rebalance_fee": 91
}
TXT;
@endphp

<x-layouts.docs title="Comment ça marche" lede="Démarrer">
    <h1>Comment ça marche</h1>
    <p>
        Avant d'écrire la moindre ligne, six choses à comprendre. Elles expliquent la plupart des
        surprises rencontrées en intégration&nbsp;: un opérateur qui refuse un virement tout en acceptant
        les paiements, un solde qui semble bloqué dans le mauvais pays, un versement qui met une heure à
        se conclure. Rien ici n'est un détail technique&nbsp;: c'est ce qui décide de ce que vous affichez
        à vos clients.
    </p>

    <h2 id="deux-mouvements">1 · Deux mouvements, jamais à confondre</h2>
    <p>
        <b>Encaisser</b>, c'est prendre de l'argent chez un client&nbsp;: il valide sur son téléphone, la
        somme arrive sur votre solde. <b>Décaisser</b>, c'est l'inverse&nbsp;: vous envoyez de l'argent
        depuis votre solde vers un numéro mobile money.
    </p>
    <p>
        Ces deux mouvements empruntent des chemins différents chez les opérateurs. Ils ont leurs propres
        tarifs, leurs propres délais et — c'est le point suivant — ils tombent en panne séparément.
    </p>

    <h2 id="deux-canaux">2 · Un réseau a deux canaux indépendants</h2>
    <p>
        Orange Money Burkina peut très bien encaisser normalement pendant que ses virements sortants sont
        coupés. Ce n'est pas une hypothèse d'école&nbsp;: c'est arrivé, et l'argent d'un transfert est
        resté immobilisé chez nous une journée avant d'être rendu à son expéditeur.
    </p>
    <p>
        La liste des moyens renvoie donc <b>deux disponibilités</b>, jamais une seule&nbsp;:
    </p>

    @include('doc._code', ['lang' => 'JSON', 'code' => $deuxCanaux])

    <div class="my-6 rounded-2xl border border-brand-300 bg-brand-100/60 p-5">
        <p class="text-sm text-ink">
            <b>Ne codez jamais la liste des opérateurs en dur.</b> Nous en ajoutons, et n'importe lequel
            peut être indisponible au moment précis où votre client est devant son écran. Appelez
            <code>/methods</code> au chargement de votre page, gardez la réponse en cache quelques
            minutes, et grisez ce qui est à <code>false</code> au lieu de laisser le paiement échouer.
        </p>
    </div>

    @include('doc._code', ['lang' => 'cURL', 'code' => $catalogue])

    <p>
        Nous interrogeons chaque réseau <b>toutes les minutes</b>, sans déplacer un franc, et ces deux
        drapeaux suivent le résultat. Quand un canal se rétablit, il redevient disponible tout seul&nbsp;:
        vous n'avez rien à redéployer.
    </p>
    <p>
        Deux filtres évitent de trier vous-même&nbsp;: <code>?for=payout</code> ne renvoie que les
        réseaux qui acceptent un virement, <code>?for=subscription</code> que ceux qui se prélèvent sans
        le client devant l'écran. Sans filtre, vous avez tout.
        Détail complet&nbsp;: <a href="{{ route('doc.methods') }}">Moyens de paiement</a>.
    </p>

    <h2 id="soldes">3 · Un solde par pays — mais ils se partagent</h2>
    <p>
        Votre argent n'est pas dans un pot commun&nbsp;: vous avez un solde par pays, alimenté par ce que
        vous y encaissez. Un paiement reçu au Togo crédite votre solde Togo, parce que c'est l'opérateur
        togolais qui détient les fonds.
    </p>
    <p>
        Nos trois pays — {{ collect(\App\Support\Pays::actifs())->pluck('name')->join(', ', ' et ') }} —
        partagent la même monnaie, le franc CFA de l'UEMOA. Si vous demandez un décaissement au Togo et que le solde Togo ne suffit
        pas, <b>nous allons chercher le complément sur vos autres soldes de cette zone</b> avant de
        conclure au refus. Vous n'avez rien à demander&nbsp;: cela se fait dans l'appel lui-même.
    </p>

    <div class="my-6 rounded-2xl border border-ink/10 bg-white p-5">
        <p class="text-sm text-ink">Ce rapatriement est facturé</p>
        <p class="mt-1.5 text-sm leading-relaxed text-ink/60">
            Déplacer votre argent d'un pays à l'autre est un vrai mouvement bancaire chez notre
            partenaire, et il coûte quelque chose. Il est donc facturé <b>{{ $taux }}&nbsp;%</b> —
            exactement le même tarif que si vous aviez demandé le transfert vous-même depuis votre espace
            Tchin. Les frais sont retenus au passage&nbsp;: pour faire arriver 6&nbsp;000&nbsp;FCFA au
            Togo, nous prélevons un peu plus que 6&nbsp;000 sur le pays source.
        </p>
    </div>

    <p>
        Chaque rapatriement apparaît dans votre historique comme une ligne de transfert distincte, et la
        réponse de l'API vous dit ce qui a bougé&nbsp;— pour que ces lignes ne vous surprennent pas&nbsp;:
    </p>

    @include('doc._code', ['lang' => 'JSON', 'code' => $renfort])

    <p>
        Si même en réunissant toute la zone le compte n'y est pas, l'appel est refusé et
        <b>rien n'est débité</b>. Voir <a href="{{ route('doc.retrait') }}">Décaissement</a> et
        <a href="{{ route('doc.solde') }}">Solde</a>.
    </p>

    <h2 id="temps">4 · Rien n'est instantané, et c'est normal</h2>
    <p>
        Un paiement mobile money passe par le réseau de l'opérateur. Le client doit valider sur son
        téléphone, souvent en moins d'une minute&nbsp;; s'il hésite, la demande expire. Un taux d'échec
        élevé n'est pas le signe d'un problème chez vous&nbsp;: c'est la norme du mobile money.
    </p>
    <ul>
        <li><b>Ne concluez jamais depuis votre écran.</b> La réponse à un appel dit « la demande est partie », pas « l'argent est arrivé ». Seul le <a href="{{ route('doc.webhooks') }}">webhook signé</a>, ou l'appel au statut, fait foi.</li>
        <li><b>Un paiement <code>pending</code> n'est pas un paiement perdu.</b> Nous relisons son état réel auprès de l'opérateur et vous renotifions dès qu'il bouge.</li>
        <li><b>Une opération non aboutie ne débite personne.</b> Elle est enregistrée pour la traçabilité, rien de plus.</li>
        <li><b>Un webhook peut arriver deux fois.</b> Le champ <code>token</code> est votre clé d'idempotence&nbsp;: traitez-le une seule fois.</li>
    </ul>

    <h2 id="echecs">5 · Ce qui se passe quand ça coince</h2>
    <p>
        Un décaissement que l'opérateur finit par refuser <b>vous est intégralement recrédité, frais
        compris</b>. Nous interrogeons l'opérateur toutes les deux minutes sur tout versement resté en
        attente, nous finalisons ou nous vous remboursons, et nous vous envoyons le webhook. Vous n'avez
        rien à surveiller — vous le pouvez, mais ce n'est pas à vous de le faire.
    </p>
    <p>
        L'argent revient <b>sur le solde du pays visé</b>, pas sur celui d'où il était parti. Si nous avions
        rapatrié depuis un pays voisin pour couvrir la somme, ce mouvement-là reste fait&nbsp;: votre
        argent a simplement changé de pays, et les frais de rapatriement restent acquis parce que le
        virement bancaire, lui, a bien eu lieu.
    </p>
    <p>
        Un encaissement qui n'aboutit pas, lui, ne débite personne&nbsp;: il n'y a rien à rembourser.
    </p>
    <p>
        Et nous vous prévenons. Dès qu'un réseau tombe, un message part vers les comptes vérifiés, en
        précisant lequel des deux canaux est touché et ce que ça change pour vous. Un second message
        annonce le rétablissement.
    </p>

    <h2 id="reglages">6 · Votre application a ses réglages</h2>
    <p>
        En créant une application (espace Tchin, onglet <b>API</b>), vous choisissez :
    </p>
    <ul>
        <li><b>Ce que vos clients peuvent utiliser</b> : Mobile Money, crypto, ou les deux. (De Tchin à Tchin : bientôt.)</li>
        <li><b>Qui paie les frais des paiements</b> : le client (prix 500 → il paie 520, vous recevez 500) ou vous (il paie 500, les frais sont retenus).</li>
        <li><b>Qui paie les frais des retraits</b> : vous (le destinataire reçoit le montant exact) ou le destinataire (il reçoit le montant moins les frais).</li>
    </ul>
    <p>
        <code>/methods</code> vous les rend dans son bloc <code>app</code>, et toute l'API les applique :
        une page de paiement qui ne propose que ce que vous acceptez, un <code>/charge</code> refusé si vous
        n'acceptez pas le Mobile Money, des décaissements calculés selon votre choix. Vous pouvez les
        changer à tout moment, sans toucher à votre code.
    </p>

    <h2 id="ensuite">Et maintenant</h2>
    <p>
        Vous en savez assez pour intégrer sans mauvaise surprise. La suite dépend de ce que vous voulez
        faire&nbsp;:
    </p>
    <ul>
        <li><a href="{{ route('doc.encaissement') }}">Encaisser avec notre page de paiement</a> — une requête, nous affichons l'écran et gérons les trois façons de valider.</li>
        <li><a href="{{ route('doc.direct') }}">Encaisser sur votre propre écran</a> — le client ne quitte jamais votre site.</li>
        <li><a href="{{ route('doc.abonnements') }}">Prélever tous les mois</a> — sans le client devant l'écran.</li>
        <li><a href="{{ route('doc.crypto') }}">Encaisser en crypto</a> — USDT, TRON, BNB, Solana, sur votre solde crypto.</li>
        <li><a href="{{ route('doc.retrait') }}">Envoyer de l'argent</a> — vers un numéro Mobile Money.</li>
        <li><a href="{{ route('doc.retrait.crypto') }}">Envoyer de la crypto</a> — depuis votre solde crypto.</li>
        <li><a href="{{ route('doc.errors') }}">Comprendre un statut ou une erreur</a> — quand quelque chose ne se passe pas comme prévu.</li>
    </ul>
</x-layouts.docs>
