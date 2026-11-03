=== Tchin pour WooCommerce ===
Contributors: wintg
Tags: mobile money, paiement, woocommerce, crypto, afrique
Requires at least: 6.2
Tested up to: 7.1
Requires PHP: 7.4
WC requires at least: 7.6
WC tested up to: 11.2
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Encaissez par Mobile Money (Togo, Bénin, Burkina Faso), crypto et compte Tchin, sans que vos clients quittent votre boutique.

== Description ==

Tchin pour WooCommerce ajoute Tchin à la caisse de votre boutique. Vos clients paient :

* en **Mobile Money** : Yas et Moov au Togo, MTN, Moov et Celtiis Cash au Bénin, Orange Money et Moov au Burkina Faso ;
* en **crypto** : USDT (TRC-20), TRX, BNB, SOL et GRAM, partout dans le monde ;
* avec leur **compte Tchin**, en deux secondes, sans frais.

Le paiement s'ouvre toujours dans la **feuille Tchin**, par-dessus votre boutique : le client ne part jamais ailleurs. La commande n'est validée que lorsque Tchin le confirme (webhook signé, ou état relu chez Tchin) : jamais sur la seule parole du navigateur.

Un paiement validé est **définitif** : Tchin ne fait pas de remboursement. La feuille le dit au client avant qu'il paie.

= Ce que fait le module =

* La page de commande classique et la page de commande en blocs.
* Le nouveau stockage des commandes de WooCommerce (HPOS).
* Un mode test, sans argent réel, avec les mêmes clés.
* Les frais de votre application Tchin (le réglage de tchin.tech fait foi).
* La feuille à vos couleurs : boutons, accent, panneau, et le logo Tchin orange, noir, à votre couleur ou masqué.
* Une page de réglages au design de Tchin, avec un aperçu en direct de la feuille.
* Les retraits des vendeurs avec **Dokan** ou **WCFM Marketplace** : quand vous validez une demande, le vendeur reçoit un lien Tchin et choisit où recevoir (Mobile Money ou crypto).
* Une vérification toutes les 5 minutes des commandes en attente, au cas où un webhook n'arriverait pas.

= Sécurité =

* La clé secrète est gardée **chiffrée** dans votre base (avec les clés de wp-config.php) et n'est jamais réaffichée.
* Chaque webhook est vérifié : signature HMAC-SHA256 avec votre clé secrète, envoi de moins de 10 minutes.
* La commande est relue chez Tchin avant d'être validée : le montant et le mode doivent correspondre, sinon elle est mise en attente.
* Une commande n'est validée qu'une fois, même si le webhook et le client arrivent en même temps.
* Un retrait de vendeur n'est envoyé qu'une fois, et seulement après les contrôles de la place de marché (solde, minimum) : si Tchin refuse, la demande n'est pas marquée payée.

== Installation ==

1. Dans WordPress : Extensions › Ajouter › Téléverser une extension, choisissez `tchin-woocommerce.zip`, puis Activer.
2. WooCommerce › Réglages › Général : la devise de la boutique doit être le **Franc CFA (XOF)**.
3. WooCommerce › Réglages › Paiements › **Tchin** : collez votre clé publique et votre clé secrète (tchin.tech, page API › votre application › Voir les clés), laissez le mode **Test**, choisissez vos couleurs, enregistrez, puis « Tester la connexion ».
4. Passez une commande de test et payez avec les comptes test de Tchin.
5. Quand tout marche, passez le mode en **Réel**.

Le guide complet : https://doc.wintg.group/tchin/woocommerce/

== Frequently Asked Questions ==

= Où arrive l'argent ? =

Sur votre compte Tchin : le solde du pays où le client a payé en Mobile Money, ou le solde de la crypto payée. Vous le retirez depuis votre tableau de bord Tchin.

= Le webhook doit-il être réglé quelque part ? =

Non. Son adresse part avec chaque paiement. Elle doit être en HTTPS et joignable depuis Internet. Sur un site en local, la page de paiement et la vérification toutes les 5 minutes mettent quand même les commandes à jour.

= Ma boutique est en euros ou en dollars =

Tchin encaisse en franc CFA (XOF) : le moyen n'est proposé que si la boutique est en XOF.

= Et les remboursements ? =

Tchin ne rembourse pas : un paiement validé est définitif, et un envoi vers un mauvais numéro ne revient pas. La feuille Tchin le rappelle au client avant qu'il paie, et au vendeur avant qu'il reçoive.

= Les retraits des vendeurs =

Avec Dokan ou WCFM Marketplace, activez « Payer les retraits des vendeurs avec Tchin » dans les réglages. Le vendeur choisit Tchin comme moyen de retrait, rien à remplir. Quand vous validez sa demande, Tchin lui envoie un lien à l'e-mail de son compte, et il le retrouve dans son tableau de bord (« Recevoir mon argent »). L'argent part de votre solde Tchin, frais de Tchin déduits du montant.

== Changelog ==

= 1.0.0 =
* Première version : paiements dans la feuille Tchin, page de commande classique et en blocs, apparence de la feuille, retraits des vendeurs (Dokan, WCFM), webhook signé, vérification de rattrapage, clé secrète chiffrée.
