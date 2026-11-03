<?php $page = ['titre' => 'Passer en production', 'description' => 'La liste de contrôle avant d’encaisser pour de vrai avec l’API de Tchin : compte, application, webhook, sécurité, premier paiement réel et suivi.']; ?>
<span class="etiquette">Commencer</span>
<h1>Passer en production</h1>
<p class="chapeau">Votre intégration marche en mode test. Avant d'encaisser pour de vrai, parcourez cette liste : dix minutes qui évitent les mauvaises surprises.</p>

<h2 id="compte">1. Votre compte</h2>
<ul>
  <li><strong>Identité vérifiée</strong> : elle est déjà faite si vous avez pu créer votre application. Pour une entreprise, le type de compte <strong>Business</strong> ouvre aussi le paiement en caisse et le multi-envoi.</li>
  <li><strong>Tchin PIN</strong> défini (Paramètres › Sécurité) : il confirme vos retraits et l'affichage de vos clés. Ajoutez la biométrie sur votre téléphone si vous voulez aller plus vite.</li>
  <li><strong>Notifications</strong> : gardez les e-mails d'encaissement et de décaissement (Paramètres › Notifications). Ce sont vos reçus.</li>
</ul>

<h2 id="application">2. Votre application</h2>
<ul>
  <li>Une <strong>image</strong> nette et un <strong>nom</strong> que vos clients reconnaissent : ils les voient dans la feuille, au moment de payer.</li>
  <li>Les <strong>moyens</strong> que vous voulez vraiment proposer (Mobile Money, crypto, compte Tchin). Un moyen coché est un moyen que vos clients verront.</li>
  <li><strong>Qui paie les frais</strong>, à l'encaissement et au versement : décidez-le avant, il change le prix payé ou le montant reçu. Voir <a href="/tchin#frais">les frais</a>.</li>
  <li>L'<strong>adresse du webhook</strong> par défaut, en HTTPS, si vous ne la donnez pas à chaque appel.</li>
</ul>

<h2 id="code">3. Votre code</h2>
<?= tableau(['Point', 'Vérifié quand'], [
    ['Les clés', 'lues dans les variables d’environnement du serveur ; absentes du code, du dépôt Git, des pages et des applications'],
    ['Le mode', '<code>"env": "live"</code> sur chaque création (le défaut de <code>POST /payments</code> est <strong>test</strong>)'],
    ['Un paiement par commande', 'le token est enregistré avec la commande dès sa création'],
    ['La livraison', 'seulement quand le webhook signé (ou la lecture de l’état) dit <code>completed</code>, avec le bon montant et <code>"mode": "live"</code>'],
    ['Une seule fois', 'un webhook reçu deux fois ne livre pas deux fois (vous gardez la trace des références traitées)'],
    ['La signature', 'vérifiée avec la clé secrète ; un webhook de plus de 10 minutes est refusé'],
    ['La réponse au webhook', '<code>200</code> en moins de 10 secondes ; le travail long se fait après'],
    ['Les erreurs', 'le <code>message</code> de Tchin est montré ou journalisé ; les réessais ne se font que sur <code>429</code> et <code>5xx</code>'],
]) ?>

<h2 id="premier">4. Le premier paiement réel</h2>
<ol class="doc-etapes">
  <li>Créez un paiement réel de <strong>100 F</strong> (le minimum), avec <code>"env": "live"</code>.</li>
  <li>Payez-le vous-même, avec votre propre numéro Mobile Money ou votre compte Tchin.</li>
  <li>Vérifiez que le webhook arrive avec <code>"status": "completed"</code> et <code>"mode": "live"</code>, que votre commande passe « payée » une seule fois, et que l'argent apparaît sur votre solde Tchin (Transactions).</li>
  <li>Si vous versez de l'argent (Recevoir ou versements directs), faites de même avec un petit versement vers votre propre numéro.</li>
</ol>
<?= note('Le paiement de 100 F vous coûte les frais du moyen choisi (4 F en Mobile Money, frais à votre charge). Entre deux comptes Tchin, il ne coûte rien.', 'astuce') ?>

<h2 id="suivi">5. Le suivi au quotidien</h2>
<ul>
  <li><strong>Transactions</strong> (tchin.tech) : chaque paiement, chaque versement, avec son état, ses frais et le moyen utilisé. Le relevé mensuel arrive par e-mail si vous l'avez activé.</li>
  <li><strong>Webhooks manqués</strong> : si votre serveur était en panne, Tchin a essayé 5 fois en tout (tout de suite, puis 10 secondes, 1 minute, 5 minutes et 15 minutes plus tard). Au-delà, relisez l'état avec <code>GET /api/v1/payments/{token}/status</code> pour les commandes restées en attente.</li>
  <li><strong>Moyens en pause</strong> : un réseau peut être coupé quelques minutes chez l'opérateur. La feuille le grise d'elle-même ; <code>GET /api/v1/methods</code> le dit (<code>available</code>, <code>payout_available</code>).</li>
  <li><strong>Letou</strong>, l'assistant de votre compte, répond sur vos ventes, cherche un paiement, explique un échec et vous aide sur le code.</li>
</ul>

<h2 id="aide">6. En cas de besoin</h2>
<p>Écrivez-nous sur WhatsApp au <a href="https://wa.me/22873384990" target="_blank" rel="noopener">+228 73 38 49 90</a> avec le <code>token</code> (ou la <code>reference</code>) de l'opération, l'heure et le message reçu : nous retrouvons tout de suite l'opération. Ne nous envoyez jamais votre clé secrète.</p>
