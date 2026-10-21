import type { Metadata } from "next";
import { AdminEntete } from "@/components/admin/AdminEntete";
import { CompteAdmin } from "@/components/admin/CompteAdmin";
import { Toasts } from "@/components/site/Toasts";
import { requireAdminPage } from "@/lib/admin";

export const metadata: Metadata = { title: "Admin · Mon compte", robots: { index: false } };

export default async function CompteWintg() {
  const admin = await requireAdminPage();
  return (
    <div className="lt">
      <Toasts />
      <AdminEntete actif="/wintg/compte" />
      <main className="lt-conteneur">
        <CompteAdmin email={admin.email} />
      </main>
    </div>
  );
}
