import type { Metadata } from "next";
import { OffresAdmin } from "@/components/admin/OffresAdmin";
import { AdminEntete } from "@/components/admin/AdminEntete";
import { Toasts } from "@/components/site/Toasts";
import { requireAdminPage } from "@/lib/admin";
import { catalogue, toutesLesOffres } from "@/lib/ai/offres";

export const metadata: Metadata = { title: "Admin · Modèles", robots: { index: false } };

/** Réservé aux administrateurs (rôle ADMIN ou ADMIN_EMAILS) ; les autres voient une page introuvable. */
export default async function AdminModeles() {
  await requireAdminPage();
  const offres = await toutesLesOffres();
  return (
    <div className="lt">
      <Toasts />
      <AdminEntete actif="/wintg/modeles" />
      <main className="lt-conteneur">
        <OffresAdmin
          offres={offres.map((o) => ({ ...o, niveaux: o.niveaux as ("low" | "medium" | "high")[], niveauDefaut: o.niveauDefaut as "low" | "medium" | "high" | null }))}
          catalogue={catalogue()}
        />
      </main>
    </div>
  );
}
