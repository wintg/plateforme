<?php
$page = ['titre' => 'Kits à télécharger', 'description' => 'Les kits Tchin : web, KYC, PHP, Node.js, Python, Java, Go, Android, iOS, Flutter, React Native, Cordova.'];
$kits = [
    ['tchin-web', 'Web', 'Sites web', 'TchinPay.open / receive'],
    ['tchin-kyc', 'KYC', 'Vérification d’identité', 'TchinKYC.open'],
    ['tchin-php', 'PHP', 'Serveur PHP', 'PHP 8+'],
    ['tchin-node', 'JS', 'Serveur Node.js', 'Node 18+'],
    ['tchin-python', 'PY', 'Serveur Python', 'Python 3.8+'],
    ['tchin-java', 'JV', 'Serveur Java', 'Java 11+'],
    ['tchin-go', 'GO', 'Serveur Go', 'Go 1.21+'],
    ['tchin-android', 'KT', 'Android', 'Kotlin'],
    ['tchin-ios', 'SW', 'iOS', 'Swift, iOS 15+'],
    ['tchin-flutter', 'FL', 'Flutter', 'Android et iOS'],
    ['tchin-react-native', 'RN', 'React Native', 'Android et iOS'],
    ['tchin-cordova', 'CO', 'Cordova', 'Capacitor, Ionic'],
];
?>
<span class="etiquette">Outils</span>
<h1>Kits à télécharger</h1>
<p class="chapeau">Chaque kit contient le code, un exemple et la marche à suivre. Sans dépendance, à copier dans votre projet.</p>

<div class="kits">
  <?php foreach ($kits as [$f, $abr, $nom, $detail]): ?>
    <a class="kit" href="/telechargements/<?= e($f) ?>.zip" download><b><?= e($abr) ?></b><span><?= e($nom) ?><small><?= e($detail) ?></small></span></a>
  <?php endforeach; ?>
  <a class="kit tout" href="/telechargements/tchin-kits.zip" download><b>ZIP</b><span>Tout télécharger<small>les 12 kits</small></span></a>
</div>

<h2 id="choisir">Lequel prendre ?</h2>
<p>Une intégration a toujours deux côtés :</p>
<ul>
  <li><strong>Votre serveur</strong> (PHP, Node.js, Python, Java, Go, ou deux appels HTTP dans n'importe quel langage) crée l'opération et vérifie les webhooks. Vos clés ne quittent jamais votre serveur.</li>
  <li><strong>Votre page ou votre application</strong> ouvre la feuille avec le token : le kit web (une ligne de script) pour tous les sites, ou le kit de votre application mobile.</li>
</ul>

<h2 id="web">Web</h2>
<?= code(['html' => <<<'TXT'
<script src="https://tchin.tech/js/tchin-pay.js"></script>
<script>
  TchinPay.open({ token: tokenDePaiement });      // paiement ou abonnement
  TchinPay.receive({ token: tokenDeVersement });  // Recevoir
  // Facultatif, sur les deux : apparence: { couleur: '#0B6E4F', accent: '#F2B950', logo: 'noir' }
</script>
<script src="https://tchin.tech/js/tchin-kyc.js"></script>
<script>
  TchinKYC.open({ id: idDeVerification });        // vérification d'identité
</script>
TXT]) ?>

<h2 id="serveur">Serveur</h2>
<?= tableau(['Kit', 'Fonctions'], [
    ['tchin-php', '<code>creerPaiement</code>, <code>etatPaiement</code>, <code>creerAbonnement</code>, <code>abonnements</code>, <code>resilierAbonnement</code>, <code>creerVersement</code>, <code>versement</code>, <code>annulerVersement</code>, <code>creerVerification</code>, <code>verification</code>, <code>solde</code>, <code>verifierWebhook</code>'],
    ['tchin-node', 'les mêmes, en JavaScript (promesses)'],
    ['tchin-python', 'les mêmes, en <code>snake_case</code> (<code>creer_paiement</code>…)'],
    ['tchin-java', 'les mêmes ; chaque appel rend le JSON de Tchin en texte'],
    ['tchin-go', 'les mêmes, en <code>CamelCase</code> (<code>CreerPaiement</code>…), rendent <code>map[string]any</code>'],
]) ?>

<h2 id="mobile">Applications mobiles</h2>
<p>Les kits Android, iOS, Flutter, React Native et Cordova ouvrent la même feuille dans une vue web, avec les mêmes rappels (<code>onSuccess</code>, <code>onPending</code>, <code>onClose</code>) et une fonction <code>receive</code> pour Recevoir. Les portefeuilles crypto et les applications de paiement s'ouvrent dans le système.</p>

<h2 id="sans-code">Sans code</h2>
<p>WordPress et WooCommerce : l’extension Tchin, <a href="/telechargements/tchin/tchin.zip">tchin.zip</a>, à installer en un clic (voir <a href="/tchin/woocommerce">WordPress et WooCommerce</a>). Lovable et Replit : un prompt à copier dans votre projet (voir <a href="/tchin/lovable">Lovable</a> et <a href="/tchin/replit">Replit</a>). Bientôt : Bubble.</p>
