<?php $page = ['titre' => 'Référence de l’API', 'description' => 'Tous les points d’entrée de l’API de Tchin, leurs champs, leurs réponses et les méthodes retirées.']; ?>
<span class="etiquette">Outils</span>
<h1>Référence de l'API</h1>
<p class="chapeau">Tous les points d'entrée, sur <code>https://tchin.tech/api/v1</code>, avec les en-têtes <code>TCHIN-PUBLIC-KEY</code> et <code>TCHIN-PRIVATE-KEY</code>. Chaque ligne renvoie à sa page, où tout est détaillé.</p>
<?= note('Commun à tous les appels : JSON, montants entiers en F CFA, <code>"success": true</code> ou <code>false</code> avec un <code>message</code>, 120 appels par minute. Voir <a href="/tchin/authentification">Clés, modes et erreurs</a>.', 'info') ?>

<h2 id="paiements">Paiements</h2>
<?= point('POST', '/payments', 'créer un paiement ; rend token et payment_url') ?>
<?= point('GET', '/payments/{token}/status', 'l’état d’un paiement') ?>
<?= point('GET', '/methods', 'les moyens ouverts, par pays, les cryptos et les réglages de l’application (?for=payout, ?for=subscription)') ?>
<?= tableau(['Champ de POST /payments', 'Obligatoire', 'Défaut'], [
    ['amount', 'oui', '(entier, 100 à 100 000 000)'],
    ['description', 'non', '« Paiement »'],
    ['callback_url', 'non', 'le webhook de l’application'],
    ['return_url, cancel_url', 'non', 'la page d’où vient le client'],
    ['fees_on_customer', 'non', 'le réglage de l’application'],
    ['env', 'non', '<strong>test</strong>'],
]) ?>
<p>Détails : <a href="/tchin/paiements">Paiements</a>, <a href="/tchin/moyens#methods">GET /methods</a>.</p>

<h2 id="abonnements">Abonnements</h2>
<?= point('POST', '/subscriptions', 'créer un abonnement ; rend le token de la 1re échéance (201)') ?>
<?= point('GET', '/subscriptions', 'lister (?status=…, ?limit=… jusqu’à 200)') ?>
<?= point('GET', '/subscriptions/{reference}', 'un abonnement') ?>
<?= point('GET', '/subscriptions/{reference}/charges', 'ses échéances') ?>
<?= point('POST', '/subscriptions/{reference}/cancel', 'résilier ({ "reason": "…" } facultatif)') ?>
<p>Champs obligatoires : <code>plan_name</code>, <code>amount</code> (200 minimum), <code>interval</code> (<code>monthly</code>, <code>quarterly</code>, <code>biannual</code>, <code>yearly</code>). <code>env</code> vaut <strong>live</strong> par défaut. Détails : <a href="/tchin/abonnements">Abonnements</a>.</p>

<h2 id="versements">Versements</h2>
<?= point('POST', '/payouts/links', 'Recevoir : un versement au choix du client ; rend son token (201)') ?>
<?= point('GET', '/payouts/links/{token}', 'son état') ?>
<?= point('POST', '/payouts/links/{token}/cancel', 'l’annuler, tant que le client n’a pas retiré') ?>
<?= point('POST', '/disburse/initiate', 'verser à un numéro Mobile Money : préparer (rend disburse_token)') ?>
<?= point('POST', '/disburse/submit', 'verser à un numéro : envoyer') ?>
<?= point('POST', '/disburse/status', 'verser à un numéro : l’état') ?>
<?= point('POST', '/payouts/crypto', 'verser à une adresse crypto (USDT, TRX, BNB, SOL, GRAM), idempotent par reference') ?>
<?= point('GET', '/payouts/crypto/{payout_id}', 'son état et sa transaction') ?>
<p>Détails : <a href="/tchin/recevoir">Recevoir</a>, <a href="/tchin/versements-directs">Versements directs</a>. Les versements directs n'ont pas de mode test.</p>

<h2 id="identite">Vérification d'identité</h2>
<?= point('POST', '/kyc/verifications', 'créer une vérification (201) ; 75 F en réel, gratuite en test') ?>
<?= point('GET', '/kyc/verifications/{id}', 'le résultat') ?>
<p>Détails : <a href="/tchin/kyc">Vérification d'identité</a>.</p>

<h2 id="caisse">Paiement en caisse</h2>
<?= point('GET', '/terminals', 'vos écrans clients') ?>
<?= point('POST', '/terminal/payments', 'envoyer un montant à un écran (201)') ?>
<?= point('GET', '/terminal/payments/{id}', 'l’état') ?>
<?= point('POST', '/terminal/payments/{id}/cancel', 'annuler (409 si déjà payé)') ?>
<p>Détails : <a href="/tchin/caisse">Paiement en caisse</a>. Réservé aux comptes Business vérifiés.</p>

<h2 id="compte">Compte</h2>
<?= point('GET', '/balance', 'vos soldes par pays et en crypto') ?>

<h2 id="kits-web">Kits web</h2>
<?= tableau(['Script', 'Fonctions'], [
    ['https://tchin.tech/js/tchin-pay.js', '<code>TchinPay.open({ token, onSuccess, onPending, onFailed, onClose, apparence })</code>, <code>TchinPay.receive({ … })</code>, <code>TchinPay.close()</code>. <code>apparence</code> (facultatif) : <code>couleur</code>, <code>accent</code>, <code>panneau</code> (<code>#RRGGBB</code>), <code>logo</code> (<code>orange</code>, <code>noir</code>, <code>accent</code>, <code>aucun</code>), voir <a href="/tchin/paiements/#apparence">Aux couleurs de votre site</a>.'],
    ['https://tchin.tech/js/tchin-kyc.js', '<code>TchinKYC.open({ id, onComplete, onClose })</code>'],
]) ?>

<h2 id="webhooks">Webhooks</h2>
<p><code>POST</code> de formulaire vers votre <code>callback_url</code>, champ <code>data</code>, en-têtes <code>Tchin-Signature: v1=…</code> et <code>Tchin-Timestamp</code>. Signature : HMAC-SHA256, avec votre clé secrète, de <code>timestamp.reference.token.status.amount.net.mode</code>. 5 essais en tout. Détails : <a href="/tchin/webhooks">Webhooks et signature</a>.</p>

<h2 id="mcp">Serveur MCP (IA)</h2>
<p>Sur <code>https://tchin.tech/mcp</code>. Sans connexion : <code>afficher_lien_tchin</code>, <code>preparer_demande_tchin</code>, <code>etat_paiement</code>. Avec le compte de l'utilisateur (OAuth, demandé au premier usage) : ses transactions, son bilan, son relevé PDF, ses liens et ses applications, et les demandes d'argent confirmées sur tchin.tech avec le Tchin PIN. Voir <a href="/tchin/ia">Tchin dans votre IA</a>.</p>
<?= point('GET', 'https://tchin.tech/pay/{code}/etat', 'l’état public d’un paiement (a_payer, en_cours, paye), sans clé') ?>

<h2 id="retirees">Méthodes retirées</h2>
<p>Une seule façon d'encaisser par l'API : la <strong>feuille Tchin</strong>, ouverte sur votre site. Les anciennes façons, où vous construisiez vous-même le formulaire de paiement, sont retirées et répondent <code>410</code> :</p>
<?= point('POST', '/payments/{token}/charge', 'payer sur une page à vous, en Mobile Money') ?>
<?= point('POST', '/payments/{token}/crypto', 'payer sur une page à vous, en crypto') ?>
<?= point('POST', '/subscriptions', 'avec customer_phone : un abonnement prélevé sur un numéro donné par vous') ?>
<?= code(['json' => <<<'TXT'
{
  "success": false,
  "error": "method_removed",
  "message": "Cette méthode n’existe plus. Ouvrez la feuille de paiement Tchin sur votre site : TchinPay.open({ token }). Guide : https://doc.wintg.group/tchin/paiements"
}
TXT], 'Réponse (410)') ?>
<h3>Passer à la feuille, en trois étapes</h3>
<ol class="doc-etapes">
  <li>Gardez votre appel <code>POST /payments</code> : il rend toujours le même <code>token</code>.</li>
  <li>Remplacez votre formulaire de paiement (pays, réseau, numéro, code) par une ligne : <code>TchinPay.open({ token })</code>. La feuille demande tout au client, et propose aussi la crypto et le compte Tchin.</li>
  <li>Pour les abonnements, créez-les sans <code>customer_phone</code>, et ouvrez la feuille avec le token rendu : le client donne son accord et choisit son moyen.</li>
</ol>
<?= note('Votre traitement des webhooks ne change pas : même format, même signature. La page de paiement (<code>payment_url</code>) reste ouverte, pour les liens envoyés par e-mail ou par message.', 'astuce') ?>
