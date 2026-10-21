"use client";

import { useState } from "react";
import { Icone } from "@/components/site/Icone";
import { toast } from "@/components/site/Toasts";
import { postJson } from "@/lib/client";
import { calculer, fcfa, RYTHMES, type Avantage, type Pack, type Plan, type Tarifs } from "@/lib/tarifs";

const nouvelId = (prefixe: string) => `${prefixe}_${crypto.randomUUID().replace(/-/g, "").slice(0, 12)}`;
/** Un champ de nombre sans flèches : on garde seulement les chiffres. */
const chiffres = (v: string) => Number(v.replace(/\D/g, "").slice(0, 9) || 0);

/** Déplace l'élément i d'un cran (-1 = vers le haut, 1 = vers le bas). */
function deplacer<T>(liste: T[], i: number, sens: -1 | 1) {
  const j = i + sens;
  if (j < 0 || j >= liste.length) return liste;
  const copie = [...liste];
  [copie[i], copie[j]] = [copie[j], copie[i]];
  return copie;
}

function Nombre({ nom, valeur, suffixe, onChange }: { nom: string; valeur: number; suffixe: string; onChange: (n: number) => void }) {
  return (
    <label className="adm-champ ta-nombre">
      <span>{nom}</span>
      <div>
        <input value={String(valeur)} inputMode="numeric" onChange={(e) => onChange(chiffres(e.target.value))} />
        <i>{suffixe}</i>
      </div>
    </label>
  );
}

function Fleches({ onHaut, onBas, onSuppr, nom }: { onHaut: () => void; onBas: () => void; onSuppr: () => void; nom: string }) {
  return (
    <div className="ta-fleches">
      <button type="button" onClick={onHaut} aria-label={`Monter ${nom}`}>
        <Icone nom="chevron" className="ta-haut" />
      </button>
      <button type="button" onClick={onBas} aria-label={`Descendre ${nom}`}>
        <Icone nom="chevron" />
      </button>
      <button type="button" onClick={onSuppr} aria-label={`Supprimer ${nom}`} className="ta-suppr">
        <Icone nom="croix" />
      </button>
    </div>
  );
}

/**
 * L'admin de la page Tarifs : les remises, les plans (nom, slogan, prix par mois), les avantages cochés plan par plan,
 * et les packs de crédits (prix + contenu ligne par ligne). Tout s'enregistre d'un coup.
 */
export function TarifsAdmin({ depart }: { depart: Tarifs }) {
  const [t, setT] = useState(depart);
  const [envoi, setEnvoi] = useState(false);
  const majPlan = (id: string, v: Partial<Plan>) => setT((x) => ({ ...x, plans: x.plans.map((p) => (p.id === id ? { ...p, ...v } : p)) }));
  const majAvantage = (id: string, v: Partial<Avantage>) => setT((x) => ({ ...x, avantages: x.avantages.map((a) => (a.id === id ? { ...a, ...v } : a)) }));
  const majPack = (id: string, v: Partial<Pack>) => setT((x) => ({ ...x, packs: x.packs.map((p) => (p.id === id ? { ...p, ...v } : p)) }));
  const cocher = (a: Avantage, plan: string) => majAvantage(a.id, { plans: a.plans.includes(plan) ? a.plans.filter((x) => x !== plan) : [...a.plans, plan] });

  async function enregistrer() {
    setEnvoi(true);
    try {
      await postJson(
        "/api/admin/tarifs",
        {
          ...t,
          avantages: t.avantages.filter((a) => a.texte.trim()),
          packs: t.packs.map((p) => ({ ...p, lignes: p.lignes.map((l) => l.trim()).filter(Boolean) })),
        },
        "PUT",
      );
      toast("Les tarifs sont enregistrés.");
    } catch (err) {
      toast((err as Error).message, "erreur");
    } finally {
      setEnvoi(false);
    }
  }

  const exemple = t.plans.find((p) => !p.parPersonne) ?? t.plans[0];

  return (
    <div className="adm">
      <div className="adm-tete">
        <div>
          <p className="lt-label">Admin</p>
          <h1 className="lt-titre lt-titre-2">Les tarifs</h1>
          <p className="lt-texte" style={{ marginTop: "0.5rem", maxWidth: "44rem" }}>
            Tout ce que montre la page /tarifs : les remises, les plans, ce que chaque plan donne (coche les plans qui ont
            l&apos;avantage) et les packs de crédits. Les prix sont en FCFA.
          </p>
        </div>
        <button type="button" className="lt-bouton lt-bouton-principal" onClick={() => void enregistrer()} disabled={envoi}>
          Enregistrer
        </button>
      </div>

      <div className="adm-liste">
        {/* ---------- Remises ---------- */}
        <div className="adm-carte">
          <p className="lt-titre lt-titre-3">Remises</p>
          <div className="ta-grille">
            <Nombre nom="Trimestriel" suffixe="%" valeur={t.remises.trimestre} onChange={(n) => setT((x) => ({ ...x, remises: { ...x.remises, trimestre: Math.min(n, 90) } }))} />
            <Nombre nom="Semestriel" suffixe="%" valeur={t.remises.semestre} onChange={(n) => setT((x) => ({ ...x, remises: { ...x.remises, semestre: Math.min(n, 90) } }))} />
            <Nombre nom="Annuel" suffixe="%" valeur={t.remises.annee} onChange={(n) => setT((x) => ({ ...x, remises: { ...x.remises, annee: Math.min(n, 90) } }))} />
            <Nombre nom="Premier abonnement (1er mois)" suffixe="%" valeur={t.remises.premier} onChange={(n) => setT((x) => ({ ...x, remises: { ...x.remises, premier: Math.min(n, 90) } }))} />
            <Nombre nom="Recharge API minimum" suffixe="FCFA" valeur={t.apiMinimum} onChange={(n) => setT((x) => ({ ...x, apiMinimum: n }))} />
          </div>
          {exemple && (
            <div className="ta-exemple">
              <p>
                Exemple avec {exemple.nom} ({fcfa(exemple.prixMensuel)} FCFA / mois), premier abonnement :
              </p>
              <ul>
                {RYTHMES.map((r) => {
                  const c = calculer(exemple.prixMensuel, r.cle, t.remises, true);
                  return (
                    <li key={r.cle}>
                      <b>{r.nom}</b> : {fcfa(c.parMois)} / mois, {fcfa(c.periode)} pour {c.mois} mois, premier paiement {fcfa(c.premierPaiement)} FCFA
                    </li>
                  );
                })}
              </ul>
            </div>
          )}
        </div>

        {/* ---------- Plans ---------- */}
        <div className="adm-carte">
          <p className="lt-titre lt-titre-3">Plans</p>
          {t.plans.map((p, i) => (
            <div key={p.id} className="ta-ligne">
              <label className="adm-champ">
                <span>Nom</span>
                <input value={p.nom} maxLength={40} onChange={(e) => majPlan(p.id, { nom: e.target.value })} />
              </label>
              <label className="adm-champ ta-large">
                <span>Slogan</span>
                <input value={p.slogan} maxLength={120} onChange={(e) => majPlan(p.id, { slogan: e.target.value })} />
              </label>
              <Nombre nom={p.parPersonne ? "Prix / personne / mois" : "Prix / mois"} suffixe="FCFA" valeur={p.prixMensuel} onChange={(n) => majPlan(p.id, { prixMensuel: n })} />
              <div className="adm-bascules">
                <button type="button" className="adm-bascule" data-on={p.parPersonne ? "oui" : "non"} onClick={() => majPlan(p.id, { parPersonne: !p.parPersonne })}>
                  <i /> Par personne
                </button>
                <button type="button" className="adm-bascule" data-on={p.enAvant ? "oui" : "non"} onClick={() => majPlan(p.id, { enAvant: !p.enAvant })}>
                  <i /> Mis en avant
                </button>
              </div>
              <Fleches
                nom={p.nom}
                onHaut={() => setT((x) => ({ ...x, plans: deplacer(x.plans, i, -1) }))}
                onBas={() => setT((x) => ({ ...x, plans: deplacer(x.plans, i, 1) }))}
                onSuppr={() => setT((x) => ({ ...x, plans: x.plans.filter((y) => y.id !== p.id) }))}
              />
            </div>
          ))}
          <button
            type="button"
            className="lt-bouton lt-bouton-secondaire ta-ajout"
            onClick={() => setT((x) => ({ ...x, plans: [...x.plans, { id: nouvelId("plan"), nom: "", slogan: "", prixMensuel: 0, parPersonne: false, enAvant: false }] }))}
          >
            <Icone nom="plus" /> Ajouter un plan
          </button>
        </div>

        {/* ---------- Avantages ---------- */}
        <div className="adm-carte">
          <p className="lt-titre lt-titre-3">Ce que chaque plan donne</p>
          <p className="lt-texte">Écris l&apos;avantage, puis coche les plans qui l&apos;ont. Les autres le verront dans « Pas inclus ».</p>
          <div className="ta-table-boite">
            <table className="ta-table">
              <thead>
                <tr>
                  <th>Avantage</th>
                  {t.plans.map((p) => (
                    <th key={p.id}>{p.nom || "Sans nom"}</th>
                  ))}
                  <th aria-label="Actions" />
                </tr>
              </thead>
              <tbody>
                {t.avantages.map((a, i) => (
                  <tr key={a.id}>
                    <td>
                      <input value={a.texte} maxLength={200} placeholder="Ex. 100 crédits IA par mois" onChange={(e) => majAvantage(a.id, { texte: e.target.value })} />
                    </td>
                    {t.plans.map((p) => {
                      const on = a.plans.includes(p.id);
                      return (
                        <td key={p.id}>
                          <button type="button" className="ta-case" data-on={on ? "oui" : "non"} aria-pressed={on} aria-label={`${p.nom} : ${a.texte}`} onClick={() => cocher(a, p.id)}>
                            {on && <Icone nom="coche" />}
                          </button>
                        </td>
                      );
                    })}
                    <td>
                      <Fleches
                        nom={a.texte}
                        onHaut={() => setT((x) => ({ ...x, avantages: deplacer(x.avantages, i, -1) }))}
                        onBas={() => setT((x) => ({ ...x, avantages: deplacer(x.avantages, i, 1) }))}
                        onSuppr={() => setT((x) => ({ ...x, avantages: x.avantages.filter((y) => y.id !== a.id) }))}
                      />
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
          <button
            type="button"
            className="lt-bouton lt-bouton-secondaire ta-ajout"
            onClick={() => setT((x) => ({ ...x, avantages: [...x.avantages, { id: nouvelId("avantage"), texte: "", plans: [] }] }))}
          >
            <Icone nom="plus" /> Ajouter un avantage
          </button>
        </div>

        {/* ---------- Packs de crédits ---------- */}
        <div className="adm-carte">
          <p className="lt-titre lt-titre-3">Packs de crédits</p>
          <p className="lt-texte">Une ligne par contenu (ex. « 1 000 crédits IA », « 30 minutes de voix ElevenLabs »).</p>
          {t.packs.map((p, i) => (
            <div key={p.id} className="ta-ligne ta-ligne-pack">
              <Nombre nom="Prix" suffixe="FCFA" valeur={p.prix} onChange={(n) => majPack(p.id, { prix: n })} />
              <label className="adm-champ">
                <span>Nom (facultatif)</span>
                <input value={p.nom} maxLength={40} onChange={(e) => majPack(p.id, { nom: e.target.value })} />
              </label>
              <label className="adm-champ ta-large">
                <span>Contenu, une ligne par élément</span>
                <textarea value={p.lignes.join("\n")} rows={3} onChange={(e) => majPack(p.id, { lignes: e.target.value.split("\n").slice(0, 20) })} />
              </label>
              <Fleches
                nom={`le pack de ${fcfa(p.prix)}`}
                onHaut={() => setT((x) => ({ ...x, packs: deplacer(x.packs, i, -1) }))}
                onBas={() => setT((x) => ({ ...x, packs: deplacer(x.packs, i, 1) }))}
                onSuppr={() => setT((x) => ({ ...x, packs: x.packs.filter((y) => y.id !== p.id) }))}
              />
            </div>
          ))}
          <button type="button" className="lt-bouton lt-bouton-secondaire ta-ajout" onClick={() => setT((x) => ({ ...x, packs: [...x.packs, { id: nouvelId("pack"), prix: 0, nom: "", lignes: [] }] }))}>
            <Icone nom="plus" /> Ajouter un pack
          </button>
        </div>
      </div>
    </div>
  );
}
