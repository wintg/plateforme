<?php $page = ['titre' => 'Moyens de paiement', 'description' => 'Mobile Money, crypto et compte Tchin : ce que voit le client, où arrive l’argent, et la liste des moyens ouverts en direct avec GET /methods.']; ?>
<span class="etiquette">Encaisser</span>
<h1>Moyens de paiement</h1>
<p class="chapeau">La feuille propose les moyens que votre application accepte (ses réglages, sur la page API de Tchin). Le client choisit en haut de la feuille ; elle se souvient de son dernier choix sur son appareil.</p>

<h2 id="mobile-money">Mobile Money</h2>
<ol class="doc-etapes">
  <li>Le client choisit son <strong>pays</strong> : Togo, Bénin ou Burkina Faso.</li>
  <li>Il tape son <strong>numéro</strong> : Tchin reconnaît le réseau à ses premiers chiffres (il peut le changer s'il a gardé son numéro en changeant de réseau).</li>
  <li>Il touche <strong>Payer</strong> : une demande arrive sur son téléphone, et il la valide avec son <strong>code secret</strong> Mobile Money. Avec Orange Money au Burkina Faso, il compose d'abord un code sur son téléphone, puis tape le code reçu par SMS dans la feuille.</li>
</ol>
<?= captures([['paiement-mobile-money-telephone.png', 'Mobile Money : le pays, le réseau reconnu au numéro, puis la validation sur le téléphone.', 'tel']]) ?>
<?= tableau(['Pays', 'Réseau', 'Code', 'Validation', 'Encaisser', 'Verser'], [
    ['TG', 'Yas (ex-T-Money)', '<code>t-money-togo</code>', 'sur le téléphone', '4 %', '3,4 %'],
    ['TG', 'Moov', '<code>moov-togo</code>', 'sur le téléphone', '4 %', '3,4 %'],
    ['BJ', 'MTN', '<code>mtn-benin</code>', 'sur le téléphone', '4 %', '3,4 %'],
    ['BJ', 'Moov', '<code>moov-benin</code>', 'sur le téléphone', '4 %', '3,4 %'],
    ['BJ', 'Celtiis Cash', '<code>celtiis-benin</code>', 'sur le téléphone', '4 %', '3,4 %'],
    ['BF', 'Orange Money', '<code>orange-money-burkina</code>', 'code reçu par SMS', '4 %', '3,4 %'],
    ['BF', 'Moov', '<code>moov-burkina</code>', 'sur le téléphone', '4 %', '3,4 %'],
]) ?>
<p>L'argent arrive sur <strong>votre solde du pays</strong> où le client a payé. Le Togo, le Bénin et le Burkina Faso partageant la même monnaie, vos soldes de pays se complètent quand vous versez (voir <a href="/tchin/versements-directs">Versements directs</a>).</p>

<h2 id="crypto">Crypto</h2>
<ol class="doc-etapes">
  <li>Le client choisit sa crypto. Le prix est converti au cours du moment, et la feuille montre la quantité de chaque crypto.</li>
  <li>La feuille donne la <strong>quantité exacte</strong> à envoyer et l'<strong>adresse</strong> (à toucher pour copier, ou en code QR). Sur téléphone, ses portefeuilles s'ouvrent d'un toucher : TronLink, Trust Wallet, MetaMask, Phantom, Tonkeeper…</li>
  <li>Dès que le virement est confirmé sur le réseau, le paiement passe et la feuille l'affiche. Le client a 60 minutes pour envoyer ; un virement arrivé en retard (jusqu'à 24 heures) est encore reconnu.</li>
</ol>
<?= captures([['paiement-crypto-telephone.png', 'Crypto : la liste des cryptos, avec le montant de chacune au cours du jour.', 'tel']]) ?>
<?= tableau(['Crypto', 'Réseau', 'Minimum', 'Encaisser', 'Verser'], [
    ['USDT', 'TRON (TRC-20)', '1 USDT', '2 %', '1 % + réseau'],
    ['TRX', 'TRON', '1 TRX', '2 %', '1 % + réseau'],
    ['BNB', 'BNB Smart Chain (BEP-20)', '0,0001 BNB', '2 %', '1 % + réseau'],
    ['SOL', 'Solana', '0,001 SOL', '2 %', '1 % + réseau'],
    ['GRAM', 'TON (Gram, l’ancien Toncoin)', '0,1 GRAM', '2 %', '1 % + réseau'],
]) ?>
<p>L'argent arrive sur <strong>votre solde de cette crypto</strong> (USDT sur votre solde USDT, etc.), sans conversion en F CFA. Chaque paiement a sa quantité exacte, unique au millionième près : c'est elle qui permet de reconnaître le bon virement sur votre adresse.</p>
<?= note('La toute première fois que votre adresse TRON reçoit des TRX, le réseau TRON prend 1,1 TRX pour l’activer. Frais à la charge du client : le client les paie (la feuille le lui dit). Frais à votre charge : c’est vous qui les payez, une fois.', 'info') ?>
<?= note('Le client doit envoyer <strong>sur le bon réseau</strong> : de l’USDT en TRC-20 (TRON), pas en ERC-20 ni en BEP-20. La feuille l’écrit en clair ; un envoi sur un autre réseau n’arrive pas.', 'attention') ?>

<h2 id="compte-tchin">Compte Tchin</h2>
<ol class="doc-etapes">
  <li>Le client choisit le <strong>solde</strong> qui paie : Mobile Money d'un pays, ou une crypto (dans une liste).</li>
  <li>Il tape son <strong>Tchin ID</strong> (<code>pseudo@tchin</code>, ni e-mail ni numéro).</li>
  <li>Il tape son <strong>Tchin PIN</strong>, ou utilise sa biométrie si elle est enregistrée sur cet appareil. Le paiement part tout de suite.</li>
</ol>
<?= captures([['paiement-tchin-telephone.png', 'Compte Tchin : le solde qui paie, choisi dans une liste, puis le Tchin ID et le PIN.', 'tel']]) ?>
<p>Entre deux comptes Tchin, <strong>aucun frais</strong> : le client paie le prix, vous recevez le prix, sur le <strong>même solde</strong> (Mobile Money Togo vers votre solde Togo, USDT vers votre solde USDT). Le reçu part à l'e-mail du compte du client. Si son solde ne suffit pas, il en choisit un autre sans retaper son PIN.</p>

<h2 id="methods">Lire les moyens ouverts : GET /methods</h2>
<p>La liste des moyens du moment, lue en direct : les réseaux de chaque pays, s'ils sont ouverts à l'instant (un réseau peut être coupé quelques minutes chez l'opérateur), leurs tarifs pour <em>votre</em> compte, et les réglages de votre application. Pratique pour afficher les logos des moyens acceptés sur votre site, ou pour savoir avant un versement si le réseau du destinataire répond.</p>
<?= point('GET', '/api/v1/methods', 'les moyens, par pays, et les cryptos') ?>
<?= tableau(['Paramètre', 'Effet'], [
    ['(aucun)', 'tous les moyens Mobile Money des pays de Tchin, et les cryptos si votre application les accepte'],
    ['?for=payout', 'seulement ceux qui peuvent <strong>recevoir</strong> un versement en ce moment'],
    ['?for=subscription', 'seulement les réseaux prélevables pour un abonnement (validation sur le téléphone) ; pas de crypto'],
]) ?>
<?= code(['json' => <<<'TXT'
{
  "success": true,
  "countries": [
    {
      "country": "TG",
      "country_name": "Togo",
      "dial": "+228",
      "methods": [
        {
          "code": "t-money-togo",
          "name": "Yas",
          "type": "mobile_money",
          "logo": "https://tchin.tech/images/operators/yas.jpg",
          "flow": "push",
          "needs_otp": false,
          "ussd": null,
          "otp_hint": null,
          "payin": true,
          "payout": true,
          "available": true,
          "payout_available": true,
          "payin_fee": 4,
          "payout_fee": 3.4,
          "subscription_eligible": true
        }
      ]
    }
  ],
  "cryptos": [
    {
      "code": "USDT",
      "name": "USDT (TRC-20)",
      "type": "crypto",
      "network": "TRON (TRC-20)",
      "logo": "https://tchin.tech/images/cryptos/usdt.svg",
      "available": true,
      "payout_available": true,
      "payin_fee": 2,
      "payout_fee": 1,
      "minimum": 1
    }
  ],
  "app": {
    "accepts": { "mobile_money": true, "crypto": true, "tchin": true },
    "fees": { "payments": "customer", "payouts": "merchant" },
    "countries": ["TG", "BJ", "BF"]
  }
}
TXT], 'Réponse (abrégée : un pays, une crypto)') ?>
<h3>Un réseau Mobile Money</h3>
<?= tableau(['Champ', 'Description'], [
    ['code', 'le code du réseau, celui des versements (<code>withdraw_mode</code>) et du champ <code>method</code> des webhooks.'],
    ['name, logo', 'le nom commercial et son logo, à afficher.'],
    ['flow', '<code>push</code> : le client valide sur son téléphone ; <code>otp</code> : il tape un code reçu par SMS (<code>needs_otp</code> vaut alors <code>true</code>, <code>ussd</code> et <code>otp_hint</code> disent comment l’obtenir).'],
    ['payin, payout', 'le réseau sait encaisser, verser.'],
    ['available, payout_available', 'ouvert <strong>en ce moment</strong> pour encaisser, pour verser. Un réseau en pause chez l’opérateur passe à <code>false</code> quelques minutes.'],
    ['payin_fee, payout_fee', 'les taux en pour cent qui s’appliquent à votre compte.'],
    ['subscription_eligible', 'utilisable pour les échéances d’un abonnement.'],
]) ?>
<h3>Une crypto</h3>
<?= tableau(['Champ', 'Description'], [
    ['code', '<code>USDT</code>, <code>TRX</code>, <code>BNB</code>, <code>SOL</code> ou <code>GRAM</code> : celui des versements crypto (<code>currency</code>).'],
    ['network', 'le réseau sur lequel envoyer : TRON (TRC-20), TRON, BNB Smart Chain, Solana, TON.'],
    ['available, payout_available', 'ouverte en ce moment pour encaisser, pour verser.'],
    ['payin_fee, payout_fee', 'les taux en pour cent (au versement, le coût du réseau s’ajoute).'],
    ['minimum', 'la plus petite quantité acceptée.'],
]) ?>
<h3>Le bloc app</h3>
<?= tableau(['Champ', 'Description'], [
    ['accepts', 'les moyens que votre application accepte : <code>mobile_money</code>, <code>crypto</code>, <code>tchin</code> (compte Tchin).'],
    ['fees.payments', '<code>customer</code> : le client paie les frais d’encaissement ; <code>merchant</code> : vous.'],
    ['fees.payouts', '<code>merchant</code> : vous payez les frais de versement ; <code>recipient</code> : le destinataire.'],
    ['countries', 'les pays où votre application encaisse et verse.'],
]) ?>

<h2 id="choisir">Quels moyens proposer ?</h2>
<?= tableau(['Moyen', 'Le client a besoin de', 'Idéal pour'], [
    ['Mobile Money', 'un compte Mobile Money au Togo, au Bénin ou au Burkina Faso', 'la plupart des clients, au quotidien'],
    ['Crypto', 'un portefeuille crypto', 'les clients à l’étranger, la diaspora, les montants élevés'],
    ['Compte Tchin', 'un compte Tchin', 'payer en deux secondes, sans frais, ni pour lui ni pour vous'],
]) ?>
<p>Le plus simple : cochez les trois. La feuille ne montre que ce qui est ouvert, et le client prend ce qu'il a. Letou, l'assistant de Tchin, le guide à chaque étape (un bouton <strong>Suivant</strong> fait l'étape à sa place).</p>
