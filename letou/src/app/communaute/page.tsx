import type { Metadata } from "next";
import { Icone, IconeWhatsApp, type NomIcone } from "@/components/site/Icone";
import { LetouO } from "@/components/site/LetouO";
import { PageSimple } from "@/components/site/PageSimple";
import { SITE_EVENEMENTS } from "@/lib/communaute";
import { RESEAUX } from "@/lib/reglages";

export const metadata: Metadata = {
  title: "Communauté",
  description: "La maison des créateurs letou : ateliers, hackathons et entraide, en ligne ou près de chez toi.",
};

// Le haut : des bulles posées sur des cercles fins autour du titre (angle en degrés, rayon en % de la largeur).
type Bulle = { a: number; r: number; t: number; icone?: NomIcone; initiales?: string; badge?: string; vive?: boolean };
const ORBITE: Bulle[] = [
  { a: 200, r: 33, t: 3.1, icone: "ecole", badge: "4" },
  { a: 168, r: 33, t: 2.6, initiales: "AK" },
  { a: 186, r: 45, t: 3.4, icone: "message", badge: "12" },
  { a: 152, r: 45, t: 2.4, initiales: "KM" },
  { a: 220, r: 45, t: 2.4, initiales: "SA" },
  { a: 140, r: 33, t: 3.6, icone: "coeur", vive: true },
  { a: -18, r: 33, t: 2.6, initiales: "YD" },
  { a: 14, r: 33, t: 3.2, icone: "ampoule", badge: "8" },
  { a: -32, r: 45, t: 3.1, icone: "coche", vive: true },
  { a: 4, r: 45, t: 2.4, initiales: "EF" },
  { a: 32, r: 45, t: 3.4, icone: "eclair" },
  { a: 40, r: 33, t: 2.6, initiales: "AD" },
];

// Le milieu : de petites cartes posées sur le grand texte (des exemples, pas de vraies personnes).
const CARTES = [
  { place: "a", initiales: "AK", nom: "Ama", quoi: "Atelier site vitrine", etape: "Semaine 2, jour 3", avance: 62 },
  { place: "b", initiales: "SM", nom: "Sena", quoi: "Hackathon letou", etape: "Équipe 3, étape 4", avance: 78 },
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

const place = (a: number, r: number, t: number) => ({ "--a": `${a}deg`, "--r": r, "--t": `${t}rem` }) as React.CSSProperties;

/**
 * La communauté letou (21 oct. 2026), inspirée de GitHub Discussions, de « Mind Matters » et de « Works with your
 * favorite tools », au kit letou et sans couleurs qui ressortent :
 * 1. la grande carte au motif (comme l'accueil) : le titre au centre de cercles fins, avec des bulles posées dessus ;
 * 2. un grand texte sur plusieurs lignes, sur une grille légère, avec de petites cartes posées dessus ;
 * 3. nos réseaux en rond autour du texte, cliquables quand le lien est réglé dans /wintg/pied.
 */
export default function Communaute() {
  return (
    <PageSimple>
      {({ communaute, reglages }) => {
        const groupe = communaute.startsWith("http") ? communaute : null;
        const ambassadeur = reglages.ambassadeur;
        const reseaux = [
          { cle: "groupe", nom: "Le groupe WhatsApp", url: groupe, path: RESEAUX[0].path, groupe: true },
          ...RESEAUX.map((r) => ({ cle: r.cle, nom: r.nom, url: reglages[r.cle] && reglages[r.cle] !== "#" ? reglages[r.cle]! : null, path: r.path, groupe: false })),
        ];
        return (
          <>
            {/* ---------- 1. La maison des créateurs ---------- */}
            <div className="cr-haut">
              <section className="cr-hero cm-hero">
                <div className="cr-decor" aria-hidden="true">
                  <span className="cr-motif" />
                </div>
                <div className="cm-orbites" aria-hidden="true">
                  <span className="cm-cercle" style={{ "--d": 44 } as React.CSSProperties} />
                  <span className="cm-cercle" style={{ "--d": 66 } as React.CSSProperties} />
                  <span className="cm-cercle" style={{ "--d": 90 } as React.CSSProperties} />
                  {ORBITE.map((b, i) => (
                    <span key={i} className="cm-bulle" data-vive={b.vive ? "oui" : "non"} data-loin={b.r > 40 ? "oui" : "non"} style={{ ...place(b.a, b.r, b.t), animationDelay: `${(i % 5) * -1.3}s` }}>
                      {b.icone ? <Icone nom={b.icone} /> : <b>{b.initiales}</b>}
                      {b.badge && (
                        <i>
                          <Icone nom={b.icone === "message" ? "message" : "fleche"} />
                          {b.badge}
                        </i>
                      )}
                    </span>
                  ))}
                  <span className="cm-etiquette" style={place(214, 39, 0)}>
                    <Icone nom="coche" /> Réponse trouvée
                  </span>
                  <span className="cm-mascotte" style={place(165, 40, 0)}>
                    <LetouO etat="salut" taille={4.4} />
                  </span>
                </div>
                <div className="cm-contenu">
                  <p className="cm-pastille">Communauté letou</p>
                  <h1 className="cm-titre">La maison des créateurs letou</h1>
                  <p className="cm-sous">
                    Pose tes questions, montre ce que tu construis et rencontre d&apos;autres créateurs d&apos;Afrique de l&apos;Ouest,
                    en ligne ou près de chez toi.
                  </p>
                  <div className="cm-boutons">
                    <a className="lt-bouton lt-bouton-principal lt-bouton-grand" href={SITE_EVENEMENTS} target="_blank" rel="noopener">
                      Voir les événements <Icone nom="externe" />
                    </a>
                    {ambassadeur && (
                      <a className="cm-lien" href={ambassadeur} target="_blank" rel="noopener">
                        Devenir ambassadeur <Icone nom="chevron" className="cm-fleche" />
                      </a>
                    )}
                  </div>
                </div>
              </section>
            </div>

            {/* ---------- 2. Créer, c'est mieux ensemble ---------- */}
            <section className="cm-ensemble">
              <div className="cm-grille" aria-hidden="true">
                <i style={{ left: "22%", top: "18%" }} />
                <i style={{ left: "78%", top: "14%" }} />
                <i style={{ left: "16%", top: "74%" }} />
                <i style={{ left: "84%", top: "70%" }} />
              </div>
              <div className="cm-ensemble-texte">
                <h2 className="cm-grand">
                  <span>Créer, c&apos;est mieux.</span>
                  <span>Ensemble, on avance</span>
                  <span className="cm-gris">de la première idée</span>
                  <span>au site qui encaisse.</span>
                </h2>
                <p className="cm-sous-2">Ateliers, hackathons et entraide : la communauté t&apos;accompagne du premier clic aux premiers paiements.</p>
                <div className="cm-boutons">
                  {groupe && (
                    <a className="lt-bouton lt-bouton-secondaire" href={groupe} target="_blank" rel="noopener">
                      Rejoindre le groupe
                    </a>
                  )}
                  <a className="lt-bouton lt-bouton-principal" href={SITE_EVENEMENTS} target="_blank" rel="noopener">
                    Les prochains rendez-vous <Icone nom="fleche" />
                  </a>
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
                  <span className="cm-posee-sur">Atelier avec l&apos;équipe Wintg</span>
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
                    <b>Koffi</b>Mentor
                  </span>
                </span>
                <span className="cm-pilule cm-pilule-b">
                  <span className="cm-avatar">AD</span>
                  <span>
                    <b>Aïcha</b>Ambassadrice
                  </span>
                </span>
                <span className="cm-curseur cm-curseur-a" />
                <span className="cm-curseur cm-curseur-b" />
              </div>
            </section>

            {/* ---------- 3. Nos réseaux, en rond ---------- */}
            <section className="cm-reseaux">
              <div className="cm-rond">
                {reseaux.map((r, i) => {
                  const p = PLACES[i % PLACES.length];
                  const logo = (
                    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                      <path d={r.path} />
                    </svg>
                  );
                  return r.url ? (
                    <a key={r.cle} href={r.url} target="_blank" rel="noopener" className="cm-logo" data-groupe={r.groupe ? "oui" : "non"} style={place(p.a, p.r, p.t)} aria-label={r.nom} title={r.nom}>
                      {logo}
                    </a>
                  ) : (
                    <span key={r.cle} className="cm-logo" data-inactif="oui" style={place(p.a, p.r, p.t)} title={`${r.nom} : bientôt`} aria-hidden="true">
                      {logo}
                    </span>
                  );
                })}
                <span className="cm-logo cm-logo-o" style={place(PLACES[6].a, PLACES[6].r, PLACES[6].t)} aria-hidden="true">
                  <LetouO etat="repos" taille={2} />
                </span>
                <span className="cm-logo cm-logo-tchin" style={place(PLACES[7].a, PLACES[7].r, PLACES[7].t)} aria-hidden="true">
                  {/* eslint-disable-next-line @next/next/no-img-element */}
                  <img src="/kit/tchin_symbole_orange.svg" alt="" />
                </span>
                <h2 className="cm-rond-titre">
                  Retrouve-nous <span>sur tes réseaux préférés…</span>
                </h2>
              </div>
            </section>
          </>
        );
      }}
    </PageSimple>
  );
}
