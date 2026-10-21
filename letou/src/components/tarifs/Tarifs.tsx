"use client";

import { useEffect, useRef, useState } from "react";
import { Icone } from "@/components/site/Icone";
import { calculer, fcfa, remiseDu, RYTHMES, type Avantage, type Plan, type Remises, type Rythme, type Tarifs as DonneesTarifs } from "@/lib/tarifs";

/** Sur téléphone, les rythmes ont un nom court pour tenir sur une seule ligne. */
const COURT: Record<Rythme, string> = { mois: "Mois", trimestre: "3 mois", semestre: "6 mois", annee: "1 an" };

/** Le choix du rythme : une seule ligne, en haut de la page puis dans la barre flottante. */
function Rythmes({ rythme, choisir, remises, etiquette }: { rythme: Rythme; choisir: (r: Rythme) => void; remises: Remises; etiquette: string }) {
  return (
    <div className="tf-rythmes" role="radiogroup" aria-label={etiquette}>
      {RYTHMES.map((r) => {
        const remise = remiseDu(r.cle, remises);
        return (
          <button key={r.cle} type="button" role="radio" aria-checked={rythme === r.cle} className="tf-rythme" data-on={rythme === r.cle ? "oui" : "non"} onClick={() => choisir(r.cle)}>
            <span className="tf-long">{r.nom}</span>
            <span className="tf-court">{COURT[r.cle]}</span>
            {remise > 0 && <em>-{remise} %</em>}
          </button>
        );
      })}
    </div>
  );
}

/**
 * Un prix qui roule jusqu'à sa nouvelle valeur quand on change de rythme ou de nombre de personnes (0,5 s, sans bouger
 * de place : chiffres de même largeur). Avec « moins d'animations », il change d'un coup.
 */
function Roule({ valeur }: { valeur: number }) {
  const [vu, setVu] = useState(valeur);
  const actuel = useRef(valeur);
  useEffect(() => {
    const depart = actuel.current;
    if (depart === valeur) return;
    if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
      actuel.current = valeur;
      const image = requestAnimationFrame(() => setVu(valeur));
      return () => cancelAnimationFrame(image);
    }
    const debut = performance.now();
    let image = 0;
    const pas = (t: number) => {
      const k = Math.min(1, (t - debut) / 500);
      const v = Math.round(depart + (valeur - depart) * (1 - Math.pow(1 - k, 3)));
      actuel.current = v;
      setVu(v);
      if (k < 1) image = requestAnimationFrame(pas);
    };
    image = requestAnimationFrame(pas);
    return () => cancelAnimationFrame(image);
  }, [valeur]);
  return <>{fcfa(vu)}</>;
}

function Montant({ c }: { c: ReturnType<typeof calculer> }) {
  return (
    <p className="tf-montant">
      {c.remise > 0 && <s>{fcfa(c.base)}</s>}
      <b>
        <Roule valeur={c.parMois} />
      </b>
      <span>FCFA / mois</span>
    </p>
  );
}

function Details({ c, premier }: { c: ReturnType<typeof calculer>; premier: boolean }) {
  return (
    <>
      <p className="tf-detail">{c.mois > 1 ? `${fcfa(c.periode)} FCFA tous les ${c.mois} mois` : "Sans engagement, arrête quand tu veux"}</p>
      {premier && <p className="tf-detail tf-detail-premier">Premier paiement : {fcfa(c.premierPaiement)} FCFA</p>}
    </>
  );
}

function Inclus({ avantages }: { avantages: Avantage[] }) {
  return (
    <ul className="tf-inclus">
      {avantages.length ? (
        avantages.map((a) => (
          <li key={a.id}>
            <i aria-hidden="true" />
            {a.texte}
          </li>
        ))
      ) : (
        <li className="tf-vide">Le détail arrive bientôt.</li>
      )}
    </ul>
  );
}

/**
 * Les effets au défilement :
 * - sur téléphone, pendant que la zone des plans traverse l'écran, la descente fait glisser les cartes à l'horizontale.
 *   La zone garde la hauteur de son contenu : on n'ajoute aucune hauteur à la page, donc aucun vide ;
 * - partout, une fois le choix du rythme sorti de l'écran, il revient en barre flottante en bas, jusqu'aux packs.
 * Les déplacements sont en % (tailles proportionnelles à l'écran).
 */
function useDefilement() {
  const defile = useRef<HTMLDivElement>(null);
  const piste = useRef<HTMLDivElement>(null);
  const haut = useRef<HTMLDivElement>(null);
  const fin = useRef<HTMLElement>(null);
  const [barre, setBarre] = useState(false);

  useEffect(() => {
    const zone = defile.current;
    const rail = piste.current;
    if (!zone || !rail) return;
    const tel = window.matchMedia("(max-width: 639px)");
    const calme = window.matchMedia("(prefers-reduced-motion: reduce)");
    let course = 0;
    let image = 0;

    const placer = () => {
      image = 0;
      const h = haut.current?.getBoundingClientRect();
      const f = fin.current?.getBoundingClientRect();
      setBarre(Boolean(h && f && h.bottom < 0 && f.top > window.innerHeight * 0.75));
      if (!course) return;
      // Chaque carte se pose au centre et y reste un moment, puis glisse vers la suivante (jamais coupée à l'arrêt).
      // Le milieu de la zone passe de 80 % à 20 % de la hauteur de l'écran : de la première carte à la dernière.
      const n = rail.children.length;
      const r = zone.getBoundingClientRect();
      const milieu = (r.top + r.height / 2) / window.innerHeight;
      const x = Math.min(1, Math.max(0, (0.8 - milieu) / 0.6)) * (n - 1);
      const i = Math.min(Math.floor(x), n - 2);
      const e = Math.min(1, Math.max(0, (x - i - 0.25) / 0.5));
      const p = n > 1 ? (i + e * e * (3 - 2 * e)) / (n - 1) : 0;
      rail.style.transform = `translateX(${(-p * course * 100) / rail.scrollWidth}%)`;
    };
    const demander = () => {
      if (!image) image = requestAnimationFrame(placer);
    };
    const mesurer = () => {
      rail.style.transform = "";
      course = tel.matches && !calme.matches ? Math.max(0, rail.scrollWidth - window.innerWidth) : 0;
      demander();
    };

    mesurer();
    // Les polices et le contenu peuvent changer la hauteur des cartes : on remesure à chaque changement.
    const suivi = new ResizeObserver(mesurer);
    suivi.observe(rail);
    void document.fonts?.ready.then(mesurer);
    window.addEventListener("scroll", demander, { passive: true });
    window.addEventListener("resize", mesurer);
    tel.addEventListener("change", mesurer);
    calme.addEventListener("change", mesurer);
    return () => {
      cancelAnimationFrame(image);
      suivi.disconnect();
      window.removeEventListener("scroll", demander);
      window.removeEventListener("resize", mesurer);
      tel.removeEventListener("change", mesurer);
      calme.removeEventListener("change", mesurer);
    };
  }, []);

  return { defile, piste, haut, fin, barre };
}

/**
 * La page Tarifs, pour montrer les plans (le paiement viendra ensuite, donc pas de bouton d'achat) : la carte au motif
 * comme l'accueil avec le choix du rythme, les plans en cartes (le plan mis en avant en orange) et ce qui n'est pas
 * inclus, l'offre Équipe, puis les packs de crédits et l'API. Tout vient de /wintg/tarifs.
 */
export function Tarifs({ t }: { t: DonneesTarifs }) {
  const [rythme, setRythme] = useState<Rythme>("mois");
  const [personnes, setPersonnes] = useState(3);
  const { defile, piste, haut, fin, barre } = useDefilement();
  const premier = t.remises.premier > 0;
  const solo = t.plans.filter((p) => !p.parPersonne);
  const equipes = t.plans.filter((p) => p.parPersonne);
  const inclus = (p: Plan) => t.avantages.filter((a) => a.plans.includes(p.id));
  const exclus = (p: Plan) => t.avantages.filter((a) => !a.plans.includes(p.id));

  return (
    <>
      <div className="cr-haut">
        <section className="cr-hero tf-hero">
          <div className="cr-decor" aria-hidden="true">
            <span className="cr-motif" />
          </div>
          <div className="tf-tete">
            <p className="tf-label">Tarifs</p>
            <h1 className="tf-titre">Choisis ton rythme.</h1>
            <p className="tf-sous">Paie au mois, ou prends plus long et paie moins. Tous les prix sont en FCFA.</p>
            <div ref={haut}>
              <Rythmes rythme={rythme} choisir={setRythme} remises={t.remises} etiquette="Rythme de paiement" />
            </div>
            {premier && (
              <p className="tf-premier">
                <Icone nom="etincelle" />
                <span className="tf-long">Premier abonnement : -{t.remises.premier} % en plus sur ton premier mois.</span>
                <span className="tf-court">1er abonnement : -{t.remises.premier} % sur ton 1er mois.</span>
              </p>
            )}
          </div>
        </section>
      </div>

      <div className="tf">
        <div className="tf-defile" ref={defile}>
          <div className="tf-collant">
            <div className="tf-grille" ref={piste} style={{ "--n": Math.min(Math.max(solo.length, 1), 4) } as React.CSSProperties}>
              {solo.map((p) => {
                const c = calculer(p.prixMensuel, rythme, t.remises, true);
                const sans = exclus(p);
                return (
                  <article key={p.id} className="tf-plan" data-avant={p.enAvant ? "oui" : "non"}>
                    <div className="tf-carte tf-apparait">
                      <h2 className="tf-nom">{p.nom}</h2>
                      {p.slogan && <p className="tf-slogan">{p.slogan}</p>}
                      <Inclus avantages={inclus(p)} />
                      <div className="tf-prix">
                        <Montant c={c} />
                        <Details c={c} premier={premier} />
                      </div>
                    </div>
                    {sans.length ? (
                      <div className="tf-sans tf-apparait">
                        <p>Pas inclus :</p>
                        <ul>
                          {sans.map((a) => (
                            <li key={a.id}>- {a.texte}</li>
                          ))}
                        </ul>
                      </div>
                    ) : (
                      <div className="tf-sans-vide" />
                    )}
                  </article>
                );
              })}
            </div>
          </div>
        </div>

        {equipes.map((p) => {
          const c = calculer(p.prixMensuel, rythme, t.remises, true, personnes);
          return (
            <article key={p.id} className="tf-equipe tf-apparait">
              <div className="tf-equipe-texte">
                <p className="tf-label">Pour les équipes</p>
                <h2 className="tf-nom">{p.nom}</h2>
                {p.slogan && <p className="tf-slogan">{p.slogan}</p>}
                <Inclus avantages={inclus(p)} />
              </div>
              <div className="tf-equipe-prix">
                <p className="tf-par-personne">{fcfa(calculer(p.prixMensuel, rythme, t.remises, false).parMois)} FCFA par personne et par mois</p>
                <div className="tf-compteur">
                  <button type="button" aria-label="Une personne de moins" onClick={() => setPersonnes((n) => Math.max(2, n - 1))} disabled={personnes <= 2}>
                    -
                  </button>
                  <p>
                    <b>{personnes}</b> personnes
                  </p>
                  <button type="button" aria-label="Une personne de plus" onClick={() => setPersonnes((n) => Math.min(500, n + 1))}>
                    +
                  </button>
                </div>
                <Montant c={c} />
                <Details c={c} premier={premier} />
              </div>
            </article>
          );
        })}

        <section className="tf-plus" aria-labelledby="tf-plus-titre" ref={fin}>
          <h2 id="tf-plus-titre" className="tf-titre tf-titre-2">
            Besoin de plus ?
          </h2>
          <p className="tf-sous">Des crédits en plus quand tu veux, sans changer de plan.</p>
          <div className="tf-packs">
            {t.packs.map((p) => (
              <article key={p.id} className="tf-pack tf-apparait">
                <p className="tf-pack-prix">
                  <b>{fcfa(p.prix)}</b> FCFA
                </p>
                {p.nom && <p className="tf-pack-nom">{p.nom}</p>}
                <ul className="tf-inclus">
                  {p.lignes.length ? (
                    p.lignes.map((l) => (
                      <li key={l}>
                        <i aria-hidden="true" />
                        {l}
                      </li>
                    ))
                  ) : (
                    <li className="tf-vide">Contenu bientôt.</li>
                  )}
                </ul>
              </article>
            ))}
          </div>
          <article className="tf-api tf-apparait">
            <p className="tf-label">API letou</p>
            <h3 className="tf-nom">Recharge ce que tu veux, dès {fcfa(t.apiMinimum)} FCFA.</h3>
            <p className="tf-sous">
              Chaque appel est retiré de ton solde au prix du modèle utilisé (ce qu&apos;il lit et ce qu&apos;il écrit). Pas d&apos;abonnement, pas de
              surprise.
            </p>
          </article>
        </section>
      </div>

      <div className="tf-barre" data-vu={barre ? "oui" : "non"} inert={!barre}>
        <Rythmes rythme={rythme} choisir={setRythme} remises={t.remises} etiquette="Rythme de paiement (barre flottante)" />
      </div>
    </>
  );
}
