# Tchin chez Shopify : dossier « Payments Partner » (brouillon du 4 nov. 2026)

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

- **Remboursements** : Shopify demande en général qu'une app de paiement sache rembourser (adresse de remboursement).
  Tchin ne rembourse pas. Soit on garde cette règle (l'app répondra « refusé » à chaque demande, ce que Shopify peut
  refuser), soit Tchin accepte des remboursements pour Shopify seulement. **À décider par vous.**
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

**Refunds**: [À DÉCIDER, voir plus haut].

**Volumes**: [À COMPLÉTER : marchands actifs, volume mensuel, date de lancement].
