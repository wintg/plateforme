import { cookies } from "next/headers";
import Link from "next/link";
import { type Cle, reseauxActifs } from "@/lib/reglages";
import { ChoixTheme } from "./ChoixTheme";
import { Icone } from "./Icone";
import { LetouO } from "./LetouO";
import { LettreWhatsApp } from "./LettreWhatsApp";
import { COLONNES, LIENS_BAS, type LienPied } from "./pied";

function Lien({ l }: { l: LienPied }) {
  if (!l.href)
    return (
      <span className="lp-lien" aria-disabled="true">
        {l.nom}
        <span className="lp-bientot">Bientôt</span>
      </span>
    );
  return l.externe ? (
    <a className="lp-lien" href={l.href} target="_blank" rel="noopener">
      {l.nom}
      <Icone nom="externe" className="lp-externe" />
    </a>
  ) : (
    <Link className="lp-lien" href={l.href}>
      {l.nom}
    </Link>
  );
}

/** Le badge rond qui tourne, posé sur le grand logo : le « o » de letou au milieu. */
function Badge() {
  return (
    <span className="lp-badge" aria-hidden="true">
      <svg viewBox="0 0 200 200" className="lp-badge-texte">
        <defs>
          <path id="lp-cercle" d="M100,100 m-74,0 a74,74 0 1,1 148,0 a74,74 0 1,1 -148,0" />
        </defs>
        <text>
          <textPath href="#lp-cercle" textLength="462">
            LETOU · FAIT À LOMÉ · LETOU · PAR WINTG ·
          </textPath>
        </text>
      </svg>
      <span className="lp-badge-o">
        <LetouO etat="salut" taille={3.2} />
      </span>
    </span>
  );
}

/** Le pied de page : une carte calée sur l'en-tête, les liens, les nouvelles WhatsApp, les réseaux et le grand logo. */
export async function PiedDePage({ reglages }: { reglages: Partial<Record<Cle, string>> }) {
  const reseaux = reseauxActifs(reglages);
  const theme = (await cookies()).get("letou_theme")?.value === "clair" ? "clair" : "sombre";
  return (
    <footer className="lp">
      <div className="lt-large">
        <div className="lp-carte">
          <span className="lp-motif" aria-hidden="true" />
          <div className="lp-haut">
            <div className="lp-colonnes">
              {COLONNES.map((c) => (
                <nav key={c.titre} aria-label={c.titre}>
                  <p className="lp-colonne-titre">{c.titre}</p>
                  <ul>
                    {c.liens.map((l) => (
                      <li key={l.nom}>
                        <Lien l={l} />
                      </li>
                    ))}
                  </ul>
                </nav>
              ))}
            </div>
            <div className="lp-cote">
              <LettreWhatsApp />
              {reseaux.length > 0 && (
                <ul className="lp-reseaux" aria-label="Nos réseaux">
                  {reseaux.map((r) => (
                    <li key={r.cle}>
                      <a href={r.url} target="_blank" rel="noopener" aria-label={r.nom === "WhatsApp" ? "Notre chaîne WhatsApp" : r.nom} title={r.nom === "WhatsApp" ? "Chaîne WhatsApp" : r.nom}>
                        <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                          <path d={r.path} />
                        </svg>
                      </a>
                    </li>
                  ))}
                </ul>
              )}
              <p className="lp-contact">
                <a href="mailto:contact@wintg.group">contact@wintg.group</a>
                <a href="tel:+22873384990">+228 73 38 49 90</a>
              </p>
            </div>
          </div>

          <div className="lp-marque">
            {/* eslint-disable-next-line @next/next/no-img-element */}
            <img className="lt-sombre" src="/kit/letou_logo_sombre.svg" alt="letou" width={3915} height={1010} loading="lazy" />
            {/* eslint-disable-next-line @next/next/no-img-element */}
            <img className="lt-clair" src="/kit/letou_logo_clair.svg" alt="" width={3915} height={1010} loading="lazy" />
            <Badge />
          </div>
        </div>

        <div className="lp-bas">
          <p>© {new Date().getFullYear()} letou, une solution Wintg · Lomé - Togo</p>
          <ChoixTheme depart={theme} />
          <ul>
            {LIENS_BAS.map((l) => (
              <li key={l.nom}>
                <Lien l={l} />
              </li>
            ))}
          </ul>
          <a href="https://wintg.group" target="_blank" rel="noopener" aria-label="Propulsé par Wintg" className="lp-propulse">
            {/* eslint-disable-next-line @next/next/no-img-element */}
            <img className="lt-sombre" src="/kit/wintg_propulse_par_blanc.svg" alt="Propulsé par Wintg" width={158} height={32} loading="lazy" />
            {/* eslint-disable-next-line @next/next/no-img-element */}
            <img className="lt-clair" src="/kit/wintg_propulse_par_sombre.svg" alt="" width={158} height={32} loading="lazy" />
          </a>
        </div>
      </div>
    </footer>
  );
}
