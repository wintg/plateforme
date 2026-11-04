# Tchin pour Shopify

Deux voies, décidées le 4 nov. 2026 :

1. **Caisse officielle** (Tchin dans les moyens de paiement de Shopify) : il faut que Shopify accepte Wintg comme
   « Payments Partner ». Dossier : `dossier-payments-partner.md`. Shopify impose alors une redirection vers la page
   Tchin. **Le code est prêt** (4 nov. 2026, inactif tant que les clés manquent) : `paiements/` (app + extension
   « offsite ») et `serveur/app/Services/ShopifyPaiements.php` (sessions, mTLS, remboursements) ; mode d'emploi dans
   `paiements/README.md`.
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

Le marchand demande l'app dans Tchin, **page API › onglet Shopify › Brancher** (feuille en 3 étapes : boutique en
.myshopify.com, vérifiée chez Shopify ; application Tchin ; récapitulatif ; dans l'écran de droite sur ordinateur, en bas
de l'écran sur téléphone). Toucher une boutique ou une demande ouvre sa feuille (réglages, ne plus relier, installer).
/shopify renvoie vers cet onglet ; l'application choisie est présélectionnée quand il relie la boutique.
Les paiements des commandes (liens de genre « shopify ») sont dans les transactions, logo Shopify, filtre canal=shopify
pour Letou (mes_transactions).
Wintg est prévenu sur Telegram ; la liste : `php artisan shopify:demandes`. Ensuite, une seule commande (répétée
avec succès le 4 nov. 2026 sur la boutique d'essai, app « Tchin - essai-auto ») :

```bash
cd travail/integrations/shopify/app && bash nouveau-marchand.sh <nom-court> <xxx.myshopify.com> <id de la demande>
```

1. elle crée l'app dans le Dev Dashboard (organisation WINTG) ;
2. elle attend les 2 réglages que Shopify ne laisse faire qu'à la main, dans le Partner Dashboard (liens affichés) :
   Distribution › **Custom distribution** › domaine du marchand › Generate link (décocher « multi-store Plus ») ;
   API access requests › **Allow network access** (accordé tout de suite ; une app personnalisée n'a pas à déclarer
   les données protégées) ;
3. elle déploie configuration, webhooks et blocs ;
4. elle pose la clé secrète sur tchin.tech **sans l'afficher** (lue chez Shopify par `app env show`, envoyée par ssh
   sur l'entrée standard de `shopify:app-cle`) ;
5. avec le lien d'installation collé : `shopify:demandes --prete=ID` envoie le lien au marchand par e-mail, et le
   bouton « Installer » apparaît sur sa page.

Le marchand installe, arrive sur tchin.tech/shopify (connexion Tchin), relie la boutique à son application Tchin,
choisit Test ou Réel, puis dans Shopify :
   - Réglages › Paiements › Moyens de paiement manuels › « Tchin » (même nom que sur tchin.tech) ;
   - Réglages › Checkout › Personnaliser : bloc « Payer avec Tchin » sur la page de remerciement et la page
     « État de la commande » ;
   - Réglages › Général : devise **XOF**.

En mode test, une vraie commande n'est jamais marquée payée (seulement les commandes d'essai et les boutiques de
développement) : elle reçoit l'étiquette « Tchin test (non payée) ».

## Suivi des commandes (`shopify:suivi`, toutes les 10 min)

- Rappel par e-mail au client (30 min puis 24 h après la commande) : e-mail lu chez Shopify (champ protégé « Email »,
  accordé à l'app publique pour le développement ; une app personnalisée l'a d'office), jamais gardé.
- Annulation après 48 h par défaut (réglable : jamais, 24 h, 48 h, 3 jours, 7 jours) : `orderCancel` (stock remis,
  client prévenu par Shopify), lien fermé ; un paiement Mobile Money en cours fait attendre.
- Payée après l'annulation : étiquette « Tchin payée après annulation » et message au marchand.
- Désinstallation : jeton effacé, liens des commandes en attente fermés ; réinstallation : la boutique est à relier
  de nouveau et **les blocs sont à remettre** (Shopify les retire). L'effacement « shop/redact » (48 h après) ne
  supprime pas une boutique réinstallée entre-temps.

Avec l'app d'attente, Tchin ne rembourse pas : le bouton « Rembourser » de Shopify n'envoie pas d'argent par Tchin.
Avec l'app officielle : lien de retrait de la part créditée, moins les frais de retrait (voir `paiements/README.md`).

## Essais

`serveur/essai_shopify.php` (signatures, préparation, marquage), `serveur/essai_suivi.php` (rappels, annulation),
`serveur/essai_paiements.php` (app officielle : sessions, mTLS avec le vrai certificat de Shopify, remboursements).
Shopify y est simulé et tout est annulé à la fin (transaction).
