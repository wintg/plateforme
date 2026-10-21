import type { Metadata } from "next";
import { AdminEntete } from "@/components/admin/AdminEntete";
import { CommunauteAdmin } from "@/components/admin/CommunauteAdmin";
import { Toasts } from "@/components/site/Toasts";
import { requireAdminPage } from "@/lib/admin";
import { db } from "@/lib/db";

export const metadata: Metadata = { title: "Admin · Communauté", robots: { index: false } };

/** Les événements de la page Communauté et les candidatures pour devenir ambassadeur. */
export default async function AdminCommunaute() {
  await requireAdminPage();
  const [evenements, candidatures] = await Promise.all([
    db.evenement.findMany({ orderBy: { date: "desc" }, take: 100 }),
    db.ambassadeur.findMany({ orderBy: { createdAt: "desc" }, take: 300 }),
  ]);
  return (
    <div className="lt">
      <Toasts />
      <AdminEntete actif="/wintg/communaute" />
      <main className="lt-conteneur">
        <CommunauteAdmin
          evenements={evenements.map((e) => ({ ...e, date: e.date.toISOString(), createdAt: undefined, updatedAt: undefined }))}
          candidatures={candidatures.map((c) => ({ ...c, createdAt: c.createdAt.toISOString() }))}
        />
      </main>
    </div>
  );
}
