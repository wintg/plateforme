import type { Metadata } from "next";
import { AdminEntete } from "@/components/admin/AdminEntete";
import { TarifsAdmin } from "@/components/admin/TarifsAdmin";
import { Toasts } from "@/components/site/Toasts";
import { requireAdminPage } from "@/lib/admin";
import { lireTarifs } from "@/lib/tarifs-serveur";

export const metadata: Metadata = { title: "Admin · Tarifs", robots: { index: false } };

export default async function AdminTarifs() {
  await requireAdminPage();
  const tarifs = await lireTarifs();
  return (
    <div className="lt">
      <Toasts />
      <AdminEntete actif="/wintg/tarifs" />
      <main className="lt-conteneur">
        <TarifsAdmin depart={tarifs} />
      </main>
    </div>
  );
}
