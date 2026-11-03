<?php $page = ['titre' => 'Tchin', 'description' => 'L’API de Tchin : encaisser par Mobile Money, crypto ou compte Tchin, abonner, verser, vérifier une identité et encaisser en caisse, avec une seule intégration.', 'actions' => [['/tchin/demarrer', 'Démarrer en 5 minutes'], ['/tchin/reference', 'Référence de l’API']]]; ?>
<h1>L'API de Tchin.</h1>
<p class="chapeau">Encaissez par Mobile Money, crypto ou compte Tchin sans que votre client quitte votre site ou votre application. Abonnez, versez, vérifiez une identité, encaissez en caisse : une seule intégration, les mêmes clés, le même webhook.</p>

<h2 id="principe">Le principe, en quatre temps</h2>
<p>Chaque opération de Tchin (un paiement, un abonnement, un versement, une vérification d'identité) suit le même chemin. Une fois compris pour le paiement, vous savez tout faire.</p>
<ol class="doc-etapes">
  <li><strong>Votre serveur crée l'opération.</strong> Il appelle l'API avec vos deux clés (le montant, une description, l'adresse de votre webhook). Tchin répond avec un <code>token</code> : un identifiant court, sans valeur secrète, qui désigne cette opération.</li>
  <li><strong>Votre page ouvre la feuille Tchin.</strong> Avec ce token, le kit web (une ligne de script) ou le kit de votre application mobile ouvre la <strong>feuille</strong> : une fenêtre de Tchin qui monte du bas de l'écran, par-dessus votre page. Le client n'est jamais redirigé.</li>
  <li><strong>Le client agit dans la feuille.</strong> Il choisit son moyen (Mobile Money, crypto ou compte Tchin), paie, reçoit ou se vérifie. La feuille lui explique chaque étape ; elle est servie par Tchin et affiche le nom et l'image de votre application.</li>
  <li><strong>Votre serveur est prévenu.</strong> Tchin appelle votre <code>callback_url</code> avec un <strong>webhook signé</strong> par votre clé secrète, à chaque changement d'état. Vous pouvez aussi demander l'état à tout moment. C'est là, et seulement là, que vous livrez.</li>
</ol>
<?= captures([
    ['paiement-telephone.png', 'La feuille de paiement sur le site du marchand « Wintg » (téléphone).', 'tel'],
    ['paiement-ordinateur.png', 'La même feuille sur ordinateur : l’application et le montant à gauche, le paiement à droite.', 'pc'],
]) ?>
<?= note('Vos clés restent sur votre serveur. Votre page et votre application mobile ne voient que le <code>token</code> : même copié, il ne permet ni de lire votre compte, ni de déplacer de l’argent.', 'info') ?>

<h2 id="vocabulaire">Les mots à connaître</h2>
<?= tableau(['Mot', 'Ce que c’est'], [
    ['Application', 'votre site ou votre service vu par Tchin : un nom et une image (vos clients les voient), les moyens acceptés, qui paie les frais, une adresse de webhook et une paire de clés. Vous en créez autant que vous voulez, sur la page <a href="https://tchin.tech/api" target="_blank" rel="noopener">API</a> de votre compte.'],
    ['Clé publique', '<code>tchin_pk_…</code> : identifie votre application. Envoyée dans l’en-tête <code>TCHIN-PUBLIC-KEY</code>.'],
    ['Clé secrète', '<code>tchin_sk_…</code> : prouve que l’appel vient de vous, et signe vos webhooks. En-tête <code>TCHIN-PRIVATE-KEY</code>. Elle ne quitte jamais votre serveur.'],
    ['Token', 'l’identifiant d’une opération, rendu à sa création (14 lettres et chiffres pour un paiement : <code>jtkkbphr7azsn3</code>). Il ouvre la feuille et sert à suivre l’état.'],
    ['Feuille', 'la fenêtre de Tchin ouverte sur votre page par <code>TchinPay.open()</code> (payer) ou <code>TchinPay.receive()</code> (recevoir).'],
    ['Page de paiement', '<code>payment_url</code> : la même chose en page entière, sur <code>tchin.tech/pay/…</code>, pour un lien dans un e-mail ou un message.'],
    ['Webhook', 'l’appel que Tchin fait à votre serveur (votre <code>callback_url</code>) quand une opération change d’état, signé par votre clé secrète.'],
    ['Mode test, mode réel', '<code>"env": "test"</code> : tout se passe comme en vrai, sans argent. <code>"env": "live"</code> : de vrais paiements. Les mêmes clés servent aux deux.'],
    ['Solde', 'l’argent de votre compte Tchin : un solde par pays en F CFA (Togo, Bénin, Burkina Faso) et un solde par crypto (USDT, TRX, BNB, SOL, GRAM).'],
    ['Tchin ID', 'l’identifiant d’un compte Tchin, sous la forme <code>pseudo@tchin</code> : il sert à payer avec son compte Tchin.'],
    ['Tchin PIN', 'le code à 6 chiffres d’un compte Tchin : il confirme chaque sortie d’argent (ou la biométrie de l’appareil).'],
]) ?>

<h2 id="ce-que-vous-pouvez-faire">Ce que vous pouvez faire</h2>
<?= cartes([
    ['/tchin/paiements', 'Encaisser', 'Un paiement unique : Mobile Money, crypto (USDT, TRX, BNB, SOL, GRAM) ou compte Tchin, dans la feuille.'],
    ['/tchin/abonnements', 'Abonner', 'Un montant chaque mois, trimestre, semestre ou année ; Tchin redemande à chaque échéance et relance.'],
    ['/tchin/recevoir', 'Verser au choix du client', 'Payer des gains ou un retrait : le client choisit où recevoir (numéro Mobile Money ou adresse crypto).'],
    ['/tchin/versements-directs', 'Verser directement', 'Vers un numéro ou une adresse que vous connaissez déjà (vendeurs, livreurs), sans feuille.'],
    ['/tchin/kyc', 'Vérifier une identité', 'Pièce d’identité, selfie et contrôle de vivacité, vérifiés en quelques minutes, pour 75 F.'],
    ['/tchin/caisse', 'Encaisser en caisse', 'Votre caisse envoie le montant à un écran client : visage puis Tchin PIN.'],
    ['/tchin/webhooks', 'Être prévenu', 'Chaque changement d’état arrive sur votre serveur, signé avec votre clé secrète.'],
    ['/tchin/ia', 'Tchin dans votre IA', 'Le serveur MCP de Tchin : ChatGPT, Claude et les autres préparent et suivent des paiements.'],
    ['/tchin/kits', 'Kits', 'Web, PHP, Node.js, Python, Java, Go, Android, iOS, Flutter, React Native, Cordova.'],
    ['/tchin/woocommerce', 'WordPress et WooCommerce', 'Une seule extension : un bouton de paiement dans vos pages, Tchin à la caisse, les retraits des vendeurs avec Dokan ou WCFM, les mises à jour en un clic.'],
]) ?>

<h2 id="pays-et-moyens">Pays et moyens</h2>
<p>Tchin encaisse et verse en <strong>francs CFA (XOF)</strong> dans trois pays, et en crypto partout dans le monde.</p>
<?= tableau(['Pays', 'Encaisser (Mobile Money)', 'Verser (Mobile Money)'], [
    ['TG', 'Togo : Yas (<code>t-money-togo</code>), Moov (<code>moov-togo</code>)', 'Yas, Moov'],
    ['BJ', 'Bénin : MTN (<code>mtn-benin</code>), Moov (<code>moov-benin</code>), Celtiis Cash (<code>celtiis-benin</code>)', 'MTN, Moov, Celtiis Cash'],
    ['BF', 'Burkina Faso : Orange Money (<code>orange-money-burkina</code>), Moov (<code>moov-burkina</code>)', 'Orange Money, Moov'],
]) ?>
<?= tableau(['Crypto', 'Réseau', 'Encaisser', 'Verser'], [
    ['USDT', 'TRON (TRC-20)', 'oui', 'oui'],
    ['TRX', 'TRON', 'oui', 'oui'],
    ['BNB', 'BNB Smart Chain', 'oui', 'oui'],
    ['SOL', 'Solana', 'oui', 'oui'],
    ['GRAM', 'TON (l’ancien Toncoin)', 'oui', 'oui'],
]) ?>
<p>Avec le <strong>compte Tchin</strong>, le client paie depuis l'un de ses soldes Tchin (un pays ou une crypto), avec son Tchin ID et son Tchin PIN, sans aucun frais. La liste exacte du moment, réseau par réseau (ouvert ou en pause), se lit avec <a href="/tchin/moyens#methods"><code>GET /api/v1/methods</code></a>.</p>

<h2 id="frais">Les frais</h2>
<p>Les taux de la grille de Tchin, appliqués automatiquement :</p>
<?= tableau(['Opération', 'Taux', 'Précision'], [
    ['Encaissement Mobile Money', '4 %', 'Togo, Bénin, Burkina Faso, tous réseaux'],
    ['Encaissement crypto', '2 %', 'plus 1,1 TRX la toute première fois que votre adresse TRON reçoit des TRX (le réseau l’active)'],
    ['Paiement par compte Tchin', '0 %', 'entre deux comptes Tchin, aucun frais, ni pour le client ni pour vous'],
    ['Versement Mobile Money', '3,4 %', 'plus le transfert entre vos soldes de pays, s’il faut en rassembler'],
    ['Versement crypto', '1 % + réseau', 'le coût réel du réseau au moment de l’envoi'],
    ['Vérification d’identité', '75 F', 'par vérification en mode réel ; gratuite en mode test'],
]) ?>
<p>Dans les réglages de votre application, vous choisissez <strong>qui paie les frais</strong>, séparément pour les deux sens :</p>
<ul>
  <li><strong>À l'encaissement</strong> : le client (les frais s'ajoutent au prix et vous recevez exactement votre prix) ou vous (le client paie le prix et les frais sont retirés de ce que vous recevez).</li>
  <li><strong>Au versement</strong> : vous (le destinataire reçoit exactement le montant, votre solde paie les frais en plus) ou le destinataire (les frais sont pris dans le montant).</li>
</ul>
<p>Un compte peut avoir des frais personnalisés : <code>GET /api/v1/methods</code> donne toujours les taux qui s'appliquent à <em>votre</em> compte.</p>
<?= note('Chaque jour, Tchin tire au hasard un moyen par lien et y pose un badge <code>-0,25 %</code> : le client qui paie par ce moyen paie 0,25 % de moins. La réduction est prise sur les frais de Tchin : vous recevez exactement la même chose.', 'astuce') ?>

<h2 id="securite">La sécurité, en bref</h2>
<ul>
  <li>Les appels à l'API se font <strong>de votre serveur</strong>, en HTTPS, avec vos deux clés. Jamais depuis une page web ou une application mobile.</li>
  <li>Un paiement n'est payé que lorsque <strong>votre serveur</strong> le confirme : par le webhook signé, ou par <code>GET /api/v1/payments/{token}/status</code>. Le retour de la page (<code>onSuccess</code>) n'est qu'une indication pour l'affichage.</li>
  <li>Les webhooks partent seulement vers une adresse <strong>HTTPS publique</strong>, sont signés en HMAC-SHA256 avec votre clé secrète, et portent l'heure d'envoi : un message rejoué se repère.</li>
  <li>Toute sortie d'argent d'un compte Tchin est confirmée par son titulaire (Tchin PIN ou biométrie). Un compte suspendu ne peut plus utiliser l'API (<code>403</code>).</li>
</ul>

<h2 id="par-ou-commencer">Par où commencer</h2>
<ol class="doc-etapes">
  <li><a href="https://demo.tchin.tech/" target="_blank" rel="noopener">Le playground</a> : essayez l'API tout de suite, en mode test, sans écrire de code.</li>
  <li><a href="/tchin/demarrer">Démarrer en 5 minutes</a> : votre application, vos clés et un premier paiement de test, de bout en bout.</li>
  <li><a href="/tchin/authentification">Clés, modes et erreurs</a> : ce qui est commun à tous les appels.</li>
  <li><a href="/tchin/paiements">Paiements</a> et <a href="/tchin/webhooks">Webhooks et signature</a> : le cœur de toute intégration.</li>
  <li><a href="/tchin/production">Passer en production</a> : la liste de contrôle avant d'encaisser pour de vrai.</li>
</ol>
<p>Une question ? Écrivez-nous sur WhatsApp au <a href="https://wa.me/22873384990" target="_blank" rel="noopener">+228 73 38 49 90</a>, ou demandez à Letou, l'assistant de votre compte Tchin : il connaît cette documentation et écrit le code avec vous.</p>
