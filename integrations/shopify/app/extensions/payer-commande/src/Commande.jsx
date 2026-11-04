/**
 * « Payer avec Tchin » sur la page de la commande (compte client) : le client qui a fermé la page de remerciement
 * retrouve ici le bouton tant que la commande n'est pas payée. Même fonctionnement que payer-merci.
 */
import '@shopify/ui-extensions/preact';
import {render} from 'preact';
import {useEffect, useState} from 'preact/hooks';

const TCHIN = 'https://tchin.tech/shopify';

export default async () => {
  render(<Bloc />, document.body);
};

function Bloc() {
  const commande = shopify.order.value?.id || '';
  const domaine = shopify.shop.myshopifyDomain;
  const annulee = Boolean(shopify.order.value?.cancelledAt);
  const [etat, setEtat] = useState(null);

  useEffect(() => {
    if (!commande || annulee) {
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
        if (!fini && e.tchin && e.statut === 'a_payer' && essais++ < 60) {
          setTimeout(lire, 8000);
        }
      } catch (_) {
        // tchin.tech injoignable : le bloc reste caché
      }
    };
    lire();
    return () => {
      fini = true;
    };
  }, [commande, domaine, annulee]);

  if (!etat || !etat.tchin) {
    return null;
  }
  if (etat.statut === 'payee') {
    return (
      <s-banner heading="Payée avec Tchin" tone="success">
        <s-text>Tchin a confirmé votre paiement.</s-text>
      </s-banner>
    );
  }
  const payer = `${TCHIN}/payer?shop=${encodeURIComponent(domaine)}&commande=${encodeURIComponent(commande)}`;
  return (
    <s-banner heading="Cette commande attend votre paiement" tone="warning">
      <s-stack gap="base">
        <s-text>Payez-la avec Tchin : Mobile Money (Togo, Bénin, Burkina Faso), crypto ou compte Tchin.</s-text>
        <s-button href={payer} target="_blank" variant="primary">Payer avec Tchin</s-button>
        <s-text color="subdued">Un paiement validé est définitif : il ne peut être ni annulé ni remboursé.</s-text>
      </s-stack>
    </s-banner>
  );
}
