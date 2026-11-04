<?php $page = ['titre' => 'Questions fréquentes', 'description' => 'Les réponses aux questions les plus courantes sur l’API de Tchin : argent, délais, frais, tests, sécurité, erreurs et support.']; ?>
<span class="etiquette">Outils</span>
<h1>Questions fréquentes</h1>
<p class="chapeau">Les questions que les développeurs et les marchands nous posent le plus, avec des réponses courtes. Une autre question ? Écrivez-nous, ou demandez à Letou dans votre compte.</p>

<h2 id="argent">Où arrive l'argent ?</h2>
<p>Sur votre compte Tchin : le solde du pays où le client a payé en Mobile Money, ou le solde de la crypto payée (sans conversion). Payé avec un compte Tchin, sur le même solde que celui du client. Vous le retirez depuis votre tableau de bord, vers un numéro Mobile Money ou une adresse crypto, ou vous le versez par l'API.</p>

<h2 id="delai">Quand le paiement est-il confirmé ?</h2>
<p>Mobile Money : dès que le client valide sur son téléphone, en général en moins d'une minute. Crypto : dès que le virement est confirmé sur le réseau (quelques secondes sur TRON, Solana et TON). Compte Tchin : tout de suite. Le webhook part dans la foulée.</p>

<h2 id="frais">Qui paie les frais ?</h2>
<p>Vous choisissez dans les réglages de votre application, séparément pour l'encaissement et pour le versement : le client (ils s'ajoutent au prix) ou vous (ils sont retirés de ce que vous recevez). Vous pouvez aussi choisir paiement par paiement avec <code>fees_on_customer</code>. Entre deux comptes Tchin, il n'y a aucun frais. Voir <a href="/tchin#frais">les frais</a>.</p>

<h2 id="pays">Quels pays ?</h2>
<p>Togo, Bénin et Burkina Faso pour le Mobile Money, en francs CFA. En crypto (USDT, TRX, BNB, SOL, GRAM), partout dans le monde : c'est le moyen idéal pour un client à l'étranger.</p>

<h2 id="test-live">Mon paiement s'affiche en « Mode test » en production</h2>
<p>Le champ <code>env</code> manque : pour <code>POST /payments</code>, sa valeur par défaut est <code>test</code>. Ajoutez <code>"env": "live"</code>. Les mêmes clés servent aux deux modes.</p>

<h2 id="test">Comment tester sans argent ?</h2>
<p>Le plus simple : le <a href="https://demo.tchin.tech/" target="_blank" rel="noopener">playground</a>, tout en mode test. Dans votre code : ajoutez <code>"env": "test"</code>, puis payez avec les comptes test de la page API de Tchin (bouton <strong>Comptes test</strong>) : un compte Mobile Money fictif, le bouton « Simuler le paiement » en crypto, ou votre propre compte Tchin (le PIN est vérifié, rien ne bouge). Les webhooks partent, avec <code>"mode": "test"</code>.</p>

<h2 id="ferme">Le client a fermé la feuille avant de payer : que faire ?</h2>
<p>Rien : le paiement reste en attente (<code>pending</code>). Rouvrez la feuille avec le même token quand il revient, ou envoyez-lui la <code>payment_url</code>. Pour un autre montant, créez un nouveau paiement.</p>

<h2 id="echec">Le paiement a échoué : pourquoi ?</h2>
<p>Le plus souvent : le client n'a pas validé à temps sur son téléphone, s'est trompé de code secret, ou n'avait pas assez sur son compte Mobile Money. Le webhook donne <code>fail_reason</code>. Le client peut réessayer tout de suite dans la feuille, avec le même token ou un autre moyen.</p>

<h2 id="webhook-absent">Je ne reçois pas les webhooks</h2>
<ul>
  <li>Vérifiez qu'une adresse est donnée : <code>callback_url</code> à la création, ou l'adresse de webhook de l'application.</li>
  <li>Elle doit être en <strong>HTTPS</strong>, publique (pas <code>localhost</code>, pas une adresse privée), et répondre <code>2xx</code> en moins de 15 secondes.</li>
  <li>Un pare-feu ou une protection anti-robots (Cloudflare…) peut bloquer nos appels : autorisez les <code>POST</code> sur cette adresse.</li>
  <li>En attendant, lisez l'état avec <code>GET /api/v1/payments/{token}/status</code> : il fait foi.</li>
</ul>

<h2 id="signature">La signature ne correspond pas</h2>
<p>Trois causes à vérifier : la clé secrète n'est pas celle de l'application qui a créé l'opération ; la chaîne n'est pas recomposée dans l'ordre <code>timestamp.reference.token.status.amount.net.mode</code> ; ou une valeur a été transformée (un nombre reformaté, un champ absent remplacé par <code>null</code> au lieu d'un texte vide). Voir <a href="/tchin/webhooks#signature">la signature</a>.</p>

<h2 id="securite">Comment être sûr qu'un paiement est vrai ?</h2>
<p>Vérifiez la signature du webhook avec votre clé secrète, ou demandez l'état à <code>GET /api/v1/payments/{token}/status</code> depuis votre serveur, puis comparez le montant et le mode. Le retour de la page (<code>onSuccess</code>) et l'adresse de retour ne sont que des indications : n'importe qui peut les imiter.</p>

<h2 id="remboursement">Tchin rembourse-t-il un paiement ?</h2>
<p>Non : un paiement validé est <strong>définitif</strong>, il ne peut être ni annulé ni remboursé. La feuille le dit au client juste avant qu’il paie. De même, un versement vers un mauvais numéro ou une mauvaise adresse ne revient pas : c’est à la personne de vérifier son numéro avant de valider. Si vous décidez vous-même de rendre de l’argent à un client, c’est un nouveau versement pris sur votre solde (<a href="/tchin/recevoir">Recevoir</a>, ou un <a href="/tchin/versements-directs">versement direct</a>), avec ses frais.</p>

<h2 id="cle-fuite">Ma clé secrète a fuité</h2>
<p>Créez une nouvelle application sur la page API de Tchin, mettez ses clés sur votre serveur, puis supprimez l'ancienne : ses clés ne marchent plus, immédiatement. Pensez à donner la même adresse de webhook à la nouvelle.</p>

<h2 id="anciennes">Mon intégration répond « 410 »</h2>
<p>Elle utilise une ancienne façon d'encaisser (votre propre formulaire de paiement, ou un abonnement prélevé sur un numéro donné par vous), retirée de l'API. Passez à la feuille en trois étapes : voir <a href="/tchin/reference#retirees">les méthodes retirées</a>.</p>

<h2 id="sans-code">Je n'ai pas de développeur</h2>
<p>Sans code, créez des <strong>liens de paiement</strong> depuis votre compte Tchin (une adresse à partager, un bouton à coller sur votre site), ou demandez à Letou de les créer pour vous. Sur WordPress et WooCommerce, l'extension Tchin s'installe en un clic : voir <a href="/tchin/woocommerce">WordPress et WooCommerce</a>. Une application faite avec Lovable ou Replit : un prompt à copier, voir <a href="/tchin/lovable">Lovable</a> et <a href="/tchin/replit">Replit</a>. Les autres intégrations sont annoncées sur la page Intégration de tchin.tech.</p>

<h2 id="aide">Une autre question ?</h2>
<p>Écrivez-nous sur WhatsApp au <a href="https://wa.me/22873384990" target="_blank" rel="noopener">+228 73 38 49 90</a> avec le <code>token</code> de l'opération concernée, ou depuis <a href="https://tchin.tech" target="_blank" rel="noopener">tchin.tech</a>. Letou, l'assistant de votre compte, connaît cette documentation et écrit le code avec vous. Ne partagez jamais votre clé secrète, même avec nous.</p>
