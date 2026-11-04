/**
 * « Payer avec Tchin » sur la page de remerciement : si la commande a été passée avec Tchin et n'est pas encore
 * payée, le bouton ouvre la page de paiement Tchin (Mobile Money, crypto ou compte Tchin) ; ensuite le bloc dit
 * « Paiement reçu » de lui-même. L'état vient de tchin.tech, qui relit la commande chez Shopify.
 */
import '@shopify/ui-extensions/preact';
import {render} from 'preact';
import {useEffect, useState} from 'preact/hooks';

const TCHIN = 'https://tchin.tech/shopify';

export default async () => {
  render(<Bloc />, document.body);
};

function Bloc() {
  const commande = shopify.orderConfirmation.value?.order?.id || '';
  const domaine = shopify.shop.myshopifyDomain;
  const manuel = (shopify.selectedPaymentOptions.value || []).some((o) => o.type === 'manualPayment');
  const [etat, setEtat] = useState(null);

  useEffect(() => {
    if (!commande || !manuel) {
      return undefined;
    }
    let fini = false;
    let essais = 0;
    const lire = async () => {
      try {
        const r = await fetch(`${TCHIN}/etat?shop=${encodeURIComponent(domaine)}&commande=${encodeURIComponent(commande)}`);
        const e = await r.json();
        if (!fini) {
          setEtat(e);
        }
        if (!fini && e.tchin && e.statut === 'a_payer' && essais++ < 120) {
          setTimeout(lire, essais < 20 ? 4000 : 10000);
        }
      } catch (_) {
        if (!fini && essais++ < 120) {
          setTimeout(lire, 10000);
        }
      }
    };
    lire();
    return () => {
      fini = true;
    };
  }, [commande, domaine, manuel]);

  if (!etat || !etat.tchin) {
    return null;
  }
  if (etat.statut === 'payee') {
    return (
      <s-banner heading="Paiement reçu" tone="success">
        <s-text>Tchin a confirmé votre paiement. Merci !</s-text>
      </s-banner>
    );
  }
  const payer = `${TCHIN}/payer?shop=${encodeURIComponent(domaine)}&commande=${encodeURIComponent(commande)}`;
  return (
    <s-banner heading="Payez votre commande avec Tchin" tone="info">
      <s-stack gap="base">
        <s-text>Mobile Money (Togo, Bénin, Burkina Faso), crypto ou compte Tchin. Votre commande est confirmée dès que Tchin reçoit le paiement.</s-text>
        <s-button href={payer} target="_blank" variant="primary">Payer avec Tchin</s-button>
        <s-text color="subdued">Un paiement validé est définitif : il ne peut être ni annulé ni remboursé.</s-text>
      </s-stack>
    </s-banner>
  );
}
