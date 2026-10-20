import type { Metadata } from "next";
import { Icone, IconeWhatsApp } from "@/components/site/Icone";
import { PageSimple } from "@/components/site/PageSimple";
import { reseauxActifs } from "@/lib/reglages";

export const metadata: Metadata = {
  title: "Communauté et contact",
  description: "Rejoins la communauté letou ou écris à l'équipe de Wintg.",
};

/** Communauté et Contact : une seule page (le pied de page y mène par les deux liens). */
export default function Contact() {
  return (
    <PageSimple>
      {({ communaute, reglages }) => {
        const reseaux = reseauxActifs(reglages);
        const groupe = communaute.startsWith("http") ? communaute : null;
        return (
          <section className="lt-section">
            <div className="lt-conteneur lc">
              <div className="lt-entete-section">
                <p className="lt-label">Communauté et contact</p>
                <h1 className="lt-titre lt-titre-1">On est là, et tu n&apos;es pas seul.</h1>
                <p className="lt-chapo">
                  Pose tes questions aux autres créateurs, partage ton site, ou écris directement à l&apos;équipe de Wintg à Lomé.
                </p>
              </div>
              <div className="lc-grille">
                {groupe && (
                  <a className="lc-carte lc-carte-vive" href={groupe} target="_blank" rel="noopener">
                    <span className="lc-ic"><IconeWhatsApp /></span>
                    <span className="lc-nom">La communauté WhatsApp</span>
                    <span className="lc-desc">Astuces, exemples de sites et nouveautés de letou, avec les autres créateurs.</span>
                    <span className="lc-action">Rejoindre <Icone nom="fleche" /></span>
                  </a>
                )}
                <a className="lc-carte" href="mailto:contact@wintg.group">
                  <span className="lc-ic"><Icone nom="message" /></span>
                  <span className="lc-nom">Par e-mail</span>
                  <span className="lc-desc">contact@wintg.group, on répond en général dans la journée.</span>
                  <span className="lc-action">Écrire <Icone nom="fleche" /></span>
                </a>
                <a className="lc-carte" href="https://wa.me/22873384990" target="_blank" rel="noopener">
                  <span className="lc-ic"><Icone nom="telephone" /></span>
                  <span className="lc-nom">Par WhatsApp ou téléphone</span>
                  <span className="lc-desc">+228 73 38 49 90, du lundi au samedi.</span>
                  <span className="lc-action">Écrire <Icone nom="fleche" /></span>
                </a>
              </div>
              {reseaux.length > 0 && (
                <div className="lc-reseaux">
                  <p className="lt-label">Nos réseaux</p>
                  <ul className="lp-reseaux">
                    {reseaux.map((r) => (
                      <li key={r.cle}>
                        <a href={r.url} target="_blank" rel="noopener" aria-label={r.nom} title={r.nom}>
                          <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d={r.path} /></svg>
                        </a>
                      </li>
                    ))}
                  </ul>
                </div>
              )}
            </div>
          </section>
        );
      }}
    </PageSimple>
  );
}
