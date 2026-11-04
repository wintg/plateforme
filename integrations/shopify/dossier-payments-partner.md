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
  En pratique : le marchand clique « Rembourser » dans Shopify ; Tchin prend la part créditée sur son solde et envoie au
  client un **lien de retrait** par e-mail ; le client choisit où recevoir (Mobile Money de son pays ou crypto) ; les
  frais de retrait sont pris dans le montant ; quand l'argent est parti, Tchin confirme le remboursement à Shopify
  (refundSessionResolve). Code prêt : `serveur/app/Services/ShopifyPaiements.php`.
- **Agréments** : Shopify demandera sous quel agrément Tchin encaisse (BCEAO, agrégateur PayDunya…). À compléter
  par vous : je n'ai pas ces informations.
- **Chiffres** : nombre de marchands, volumes mensuels, date de création : à compléter.

## Réponses proposées (en anglais, à copier dans le formulaire)

**Company**: Wintg, technology company based in Lomé, Togo (https://wintg.group). Registration number: [À COMPLÉTER].
Contact: wintg@wintg.group.

**Product**: Tchin (https://tchin.tech), a payment platform for West Africa. Merchants accept:
- Mobile Money in Togo (Yas, Moov), Benin (MTN, Moov, Celtiis Cash) and Burkina Faso (Orange Money, Moov);
- crypto: USDT (TRC-20), TRX, BNB, SOL and GRAM;
- Tchin account balances.

**Currency**: XOF (West African CFA franc). Settlement to the merchant's Tchin balance, withdrawable to Mobile Money
or crypto.

**Regulatory status**: [À COMPLÉTER : agrément, partenaire agréé pour le Mobile Money].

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
balance and e-mails the buyer a secure payout link; the buyer chooses where to receive the money (Mobile Money in
their country, or crypto). Processing fees are not refunded and the payout (withdrawal) fee is deducted from the
refunded amount; both are disclosed to merchants and buyers in Tchin's terms. Example: a 10,000 XOF payment credits
9,600 XOF to the merchant (4 % fee); a full refund pays 9,273 XOF to the buyer (9,600 minus the 3.4 % payout fee, rounded up).
The refund session is resolved once the payout is sent, and rejected with a merchant message if it cannot be made
(e.g. insufficient merchant balance). Refunds work in test mode without moving money.

**Volumes**: [À COMPLÉTER : marchands actifs, volume mensuel, date de lancement].
