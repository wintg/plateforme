/**
 * « Payer avec Tchin » sur la page de remerciement : si le client a choisi un moyen de paiement manuel, le bouton
 * ouvre « Payer avec Tchin » sur tchin.tech, qui relit la commande chez Shopify (moyen « Tchin », montant dû, pas
 * encore payée) avant d'ouvrir la page de paiement Tchin ; une commande déjà payée ramène à sa page.
 * Sans accès réseau (en attente de l'autorisation de Shopify), le bloc ne lit pas l'état du paiement.
 */
import '@shopify/ui-extensions/preact';
import {render} from 'preact';

const TCHIN = 'https://tchin.tech/shopify';

export default async () => {
  render(<Bloc />, document.body);
};

function Bloc() {
  const commande = shopify.orderConfirmation.value?.order?.id || '';
  const domaine = shopify.shop.myshopifyDomain;
  const manuel = (shopify.selectedPaymentOptions.value || []).some((o) => o.type === 'manualPayment');
  if (!commande || !manuel) {
    return null;
  }
  const payer = `${TCHIN}/payer?shop=${encodeURIComponent(domaine)}&commande=${encodeURIComponent(commande)}`;
  return (
    <s-banner heading="Payez votre commande avec Tchin" tone="info">
      <s-stack gap="base">
        <s-text>Vous avez choisi Tchin : payez en Mobile Money (Togo, Bénin, Burkina Faso), en crypto ou avec votre compte Tchin. Votre commande est confirmée dès que Tchin reçoit le paiement.</s-text>
        <s-button href={payer} target="_blank" variant="primary">Payer avec Tchin</s-button>
        <s-text color="subdued">Un paiement validé est définitif : il ne peut être ni annulé ni remboursé.</s-text>
      </s-stack>
    </s-banner>
  );
}
