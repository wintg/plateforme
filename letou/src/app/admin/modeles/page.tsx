import type { Metadata } from "next";
import { OffresAdmin } from "@/components/admin/OffresAdmin";
import { Logo } from "@/components/site/Entete";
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
      <header className="lt-entete" data-defile="oui">
        <div className="lt-conteneur lt-entete-ligne">
          <Logo />
          <span className="lt-pastille">Admin</span>
        </div>
      </header>
      <main className="lt-conteneur">
        <OffresAdmin
          offres={offres.map((o) => ({ ...o, niveaux: o.niveaux as ("low" | "medium" | "high")[], niveauDefaut: o.niveauDefaut as "low" | "medium" | "high" | null }))}
          catalogue={catalogue()}
        />
      </main>
    </div>
  );
}
