import type { Metadata } from "next";
import { PageSimple } from "@/components/site/PageSimple";
import { Tarifs } from "@/components/tarifs/Tarifs";
import { lireTarifs } from "@/lib/tarifs-serveur";

export const metadata: Metadata = {
  title: "Tarifs",
  description: "Les plans letou en FCFA : au mois, au trimestre (-5 %), au semestre (-10 %) ou à l'année (-20 %), plus les packs de crédits et l'API.",
};

/** La page Tarifs : tout ce qu'elle montre se règle dans /wintg/tarifs. */
export default async function PageTarifs() {
  const tarifs = await lireTarifs();
  return <PageSimple>{({ connecte }) => <Tarifs t={tarifs} connecte={connecte} />}</PageSimple>;
}
