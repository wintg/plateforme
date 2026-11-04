# Tchin pour Shopify

Deux voies, décidées le 4 nov. 2026 :

1. **Caisse officielle** (Tchin dans les moyens de paiement de Shopify) : il faut que Shopify accepte Wintg comme
   « Payments Partner ». Dossier : `dossier-payments-partner.md`. Shopify impose alors une redirection vers la page
   Tchin.
2. **App d'attente** (en ligne, testée de bout en bout le 4 nov. 2026 sur `tchin-boutique-test.myshopify.com`) :
   - le marchand crée un moyen de paiement **manuel** nommé « Tchin » ;
   - la page de remerciement (et la page de la commande du compte client) affiche le bloc **Payer avec Tchin** ;
   - le client paie sur la page de paiement Tchin (lien de l'application Tchin du marchand : mêmes frais, mêmes
     moyens), puis arrive sur « Merci, votre paiement est envoyé » ;
   - Tchin prévient tchin.tech (webhook), qui relit le paiement en base puis marque la commande **payée** chez
     Shopify (`orderMarkAsPaid`, étiquette « Tchin » ou « Tchin test ») ; le bloc affiche « Paiement reçu ».

Interdite dans l'App Store (règle 1.1.2) : chaque marchand reçoit **sa propre app personnalisée** (une seule boutique
par app). L'app publique « Tchin » (client_id `7dc1291168a2a7772da14f54b8249a35`, distribution publique, non listée)
sert aux boutiques d'essai et servira à la caisse officielle.

## Code

- `serveur/` : copie des fichiers de tchin.tech (`App\Services\Shopify`, `ShopifyController`, modèles, migrations,
  commandes `shopify:rattraper` (5 min), `shopify:jetons` (chaque jour), `shopify:app-cle`, vues).
- `app/` : le projet Shopify CLI (configuration + blocs `payer-merci` et `payer-commande`, Preact, API 2026-10).
- Jetons : Shopify n'accepte plus que des jetons qui expirent (1 heure) ; tchin.tech les renouvelle seul
  (jeton de renouvellement de 90 jours, remplacé à chaque fois, gardé chiffré).
- Champs protégés : `statusPageUrl` est refusé sans approbation de Shopify : le client revient sur
  `tchin.tech/shopify/merci`.

## Brancher un nouveau marchand (app personnalisée)

1. **Dev Dashboard** (dev.shopify.com, compte WINTG) › Apps › Create app :
   - nom « Tchin - Boutique du marchand » ;
   - App URL `https://tchin.tech/shopify/app`, « Embed app in Shopify admin » décoché ;
   - redirection `https://tchin.tech/shopify/retour` ;
   - scopes `read_orders,write_orders`.
2. **Partner Dashboard** › l'app › Distribution : « Custom distribution », domaine de la boutique du marchand
   (`xxx.myshopify.com`) ; garder le **lien d'installation**.
3. **API access requests** : « Protected customer data » (Store management, App functionality ; aucun champ
   nom/e-mail/téléphone/adresse) et « Allow network access ».
4. Déployer les blocs et les webhooks sur cette app :
   ```bash
   cd travail/integrations/shopify/app && bash nouveau-marchand.sh <nom-court> <client_id>
   ```
5. Poser sa clé sur le serveur (le marchand ne la voit jamais ; on la colle sans qu'elle s'affiche) :
   ```bash
   ssh -t -i C:/Users/Administrateur/.ssh/wintg_ops root@72.61.231.11 "bash /root/shopify-cles.sh"
   ```
   À « Boutique », mettre le domaine `xxx.myshopify.com` du marchand.
6. Envoyer le lien d'installation au marchand. Il installe, arrive sur tchin.tech/shopify (connexion Tchin),
   relie la boutique à son application Tchin, choisit Test ou Réel, puis dans Shopify :
   - Réglages › Paiements › Moyens de paiement manuels › « Tchin » (même nom que sur tchin.tech) ;
   - Réglages › Checkout › Personnaliser : bloc « Payer avec Tchin » sur la page de remerciement et la page
     « État de la commande » ;
   - Réglages › Général : devise **XOF**.

En mode test, une vraie commande n'est jamais marquée payée (seulement les commandes d'essai et les boutiques de
développement) : elle reçoit l'étiquette « Tchin test (non payée) ».

Tchin ne rembourse pas : le bouton « Rembourser » de Shopify n'envoie pas d'argent par Tchin.
