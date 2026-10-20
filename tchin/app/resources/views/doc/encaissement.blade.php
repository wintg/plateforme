@php
$creer = <<<'TXT'
curl -X POST https://tchin.tech/api/v1/payments \
  -H "TCHIN-PUBLIC-KEY: tchin_pk_xxxxxxxx" \
  -H "TCHIN-PRIVATE-KEY: tchin_sk_xxxxxxxx" \
  -H "Content-Type: application/json" \
  -d '{
        "amount":       5000,
        "description":  "Commande CMD-1042",
        "env":          "live",
        "return_url":   "https://votre-site.com/merci",
        "cancel_url":   "https://votre-site.com/panier",
        "callback_url": "https://votre-site.com/webhook/tchin"
      }'
TXT;

$rep = <<<'TXT'
{
  "success": true,
  "token": "9d3f7a21c4",
  "payment_url": "https://tchin.tech/pay/9d3f7a21c4",
  "env": "live"
}
TXT;

$php = <<<'TXT'
<?php
// 1. Créer le paiement, puis envoyer le client sur la page Tchin.
function creerPaiement(int $montant, string $reference): string
{
    $ch = curl_init('https://tchin.tech/api/v1/payments');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => [
            'TCHIN-PUBLIC-KEY: '.getenv('TCHIN_PUBLIC_KEY'),
            'TCHIN-PRIVATE-KEY: '.getenv('TCHIN_SECRET_KEY'),
            'Content-Type: application/json',
        ],
        CURLOPT_POSTFIELDS => json_encode([
            'amount'       => $montant,
            'description'  => 'Commande '.$reference,
            'return_url'   => 'https://votre-site.com/merci?cmd='.$reference,
            'callback_url' => 'https://votre-site.com/webhook/tchin',
        ]),
    ]);
    $d = json_decode(curl_exec($ch), true);
    curl_close($ch);

    if (empty($d['success'])) {
        throw new RuntimeException($d['message'] ?? 'Création impossible');
    }

    // Gardez le token : c'est lui qui reliera le webhook à votre commande.
    enregistrerTokenSurCommande($reference, $d['token']);

    return $d['payment_url'];
}

header('Location: '.creerPaiement(5000, 'CMD-1042'));
TXT;
@endphp

<x-layouts.docs title="Page de paiement" lede="Encaisser">
    <h1>Encaisser avec la page de paiement</h1>
    <p>
        Le chemin le plus court : vous créez le paiement, nous renvoyons une adresse, vous y envoyez votre
        client. Il paie sur notre page — en Mobile Money, en crypto, ou au choix, selon les réglages de
        votre application — puis revient chez vous. Vous n'avez ni écran à dessiner, ni réseau à gérer.
    </p>

    <h2 id="deroule">Comment ça se déroule</h2>
    <ol>
        <li>Votre serveur appelle <code>POST /payments</code> avec le montant.</li>
        <li>Nous renvoyons un <code>token</code> et une <code>payment_url</code>.</li>
        <li>Vous redirigez le client vers cette adresse.</li>
        <li>Il paie et revient sur votre <code>return_url</code>.</li>
        <li>Nous appelons votre <code>callback_url</code> : <b>c'est là que vous livrez</b>.</li>
    </ol>

    <div class="mt-6 rounded-2xl border border-brand-300 bg-brand-100/60 p-5">
        <p class="text-sm text-ink">
            Le retour sur votre <code>return_url</code> signifie « le client est revenu », pas « le paiement
            est passé ». Un client peut fermer l'onglet, ou revenir sans avoir validé. Ne livrez que sur le
            webhook signé — voir <a href="{{ route('doc.webhooks') }}">Webhooks &amp; signature</a>.
        </p>
    </div>

    <h2 id="creer">Créer le paiement</h2>
    @include('doc._code', ['lang' => 'cURL', 'code' => $creer])

    <table>
        <thead><tr><th>Champ</th><th>Obligatoire</th><th>Détail</th></tr></thead>
        <tbody>
            <tr><td><code>amount</code></td><td>oui</td><td>Entier, en FCFA. De 100 à 100 000 000.</td></tr>
            <tr><td><code>description</code></td><td>non</td><td>Ce que le client lit sur la page. Mettez votre référence de commande.</td></tr>
            <tr><td><code>env</code></td><td>non</td><td><code>test</code> ou <code>live</code>. Par défaut <code>test</code>.</td></tr>
            <tr><td><code>return_url</code></td><td>non</td><td>Où revient le client après paiement.</td></tr>
            <tr><td><code>cancel_url</code></td><td>non</td><td>Où il revient s'il abandonne.</td></tr>
            <tr><td><code>callback_url</code></td><td>non</td><td>Votre webhook. Par défaut, celui de l'application.</td></tr>
            <tr><td><code>fees_on_customer</code></td><td>non</td><td><code>true</code> : les frais s'ajoutent au prix et le client les paie (500 → il paie 520, vous recevez 500). <code>false</code> : ils sont retenus sur ce que vous recevez. Par défaut, le réglage de l'application.</td></tr>
        </tbody>
    </table>

    <h3>Réponse — 200</h3>
    @include('doc._code', ['lang' => 'JSON', 'code' => $rep])
    <p>
        Conservez le <code>token</code> à côté de votre commande : c'est lui que le webhook vous renverra.
        Sans cela, vous recevrez une confirmation sans savoir à quoi elle correspond.
    </p>

    <x-doc.try method="POST" path="/payments" title="Essayer"
        :body='"{
  \"amount\": 5000,
  \"description\": \"Commande de démonstration\",
  \"env\": \"test\"
}"' />

    <h2 id="exemple">Exemple complet</h2>
    @include('doc._code', ['lang' => 'PHP', 'code' => $php])

    <h2 id="apres">Après le paiement</h2>
    <p>
        Le client revient sur votre <code>return_url</code>, avec <code>?status=success&amp;token=…</code>.
        Affichez-lui un message d'attente, pas une confirmation ferme : à cette seconde, le webhook n'est
        peut-être pas encore arrivé.
    </p>
    <p>
        Si vous voulez afficher tout de suite l'état réel, interrogez-nous :
    </p>
    <x-doc.try method="GET" path="/payments/REMPLACEZ_PAR_LE_TOKEN/status" title="Vérifier un statut" />

    <h2 id="page">Ce que voit votre client</h2>
    <p>
        Notre page affiche votre nom, votre logo si vous en avez mis un sur le lien, la description et le
        montant. Si votre application accepte les deux, il choisit en haut « Mobile Money » ou « Crypto ».
    </p>
    <ul>
        <li><b>Mobile Money</b> : il choisit son pays (Togo, Bénin, Burkina Faso) puis son réseau, saisit son numéro et valide sur son téléphone — ou compose le code USSD pour Orange Money Burkina. Nous nous en occupons.</li>
        <li><b>Crypto</b> : il choisit USDT, TRX, BNB ou SOL, voit le montant exact, l'adresse et un QR code, envoie depuis son portefeuille ; la page le renvoie chez vous dès que le virement arrive. Voir <a href="{{ route('doc.crypto') }}">Payer en crypto</a>.</li>
    </ul>
    <p>
        Les réseaux et cryptos proposés sont ceux de notre base, à l'instant : un réseau coupé n'est pas proposé.
        En mode <code>test</code>, un bouton « Simuler le paiement » fait passer un paiement en crypto.
    </p>
    <p>
        Si vous préférez garder le client entièrement chez vous, utilisez le
        <a href="{{ route('doc.direct') }}">paiement direct</a>.
    </p>
</x-layouts.docs>
