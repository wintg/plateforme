import type { Metadata } from "next";
import { AdminEntete } from "@/components/admin/AdminEntete";
import { PiedAdmin } from "@/components/admin/PiedAdmin";
import { Toasts } from "@/components/site/Toasts";
import { requireAdminPage } from "@/lib/admin";
import { db } from "@/lib/db";
import { lireReglages, RESEAUX } from "@/lib/reglages";

export const metadata: Metadata = { title: "Admin · Pied de page", robots: { index: false } };

const CHAMPS = [
  { cle: "communaute", nom: "Communauté (lien du groupe ou de la communauté WhatsApp)", aide: "https://chat.whatsapp.com/…" },
  { cle: "ambassadeur", nom: "Devenir ambassadeur (la page du formulaire, bouton de la page Communauté)", aide: "https://…" },
  ...RESEAUX.map((r) => ({ cle: r.cle, nom: r.nom === "WhatsApp" ? "Chaîne WhatsApp" : r.nom, aide: "https://…" })),
];

export default async function AdminPied() {
  await requireAdminPage();
  const [valeurs, abonnes, total] = await Promise.all([
    lireReglages(),
    db.abonneWhatsapp.findMany({ orderBy: { createdAt: "desc" }, take: 300 }),
    db.abonneWhatsapp.count(),
  ]);
  const date = new Intl.DateTimeFormat("fr-FR", { dateStyle: "medium", timeStyle: "short", timeZone: "Africa/Lome" });
  return (
    <div className="lt">
      <Toasts />
      <AdminEntete actif="/wintg/pied" />
      <main className="lt-conteneur">
        <PiedAdmin
          champs={CHAMPS}
          valeurs={valeurs as Record<string, string>}
          abonnes={abonnes.map((a) => ({ numero: a.numero, date: date.format(a.createdAt) }))}
          total={total}
        />
      </main>
    </div>
  );
}
