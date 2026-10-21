import type { Metadata } from "next";
import { redirect } from "next/navigation";
import { PorteAdmin } from "@/components/admin/PorteAdmin";
import { adminConnecte } from "@/lib/admin";

export const metadata: Metadata = { title: "Wintg", robots: { index: false, follow: false } };

/** La porte de l'admin : e-mail et mot de passe de l'admin (rien à voir avec les comptes Tchin des utilisateurs). */
export default async function Wintg() {
  if (await adminConnecte()) redirect("/wintg/modeles");
  return (
    <div className="lt">
      <PorteAdmin />
    </div>
  );
}
