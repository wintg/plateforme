<?php $page = ['titre' => 'Abonnements', 'description' => 'Faire payer un montant chaque mois, trimestre, semestre ou année : création, première échéance dans la feuille, échéances suivantes, relances, résiliation et webhooks.']; ?>
<span class="etiquette">Encaisser</span>
<h1>Abonnements</h1>
<p class="chapeau">Un montant fixe chaque mois, trimestre, semestre ou année. Le client donne son accord et choisit son moyen la première fois, dans la feuille ; Tchin s'occupe ensuite de chaque échéance, des rappels et des relances.</p>
<?= captures([['abonnement-telephone.png', 'La première échéance : le client donne son accord et choisit son moyen.', 'tel']]) ?>

<h2 id="principe">Le principe</h2>
<ol class="doc-etapes">
  <li>Votre serveur <strong>crée l'abonnement</strong> : l'offre, le montant, la fréquence. Tchin rend la référence de l'abonnement (<code>sub_…</code>) et le <code>token</code> de la première échéance.</li>
  <li>Votre page <strong>ouvre la feuille</strong> avec ce token, comme pour un paiement. Le client lit l'offre, donne son accord et paie la première échéance avec le moyen de son choix : Mobile Money, compte Tchin ou crypto.</li>
  <li>L'abonnement passe <strong>actif</strong> (<code>subscription.activated</code>). Le moyen choisi devient celui des échéances suivantes.</li>
  <li>À chaque échéance, Tchin <strong>demande le paiement</strong> au client, relance s'il le faut, et vous prévient (<code>subscription.charged</code>, ou <code>subscription.expired</code> si rien n'est payé).</li>
</ol>

<h2 id="creer">Créer un abonnement</h2>
<?= point('POST', '/api/v1/subscriptions', 'crée l’abonnement et rend le token de la 1re échéance') ?>
<?= tableau(['Champ', 'Type', 'Description'], [
    ['plan_name', 'texte', '<strong>obligatoire</strong>. Le nom de l’offre, vu par le client (« Wintg Meet Business »), 120 caractères au plus.'],
    ['amount', 'entier', '<strong>obligatoire</strong>. Le montant de chaque échéance, en F CFA, de 200 à 100 000 000.'],
    ['interval', 'texte', '<strong>obligatoire</strong>. <code>monthly</code> (chaque mois), <code>quarterly</code> (chaque trimestre), <code>biannual</code> (chaque semestre) ou <code>yearly</code> (chaque année).'],
    ['description', 'texte', 'une précision sur l’offre (500 caractères au plus).'],
    ['customer_name', 'texte', 'le nom du client.'],
    ['customer_email', 'e-mail', 'son e-mail : les demandes de paiement et les rappels y partent s’il n’a pas de compte Tchin.'],
    ['external_ref', 'texte', 'votre référence (le numéro du client ou de l’abonnement chez vous), rendue partout.'],
    ['fees_on_customer', 'booléen', 'qui paie les frais de chaque échéance. Sans lui : le réglage de l’application.'],
    ['remind_email', 'booléen', 'envoyer les rappels par e-mail (oui par défaut).'],
    ['callback_url', 'URL', 'votre webhook pour cet abonnement. Sans elle : celle de l’application.'],
    ['return_url', 'URL', 'où ramener le client après un paiement sur la page de paiement.'],
    ['env', 'texte', '<code>test</code> ou <code>live</code>. Sans lui : <strong>live</strong>.'],
]) ?>
<?= code([
'curl' => <<<'TXT'
curl -X POST https://tchin.tech/api/v1/subscriptions \
  -H "TCHIN-PUBLIC-KEY: $TCHIN_PUBLIC_KEY" -H "TCHIN-PRIVATE-KEY: $TCHIN_PRIVATE_KEY" \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"plan_name": "Wintg Meet Business", "amount": 10000, "interval": "monthly",
       "customer_email": "koffi@example.com", "external_ref": "client-42",
       "callback_url": "https://wintg.group/webhook-tchin", "env": "live"}'
TXT,
'php' => <<<'TXT'
$a = $tchin->creerAbonnement(10000, 'Wintg Meet Business', 'monthly', 'https://wintg.group/webhook-tchin',
    ['customer_email' => 'koffi@example.com', 'external_ref' => 'client-42', 'env' => 'live']);
// $a['token'] : ouvrez la feuille ; $a['subscription']['reference'] : gardez-la avec le client
TXT,
'node' => <<<'TXT'
const a = await tchin.creerAbonnement(10000, 'Wintg Meet Business', 'monthly', 'https://wintg.group/webhook-tchin',
  { customer_email: 'koffi@example.com', external_ref: 'client-42', env: 'live' });
TXT,
'python' => <<<'TXT'
a = tchin.creer_abonnement(10000, 'Wintg Meet Business', 'monthly', 'https://wintg.group/webhook-tchin',
                           customer_email='koffi@example.com', external_ref='client-42', env='live')
TXT,
'java' => <<<'TXT'
String json = tchin.creerAbonnement(10000, "Wintg Meet Business", "monthly", "https://wintg.group/webhook-tchin",
        Map.of("customer_email", "koffi@example.com", "external_ref", "client-42", "env", "live"));
TXT,
'go' => <<<'TXT'
a, err := c.CreerAbonnement(10000, "Wintg Meet Business", "monthly", "https://wintg.group/webhook-tchin",
	map[string]any{"customer_email": "koffi@example.com", "external_ref": "client-42", "env": "live"})
TXT,
]) ?>
<?= code(['json' => <<<'TXT'
{
  "success": true,
  "message": "Ouvrez la feuille de paiement avec ce token : TchinPay.open({ token }).",
  "token": "1ca1f3b8epbxcj",
  "payment_url": "https://tchin.tech/pay/1ca1f3b8epbxcj",
  "subscription": {
    "reference": "sub_hajccouospgj0sbbnhnj",
    "external_ref": "client-42",
    "plan": "Wintg Meet Business",
    "amount": 10000,
    "interval": "monthly",
    "interval_label": "Tous les mois",
    "status": "pending",
    "currency": "XOF",
    "customer": { "name": null, "email": "koffi@example.com", "phone": null },
    "payment_method": null,
    "crypto": null,
    "charges_count": 0,
    "activated_at": null,
    "next_charge_at": null,
    "cancelled_at": null,
    "mode": "live"
  }
}
TXT], 'Réponse (201)') ?>
<p>Ouvrez la feuille avec <code>token</code>, exactement comme un paiement : <code>TchinPay.open({ token })</code>. Vous pouvez aussi envoyer la <code>payment_url</code> au client par e-mail ou message.</p>

<h2 id="objet">L'objet abonnement</h2>
<?= tableau(['Champ', 'Description'], [
    ['reference', 'l’identifiant de l’abonnement chez Tchin (<code>sub_…</code>) : pour le lire, le lister, le résilier.'],
    ['external_ref', 'votre référence, telle que vous l’avez donnée.'],
    ['plan, amount, interval, interval_label', 'l’offre, le montant de chaque échéance, la fréquence (et sa forme lisible).'],
    ['status', 'l’état (voir plus bas).'],
    ['customer', 'nom, e-mail et téléphone du client, tels que connus.'],
    ['payment_method', 'le moyen choisi à la première échéance : <code>momo</code>, <code>tchin</code> ou <code>crypto</code> (<code>null</code> tant qu’il n’a pas payé).'],
    ['tchin_source, crypto', 'le solde Tchin ou la crypto utilisés, selon le moyen.'],
    ['consent_at', 'quand le client a donné son accord.'],
    ['charges_count', 'le nombre d’échéances payées.'],
    ['activated_at, next_charge_at', 'la date d’activation, la prochaine échéance.'],
    ['grace_until', 'pendant un retard : la date limite pour payer avant l’arrêt.'],
    ['cancelled_at', 'la date de résiliation.'],
    ['mode', '<code>test</code> ou <code>live</code>.'],
]) ?>

<h2 id="echeances">Chaque échéance</h2>
<ol class="doc-etapes">
  <li><strong>3 jours avant</strong>, une demande de paiement arrive au client. S'il a un compte Tchin (il a payé avec Tchin, ou il a le même e-mail ou le même numéro qu'un compte), elle arrive sur son compte, dans <em>Prélèvements</em> ; sinon, par e-mail, avec le lien de paiement. Il peut payer tout de suite, avec le moyen choisi la première fois.</li>
  <li><strong>Le jour J, en Mobile Money</strong>, Tchin envoie lui-même la demande sur le téléphone du client : il valide avec son code secret. Pas validée : jusqu'à 3 essais ce jour-là (3 heures d'écart), puis un par jour pendant 3 jours. Seuls les réseaux à validation sur le téléphone sont proposés pour un abonnement.</li>
  <li><strong>Compte Tchin et crypto</strong> : rien n'est pris sans le client. Il paie la demande (son solde et son Tchin PIN, ou la quantité exacte en crypto).</li>
  <li><strong>3 jours après l'échéance</strong> sans paiement : le lien ne marche plus et l'abonnement s'arrête (<code>subscription.expired</code>).</li>
</ol>
<p>Les frais suivent le réglage de l'abonnement (ou de l'application), à chaque échéance. Le client peut <strong>sauter une échéance</strong> (elle est annulée, l'abonnement continue : <code>subscription.payment_skipped</code>) ou <strong>résilier</strong> lui-même depuis Tchin.</p>

<h2 id="statuts">Les états</h2>
<?= tableau(['Statut', 'Sens', 'Que faire'], [
    ['pending', 'créé, la 1re échéance n’est pas encore payée', 'attendre que le client paie dans la feuille'],
    ['active', 'à jour', 'donner l’accès au service'],
    ['past_due', 'l’échéance est passée et pas encore payée (dans les 3 jours de grâce)', 'garder l’accès, ou le limiter, selon votre choix'],
    ['cancelled', 'résilié (par vous ou par le client)', 'couper l’accès à la fin de la période payée'],
    ['expired', 'arrêté : échéance non payée 3 jours après', 'couper l’accès ; un nouvel abonnement est possible'],
]) ?>

<h2 id="resilier">Résilier depuis votre site</h2>
<p>Quand votre client se désabonne chez vous, résiliez : plus aucune demande ne lui sera envoyée. La période déjà payée lui reste acquise ; rien n'est remboursé automatiquement.</p>
<?= point('POST', '/api/v1/subscriptions/{reference}/cancel', '{ "reason": "…" } facultatif') ?>
<?= code([
'curl' => <<<'TXT'
curl -X POST https://tchin.tech/api/v1/subscriptions/sub_hajccouospgj0sbbnhnj/cancel \
  -H "TCHIN-PUBLIC-KEY: $TCHIN_PUBLIC_KEY" -H "TCHIN-PRIVATE-KEY: $TCHIN_PRIVATE_KEY" \
  -H "Content-Type: application/json" -d '{"reason": "Résilié par le client"}'
TXT,
'php' => "\$tchin->resilierAbonnement('sub_hajccouospgj0sbbnhnj');",
'node' => "await tchin.resilierAbonnement('sub_hajccouospgj0sbbnhnj');",
'python' => "tchin.resilier_abonnement('sub_hajccouospgj0sbbnhnj')",
'java' => 'tchin.resilierAbonnement("sub_hajccouospgj0sbbnhnj");',
'go' => 'c.ResilierAbonnement("sub_hajccouospgj0sbbnhnj")',
]) ?>
<?= code(['json' => <<<'TXT'
{
  "success": true,
  "message": "Abonnement résilié. La période déjà payée reste acquise au client : aucun remboursement.",
  "subscription": { "reference": "sub_hajccouospgj0sbbnhnj", "status": "cancelled", "cancelled_at": "2026-11-03T15:10:00+00:00" }
}
TXT], 'Réponse (abrégée)') ?>

<h2 id="lister">Lister et suivre</h2>
<?= point('GET', '/api/v1/subscriptions', 'vos abonnements, du plus récent au plus ancien') ?>
<?= tableau(['Paramètre', 'Description'], [
    ['status', 'filtrer : <code>pending</code>, <code>active</code>, <code>past_due</code>, <code>cancelled</code> ou <code>expired</code>.'],
    ['limit', 'combien en rendre : 50 par défaut, 200 au plus.'],
]) ?>
<?= point('GET', '/api/v1/subscriptions/{reference}', 'un abonnement (champ subscription)') ?>
<?= point('GET', '/api/v1/subscriptions/{reference}/charges', 'ses échéances, payées ou non (les 100 dernières)') ?>
<?= code(['json' => <<<'TXT'
{
  "success": true,
  "data": [
    {
      "period": 2,
      "attempt": 1,
      "status": "completed",
      "amount": 10000,
      "setup_fee": 0,
      "token": "tch_7f2kq…",
      "error": null,
      "scheduled_for": "2026-12-03T08:00:00+00:00",
      "charged_at": "2026-12-03T08:02:41+00:00"
    }
  ]
}
TXT], 'Réponse de /charges') ?>
<?= tableau(['Champ', 'Description'], [
    ['period', 'le numéro de l’échéance (1 : la première).'],
    ['attempt', 'le numéro de l’essai pour cette échéance.'],
    ['status', 'l’issue de cet essai : <code>pending</code> (en cours), <code>completed</code> (payé), <code>failed</code> (échoué), <code>skipped</code> (sautée par le client).'],
    ['amount', 'le montant demandé.'],
    ['token', 'la transaction de paiement correspondante.'],
    ['error', 'la raison d’un échec, en clair.'],
    ['scheduled_for, charged_at', 'la date prévue, la date du paiement.'],
]) ?>

<h2 id="evenements">Les webhooks</h2>
<p>Votre <code>callback_url</code> reçoit un webhook signé (voir <a href="/tchin/webhooks">Webhooks et signature</a>) avec le champ <code>event</code> et l'objet <code>subscription</code> entier :</p>
<?= tableau(['event', 'Quand'], [
    ['subscription.activated', 'la 1re échéance est payée : l’abonnement est actif'],
    ['subscription.activation_failed', 'le 1er paiement a échoué'],
    ['subscription.charged', 'une échéance suivante est payée'],
    ['subscription.payment_failed', 'un essai de paiement d’une échéance a échoué (Tchin réessaie)'],
    ['subscription.payment_skipped', 'le client a sauté une échéance'],
    ['subscription.cancelled', 'résilié, par vous ou par le client'],
    ['subscription.expired', 'arrêté faute de paiement'],
]) ?>
<?= code(['json' => <<<'TXT'
{
  "event": "subscription.charged",
  "response_code": "00",
  "response_text": "subscription.charged",
  "reference": "sub_hajccouospgj0sbbnhnj",
  "token": "tch_7f2kq…",
  "status": "active",
  "fail_reason": "",
  "amount": 10000,
  "fee": 0,
  "net": 10000,
  "currency": "XOF",
  "mode": "live",
  "subscription": { "reference": "sub_hajccouospgj0sbbnhnj", "status": "active", "charges_count": 2, "next_charge_at": "2027-01-03T08:00:00+00:00" },
  "timestamp": 1793712161,
  "signature": "9c41…"
}
TXT], 'Le contenu de data (abonnement)') ?>
<p>Ici, <code>reference</code> est la référence de l'abonnement (<code>sub_…</code>) et <code>status</code> l'état de l'abonnement après l'événement. Donnez ou coupez l'accès selon <code>subscription.status</code>.</p>

<h2 id="tester">Tester</h2>
<p>Créez l'abonnement avec <code>"env": "test"</code>, ouvrez la feuille et payez la première échéance avec un compte test : le webhook <code>subscription.activated</code> arrive avec <code>"mode": "test"</code>. Les échéances suivantes d'un abonnement de test ne prennent pas d'argent.</p>
<?= note('L’ancienne création avec <code>customer_phone</code> (prélèvement sur un numéro donné par vous, sans l’accord du client dans la feuille) est retirée : elle répond <code>410</code>. Créez l’abonnement sans numéro et ouvrez la feuille.', 'info') ?>
