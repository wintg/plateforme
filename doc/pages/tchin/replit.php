<?php $page = ['titre' => 'Replit', 'description' => 'Ajouter le paiement Tchin à une application faite avec Replit : vos clés dans les Secrets de Replit, un prompt à copier dans l’Agent, le test sans argent, puis le réel.']; ?>
<?php
// Le prompt à copier (4 nov. 2026) : l'API, la feuille tchin-pay.js et le webhook signé, sur le serveur de l'application Replit.
$prompt = <<<'TXT'
Ajoute le paiement Tchin à mon application : mes clients paient par Mobile Money (Togo, Bénin, Burkina Faso), en crypto ou avec leur compte Tchin, en francs CFA.

Mes clés Tchin sont dans les Secrets de Replit : TCHIN_PUBLIC_KEY et TCHIN_PRIVATE_KEY (lis-les comme variables d’environnement). S’il en manque une, demande-moi de l’ajouter par le formulaire sécurisé des Secrets : je ne l’écrirai jamais dans la discussion. Ne les mets jamais dans le code du navigateur ni dans un fichier du projet.

1. Crée une route de mon serveur, POST /api/tchin/paiement, qui crée le paiement : POST https://tchin.tech/api/v1/payments, avec les en-têtes TCHIN-PUBLIC-KEY et TCHIN-PRIVATE-KEY et le corps JSON {"amount": <le prix en F CFA, un nombre entier, 100 au moins>, "description": "<ce que paie le client>", "callback_url": "<l’adresse publique HTTPS de la route /api/tchin/webhook>"}. Le prix vient de mon serveur, jamais du navigateur. Elle renvoie seulement le token au navigateur. N’ajoute pas "env" : on reste en mode test, sans argent réel, tant que je ne te dis pas de passer en réel ("env": "live").

2. Sur la page de paiement, charge https://tchin.tech/js/tchin-pay.js, appelle /api/tchin/paiement, puis ouvre la feuille : TchinPay.open({ token, onSuccess, onPending, onFailed, onClose }). onSuccess sert seulement à l’affichage : la commande n’est payée que par le webhook.

3. Crée la route POST /api/tchin/webhook. Elle reçoit un formulaire (application/x-www-form-urlencoded) avec les champs data[reference], data[token], data[status], data[amount], data[net], data[mode], data[timestamp] et data[signature]. Vérifie la signature : HMAC-SHA256 en hexadécimal, avec TCHIN_PRIVATE_KEY, de la chaîne timestamp.reference.token.status.amount.net.mode (un champ absent compte comme vide), comparée à data[signature] en temps constant ; refuse un timestamp de plus de 10 minutes. Marque la commande payée seulement si status vaut "completed", traite chaque reference une seule fois, et réponds 200 tout de suite.

4. Si un webhook n’arrive pas, relis l’état depuis le serveur : GET https://tchin.tech/api/v1/payments/{token}/status, avec les mêmes en-têtes.

La documentation : https://doc.wintg.group/tchin/demarrer/ et https://doc.wintg.group/tchin/webhooks/
TXT;
?>
<span class="etiquette">Intégrations</span>
<h1>Replit</h1>
<p class="chapeau">Votre application tourne sur Replit ? Ajoutez-y le paiement Tchin en copiant un prompt dans l’Agent : il crée le paiement sur votre serveur, ouvre la feuille Tchin sur votre page et compte la commande payée quand Tchin le confirme. Vos clients paient en Mobile Money, en crypto ou avec leur compte Tchin.</p>
<?= cartes([
    ['https://replit.com', 'Ouvrir Replit', 'Ouvrez votre application, puis suivez les trois étapes ci-dessous.'],
    ['/tchin/demarrer', 'Démarrer en 5 minutes', 'Ce que fait le prompt, appel par appel : le paiement, la feuille, le webhook.'],
]) ?>

<h2 id="ce-qu-il-fait">Ce que fait le prompt</h2>
<ul>
  <li><strong>Une route de votre serveur</strong> (<code>/api/tchin/paiement</code>) : elle crée le paiement chez Tchin avec vos clés, et rend seulement le <code>token</code> à la page.</li>
  <li><strong>La feuille Tchin sur votre page</strong> : <code>tchin-pay.js</code> l’ouvre par-dessus votre application ; le client ne la quitte jamais.</li>
  <li><strong>La route du webhook</strong> (<code>/api/tchin/webhook</code>) : elle vérifie la signature de Tchin, puis marque la commande payée, une seule fois.</li>
  <li><strong>Le mode test d’abord</strong> : rien n’est débité tant que vous ne demandez pas le réel.</li>
</ul>

<h2 id="avant">Avant de commencer</h2>
<ul>
  <li>Un compte Tchin (<a href="https://tchin.tech" target="_blank" rel="noopener">tchin.tech</a>). Pour encaisser en réel, votre identité vérifiée.</li>
  <li>Une application Tchin : page <strong>API › Créer</strong>, avec les moyens que vous acceptez. Voir <a href="/tchin/demarrer#application">Créer votre application</a>.</li>
  <li>Ses deux clés : page API › votre application › <strong>Voir les clés</strong> (la clé publique <code>tchin_pk_…</code> et la clé secrète <code>tchin_sk_…</code>).</li>
  <li>Une application Replit avec un serveur (Node.js, Python…) : l’Agent en crée un s’il le faut.</li>
</ul>

<h2 id="cles">1. Ranger vos clés dans Replit</h2>
<ol class="doc-etapes">
  <li>Dans votre application, ouvrez l’outil <strong>Secrets</strong> (onglet des secrets de l’application).</li>
  <li>Ajoutez <code>TCHIN_PUBLIC_KEY</code> avec votre clé publique, puis <code>TCHIN_PRIVATE_KEY</code> avec votre clé secrète.</li>
  <li>Ou laissez l’Agent les demander : il ouvre un formulaire sécurisé, la clé n’entre jamais dans la discussion.</li>
</ol>
<?= note('Ne collez jamais vos clés dans la discussion avec l’Agent ni dans un fichier du projet : les Secrets de Replit sont chiffrés et lus seulement par votre serveur, comme des variables d’environnement.', 'attention') ?>

<h2 id="prompt">2. Copier le prompt</h2>
<p>Collez ce prompt dans l’Agent de Replit. Adaptez seulement ce qui est entre <code>&lt;…&gt;</code> si vous le voulez : l’Agent trouve le prix et la description dans votre application.</p>
<div class="doc-prompt"><?= code(['texte' => $prompt], 'Le prompt pour Replit') ?></div>
<?= note('Le webhook a besoin d’une adresse publique en HTTPS. Pendant les essais, l’adresse de développement de Replit suffit ; une fois l’application déployée, la <code>callback_url</code> doit être l’adresse de déploiement (…replit.app ou votre domaine), sinon les webhooks partent vers l’ancienne.', 'info') ?>

<h2 id="tester">3. Tester sans argent</h2>
<ol class="doc-etapes">
  <li>Dans l’aperçu de Replit, lancez un paiement : la feuille Tchin s’ouvre, marquée <strong>Mode test</strong>.</li>
  <li>Payez avec un compte de test (tchin.tech, page API › <strong>Comptes test</strong>), ou dans la feuille <em>Crypto</em> › « Simuler le paiement ».</li>
  <li>La commande passe « payée » toute seule : c’est le webhook. Les paiements de test sont aussi dans votre page <strong>Transactions</strong> sur tchin.tech, en mode test.</li>
</ol>

<h2 id="reel">4. Passer en réel</h2>
<p>Déployez l’application, puis écrivez à l’Agent : « Passe le paiement Tchin en réel : ajoute "env": "live" à la création du paiement, et prends l’adresse de déploiement pour la callback_url. » Les mêmes clés servent aux deux modes. Avant, lisez <a href="/tchin/production">Passer en production</a>.</p>

<h2 id="probleme">Si quelque chose coince</h2>
<?= tableau(['Ce que vous voyez', 'La cause la plus fréquente', 'Que faire'], [
    ['La feuille ne s’ouvre pas', 'le script <code>tchin-pay.js</code> n’est pas chargé, ou la route n’a pas rendu de token', 'demandez à l’Agent d’afficher l’erreur de /api/tchin/paiement'],
    ['Réponse 401', 'une clé manque ou est mal copiée dans les Secrets', 'recopiez les deux clés, sans espace autour, puis relancez l’application'],
    ['La commande reste « en attente »', 'la <code>callback_url</code> n’est pas publique (ancienne adresse, application arrêtée) ou la signature est mal recomposée', 'vérifiez l’adresse ; voir <a href="/tchin/webhooks#signature">la signature</a>'],
    ['« Mode test » en réel', '<code>"env": "live"</code> manque à la création', 'voir <a href="#reel">Passer en réel</a>'],
]) ?>
<p>Une autre question ? Demandez à Letou, sur <a href="https://tchin.tech/letou" target="_blank" rel="noopener">tchin.tech</a> ou sur Telegram (<a href="https://t.me/tchin_ia_bot" target="_blank" rel="noopener">@tchin_ia_bot</a>), ou voyez <a href="/tchin/faq">les questions fréquentes</a>.</p>
