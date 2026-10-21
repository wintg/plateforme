import type { Metadata } from "next";
import { Icone, IconeWhatsApp } from "@/components/site/Icone";
import { LetouO } from "@/components/site/LetouO";
import { PageSimple } from "@/components/site/PageSimple";
import { SITE_EVENEMENTS } from "@/lib/communaute";
import { reseauxActifs } from "@/lib/reglages";

export const metadata: Metadata = {
  title: "Communauté",
  description: "Les créateurs letou d'Afrique de l'Ouest : événements, entraide en ligne et ambassadeurs dans ta ville.",
};

/**
 * La communauté letou (21 oct. 2026) : la même grande carte que le haut de l'accueil (la Nuit et notre motif,
 * Sable en mode clair), avec le « o » de letou, le titre, les événements (event.wintg.group), « Devenir ambassadeur »
 * (le lien réglé dans /wintg/pied) et nos réseaux (réglés au même endroit). Puis directement le pied de page.
 */
export default function Communaute() {
  return (
    <PageSimple>
      {({ communaute, reglages }) => {
        const reseaux = reseauxActifs(reglages);
        const groupe = communaute.startsWith("http") ? communaute : null;
        const ambassadeur = reglages.ambassadeur;
        return (
          <div className="cr-haut">
            <section className="cr-hero">
              <div className="cr-decor" aria-hidden="true">
                <span className="cr-motif" />
              </div>
              <div className="cm-contenu">
                <span className="cm-o">
                  <LetouO etat="salut" taille={4.4} />
                </span>
                <p className="lt-label">Communauté</p>
                <h1 className="cr-titre">Tu ne crées pas seul.</h1>
                <p className="cm-sous">
                  Étudiants, entrepreneurs, développeurs et créateurs d&apos;Afrique de l&apos;Ouest se retrouvent autour de letou : ateliers,
                  hackathons et entraide, en ligne ou près de chez toi.
                </p>
                <div className="cm-boutons">
                  <a className="lt-bouton lt-bouton-principal lt-bouton-grand" href={SITE_EVENEMENTS} target="_blank" rel="noopener">
                    Voir les événements <Icone nom="externe" />
                  </a>
                  {ambassadeur && (
                    <a className="lt-bouton lt-bouton-secondaire lt-bouton-grand" href={ambassadeur} target="_blank" rel="noopener">
                      Devenir ambassadeur <Icone nom="externe" />
                    </a>
                  )}
                </div>
                {(groupe || reseaux.length > 0) && (
                  <div className="cm-reseaux">
                    <p>Rejoins-nous en ligne</p>
                    <ul>
                      {groupe && (
                        <li>
                          <a href={groupe} target="_blank" rel="noopener" className="cm-reseau cm-reseau-groupe">
                            <IconeWhatsApp /> Le groupe
                          </a>
                        </li>
                      )}
                      {reseaux.map((r) => (
                        <li key={r.cle}>
                          <a href={r.url} target="_blank" rel="noopener" className="cm-reseau" aria-label={r.nom} title={r.nom}>
                            <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                              <path d={r.path} />
                            </svg>
                          </a>
                        </li>
                      ))}
                    </ul>
                  </div>
                )}
              </div>
            </section>
          </div>
        );
      }}
    </PageSimple>
  );
}
