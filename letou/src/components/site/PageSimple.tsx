import { getCurrentUser } from "@/lib/auth";
import { lienCommunaute, lireReglages } from "@/lib/reglages";
import { Connexion } from "./Connexion";
import { Entete } from "./Entete";
import { PiedDePage } from "./PiedDePage";

/** Une page du site autre que l'accueil : le même en-tête, la même connexion, le même pied. */
export async function PageSimple({ children }: { children: (r: { communaute: string; reglages: Awaited<ReturnType<typeof lireReglages>>; connecte: boolean }) => React.ReactNode }) {
  const [user, reglages] = await Promise.all([getCurrentUser(), lireReglages()]);
  const communaute = lienCommunaute(reglages);
  return (
    <div className="lt">
      <Entete connecte={Boolean(user)} communaute={communaute} />
      {!user && <Connexion depart={null} erreur={null} />}
      <main>{children({ communaute, reglages, connecte: Boolean(user) })}</main>
      <PiedDePage reglages={reglages} />
    </div>
  );
}
