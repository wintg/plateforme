"use client";

import { useEffect, useRef, useState } from "react";
import { Icone } from "@/components/site/Icone";
import { calculer, fcfa, remiseDu, RYTHMES, type Remises, type Rythme, type Tarifs as DonneesTarifs } from "@/lib/tarifs";

/** Sur téléphone, les rythmes ont un nom court pour tenir sur une seule ligne. */
const COURT: Record<Rythme, string> = { mois: "Mois", trimestre: "3 mois", semestre: "6 mois", annee: "1 an" };

/** Le choix du rythme : une seule ligne, dans le panneau puis dans la barre flottante. */
function Rythmes({ rythme, choisir, remises, etiquette }: { rythme: Rythme; choisir: (r: Rythme) => void; remises: Remises; etiquette: string }) {
  return (
    <div className="tf-choix" role="radiogroup" aria-label={etiquette}>
      {RYTHMES.map((r) => {
        const remise = remiseDu(r.cle, remises);
        return (
          <button key={r.cle} type="button" role="radio" aria-checked={rythme === r.cle} className="tf-option" data-on={rythme === r.cle ? "oui" : "non"} onClick={() => choisir(r.cle)}>
            <span className="tf-long">{r.nom}</span>
            <span className="tf-court">{COURT[r.cle]}</span>
            {remise > 0 && <em>-{remise} %</em>}
          </button>
        );
      })}
    </div>
  );
}

/** La barre flottante du rythme : elle apparaît quand le choix du panneau est sorti de l'écran, jusqu'aux crédits. */
function useBarre() {
  const haut = useRef<HTMLDivElement>(null);
  const fin = useRef<HTMLElement>(null);
  const [barre, setBarre] = useState(false);
  useEffect(() => {
    let image = 0;
    const placer = () => {
      image = 0;
      const h = haut.current?.getBoundingClientRect();
      const f = fin.current?.getBoundingClientRect();
      setBarre(Boolean(h && f && h.bottom < 0 && f.top > window.innerHeight * 0.75));
    };
    const demander = () => {
      if (!image) image = requestAnimationFrame(placer);
    };
    demander();
    window.addEventListener("scroll", demander, { passive: true });
    window.addEventListener("resize", demander);
    return () => {
      cancelAnimationFrame(image);
      window.removeEventListener("scroll", demander);
      window.removeEventListener("resize", demander);
    };
  }, []);
  return { haut, fin, barre };
}

/**
 * La page Tarifs, pour montrer les plans (le paiement viendra ensuite, donc pas de bouton d'achat) : la carte au motif
 * en haut, puis un seul grand panneau de choix (le plan et le rythme, chacun sur une ligne ; le plan choisi en grand,
 * ce qu'il donne et ce qu'il ne donne pas ; orange pour le plan mis en avant), puis les crédits en liste, comme un menu.
 * Tout vient de /wintg/tarifs.
 */
export function Tarifs({ t }: { t: DonneesTarifs }) {
  const [rythme, setRythme] = useState<Rythme>("mois");
  const [choisi, setChoisi] = useState(() => (t.plans.find((p) => p.enAvant) ?? t.plans[0])?.id ?? "");
  const [personnes, setPersonnes] = useState(3);
  const { haut, fin, barre } = useBarre();
  const plan = t.plans.find((p) => p.id === choisi) ?? t.plans[0];
  const premier = t.remises.premier > 0;

  return (
    <>
      <div className="cr-haut">
        <section className="cr-hero tf-hero">
          <div className="cr-decor" aria-hidden="true">
            <span className="cr-motif" />
          </div>
          <div className="tf-tete">
            <p className="tf-label">Tarifs</p>
            <h1 className="tf-titre">Un plan, ton rythme.</h1>
            <p className="tf-sous">Choisis ton plan et ta façon de payer : plus tu prends long, moins tu paies. Tous les prix sont en FCFA.</p>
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
        {plan && (
          <section className="tf-panneau tf-apparait" data-avant={plan.enAvant ? "oui" : "non"} aria-label="Choisir un plan">
            <div className="tf-reglages">
              <div className="tf-choix" role="radiogroup" aria-label="Plan">
                {t.plans.map((p) => (
                  <button key={p.id} type="button" role="radio" aria-checked={p.id === plan.id} className="tf-option" data-on={p.id === plan.id ? "oui" : "non"} onClick={() => setChoisi(p.id)}>
                    {p.nom}
                  </button>
                ))}
              </div>
              <div ref={haut}>
                <Rythmes rythme={rythme} choisir={setRythme} remises={t.remises} etiquette="Rythme de paiement" />
              </div>
            </div>

            <PlanChoisi key={plan.id} t={t} planId={plan.id} rythme={rythme} personnes={personnes} setPersonnes={setPersonnes} premier={premier} />
          </section>
        )}

        <section className="tf-plus" aria-labelledby="tf-plus-titre" ref={fin}>
          <h2 id="tf-plus-titre" className="tf-titre tf-titre-2">
            Besoin de plus ?
          </h2>
          <p className="tf-sous">Des crédits en plus quand tu veux, sans changer de plan.</p>
          <div className="tf-menu tf-apparait">
            {t.packs.map((p) => (
              <div key={p.id} className="tf-ligne">
                <div>
                  <p className="tf-ligne-nom">{p.nom || "Pack de crédits"}</p>
                  <p className="tf-ligne-detail">{p.lignes.length ? p.lignes.join(" · ") : "Contenu bientôt."}</p>
                </div>
                <p className="tf-ligne-prix">{fcfa(p.prix)} FCFA</p>
              </div>
            ))}
            <div className="tf-ligne">
              <div>
                <p className="tf-ligne-nom">
                  <span className="tf-api">API</span> letou
                </p>
                <p className="tf-ligne-detail">Recharge libre, au prix de chaque modèle.</p>
              </div>
              <p className="tf-ligne-prix">dès {fcfa(t.apiMinimum)} FCFA</p>
            </div>
          </div>
        </section>
      </div>

      <div className="tf-barre" data-vu={barre ? "oui" : "non"} inert={!barre}>
        <Rythmes rythme={rythme} choisir={setRythme} remises={t.remises} etiquette="Rythme de paiement (barre flottante)" />
      </div>
    </>
  );
}

/** Le plan choisi, en grand (rendu à nouveau à chaque changement de plan : il apparaît en fondu). */
function PlanChoisi({
  t,
  planId,
  rythme,
  personnes,
  setPersonnes,
  premier,
}: {
  t: DonneesTarifs;
  planId: string;
  rythme: Rythme;
  personnes: number;
  setPersonnes: (f: (n: number) => number) => void;
  premier: boolean;
}) {
  const plan = t.plans.find((p) => p.id === planId)!;
  const c = calculer(plan.prixMensuel, rythme, t.remises, true, plan.parPersonne ? personnes : 1);
  const inclus = t.avantages.filter((a) => a.plans.includes(plan.id));
  const exclus = t.avantages.filter((a) => !a.plans.includes(plan.id));
  return (
    <div className="tf-corps">
      <div className="tf-gauche">
        <h2 className="tf-nom">{plan.nom}</h2>
        {plan.slogan && <p className="tf-slogan">{plan.slogan}</p>}
        {plan.parPersonne && (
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
        )}
        <div className="tf-prix">
          <p className="tf-montant">
            {c.remise > 0 && <s>{fcfa(c.base)}</s>}
            <b>{fcfa(c.parMois)}</b>
            <span>FCFA / mois</span>
          </p>
          {plan.parPersonne && <p className="tf-detail">{fcfa(calculer(plan.prixMensuel, rythme, t.remises, false).parMois)} FCFA par personne</p>}
          <p className="tf-detail">{c.mois > 1 ? `${fcfa(c.periode)} FCFA tous les ${c.mois} mois` : "Sans engagement, arrête quand tu veux"}</p>
          {premier && <p className="tf-detail tf-detail-fort">Premier paiement : {fcfa(c.premierPaiement)} FCFA</p>}
        </div>
      </div>

      <div className="tf-droite">
        <p className="tf-liste-titre">Inclus</p>
        <ul className="tf-liste">
          {inclus.length ? (
            inclus.map((a) => (
              <li key={a.id}>
                <i aria-hidden="true">
                  <Icone nom="coche" />
                </i>
                {a.texte}
              </li>
            ))
          ) : (
            <li className="tf-vide">Le détail arrive bientôt.</li>
          )}
        </ul>
        {exclus.length > 0 && (
          <>
            <p className="tf-liste-titre">Pas inclus</p>
            <ul className="tf-liste tf-liste-sans">
              {exclus.map((a) => (
                <li key={a.id}>
                  <i aria-hidden="true" />
                  {a.texte}
                </li>
              ))}
            </ul>
          </>
        )}
      </div>
    </div>
  );
}
