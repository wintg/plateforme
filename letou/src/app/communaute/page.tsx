import type { Metadata } from "next";
import { Orbites } from "@/components/communaute/Orbites";
import { Icone } from "@/components/site/Icone";
import { LetouO } from "@/components/site/LetouO";
import { PageSimple } from "@/components/site/PageSimple";
import { SITE_EVENEMENTS } from "@/lib/communaute";
import { RESEAUX } from "@/lib/reglages";

export const metadata: Metadata = {
  title: "Communauté",
  description:
    "La maison des créateurs letou : ateliers, hackathons et entraide, en ligne ou près de chez toi.",
};

// Le milieu (ordinateur seulement) : de petites cartes d'ambassadeurs posées sur le grand texte (des exemples, pas de
// vraies personnes).
const CARTES = [
  {
    place: "a",
    initiales: "AK",
    nom: "Ama",
    quoi: "Ambassadrice à Lomé",
    etape: "Prépare son prochain atelier",
    avance: 62,
  },
  {
    place: "b",
    initiales: "SM",
    nom: "Sena",
    quoi: "Ambassadeur à Kara",
    etape: "Anime le club du campus",
    avance: 78,
  },
];

// En bas : nos réseaux en rond (place en degrés, rayon en %, taille en rem) ; cliquables quand l'admin a mis le lien.
const PLACES = [
  { a: 215, r: 40, t: 4.4 },
  { a: 270, r: 34, t: 3.6 },
  { a: 322, r: 40, t: 4.2 },
  { a: 180, r: 44, t: 3.4 },
  { a: 0, r: 46, t: 3.6 },
  { a: 145, r: 40, t: 4.4 },
  { a: 95, r: 33, t: 3.4 },
  { a: 35, r: 40, t: 4.6 },
];

/** Un curseur de souris (la flèche), comme sur les maquettes. */
function Curseur({ className }: { className: string }) {
  return (
    <svg className={className} viewBox="0 0 24 24" aria-hidden="true">
      <path d="M4.5 2.8 19.2 9.4c.8.4.7 1.5-.1 1.8l-5.9 2-2.4 5.8c-.3.8-1.4.8-1.8 0L3.2 4.1c-.4-.8.5-1.6 1.3-1.3z" />
    </svg>
  );
}

const place = (a: number, r: number, t: number) =>
  ({ "--a": `${a}deg`, "--r": r, "--t": `${t}rem` }) as React.CSSProperties;

/**
 * La communauté letou (21 oct. 2026), inspirée de GitHub Discussions, de « Mind Matters » et de « Works with your
 * favorite tools », au kit letou et sans couleurs qui ressortent :
 * 1. la grande carte au motif (comme l'accueil) : le titre dans un cercle complet, d'autres cercles coupés par le cadre
 *    et des fils de bulles de chaque côté (Orbites.tsx) ;
 * 2. devenir ambassadeur ou ambassadrice : un grand texte sur une grille légère, de petites cartes posées dessus sur
 *    ordinateur, le texte seul sur téléphone ;
 * 3. dans une carte au motif aussi : nos réseaux en rond autour du texte, cliquables quand le lien est réglé dans /wintg/pied.
 */
export default function Communaute() {
  return (
    <PageSimple>
      {({ communaute, reglages }) => {
        const groupe = communaute.startsWith("http") ? communaute : null;
        const ambassadeur = reglages.ambassadeur;
        const reseaux = [
          {
            cle: "groupe",
            nom: "Le groupe WhatsApp",
            url: groupe,
            path: RESEAUX[0].path,
            groupe: true,
          },
          ...RESEAUX.map((r) => ({
            cle: r.cle,
            nom: r.nom,
            url:
              reglages[r.cle] && reglages[r.cle] !== "#"
                ? reglages[r.cle]!
                : null,
            path: r.path,
            groupe: false,
          })),
        ];
        return (
          <>
            {/* ---------- 1. La maison des créateurs ---------- */}
            <div className="cr-haut">
              <section className="cr-hero cm-hero">
                <div className="cr-decor" aria-hidden="true">
                  <span className="cr-motif" />
                </div>
                <Orbites />
                <div className="cm-contenu">
                  <p className="cm-pastille">Communauté letou</p>
                  <h1 className="cm-titre">La maison des créateurs letou</h1>
                  <p className="cm-sous">
                    Pose tes questions, montre ce que tu construis et rencontre
                    d&apos;autres créateurs d&apos;Afrique de l&apos;Ouest, en
                    ligne ou près de chez toi.
                  </p>
                  <div className="cm-boutons">
                    <a
                      className="lt-bouton lt-bouton-principal lt-bouton-grand"
                      href={SITE_EVENEMENTS}
                      target="_blank"
                      rel="noopener"
                    >
                      Voir les événements <Icone nom="externe" />
                    </a>
                    {ambassadeur && (
                      <a
                        className="cm-lien"
                        href={ambassadeur}
                        target="_blank"
                        rel="noopener"
                      >
                        Devenir ambassadeur ou ambassadrice{" "}
                        <Icone nom="chevron" className="cm-fleche" />
                      </a>
                    )}
                  </div>
                </div>
              </section>
            </div>

            {/* ---------- 2. Devenir ambassadeur ou ambassadrice ---------- */}
            <section className="cm-ensemble">
              <div className="cm-grille" aria-hidden="true">
                <i style={{ left: "22%", top: "18%" }} />
                <i style={{ left: "78%", top: "14%" }} />
                <i style={{ left: "16%", top: "74%" }} />
                <i style={{ left: "84%", top: "70%" }} />
              </div>
              <div className="cm-ensemble-texte">
                <h2 className="cm-grand">
                  <span>Porte letou</span>
                  <span>près de chez toi.</span>
                  <span className="cm-gris">Deviens ambassadeur</span>
                  <span>ou ambassadrice.</span>
                </h2>
                <p className="cm-sous-2">
                  Anime des ateliers dans ton école, ton quartier ou ta ville,
                  aide d&apos;autres créateurs à lancer leur site et grandis
                  avec l&apos;équipe Wintg.
                </p>
                <div className="cm-boutons">
                  {ambassadeur ? (
                    <a
                      className="lt-bouton lt-bouton-principal"
                      href={ambassadeur}
                      target="_blank"
                      rel="noopener"
                    >
                      Devenir ambassadeur ou ambassadrice{" "}
                      <Icone nom="fleche" />
                    </a>
                  ) : (
                    <span
                      className="lt-bouton lt-bouton-principal"
                      data-inactif="oui"
                      title="Bientôt"
                    >
                      Devenir ambassadeur ou ambassadrice{" "}
                      <Icone nom="fleche" />
                    </span>
                  )}
                </div>
              </div>
              <div className="cm-posees" aria-hidden="true">
                {CARTES.map((c) => (
                  <div key={c.place} className={`cm-posee cm-posee-${c.place}`}>
                    <div className="cm-posee-tete">
                      <span className="cm-avatar">{c.initiales}</span>
                      <div>
                        <b>{c.nom}</b>
                        <span>{c.quoi}</span>
                      </div>
                    </div>
                    <span className="cm-etape">{c.etape}</span>
                    <span className="cm-barre">
                      <i style={{ width: `${c.avance}%` }} />
                    </span>
                  </div>
                ))}
                <div className="cm-posee cm-posee-centre">
                  <span className="cm-posee-sur">
                    Atelier animé par une ambassadrice
                  </span>
                  <span className="cm-puces">
                    <i>Site</i>
                    <i>Mobile Money</i>
                  </span>
                  <span className="cm-posee-quand">
                    <Icone nom="calendrier" /> Ton site en une soirée
                  </span>
                </div>
                <span className="cm-pilule cm-pilule-a">
                  <span className="cm-avatar">KM</span>
                  <span>
                    <b>Koffi</b>Ambassadeur
                  </span>
                </span>
                <span className="cm-pilule cm-pilule-b">
                  <span className="cm-avatar">AD</span>
                  <span>
                    <b>Aïcha</b>Ambassadrice
                  </span>
                </span>
                <Curseur className="cm-curseur cm-curseur-a" />
                <Curseur className="cm-curseur cm-curseur-b" />
              </div>
            </section>

            {/* ---------- 3. Nos réseaux, en rond ---------- */}
            <div className="cr-haut cm-bas">
              <section className="cr-hero cm-reseaux">
                <div className="cr-decor" aria-hidden="true">
                  <span className="cr-motif" />
                </div>
                <div className="cm-rond">
                  {reseaux.map((r, i) => {
                    const p = PLACES[i % PLACES.length];
                    const logo = (
                      <svg
                        viewBox="0 0 24 24"
                        fill="currentColor"
                        aria-hidden="true"
                      >
                        <path d={r.path} />
                      </svg>
                    );
                    return r.url ? (
                      <a
                        key={r.cle}
                        href={r.url}
                        target="_blank"
                        rel="noopener"
                        className="cm-logo"
                        data-groupe={r.groupe ? "oui" : "non"}
                        style={place(p.a, p.r, p.t)}
                        aria-label={r.nom}
                        title={r.nom}
                      >
                        {logo}
                      </a>
                    ) : (
                      <span
                        key={r.cle}
                        className="cm-logo"
                        data-inactif="oui"
                        style={place(p.a, p.r, p.t)}
                        title={`${r.nom} : bientôt`}
                        aria-hidden="true"
                      >
                        {logo}
                      </span>
                    );
                  })}
                  <span
                    className="cm-logo cm-logo-o"
                    style={place(PLACES[6].a, PLACES[6].r, PLACES[6].t)}
                    aria-hidden="true"
                  >
                    <LetouO etat="repos" taille={2} />
                  </span>
                  <span
                    className="cm-logo cm-logo-tchin"
                    style={place(PLACES[7].a, PLACES[7].r, PLACES[7].t)}
                    aria-hidden="true"
                  >
                    {/* eslint-disable-next-line @next/next/no-img-element */}
                    <img src="/kit/tchin_symbole_orange.svg" alt="" />
                  </span>
                  <h2 className="cm-rond-titre">
                    Retrouve-nous <span>sur tes réseaux préférés…</span>
                  </h2>
                </div>
              </section>
            </div>
          </>
        );
      }}
    </PageSimple>
  );
}
