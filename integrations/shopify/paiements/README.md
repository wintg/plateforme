# Tchin dans la caisse Shopify (app officielle, Payments Partner)

Prête le 4 nov. 2026, à brancher **quand Shopify aura accepté Wintg** comme Payments Partner (dossier :
`../dossier-payments-partner.md`). Avant cela, Shopify ne laisse ni créer ni déployer une extension de paiement.

## Ce qui est déjà en ligne sur tchin.tech (inactif tant que les clés manquent)

- `App\Services\ShopifyPaiements` : sessions de paiement (lien de paiement de l'application Tchin du marchand, test si
  Shopify le demande), résolution / attente / rejet chez Shopify (API `payments_apps`), remboursements par lien de
  retrait (règle : part créditée au marchand, au prorata, moins les frais de retrait), mTLS.
- Adresses : `POST /shopify/paiements/session`, `POST /shopify/paiements/remboursement` (Shopify, mTLS, hors CSRF),
  `GET /shopify/paiements/retour/{jeton}` (le client revient de la page Tchin).
- Table `shopify_sessions`, tâche `shopify:paiements` (5 min), autorité mTLS `storage/app/shopify/autorite.pem`.
- Installation : même chemin que l'app d'attente (`/shopify/app` → autorisation → `/shopify/retour` → relier la
  boutique sur tchin.tech/shopify), puis `paymentsAppConfigure` et retour vers
  `https://{boutique}/services/payments_partners/gateways/{client_id}/settings` où le marchand active Tchin.
- Essai complet (Shopify simulé, tout annulé à la fin) : `serveur/essai_paiements.php`.

## Le jour où Shopify accepte

1. **Partner Dashboard** › Apps › créer l'app de paiement « Tchin » (Shopify la crée en mode « payments app »).
   Mettre son `client_id` dans `shopify.app.toml`.
2. **mTLS** : sous-domaine `paiements-shopify.tchin.tech` (procédure de la mémoire « Tchin sous-domaines SSL » :
   sous-domaine DirectAdmin, docroot qui charge tchin_app, certificat Let's Encrypt). Dans son `vhssl` OpenLiteSpeed :
   `clientVerify 2` (require), `verifyDepth 2`, `caCertFile /home/admin/domains/tchin.tech/tchin_app/storage/app/shopify/autorite.pem`.
   Vérifier ensuite :
   ```bash
   curl -s -o /dev/null -w "%{http_code}\n" -X POST https://paiements-shopify.tchin.tech/shopify/paiements/session
   ```
   doit échouer à la poignée de main TLS (pas de certificat client). L'app vérifie EN PLUS le certificat
   (`SSL_CLIENT_VERIFY` + émetteur, ou `SSL_CLIENT_CERT` contre l'autorité) : un appel sans certificat arrivé par un
   autre hôte répond 401. Si OpenLiteSpeed ne transmet aucune de ces variables à PHP, tout sera refusé (401) : il
   faudra alors les faire passer (`SSL_CLIENT_CERT`) avant d'activer.
3. **Clés** sur le serveur, sans les afficher : `SHOPIFY_PAIEMENTS_CLIENT_ID` et `SHOPIFY_PAIEMENTS_CLIENT_SECRET`
   dans le `.env` de tchin.tech (même méthode que `/root/shopify-cles.sh`), puis `php artisan config:clear`.
4. **Déployer** : `npm install` puis `npx shopify app deploy --allow-updates` dans ce dossier.
5. **Essai** sur la boutique de développement : installer l'app, relier la boutique sur tchin.tech/shopify, activer Tchin
   en mode test dans Réglages › Paiements, passer une commande, payer (mode test), rembourser en partie.

## Règle de remboursement (décidée le 4 nov. 2026)

Le client récupère ce qui avait été crédité au marchand pour ce paiement (paiement moins les frais Tchin), au prorata
d'un remboursement partiel, moins les frais du moyen par lequel il le reçoit, **lus en base au moment du remboursement** :
**par le même moyen que le paiement** : compte Tchin → ce compte (tarif « transfert vers un autre compte Tchin ») ;
Mobile Money → le numéro et le réseau qui ont payé (frais de retrait du réseau ; numéro inconnu : lien de retrait Mobile
Money du même pays) ; crypto → la même crypto, à l'adresse que donne le client (taux de retrait crypto + frais réels du
réseau). Exemple avec 3,4 % de frais Mobile Money : 10 000 F payés, 9 600 F crédités (4 %) ; remboursement
complet : lien de retrait de 9 600 F, le client reçoit 9 273 F (327 F, arrondis au franc supérieur). Le client a 30 jours pour récupérer l'argent ; ensuite le lien est
annulé et Shopify prévenu (remboursement rejeté, avec un message pour le marchand).
