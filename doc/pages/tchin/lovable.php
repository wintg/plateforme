<?php $page = ['titre' => 'Lovable', 'description' => 'Ajouter le paiement Tchin à une application faite avec Lovable : vos clés dans les secrets de Lovable Cloud, un prompt à copier, le test sans argent, puis le réel.']; ?>
<?php
// Le prompt à copier (4 nov. 2026) : l'API, la feuille tchin-pay.js et le webhook signé, en fonctions Edge de Lovable Cloud.
$prompt = <<<'TXT'
Ajoute le paiement Tchin à mon application : mes clients paient par Mobile Money (Togo, Bénin, Burkina Faso), en crypto ou avec leur compte Tchin, en francs CFA.

Mes clés Tchin sont déjà dans Cloud › Secrets : TCHIN_PUBLIC_KEY et TCHIN_PRIVATE_KEY. Ne les écris jamais dans le code du navigateur, dans un fichier .env ni dans une variable VITE_.

1. Crée une fonction Edge « tchin-paiement » qui crée le paiement : POST https://tchin.tech/api/v1/payments, avec les en-têtes TCHIN-PUBLIC-KEY et TCHIN-PRIVATE-KEY (lus avec Deno.env.get) et le corps JSON {"amount": <le prix en F CFA, un nombre entier, 100 au moins>, "description": "<ce que paie le client>", "callback_url": "<l’adresse publique de la fonction tchin-webhook>"}. Le prix vient de ma base, jamais du navigateur. Elle renvoie seulement le token au navigateur. N’ajoute pas "env" : on reste en mode test, sans argent réel, tant que je ne te dis pas de passer en réel ("env": "live").

2. Sur la page de paiement, charge https://tchin.tech/js/tchin-pay.js, appelle la fonction tchin-paiement, puis ouvre la feuille : TchinPay.open({ token, onSuccess, onPending, onFailed, onClose }). onSuccess sert seulement à l’affichage : la commande n’est payée que par le webhook.

3. Crée une fonction Edge « tchin-webhook », PUBLIQUE (verify_jwt = false dans supabase/config.toml : Tchin l’appelle sans jeton). Elle reçoit un POST en formulaire (application/x-www-form-urlencoded) avec les champs data[reference], data[token], data[status], data[amount], data[net], data[mode], data[timestamp] et data[signature]. Vérifie la signature : HMAC-SHA256 en hexadécimal, avec TCHIN_PRIVATE_KEY, de la chaîne timestamp.reference.token.status.amount.net.mode (un champ absent compte comme vide), comparée à data[signature] en temps constant ; refuse un timestamp de plus de 10 minutes. Marque la commande payée seulement si status vaut "completed", traite chaque reference une seule fois, et réponds 200 tout de suite.

4. Si un webhook n’arrive pas, relis l’état depuis une fonction Edge : GET https://tchin.tech/api/v1/payments/{token}/status, avec les mêmes en-têtes.

La documentation : https://doc.wintg.group/tchin/demarrer/ et https://doc.wintg.group/tchin/webhooks/
TXT;
?>
<span class="etiquette">Intégrations</span>
<h1>Lovable</h1>
<p class="chapeau">Votre application est faite avec Lovable ? Ajoutez-y le paiement Tchin en copiant un prompt : Lovable crée le paiement côté serveur, ouvre la feuille Tchin sur votre page et compte la commande payée quand Tchin le confirme. Vos clients paient en Mobile Money, en crypto ou avec leur compte Tchin.</p>
<?= cartes([
    ['https://lovable.dev', 'Ouvrir Lovable', 'Ouvrez votre projet, puis suivez les trois étapes ci-dessous.'],
    ['/tchin/demarrer', 'Démarrer en 5 minutes', 'Ce que fait le prompt, appel par appel : le paiement, la feuille, le webhook.'],
]) ?>

<h2 id="ce-qu-il-fait">Ce que fait le prompt</h2>
<ul>
  <li><strong>Une fonction Edge « tchin-paiement »</strong> (Lovable Cloud) : elle crée le paiement chez Tchin avec vos clés, et rend seulement le <code>token</code> à la page.</li>
  <li><strong>La feuille Tchin sur votre page</strong> : <code>tchin-pay.js</code> l’ouvre par-dessus votre application ; le client ne la quitte jamais.</li>
  <li><strong>Une fonction Edge « tchin-webhook »</strong> : elle vérifie la signature de Tchin, puis marque la commande payée, une seule fois.</li>
  <li><strong>Le mode test d’abord</strong> : rien n’est débité tant que vous ne demandez pas le réel.</li>
</ul>

<h2 id="avant">Avant de commencer</h2>
<ul>
  <li>Un compte Tchin (<a href="https://tchin.tech" target="_blank" rel="noopener">tchin.tech</a>). Pour encaisser en réel, votre identité vérifiée.</li>
  <li>Une application Tchin : page <strong>API › Créer</strong>, avec les moyens que vous acceptez. Voir <a href="/tchin/demarrer#application">Créer votre application</a>.</li>
  <li>Ses deux clés : page API › votre application › <strong>Voir les clés</strong> (la clé publique <code>tchin_pk_…</code> et la clé secrète <code>tchin_sk_…</code>).</li>
  <li>Le backend de Lovable activé (<strong>Lovable Cloud</strong>) : Lovable le propose dès qu’il en a besoin.</li>
</ul>

<h2 id="cles">1. Ranger vos clés dans Lovable</h2>
<ol class="doc-etapes">
  <li>Dans votre projet Lovable, ouvrez <strong>Cloud › Secrets</strong>, puis ajoutez un secret.</li>
  <li>Nom <code>TCHIN_PUBLIC_KEY</code>, valeur : votre clé publique. Enregistrez.</li>
  <li>Nom <code>TCHIN_PRIVATE_KEY</code>, valeur : votre clé secrète. Enregistrez.</li>
</ol>
<?= note('Ne collez jamais vos clés dans la discussion avec Lovable, ni dans un fichier <code>.env</code> ou une variable <code>VITE_</code> : ce qui est dans le navigateur se lit par tout le monde. Les secrets de Lovable Cloud ne sont lus que par vos fonctions Edge.', 'attention') ?>

<h2 id="prompt">2. Copier le prompt</h2>
<p>Collez ce prompt dans la discussion de votre projet. Adaptez seulement ce qui est entre <code>&lt;…&gt;</code> si vous le voulez : Lovable trouve le prix et la description dans votre application.</p>
<div class="doc-prompt"><?= code(['texte' => $prompt], 'Le prompt pour Lovable') ?></div>
<?= note('La fonction du webhook doit être <strong>publique</strong> : par défaut, une fonction Edge demande un jeton de connexion, et Tchin n’en a pas. Le prompt le demande ; si les paiements restent « en attente » chez vous, vérifiez ce point en premier.', 'info') ?>

<h2 id="tester">3. Tester sans argent</h2>
<ol class="doc-etapes">
  <li>Dans l’aperçu de Lovable, lancez un paiement : la feuille Tchin s’ouvre, marquée <strong>Mode test</strong>.</li>
  <li>Payez avec un compte de test (tchin.tech, page API › <strong>Comptes test</strong>), ou dans la feuille <em>Crypto</em> › « Simuler le paiement ».</li>
  <li>La commande passe « payée » toute seule : c’est le webhook. Les paiements de test sont aussi dans votre page <strong>Transactions</strong> sur tchin.tech, en mode test.</li>
</ol>

<h2 id="reel">4. Passer en réel</h2>
<p>Quand tout marche, écrivez à Lovable : « Passe le paiement Tchin en réel : ajoute "env": "live" à la création du paiement. » Les mêmes clés servent aux deux modes. Avant, lisez <a href="/tchin/production">Passer en production</a> : identité vérifiée, adresse du webhook en HTTPS, montants contrôlés côté serveur.</p>

<h2 id="probleme">Si quelque chose coince</h2>
<?= tableau(['Ce que vous voyez', 'La cause la plus fréquente', 'Que faire'], [
    ['La feuille ne s’ouvre pas', 'le script <code>tchin-pay.js</code> n’est pas chargé, ou la fonction n’a pas rendu de token', 'demandez à Lovable d’afficher l’erreur de la fonction tchin-paiement'],
    ['Réponse 401', 'une clé manque ou est mal copiée dans Cloud › Secrets', 'recopiez les deux clés, sans espace autour'],
    ['La commande reste « en attente »', 'la fonction du webhook n’est pas publique, ou la signature est mal recomposée', 'rendez-la publique (verify_jwt = false) ; voir <a href="/tchin/webhooks#signature">la signature</a>'],
    ['« Mode test » en réel', '<code>"env": "live"</code> manque à la création', 'voir <a href="#reel">Passer en réel</a>'],
]) ?>
<p>Une autre question ? Demandez à Letou, sur <a href="https://tchin.tech/letou" target="_blank" rel="noopener">tchin.tech</a> ou sur Telegram (<a href="https://t.me/tchin_ia_bot" target="_blank" rel="noopener">@tchin_ia_bot</a>), ou voyez <a href="/tchin/faq">les questions fréquentes</a>.</p>
