<?php $page = ['titre' => 'Vérification d’identité', 'description' => 'Vérifier l’identité de vos clients (pièce, selfie et vivacité) dans votre site ou votre application, pour 75 F : création, fenêtre, résultat, webhook et tests.']; ?>
<span class="etiquette">Identité</span>
<h1>Vérification d'identité</h1>
<p class="chapeau">Vos clients prouvent leur identité en une minute : photo de la pièce, selfie avec un contrôle de vivacité. Tchin compare, lit la pièce et vous donne le verdict. 75 F par vérification en mode réel, pris sur votre solde Tchin ; gratuite en mode test.</p>
<?= captures([
    ['kyc-ordinateur.png', 'Sur ordinateur : un code QR, à scanner avec le téléphone (l’appareil photo du téléphone est nécessaire).', 'pc'],
    ['kyc-telephone.png', 'Sur téléphone : les étapes directement dans la fenêtre.', 'tel'],
]) ?>

<h2 id="principe">Le principe</h2>
<ol class="doc-etapes">
  <li>Votre serveur <strong>crée une vérification</strong> pour un client. Tchin rend son identifiant (<code>kyc_…</code>) et son adresse.</li>
  <li>Votre page ouvre la <strong>fenêtre de vérification</strong> avec le kit <code>tchin-kyc.js</code>. Sur téléphone, le client fait tout dans la fenêtre ; sur ordinateur, il scanne un code QR et continue sur son téléphone (il faut un appareil photo de téléphone).</li>
  <li>Le client <strong>photographie sa pièce</strong> (carte d'identité, passeport ou permis, encore valable au moins 3 mois), puis fait un <strong>selfie</strong> en suivant les petits gestes demandés à l'écran : c'est le contrôle de vivacité, qui écarte les photos de photos.</li>
  <li>Tchin <strong>vérifie</strong> : le visage du selfie correspond à la pièce, la pièce est lisible et valable, le client est bien présent. Le verdict arrive en général en quelques minutes, par webhook et par lecture.</li>
</ol>

<h2 id="creer">Créer une vérification</h2>
<?= point('POST', '/api/v1/kyc/verifications', 'crée une vérification à ouvrir chez le client') ?>
<?= tableau(['Champ', 'Type', 'Description'], [
    ['reference', 'texte', 'votre référence (le numéro du client chez vous), 120 caractères au plus. Elle revient dans le résultat et le webhook.'],
    ['callback_url', 'URL', 'votre webhook : chaque étape et le verdict y arrivent.'],
    ['env', 'texte', '<code>test</code> (gratuit) ou <code>live</code>. Sans lui : <strong>live</strong>.'],
]) ?>
<?= code([
'curl' => <<<'TXT'
curl -X POST https://tchin.tech/api/v1/kyc/verifications \
  -H "TCHIN-PUBLIC-KEY: $TCHIN_PUBLIC_KEY" -H "TCHIN-PRIVATE-KEY: $TCHIN_PRIVATE_KEY" \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"reference": "client-wintg-42", "callback_url": "https://wintg.group/webhook-tchin", "env": "live"}'
TXT,
'php' => "\$v = \$tchin->creerVerification('client-wintg-42', 'https://wintg.group/webhook-tchin');\n\$id = \$v['data']['id'];   // à garder avec le client",
'node' => "const v = await tchin.creerVerification('client-wintg-42', 'https://wintg.group/webhook-tchin');\nconst id = v.data.id;      // à garder avec le client",
'python' => "v = tchin.creer_verification('client-wintg-42', 'https://wintg.group/webhook-tchin')\nid = v['data']['id']        # à garder avec le client",
'java' => 'String json = tchin.creerVerification("client-wintg-42", "https://wintg.group/webhook-tchin", "live");',
'go' => 'v, err := c.CreerVerification("client-wintg-42", "https://wintg.group/webhook-tchin", "live")',
]) ?>
<?= code(['json' => <<<'TXT'
{
  "success": true,
  "data": {
    "id": "kyc_WSXKr1oNN8YFkhMuUPysBk56GTRp",
    "reference": "client-wintg-42",
    "status": "created",
    "mode": "live",
    "url": "https://tchin.tech/verifier/kyc_WSXKr1oNN8YFkhMuUPysBk56GTRp",
    "score": null,
    "reason": null,
    "person": null,
    "document": null,
    "liveness": false,
    "checks": [],
    "fee": 75,
    "currency": "XOF",
    "created_at": "2026-11-03T14:40:00+00:00",
    "submitted_at": null,
    "completed_at": null,
    "expires_at": "2026-11-04T14:40:00+00:00"
  }
}
TXT], 'Réponse (201)') ?>
<?= note('En mode réel, il faut au moins 75 F sur votre solde Tchin au moment de la création : sinon, la réponse est <code>402</code> « Solde insuffisant ».', 'info') ?>

<h2 id="ouvrir">Ouvrir la fenêtre</h2>
<?= code(['html' => <<<'TXT'
<script src="https://tchin.tech/js/tchin-kyc.js"></script>
<script>
  TchinKYC.open({
    id: 'kyc_WSXKr1oNN8YFkhMuUPysBk56GTRp',          // rendu par votre serveur
    onComplete: function (r) { /* r.status : approved | rejected | review | expired (affichage) */ },
    onClose: function () {}
  });
</script>
TXT]) ?>
<p>Sans JavaScript, ou dans un e-mail, donnez le lien <code>url</code> : la même vérification s'ouvre en page entière. Comme pour un paiement, le verdict qui compte est celui que lit votre serveur (webhook ou lecture), pas le retour de la fenêtre.</p>

<h2 id="resultat">Lire le résultat</h2>
<?= point('GET', '/api/v1/kyc/verifications/{id}', 'où elle en est, et le verdict') ?>
<?= code(['json' => <<<'TXT'
{
  "success": true,
  "data": {
    "id": "kyc_WSXKr1oNN8YFkhMuUPysBk56GTRp",
    "reference": "client-wintg-42",
    "status": "approved",
    "mode": "live",
    "score": 92,
    "reason": null,
    "person": { "last_name": "AGBEKO", "first_name": "Koffi", "birth_date": "1994-03-12" },
    "document": { "type": "cni", "number": "TG0123456", "expiry_date": "2031-05-02" },
    "liveness": true,
    "checks": [
      { "check": "visage", "label": "Le selfie correspond à la pièce", "result": "ok" }
    ],
    "fee": 75,
    "currency": "XOF",
    "submitted_at": "2026-11-03T14:43:10+00:00",
    "completed_at": "2026-11-03T14:44:02+00:00",
    "expires_at": null
  }
}
TXT], 'Réponse') ?>
<?= tableau(['Champ', 'Description'], [
    ['status', 'l’état (tableau ci-dessous).'],
    ['score', 'la confiance de la vérification, de 0 à 100.'],
    ['reason', 'pourquoi elle est refusée ou à revoir, en clair (« photo de la pièce floue »…).'],
    ['person', 'nom, prénom et date de naissance lus sur la pièce.'],
    ['document', 'type, numéro et date d’expiration de la pièce.'],
    ['liveness', '<code>true</code> si le contrôle de vivacité est réussi.'],
    ['checks', 'le détail de chaque contrôle : <code>check</code> (son nom), <code>label</code> (en clair), <code>result</code>.'],
    ['fee', 'le prix de cette vérification (75 F en réel, 0 en test).'],
    ['expires_at', 'tant qu’elle n’est pas envoyée : la date limite. Une vérification jamais terminée expire au bout de 24 heures.'],
]) ?>
<?= tableau(['Statut', 'Sens', 'Que faire'], [
    ['created', 'créée, le client n’a pas encore ouvert la fenêtre', 'ouvrir la fenêtre'],
    ['opened', 'le client a ouvert la fenêtre', 'attendre'],
    ['processing', 'photos envoyées, vérification en cours', 'attendre le webhook'],
    ['approved', 'identité vérifiée', 'ouvrir l’accès'],
    ['rejected', 'refusée (<code>reason</code> dit pourquoi)', 'expliquer au client et créer une nouvelle vérification s’il veut réessayer'],
    ['review', 'à revoir par l’équipe de Tchin (cas douteux)', 'attendre : le verdict final suivra'],
    ['expired', 'pas terminée à temps', 'créer une nouvelle vérification'],
]) ?>

<h2 id="webhook">Le webhook</h2>
<p>Votre <code>callback_url</code> reçoit un webhook signé avec <code>kind = "kyc"</code> et <code>event</code> (<code>kyc.processing</code>, <code>kyc.approved</code>, <code>kyc.rejected</code>, <code>kyc.review</code>, <code>kyc.expired</code>…), et tous les champs du résultat ci-dessus. Pour la signature, <code>token</code> est l'identifiant <code>kyc_…</code>, <code>amount</code> le prix et <code>net</code> vaut 0 ; voir <a href="/tchin/webhooks#signature">la signature</a>.</p>

<h2 id="tester">Tester</h2>
<p>Avec <code>"env": "test"</code>, la vérification est gratuite et passe par les mêmes écrans : faites-la vous-même, avec votre pièce et votre selfie, pour voir le parcours de vos clients et recevoir les webhooks avec <code>"mode": "test"</code>.</p>
<?= note('Les photos servent seulement à la vérification : elles sont gardées le temps nécessaire, puis effacées. Vous recevez le verdict et les informations de la pièce, jamais les photos.', 'info') ?>
