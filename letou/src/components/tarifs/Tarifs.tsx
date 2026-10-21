"use client";

import { useState } from "react";
import { ouvrirConnexion } from "@/components/site/Connexion";
import { Icone } from "@/components/site/Icone";
import { calculer, fcfa, remiseDu, RYTHMES, type Avantage, type Plan, type Rythme, type Tarifs as DonneesTarifs } from "@/lib/tarifs";

const BIENTOT = "Le paiement avec Tchin arrive très bientôt : je te préviens dès que c'est prêt.";

/** Le bouton d'achat : sans compte, il ouvre la connexion ; connecté, il dit sur place que le paiement arrive. */
function Choisir({ texte, principal, connecte }: { texte: string; principal: boolean; connecte: boolean }) {
  const [vu, setVu] = useState(false);
  return (
    <div className="tf-action">
      <button
        type="button"
        className={`lt-bouton ${principal ? "lt-bouton-principal" : "lt-bouton-secondaire"} tf-bouton`}
        onClick={() => (connecte ? setVu(true) : ouvrirConnexion())}
      >
        {texte}
      </button>
      {vu && (
        <p className="tf-message" role="status">
          {BIENTOT}
        </p>
      )}
    </div>
  );
}

function Prix({ plan, rythme, t, personnes = 1 }: { plan: Plan; rythme: Rythme; t: DonneesTarifs; personnes?: number }) {
  const c = calculer(plan.prixMensuel, rythme, t.remises, true, personnes);
  return (
    <div className="tf-prix">
      <p className="tf-montant">
        {c.remise > 0 && <s>{fcfa(c.base)}</s>}
        <b>{fcfa(c.parMois)}</b>
        <span>FCFA / mois</span>
      </p>
      <p className="tf-detail">{c.mois > 1 ? `${fcfa(c.periode)} FCFA tous les ${c.mois} mois` : "Sans engagement, arrête quand tu veux"}</p>
      {t.remises.premier > 0 && <p className="tf-detail tf-detail-premier">Premier paiement : {fcfa(c.premierPaiement)} FCFA</p>}
    </div>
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

function PasInclus({ avantages }: { avantages: Avantage[] }) {
  if (!avantages.length) return <div className="tf-sans-vide" />;
  return (
    <div className="tf-sans">
      <p>Pas inclus :</p>
      <ul>
        {avantages.map((a) => (
          <li key={a.id}>- {a.texte}</li>
        ))}
      </ul>
    </div>
  );
}

/**
 * La page Tarifs (inspirée des cartes « Sprint / Start-Up / The Identity / Bombastic ») : le rythme de paiement, les
 * plans en cartes (le plan mis en avant en orange), ce qui n'est pas inclus sous chaque carte, l'offre Équipe à part
 * (prix par personne), puis les packs de crédits et la recharge de l'API. Tout vient de /wintg/tarifs.
 */
export function Tarifs({ t, connecte }: { t: DonneesTarifs; connecte: boolean }) {
  const [rythme, setRythme] = useState<Rythme>("mois");
  const [personnes, setPersonnes] = useState(3);
  const solo = t.plans.filter((p) => !p.parPersonne);
  const equipes = t.plans.filter((p) => p.parPersonne);
  const inclus = (p: Plan) => t.avantages.filter((a) => a.plans.includes(p.id));
  const exclus = (p: Plan) => t.avantages.filter((a) => !a.plans.includes(p.id));

  return (
    <div className="tf">
      <header className="tf-tete">
        <p className="tf-label">Tarifs</p>
        <h1 className="tf-titre">Choisis ton rythme.</h1>
        <p className="tf-sous">Paie au mois, ou prends plus long et paie moins. Tous les prix sont en FCFA.</p>
        <div className="tf-rythmes" role="radiogroup" aria-label="Rythme de paiement">
          {RYTHMES.map((r) => {
            const remise = remiseDu(r.cle, t.remises);
            return (
              <button key={r.cle} type="button" role="radio" aria-checked={rythme === r.cle} className="tf-rythme" data-on={rythme === r.cle ? "oui" : "non"} onClick={() => setRythme(r.cle)}>
                {r.nom}
                {remise > 0 && <em>-{remise} %</em>}
              </button>
            );
          })}
        </div>
        {t.remises.premier > 0 && (
          <p className="tf-premier">
            <Icone nom="etincelle" /> Premier abonnement : -{t.remises.premier} % en plus sur ton premier mois.
          </p>
        )}
      </header>

      <div className="tf-grille" style={{ "--n": Math.min(Math.max(solo.length, 1), 4) } as React.CSSProperties}>
        {solo.map((p) => (
          <article key={p.id} className="tf-plan" data-avant={p.enAvant ? "oui" : "non"}>
            <div className="tf-carte">
              <h2 className="tf-nom">{p.nom}</h2>
              {p.slogan && <p className="tf-slogan">{p.slogan}</p>}
              <Inclus avantages={inclus(p)} />
              <Prix plan={p} rythme={rythme} t={t} />
            </div>
            <Choisir texte={`Choisir ${p.nom}`} principal={p.enAvant} connecte={connecte} />
            <PasInclus avantages={exclus(p)} />
          </article>
        ))}
      </div>

      {equipes.map((p) => {
        const c = calculer(p.prixMensuel, rythme, t.remises, true, personnes);
        return (
          <article key={p.id} className="tf-equipe">
            <div className="tf-equipe-texte">
              <p className="tf-label">Pour les équipes</p>
              <h2 className="tf-nom">{p.nom}</h2>
              {p.slogan && <p className="tf-slogan">{p.slogan}</p>}
              <Inclus avantages={inclus(p)} />
            </div>
            <div className="tf-equipe-prix">
              <p className="tf-par-personne">
                {fcfa(calculer(p.prixMensuel, rythme, t.remises, false).parMois)} FCFA par personne et par mois
              </p>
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
              <p className="tf-montant">
                {c.remise > 0 && <s>{fcfa(c.base)}</s>}
                <b>{fcfa(c.parMois)}</b>
                <span>FCFA / mois</span>
              </p>
              <p className="tf-detail">{c.mois > 1 ? `${fcfa(c.periode)} FCFA tous les ${c.mois} mois` : "Sans engagement, arrête quand tu veux"}</p>
              {t.remises.premier > 0 && <p className="tf-detail tf-detail-premier">Premier paiement : {fcfa(c.premierPaiement)} FCFA</p>}
              <Choisir texte={`Choisir ${p.nom}`} principal={p.enAvant} connecte={connecte} />
            </div>
          </article>
        );
      })}

      <section className="tf-plus" aria-labelledby="tf-plus-titre">
        <h2 id="tf-plus-titre" className="tf-titre tf-titre-2">
          Besoin de plus ?
        </h2>
        <p className="tf-sous">Des crédits en plus quand tu veux, sans changer de plan.</p>
        <div className="tf-packs">
          {t.packs.map((p) => (
            <article key={p.id} className="tf-pack">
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
                  <li className="tf-vide">Le contenu arrive bientôt.</li>
                )}
              </ul>
              <Choisir texte="Acheter" principal={false} connecte={connecte} />
            </article>
          ))}
        </div>

        <article className="tf-api">
          <div>
            <p className="tf-label">API letou</p>
            <h3 className="tf-nom">Recharge ce que tu veux, dès {fcfa(t.apiMinimum)} FCFA.</h3>
            <p className="tf-sous">
              Chaque appel est retiré de ton solde au prix du modèle utilisé (ce qu&apos;il lit et ce qu&apos;il écrit). Pas
              d&apos;abonnement, pas de surprise.
            </p>
          </div>
          <Choisir texte="Recharger" principal connecte={connecte} />
        </article>
      </section>
    </div>
  );
}
