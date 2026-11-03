<?php $page = ['titre' => 'Clés, modes et erreurs', 'description' => 'L’adresse de l’API, les formats, les en-têtes, le mode test, les réponses d’erreur, les limites et les bonnes pratiques communes à tous les appels.']; ?>
<span class="etiquette">Commencer</span>
<h1>Clés, modes et erreurs</h1>
<p class="chapeau">Tout ce qui est commun à chaque appel : l'adresse, les formats, les en-têtes, le mode test, les erreurs, les limites, et la bonne façon de réessayer.</p>

<h2 id="adresse">L'adresse et les formats</h2>
<?= code(['texte' => 'https://tchin.tech/api/v1']) ?>
<?= tableau(['Quoi', 'Format'], [
    ['Requêtes', '<strong>JSON</strong>, avec <code>Content-Type: application/json</code> (un formulaire classique est aussi accepté).'],
    ['Réponses', '<strong>JSON</strong>, en UTF-8. Demandez-les avec <code>Accept: application/json</code> : les erreurs de validation arrivent alors en JSON, jamais en page HTML.'],
    ['Montants en F CFA', '<strong>entiers</strong>, en francs CFA (XOF), sans centimes : <code>25000</code>.'],
    ['Quantités de crypto', 'nombres décimaux, jusqu’à 6 décimales : <code>12.5</code>, <code>0.0042</code>.'],
    ['Dates', 'ISO 8601 en UTC : <code>2026-11-03T14:05:12+00:00</code>.'],
    ['Pays', 'codes ISO à deux lettres : <code>TG</code>, <code>BJ</code>, <code>BF</code>.'],
    ['Identifiants', 'un <code>token</code> de paiement (14 lettres et chiffres), <code>sub_…</code> (abonnement), <code>kyc_…</code> (vérification), <code>ecr_…</code> (écran), <code>pvc_…</code> (paiement en caisse), un UUID (retrait crypto).'],
]) ?>
<p>Appelez toujours en <strong>HTTPS</strong> : une adresse en <code>http://</code> est redirigée, et une requête <code>POST</code> redirigée perd son contenu.</p>

<h2 id="en-tetes">Les en-têtes</h2>
<?= tableau(['En-tête', 'Valeur'], [
    ['TCHIN-PUBLIC-KEY', 'la clé publique de votre application (<code>tchin_pk_…</code>)'],
    ['TCHIN-PRIVATE-KEY', 'sa clé secrète (<code>tchin_sk_…</code>)'],
    ['Content-Type', '<code>application/json</code> (pour un <code>POST</code>)'],
    ['Accept', '<code>application/json</code>'],
]) ?>
<?= code([
'curl' => <<<'TXT'
curl https://tchin.tech/api/v1/balance \
  -H "TCHIN-PUBLIC-KEY: $TCHIN_PUBLIC_KEY" \
  -H "TCHIN-PRIVATE-KEY: $TCHIN_PRIVATE_KEY" \
  -H "Accept: application/json"
TXT,
'php' => <<<'TXT'
$ch = curl_init('https://tchin.tech/api/v1/balance');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 30,
    CURLOPT_HTTPHEADER => [
        'TCHIN-PUBLIC-KEY: '.getenv('TCHIN_PUBLIC_KEY'),
        'TCHIN-PRIVATE-KEY: '.getenv('TCHIN_PRIVATE_KEY'),
        'Accept: application/json',
    ],
]);
$solde = json_decode(curl_exec($ch), true);
TXT,
'node' => <<<'TXT'
const r = await fetch('https://tchin.tech/api/v1/balance', {
  headers: {
    'TCHIN-PUBLIC-KEY': process.env.TCHIN_PUBLIC_KEY,
    'TCHIN-PRIVATE-KEY': process.env.TCHIN_PRIVATE_KEY,
    'Accept': 'application/json',
  },
});
const solde = await r.json();
TXT,
'python' => <<<'TXT'
import os, requests

r = requests.get('https://tchin.tech/api/v1/balance', timeout=30, headers={
    'TCHIN-PUBLIC-KEY': os.environ['TCHIN_PUBLIC_KEY'],
    'TCHIN-PRIVATE-KEY': os.environ['TCHIN_PRIVATE_KEY'],
    'Accept': 'application/json',
})
solde = r.json()
TXT,
], 'Un appel signé par vos clés') ?>

<h2 id="cles">Vos clés</h2>
<ul>
  <li>Elles se lisent sur la page <a href="https://tchin.tech/api" target="_blank" rel="noopener">API</a> de votre compte (<strong>Voir les clés</strong>), après votre Tchin PIN ou votre biométrie, à chaque fois.</li>
  <li>Elles valent pour une application : chaque application a sa paire. Les paiements créés avec une paire n'appartiennent qu'à cette application (un token d'une autre application répond <code>404</code>).</li>
  <li>Les mêmes clés servent au mode test et au mode réel : c'est le champ <code>env</code> de chaque création qui choisit.</li>
  <li>Elles ne vont jamais dans une page web, une application mobile, un dépôt Git ou un message. Si une clé a fuité, créez une nouvelle application, remplacez les clés sur votre serveur, puis supprimez l'ancienne : ses clés ne marcheront plus.</li>
</ul>

<h2 id="modes">Mode test et mode réel</h2>
<p>Chaque création accepte <code>"env"</code> : <code>"test"</code> ou <code>"live"</code>. <strong>Précisez-le toujours</strong> : selon le point d'entrée, la valeur par défaut n'est pas la même.</p>
<?= tableau(['Point d’entrée', 'Sans env', 'Mode test possible'], [
    ['POST /payments', '<strong>test</strong>', 'oui'],
    ['POST /subscriptions', 'live', 'oui'],
    ['POST /payouts/links', 'live', 'oui'],
    ['POST /kyc/verifications', 'live', 'oui (gratuit)'],
    ['POST /terminal/payments', 'live', 'oui (l’écran propose « Simuler »)'],
    ['POST /disburse/initiate', 'live', 'non : de l’argent réel, toujours'],
    ['POST /payouts/crypto', 'live', 'non : de la crypto réelle, toujours'],
]) ?>
<?= tableau(['', 'Mode test', 'Mode réel'], [
    ['argent', 'rien n’est débité ni versé', 'de vrais paiements, de vrais versements'],
    ['Mobile Money', 'le compte test de Tchin (numéro et mot de passe)', 'le vrai numéro du client, son code secret'],
    ['crypto', 'un bouton « Simuler le paiement »', 'un vrai virement sur le réseau'],
    ['compte Tchin', 'le Tchin PIN est vérifié, aucun solde ne bouge', 'le solde du client est débité'],
    ['vérification d’identité', 'gratuite', '75 F sur votre solde'],
    ['webhooks', 'envoyés et signés, avec <code>"mode": "test"</code>', 'envoyés et signés, avec <code>"mode": "live"</code>'],
]) ?>
<p>La feuille affiche <em>Mode test</em> quand l'opération est en mode test. Les réponses et les webhooks disent toujours dans quel mode vous êtes (<code>env</code> ou <code>mode</code>) : vérifiez-le avant de livrer en production.</p>

<h2 id="reponses">Les réponses</h2>
<p>Une réponse réussie porte <code>"success": true</code>, avec le code HTTP <code>200</code> (lu, fait) ou <code>201</code> (créé). Une erreur porte <code>"success": false</code> et un <code>message</code> en français, clair, que vous pouvez montrer tel quel à votre client ou à votre équipe :</p>
<?= code(['json' => <<<'TXT'
{ "success": false, "message": "Solde insuffisant sur le pays TG.", "balance": 4200, "required": 5170, "fee": 170 }
TXT]) ?>
<p>Une erreur de <strong>champ</strong> (manquant, mauvais type, hors bornes) répond <code>422</code> avec le détail de chaque champ dans <code>errors</code> :</p>
<?= code(['json' => <<<'TXT'
{
  "message": "Le champ amount doit être au moins 100.",
  "errors": {
    "amount": ["Le champ amount doit être au moins 100."]
  }
}
TXT]) ?>
<?= tableau(['Code HTTP', 'Sens', 'Que faire'], [
    ['200, 201', 'réussi (201 : créé)', 'lire la réponse'],
    ['400', 'requête refusée : réseau ou pays non pris en charge, solde insuffisant pour un versement, refus du réseau', 'lire <code>message</code> ; ne pas réessayer tel quel'],
    ['401', 'clés absentes ou fausses', 'vérifier les deux en-têtes et les variables d’environnement'],
    ['402', 'solde insuffisant pour une vérification d’identité', 'recharger votre solde Tchin'],
    ['403', 'compte suspendu', 'écrire à Letou ou au support depuis votre compte'],
    ['404', 'introuvable (token, référence, identifiant), ou appartenant à une autre application', 'vérifier l’identifiant et les clés utilisées'],
    ['409', 'conflit : l’opération ne peut plus être faite (un paiement en caisse déjà payé, par exemple)', 'relire l’état'],
    ['410', 'méthode retirée de l’API (<code>"error": "method_removed"</code>)', 'passer par la feuille : voir <a href="/tchin/reference#retirees">les méthodes retirées</a>'],
    ['422', 'champ manquant ou invalide (<code>errors</code>), ou demande impossible expliquée dans <code>message</code>', 'corriger la requête'],
    ['423', 'versement suspendu par un contrôle de sécurité du compte', 'contacter le support : notre équipe vérifie'],
    ['429', 'trop d’appels : la limite est atteinte', 'attendre le nombre de secondes de l’en-tête <code>Retry-After</code>'],
    ['5xx', 'erreur chez Tchin', 'réessayer plus tard, avec un délai croissant'],
]) ?>

<h2 id="limites">Les limites</h2>
<?= tableau(['Limite', 'Valeur'], [
    ['Appels', '<strong>120 par minute</strong> par clé publique, et 300 par minute par adresse IP'],
    ['Un paiement', 'de 100 F à 100 000 000 F'],
    ['Un abonnement (chaque échéance)', 'de 200 F à 100 000 000 F'],
    ['Un versement Mobile Money', '200 F minimum, et dans les plafonds du réseau du destinataire'],
    ['Recevoir (au choix du client)', 'Mobile Money de 500 F à 1 500 000 F ; en crypto, le minimum de la crypto choisie'],
    ['Un paiement en caisse', 'de 200 F à 500 000 F'],
    ['Webhooks', 'vers une adresse <strong>HTTPS publique</strong> seulement (pas d’adresse locale ni privée)'],
]) ?>

<h2 id="bonnes-pratiques">Bonnes pratiques</h2>
<ul>
  <li><strong>Délai</strong> : donnez 30 secondes à chaque appel. Un versement peut prendre quelques secondes, le temps que le réseau réponde.</li>
  <li><strong>Réessayer</strong> : seulement sur <code>429</code>, <code>5xx</code> ou une coupure réseau, avec un délai qui grandit (1 s, 5 s, 30 s…). Jamais sur <code>400</code>, <code>401</code>, <code>404</code> ou <code>422</code> : la même requête donnera la même réponse.</li>
  <li><strong>Ne rien créer deux fois</strong> : un paiement par commande, et gardez son token. Un versement crypto porte votre <code>reference</code> : la même référence n'envoie qu'une fois, même si vous réessayez. Un versement Mobile Money se fait en deux appels : ne rappelez <code>submit</code> que si <code>status</code> vous le dit.</li>
  <li><strong>Journaux</strong> : gardez, pour chaque appel, l'heure, le point d'entrée, le code HTTP et le <code>message</code>. Jamais les clés.</li>
  <li><strong>Faire foi</strong> : l'état d'une opération se lit de votre serveur (webhook signé ou lecture de l'état), jamais depuis la page du client.</li>
</ul>
