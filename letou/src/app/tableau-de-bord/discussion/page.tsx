import type { Metadata, Viewport } from "next";
import { redirect } from "next/navigation";
import { DiscussionPage } from "@/components/discussion/DiscussionPage";
import { Entete } from "@/components/site/Entete";
import { getCurrentUser } from "@/lib/auth";
import { lienCommunaute, lireReglages } from "@/lib/reglages";

export const metadata: Metadata = {
  title: "Discussion",
  description: "Discute avec letou : des idées, des textes et des conseils pour ton activité.",
};

// Sur téléphone, le clavier réduit la page au lieu de la cacher (la zone de saisie reste visible).
export const viewport: Viewport = { interactiveWidget: "resizes-content" };

/**
 * La discussion avec letou, page privée de l'espace (21 oct. 2026) : l'en-tête du site puis la discussion, sans pied
 * de page ni barre latérale.
 * (Les comptes connectés auront ensuite leur page avec la barre latérale de leurs discussions.)
 */
export default async function PageDiscussion() {
  const [user, reglages] = await Promise.all([getCurrentUser(), lireReglages()]);
  // Page privée : sans compte, on n'y entre pas (la connexion s'ouvre sur l'accueil).
  if (!user) redirect("/?connexion=email");
  const prenom = user?.name?.trim().split(/\s+/)[0] || null;
  return (
    <div className="lt lt-discussion">
      <Entete connecte communaute={lienCommunaute(reglages)} />
      <DiscussionPage connecte prenom={prenom} />
    </div>
  );
}
