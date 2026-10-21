import type { Metadata } from "next";
import { AdminEntete } from "@/components/admin/AdminEntete";
import { RessourcesAdmin } from "@/components/admin/RessourcesAdmin";
import { Toasts } from "@/components/site/Toasts";
import { requireAdminPage } from "@/lib/admin";
import { etatDesCles } from "@/lib/cles";

export const metadata: Metadata = { title: "Admin · Ressources", robots: { index: false } };

/** Les clés d'API des fournisseurs, collées ici et gardées chiffrées. */
export default async function AdminRessources() {
  await requireAdminPage();
  const cles = await etatDesCles();
  return (
    <div className="lt">
      <Toasts />
      <AdminEntete actif="/wintg/ressources" />
      <main className="lt-conteneur">
        <RessourcesAdmin cles={cles.map((c) => ({ ...c }))} />
      </main>
    </div>
  );
}
