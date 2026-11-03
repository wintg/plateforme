<?php $page = ['titre' => 'Démarrer en 5 minutes', 'description' => 'Créer votre application, récupérer vos clés et encaisser votre premier paiement de test, de bout en bout.']; ?>
<span class="etiquette">Commencer</span>
<h1>Démarrer en 5 minutes</h1>
<p class="chapeau">Créez votre application, récupérez vos clés, puis encaissez un premier paiement en mode test, de votre serveur jusqu'au webhook : rien n'est débité.</p>

<h2 id="avant">Avant de commencer</h2>
<ul>
  <li>Un <strong>compte Tchin</strong> avec son <strong>identité vérifiée</strong> (une photo de la pièce et un selfie, depuis le téléphone, dans Profil). C'est elle qui ouvre la création d'applications et les comptes test ; la vérification prend en général quelques minutes.</li>
  <li>Un <strong>serveur</strong> qui peut faire un appel HTTPS (PHP, Node.js, Python, Java, Go… ou un simple <code>curl</code>). Les clés y restent.</li>
  <li>Pour recevoir les webhooks, une <strong>adresse HTTPS publique</strong> sur ce serveur (<code>https://votre-site/webhook-tchin</code>). En développement sur votre ordinateur, un tunnel (ngrok, Cloudflare Tunnel…) suffit.</li>
</ul>

<h2 id="application">1. Créer votre application</h2>
<p>Une application, c'est votre site ou votre service vu par Tchin : son nom et son image (vos clients les voient en payant), les moyens acceptés, qui paie les frais, et une paire de clés. Créez-en une par site ou par service : chacune a ses clés, ses réglages et ses statistiques.</p>
<ol class="doc-etapes">
  <li>Sur <a href="https://tchin.tech" target="_blank" rel="noopener">tchin.tech</a>, ouvrez la page <a href="https://tchin.tech/api" target="_blank" rel="noopener">API</a> de votre compte et touchez <strong>Créer</strong>.</li>
  <li><strong>Identité</strong> : une image carrée (votre logo), un nom (celui que verront vos clients, par exemple « Wintg Cloud ») et une description courte.</li>
  <li><strong>Moyens</strong> : cochez ce que vos clients pourront utiliser : Mobile Money (Togo, Bénin, Burkina Faso), Crypto (USDT, TRX, BNB, SOL, GRAM), compte Tchin. Au moins un.</li>
  <li><strong>Frais</strong> : à l'encaissement, le client ou vous ; au versement, le destinataire ou vous. La page vous montre l'effet sur un exemple chiffré.</li>
  <li><strong>Webhook</strong> (facultatif) : l'adresse où Tchin préviendra votre serveur par défaut. Vous pourrez aussi la donner à chaque appel (<code>callback_url</code>). Touchez <strong>Créer l'application</strong>.</li>
</ol>
<?= pas([
    ['app-1-liste.webp?v=2', 'La page API', 'vos applications, et le bouton Créer en haut'],
    ['app-2-identite.webp?v=2', 'Identité', 'image, nom et description'],
    ['app-3-moyens.webp?v=2', 'Moyens', 'Mobile Money, Crypto et Tchin'],
    ['app-4-frais.webp?v=2', 'Frais', 'qui les paie, à l’encaissement et au versement'],
]) ?>

<h2 id="cles">2. Récupérer vos clés</h2>
<p>Touchez votre application, puis <strong>Voir les clés</strong>. Tchin vous demande votre Tchin PIN (ou votre biométrie), à chaque fois. Copiez les deux clés dans la configuration de votre serveur, de préférence dans des variables d'environnement :</p>
<?= pas([
    ['app-5-actions.webp?v=2', 'Votre application', 'Voir les clés, Modifier, Documentation'],
    ['app-6-pin.webp?v=2', 'Tchin PIN', 'demandé à chaque fois'],
    ['app-7-cles.webp?v=2', 'Les clés', 'la publique et la secrète, à copier'],
]) ?>
<?= code(['texte' => <<<'TXT'
# .env de votre serveur (jamais dans le dépôt Git, jamais dans une page)
TCHIN_PUBLIC_KEY=tchin_pk_...
TCHIN_PRIVATE_KEY=tchin_sk_...
TXT], 'Configuration') ?>
<?= tableau(['Clé', 'Où la mettre', 'Rôle'], [
    ['tchin_pk_…', 'votre serveur', 'la clé publique, envoyée dans l’en-tête TCHIN-PUBLIC-KEY'],
    ['tchin_sk_…', 'votre serveur seulement', 'la clé secrète : en-tête TCHIN-PRIVATE-KEY, et la vérification des webhooks'],
]) ?>
<p>Vous changerez plus tard l'image, les moyens et les frais avec <strong>Modifier</strong> : vos clés ne changent pas, votre code non plus.</p>
<?= note('Vos clés ne vont <strong>jamais</strong> dans une page web, une application mobile ou un dépôt de code public : seulement sur votre serveur. La page et l’application ne reçoivent qu’un <code>token</code>.', 'attention') ?>

<h2 id="paiement">3. Créer un paiement (serveur)</h2>
<p>Quand votre client clique sur « Payer », votre page demande à <strong>votre serveur</strong> de créer le paiement. Votre serveur appelle Tchin avec le montant, une description et l'adresse de votre webhook. Avec <code>"env": "test"</code>, rien n'est débité.</p>
<?= code([
'curl' => <<<'TXT'
curl -X POST https://tchin.tech/api/v1/payments \
  -H "TCHIN-PUBLIC-KEY: $TCHIN_PUBLIC_KEY" \
  -H "TCHIN-PRIVATE-KEY: $TCHIN_PRIVATE_KEY" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "amount": 25000,
    "description": "Wintg Cloud - pack Pro",
    "callback_url": "https://wintg.group/webhook-tchin",
    "env": "test"
  }'
TXT,
'php' => <<<'TXT'
require 'tchin-php/src/Tchin.php';

$tchin = new Tchin\Client(getenv('TCHIN_PUBLIC_KEY'), getenv('TCHIN_PRIVATE_KEY'));
$p = $tchin->creerPaiement(25000, 'Wintg Cloud - pack Pro', 'https://wintg.group/webhook-tchin', ['env' => 'test']);

// Gardez le token avec votre commande : c'est lui qui reviendra dans le webhook (champ « reference »).
enregistrerCommande($commandeId, $p['token']);

header('Content-Type: application/json');
echo json_encode(['token' => $p['token']]); // pour votre page
TXT,
'node' => <<<'TXT'
const { Tchin } = require('./tchin-node');

const tchin = new Tchin(process.env.TCHIN_PUBLIC_KEY, process.env.TCHIN_PRIVATE_KEY);

app.post('/creer-paiement', async (req, res) => {
  const p = await tchin.creerPaiement(25000, 'Wintg Cloud - pack Pro', 'https://wintg.group/webhook-tchin', { env: 'test' });
  await enregistrerCommande(req.body.commande, p.token); // le token reviendra dans le webhook
  res.json({ token: p.token });                           // pour votre page
});
TXT,
'python' => <<<'TXT'
import os
from tchin import Tchin

tchin = Tchin(os.environ['TCHIN_PUBLIC_KEY'], os.environ['TCHIN_PRIVATE_KEY'])

@app.post('/creer-paiement')
def creer_paiement():
    p = tchin.creer_paiement(25000, 'Wintg Cloud - pack Pro', 'https://wintg.group/webhook-tchin', env='test')
    enregistrer_commande(request.json['commande'], p['token'])  # le token reviendra dans le webhook
    return {'token': p['token']}                                 # pour votre page
TXT,
'java' => <<<'TXT'
Tchin tchin = new Tchin(System.getenv("TCHIN_PUBLIC_KEY"), System.getenv("TCHIN_PRIVATE_KEY"));
String json = tchin.creerPaiement(25000, "Wintg Cloud - pack Pro", "https://wintg.group/webhook-tchin", Map.of("env", "test"));
// lisez « token » avec votre bibliothèque JSON (Jackson, Gson), gardez-le avec la commande et rendez-le à votre page
TXT,
'go' => <<<'TXT'
c := tchin.Nouveau(os.Getenv("TCHIN_PUBLIC_KEY"), os.Getenv("TCHIN_PRIVATE_KEY"))

http.HandleFunc("/creer-paiement", func(w http.ResponseWriter, r *http.Request) {
	p, err := c.CreerPaiement(25000, "Wintg Cloud - pack Pro", "https://wintg.group/webhook-tchin", map[string]any{"env": "test"})
	if err != nil { http.Error(w, err.Error(), 502); return } // err.Error() : le message de Tchin
	json.NewEncoder(w).Encode(map[string]any{"token": p["token"]})
})
TXT,
], 'Créer un paiement') ?>
<p>Tchin répond :</p>
<?= code(['json' => <<<'TXT'
{
  "success": true,
  "token": "jtkkbphr7azsn3",
  "payment_url": "https://tchin.tech/pay/jtkkbphr7azsn3",
  "env": "test"
}
TXT]) ?>
<?= note('Le montant est un <strong>entier en F CFA</strong>, de 100 à 100 000 000. Le paiement ne se crée qu’une fois : créez-en un par commande, et gardez son <code>token</code> avec la commande.', 'info') ?>

<h2 id="feuille">4. Ouvrir la feuille (page)</h2>
<p>Ajoutez le kit web (une ligne de script, servie par Tchin), puis ouvrez la feuille avec le token rendu par votre serveur :</p>
<?= code(['html' => <<<'TXT'
<button id="payer">Payer avec Tchin</button>

<script src="https://tchin.tech/js/tchin-pay.js"></script>
<script>
  document.getElementById('payer').onclick = async function () {
    // 1. votre serveur crée le paiement (étape 3) et rend le token
    const r = await fetch('/creer-paiement', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ commande: 'WG-1042' })
    }).then((x) => x.json());

    // 2. la feuille s'ouvre par-dessus votre page
    TchinPay.open({
      token: r.token,
      onSuccess: function (e) { location.href = '/merci?commande=WG-1042'; }, // affichage seulement
      onPending: function (e) { /* le client valide sur son téléphone */ },
      onFailed: function (e) { /* paiement refusé : il peut réessayer dans la feuille */ },
      onClose: function (e) { /* e.reason : closed | success | replaced */ }
    });
  };
</script>
TXT]) ?>
<p>Pour la feuille à vos couleurs, ajoutez <code>apparence</code> à <code>TchinPay.open</code> (facultatif, rien d’autre ne change) : voir <a href="/tchin/paiements/#apparence">Aux couleurs de votre site</a>. Avec WordPress ou WooCommerce, tout se règle sans code : <a href="/tchin/woocommerce">WordPress et WooCommerce</a>.</p>
<?= captures([['paiement-mobile-money-telephone.png', 'Le client choisit son pays, son réseau et son numéro, puis valide sur son téléphone.', 'tel']]) ?>

<h2 id="webhook">5. Recevoir le résultat (webhook)</h2>
<p>Tchin appelle votre <code>callback_url</code> à chaque changement d'état, en <code>POST</code> de formulaire, avec un champ <code>data</code>. Vérifiez la signature, retrouvez la commande par <code>reference</code> (le token du paiement), vérifiez le montant, puis livrez si <code>status</code> vaut <code>completed</code> :</p>
<?= code([
'php' => <<<'TXT'
$d = $tchin->verifierWebhook($_POST['data'] ?? []);
if (! $d) { http_response_code(401); exit; }            // signature fausse ou trop ancienne

$commande = trouverCommandeParToken($d['reference']);
if ($commande && $d['status'] === 'completed' && ! $commande->payee) {
    $commande->marquerPayee();                          // une seule fois, même si le webhook revient
}
http_response_code(200);
TXT,
'node' => <<<'TXT'
app.post('/webhook-tchin', express.urlencoded({ extended: true }), async (req, res) => {
  const d = tchin.verifierWebhook(req.body.data);
  if (!d) return res.sendStatus(401);                   // signature fausse ou trop ancienne

  const commande = await trouverCommandeParToken(d.reference);
  if (commande && d.status === 'completed' && !commande.payee) await commande.marquerPayee();
  res.sendStatus(200);
});
TXT,
'python' => <<<'TXT'
@app.post('/webhook-tchin')
def webhook_tchin():
    data = {k[5:-1]: v for k, v in request.form.items() if k.startswith('data[')}
    d = tchin.verifier_webhook(data)
    if not d:
        abort(401)                                        # signature fausse ou trop ancienne
    commande = trouver_commande_par_token(d['reference'])
    if commande and d['status'] == 'completed' and not commande.payee:
        commande.marquer_payee()
    return '', 200
TXT,
'java' => <<<'TXT'
// Spring : @PostMapping("/webhook-tchin") public ResponseEntity<?> w(@RequestParam Map<String,String> form)
Map<String, String> data = new HashMap<>();
form.forEach((k, v) -> { if (k.startsWith("data[")) data.put(k.substring(5, k.length() - 1), v); });
if (!tchin.verifierWebhook(data)) return ResponseEntity.status(401).build();
if ("completed".equals(data.get("status"))) livrerUneFois(data.get("reference"));
return ResponseEntity.ok().build();
TXT,
'go' => <<<'TXT'
r.ParseForm()
if !c.VerifierWebhook(r.PostForm) { http.Error(w, "signature", 401); return }
if r.PostForm.Get("data[status]") == "completed" { livrerUneFois(r.PostForm.Get("data[reference]")) }
w.WriteHeader(200)
TXT,
], 'Vérifier le webhook') ?>
<?= note('Ne livrez jamais sur le seul retour de la page (<code>onSuccess</code>) : quelqu’un peut l’appeler lui-même. Seul le webhook signé, ou <code>GET /api/v1/payments/{token}/status</code> appelé par votre serveur, fait foi.', 'attention') ?>

<h2 id="tester">6. Tester</h2>
<p>En mode test, la feuille affiche <em>Mode test</em>. Payez avec les <strong>comptes test</strong> donnés sur la page API de Tchin (bouton <strong>Comptes test</strong>, une fois votre identité vérifiée) :</p>
<?= tableau(['Moyen', 'Comment payer en test'], [
    ['Mobile Money', 'pays Togo, le numéro du compte test, puis son mot de passe : la feuille le demande à la place du code secret.'],
    ['Crypto', 'choisissez une crypto, puis touchez <strong>Simuler le paiement</strong> : aucun virement, aucun réseau.'],
    ['Compte Tchin', 'votre propre Tchin ID et votre Tchin PIN : le PIN est vérifié, rien ne bouge sur les soldes.'],
]) ?>
<p>Le plus rapide pour essayer sans écrire de code : le <a href="https://demo.tchin.tech/" target="_blank" rel="noopener">playground</a>. Vous y envoyez de vrais appels en mode test, ouvrez la feuille et voyez arriver vos webhooks, avec l'application de démonstration ou les vôtres.</p>
<p>Essayez au moins ces trois cas : un paiement réussi (le webhook arrive avec <code>completed</code> et <code>"mode": "test"</code>), un paiement refusé (<code>failed</code>), et une feuille fermée sans payer (rien n'arrive, le paiement reste <code>pending</code>).</p>

<h2 id="reel">7. Passer en réel</h2>
<p>Quand tout marche, remplacez <code>"env": "test"</code> par <code>"env": "live"</code> : les mêmes clés, le même code, de vrais paiements. Avant, parcourez la liste de <a href="/tchin/production">Passer en production</a>.</p>
<?= tableau(['Étape', 'Fait quand'], [
    ['Application', 'créée, avec son image, ses moyens et ses frais'],
    ['Clés', 'dans les variables d’environnement du serveur, nulle part ailleurs'],
    ['Paiement', 'créé par le serveur, token gardé avec la commande'],
    ['Feuille', 'ouverte avec <code>TchinPay.open({ token })</code>'],
    ['Webhook', 'signature vérifiée, livraison sur <code>completed</code> seulement, une seule fois'],
    ['Test', 'réussi, refusé et fermé essayés en mode test'],
]) ?>
<p>La suite : <a href="/tchin/paiements">les paiements en détail</a>, <a href="/tchin/moyens">les moyens</a>, <a href="/tchin/webhooks">les webhooks</a>.</p>
