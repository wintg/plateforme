import { Connexion } from "@/components/site/Connexion";
import { Createur } from "@/components/site/Createur";
import { Entete } from "@/components/site/Entete";
import { Partenaires } from "@/components/site/Partenaires";
import { PiedDePage } from "@/components/site/PiedDePage";
import { offreInvite } from "@/lib/ai/offres";
import { getCurrentUser } from "@/lib/auth";
import { partenaires } from "@/lib/partenaires";
import { lienCommunaute, lireReglages } from "@/lib/reglages";

const METIERS = [
  "Restaurants", "Boutiques", "Salons de coiffure", "Écoles", "Églises", "Hôtels",
  "Cliniques", "Couturiers", "Photographes", "Associations", "Freelances", "Maquis",
];

/**
 * L'accueil (21 oct. 2026) : la discussion avec letou dans la grande carte du haut, les logos des partenaires qui
 * défilent, puis directement le pied de page. Pas de notification en haut de l'écran sur les pages du site.
 */
export default async function Accueil({ searchParams }: PageProps<"/">) {
  const [user, params, reglages, logos] = await Promise.all([getCurrentUser(), searchParams, lireReglages(), partenaires()]);
  const connecte = Boolean(user);
  // Le modèle de la discussion : le plus léger (une base en panne ne casse pas l'accueil).
  const modele = (await offreInvite().catch(() => null))?.nom ?? null;
  const communaute = lienCommunaute(reglages);

  return (
    <div className="lt">
      <Entete connecte={connecte} communaute={communaute} />
      {!connecte && (
        <Connexion
          depart={params.connexion === "email" ? "email" : null}
          erreur={params.erreur === "compte" ? "Cette adresse est déjà reliée à un autre compte Tchin." : null}
        />
      )}

      <main>
        {/* ---------- Le début : « Que vas-tu créer aujourd'hui ? » ---------- */}
        <div id="accueil-haut" className="cr-haut">
          <section className="cr-hero">
            <div className="cr-decor" aria-hidden="true">
              <span className="cr-motif" />
            </div>
            <Createur modele={modele} />
          </section>
        </div>

        {/* ---------- Les partenaires de Wintg (sinon les métiers), qui défilent sur le fond de la page ---------- */}
        {logos.length > 0 ? (
          <Partenaires liste={logos} />
        ) : (
          <div className="lt-metiers" aria-label="Pour tous les métiers">
            <ul>
              {[...METIERS, ...METIERS].map((m, i) => (
                <li key={i} aria-hidden={i >= METIERS.length}>
                  {m}
                </li>
              ))}
            </ul>
          </div>
        )}
      </main>

      <PiedDePage reglages={reglages} />
    </div>
  );
}
