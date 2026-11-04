# Tchin chez Shopify : dossier « Payments Partner » (4 nov. 2026, remboursements tranchés)

## Ce que c'est

Pour que Tchin apparaisse **à la caisse de Shopify** (comme Stripe ou PayPal), Shopify doit accepter Wintg comme
« Payments Partner » :

1. Shopify **invite** le fournisseur à remplir sa demande (on la sollicite depuis le compte Partner : Apps › Payments,
   ou par le formulaire d'intérêt de shopify.dev/docs/apps/build/payments).
2. Wintg remplit la demande (ci-dessous) ; l'équipe « Payment Partnerships » l'étudie. Délai non garanti.
3. Si c'est accepté : **contrat de partage de revenus** avec Shopify, puis relecture de l'app de paiement.
4. Le client choisit Tchin à la caisse, il est **redirigé** vers la page de paiement Tchin, puis revient sur Shopify
   (règle 5.2.3 de Shopify : pas de feuille sur la boutique comme avec WooCommerce).

## Points à trancher avant d'envoyer

- **Remboursements** : DÉCIDÉ le 4 nov. 2026 : Tchin rembourse pour Shopify seulement, **sans rendre les frais**.
  Le client récupère ce qui avait été crédité au marchand, moins les frais de retrait. Exemple : le client paie
  10 000 F, le marchand reçoit 10 000 - 4 % = 9 600 F ; un remboursement complet rend 9 600 F - 3,4 % (frais de
  retrait arrondis au franc supérieur, 327 F) = **9 273 F** au client. Un remboursement partiel suit la même règle, au prorata.
  En pratique : le marchand clique « Rembourser » dans Shopify ; Tchin prend la part créditée sur son solde et :
  - si le client avait payé avec son **compte Tchin** : il est remboursé directement sur ce compte (frais : le tarif
    « transfert vers un autre compte Tchin », 0 % aujourd'hui) ;
  - payé en **Mobile Money** : versé au numéro et au réseau qui ont payé (numéro inconnu : lien de retrait Mobile
    Money du même pays) ;
  - payé en **crypto** : dans la même crypto (part de ce qui a été crédité), le client donne son adresse.
  Les frais du moyen sont pris dans le montant.
  Les frais sont ceux de la base au moment du remboursement (frais de retrait du réseau, transfert entre pays, taux de
  retrait crypto + frais réels du réseau, tarif entre comptes) : changer les frais en base change les remboursements.
  Quand l'argent est parti, Tchin confirme le remboursement à Shopify (refundSessionResolve). Code prêt :
  `serveur/app/Services/ShopifyPaiements.php`.
- **Agrément** : DONNÉ le 4 nov. 2026 : Tchin encaisse sous l'agrément de son partenaire agréé **PayDunya**.
  **Confidentiel : à dire à Shopify seulement, jamais aux marchands** (aucune page, aucun e-mail, aucune doc marchand
  ne cite PayDunya). Si Shopify demande la référence de l'agrément du partenaire : à demander à PayDunya.
- **Chiffres** : nombre de marchands, volumes mensuels, date de création : encore à compléter par vous.

## Réponses proposées (en anglais, à copier dans le formulaire)

**Company**: Wintg, technology company based in Lomé, Togo (https://wintg.group). Registration number: [À COMPLÉTER].
Contact: wintg@wintg.group.

**Product**: Tchin (https://tchin.tech), a payment platform for West Africa. Merchants accept:
- Mobile Money in Togo (Yas, Moov), Benin (MTN, Moov, Celtiis Cash) and Burkina Faso (Orange Money, Moov);
- crypto: USDT (TRC-20), TRX, BNB, SOL and GRAM;
- Tchin account balances.

**Currency**: XOF (West African CFA franc). Settlement to the merchant's Tchin balance, withdrawable to Mobile Money
or crypto.

**Regulatory status**: Tchin operates under the license of its regulated payment partner PayDunya, a licensed payment
aggregator in the WAEMU zone, which processes the Mobile Money collections and payouts and holds the funds; Tchin is the
technical platform and the merchant-facing service. Partner license reference available on request.

**Merchant onboarding**: identity verification (KYC) of every merchant before live payments; AML/CFT policy published
at https://tchin.tech/legal.

**Card data**: Tchin does not process card payments; no card data is collected (PCI DSS scope: none).

**Integration readiness**: public REST API with test mode, signed webhooks (HMAC-SHA256), hosted payment page,
JavaScript SDK, WordPress/WooCommerce plugin (submitted to WordPress.org), and an existing Shopify app that marks
manual-payment orders as paid after a Tchin payment.

**Offsite flow**: the buyer selects Tchin at checkout, is redirected to the Tchin payment page (Mobile Money, crypto or
Tchin account), and is sent back to Shopify once the payment is confirmed; Tchin resolves or rejects the payment
session server-side. A test mode is available for every merchant.

**Refunds**: supported, full or partial. When the merchant refunds an order in Shopify, Tchin takes the amount that
was credited to the merchant for that payment (the payment minus Tchin's processing fee) from the merchant's Tchin
balance, through the same method the buyer paid with: a Tchin account is refunded to that account instantly; Mobile
Money is paid out to the same phone number and network; crypto is refunded in the same currency to an address the buyer
provides through a secure payout link sent by e-mail. Processing fees are not refunded and the payout (withdrawal) fee is deducted from the
refunded amount; both are disclosed to merchants and buyers in Tchin's terms. Example: a 10,000 XOF payment credits
9,600 XOF to the merchant (4 % fee); a full refund pays 9,273 XOF to the buyer (9,600 minus the 3.4 % payout fee, rounded up).
The refund session is resolved once the payout is sent, and rejected with a merchant message if it cannot be made
(e.g. insufficient merchant balance). Refunds work in test mode without moving money.

**Volumes**: [À COMPLÉTER : marchands actifs, volume mensuel, date de lancement].
