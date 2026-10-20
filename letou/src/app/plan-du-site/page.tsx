import type { Metadata } from "next";
import Link from "next/link";
import { PageSimple } from "@/components/site/PageSimple";
import { COLONNES, LIENS_BAS } from "@/components/site/pied";

export const metadata: Metadata = { title: "Plan du site", description: "Toutes les pages de letou et de Wintg." };

const ACCUEIL = [
  { nom: "Accueil", href: "/" },
  { nom: "Comment ça marche", href: "/#comment" },
  { nom: "Paiements Tchin", href: "/#paiements" },
  { nom: "Questions fréquentes", href: "/#questions" },
  { nom: "Connexion / Inscription", href: "/connexion" },
];

/** Le plan du site : l'accueil, puis les mêmes rubriques que le pied de page (pied.ts). */
export default function PlanDuSite() {
  const rubriques = [{ titre: "letou", liens: ACCUEIL }, ...COLONNES, { titre: "Légal", liens: LIENS_BAS.filter((l) => l.href !== "/plan-du-site") }];
  return (
    <PageSimple>
      {() => (
        <section className="lt-section">
          <div className="lt-conteneur lc">
            <div className="lt-entete-section">
              <p className="lt-label">Plan du site</p>
              <h1 className="lt-titre lt-titre-1">Tout letou, sur une page.</h1>
            </div>
            <div className="lc-plan">
              {rubriques.map((r) => (
                <div key={r.titre}>
                  <h2 className="lp-colonne-titre">{r.titre}</h2>
                  <ul>
                    {r.liens.map((l) => (
                      <li key={l.nom}>
                        {!l.href ? (
                          <span className="lc-plan-off">{l.nom} · bientôt</span>
                        ) : "externe" in l && l.externe ? (
                          <a href={l.href} target="_blank" rel="noopener">{l.nom} <span className="lc-plan-url">{new URL(l.href).hostname.replace("xn--ltou-5oa", "lètou")}</span></a>
                        ) : (
                          <Link href={l.href}>{l.nom}</Link>
                        )}
                      </li>
                    ))}
                  </ul>
                </div>
              ))}
            </div>
          </div>
        </section>
      )}
    </PageSimple>
  );
}
