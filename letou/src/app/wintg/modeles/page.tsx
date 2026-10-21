import type { Metadata } from "next";
import { OffresAdmin } from "@/components/admin/OffresAdmin";
import { AdminEntete } from "@/components/admin/AdminEntete";
import { Toasts } from "@/components/site/Toasts";
import { requireAdminPage } from "@/lib/admin";
import { fournisseursActifs } from "@/lib/cles";
import { PRIX_CONNUS } from "@/lib/ai/models";
import { modelesDe, toutesLesOffres } from "@/lib/ai/offres";

export const metadata: Metadata = { title: "Admin · Modèles", robots: { index: false } };

/** Les offres letou et leurs modèles réels (réservé à l'admin /wintg). */
export default async function AdminModeles() {
  await requireAdminPage();
  const [offres, actifs] = await Promise.all([toutesLesOffres(), fournisseursActifs()]);
  return (
    <div className="lt">
      <Toasts />
      <AdminEntete actif="/wintg/modeles" />
      <main className="lt-conteneur">
        <OffresAdmin
          offres={offres.map((o) => ({
            id: o.id,
            nom: o.nom,
            modeles: modelesDe(o),
            niveaux: o.niveaux as ("low" | "medium" | "high")[],
            niveauDefaut: o.niveauDefaut as "low" | "medium" | "high" | null,
            invite: o.invite,
            actif: o.actif,
            ordre: o.ordre,
          }))}
          prixConnus={PRIX_CONNUS}
          fournisseursActifs={[...actifs]}
        />
      </main>
    </div>
  );
}
