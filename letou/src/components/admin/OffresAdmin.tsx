"use client";

import { useState } from "react";
import { postJson } from "@/lib/client";
import { Choix } from "@/components/site/Choix";
import { Icone } from "@/components/site/Icone";
import { toast } from "@/components/site/Toasts";

type Niveau = "low" | "medium" | "high";
type Offre = {
  id: string;
  nom: string;
  description: string;
  modeleId: string;
  niveaux: Niveau[];
  niveauDefaut: Niveau | null;
  invite: boolean;
  actif: boolean;
  ordre: number;
};
type Modele = { id: string; label: string; provider: string; disponible: boolean; niveaux: boolean };

const NOMS: Record<Niveau, string> = { low: "Rapide", medium: "Équilibré", high: "Approfondi" };
const FOURNISSEUR: Record<string, string> = { anthropic: "Anthropic", openai: "OpenAI", gemini: "Google", mock: "Démo" };

function vide(ordre: number): Offre {
  return { id: "", nom: "", description: "", modeleId: "", niveaux: [], niveauDefaut: null, invite: false, actif: true, ordre };
}

/** Les offres letou : nos noms de modèles, et le vrai modèle derrière chacun. */
export function OffresAdmin({ offres: depart, catalogue }: { offres: Offre[]; catalogue: Modele[] }) {
  const [offres, setOffres] = useState<Offre[]>(depart);
  const [aSupprimer, setASupprimer] = useState<Offre | null>(null);

  function ajouter() {
    setOffres((l) => [...l, vide(Math.max(0, ...l.map((o) => o.ordre)) + 1)]);
  }

  async function enregistrer(o: Offre, i: number) {
    const corps = { nom: o.nom, description: o.description, modeleId: o.modeleId, niveaux: o.niveaux, niveauDefaut: o.niveauDefaut, invite: o.invite, actif: o.actif, ordre: o.ordre };
    try {
      const { offre } = o.id
        ? await postJson<{ offre: Offre }>(`/api/admin/offres/${o.id}`, corps, "PATCH")
        : await postJson<{ offre: Offre }>("/api/admin/offres", corps);
      // Une seule offre sert le chat sans compte : on reflète le changement sur les autres.
      setOffres((l) => l.map((x, k) => (k === i ? (offre as Offre) : offre.invite ? { ...x, invite: false } : x)).sort((a, b) => a.ordre - b.ordre));
      toast(`« ${offre.nom} » est enregistrée.`);
    } catch (err) {
      toast((err as Error).message, "erreur");
    }
  }

  async function supprimer(o: Offre) {
    setASupprimer(null);
    try {
      if (o.id) await postJson(`/api/admin/offres/${o.id}`, {}, "DELETE");
      setOffres((l) => l.filter((x) => x !== o));
      toast(`« ${o.nom || "Nouvelle offre"} » est supprimée.`);
    } catch (err) {
      toast((err as Error).message, "erreur");
    }
  }

  return (
    <div className="adm">
      <div className="adm-tete">
        <div>
          <p className="lt-label">Admin</p>
          <h1 className="lt-titre lt-titre-2">Les modèles de letou</h1>
          <p className="lt-texte" style={{ marginTop: "0.5rem", maxWidth: "40rem" }}>
            Chaque offre porte notre nom (celui que voient les clients) et pointe vers un vrai modèle. Une offre n&apos;est
            proposée que si la clé d&apos;API de son fournisseur est configurée sur le serveur.
          </p>
        </div>
        <button type="button" className="lt-bouton lt-bouton-principal" onClick={ajouter}>
          Nouvelle offre
        </button>
      </div>

      <div className="adm-liste">
        {offres.map((o, i) => {
          const m = catalogue.find((x) => x.id === o.modeleId);
          const maj = (p: Partial<Offre>) => setOffres((l) => l.map((x, k) => (k === i ? { ...x, ...p } : x)));
          return (
            <div key={o.id || `nouvelle-${i}`} className="adm-carte" data-inactive={o.actif ? "non" : "oui"}>
              <div className="adm-ligne">
                <label className="adm-champ" style={{ flex: "1 1 12rem" }}>
                  <span>Nom public</span>
                  <input value={o.nom} maxLength={40} placeholder="Ex. Conte" onChange={(e) => maj({ nom: e.target.value })} />
                </label>
                <label className="adm-champ" style={{ flex: "2 1 18rem" }}>
                  <span>Description</span>
                  <input value={o.description} maxLength={160} placeholder="Ce que l'offre fait de mieux" onChange={(e) => maj({ description: e.target.value })} />
                </label>
                <label className="adm-champ" style={{ flex: "0 0 6rem" }}>
                  <span>Ordre</span>
                  <input type="number" min={0} max={999} value={o.ordre} onChange={(e) => maj({ ordre: Number(e.target.value) || 0 })} />
                </label>
              </div>

              <div className="adm-ligne">
                <div className="adm-champ" style={{ flex: "1 1 18rem" }}>
                  <span>Modèle réel</span>
                  <Choix
                    valeur={o.modeleId || null}
                    titre="Modèle réel"
                    vers="bas"
                    className="adm-choix"
                    options={catalogue.map((c) => ({
                      valeur: c.id,
                      titre: c.label,
                      detail: `${FOURNISSEUR[c.provider] ?? c.provider}${c.niveaux ? " · niveaux possibles" : ""}`,
                      badge: c.disponible ? undefined : "sans clé",
                    }))}
                    onChange={(v) => {
                      const c = catalogue.find((x) => x.id === v);
                      maj({ modeleId: v, ...(c?.niveaux ? {} : { niveaux: [], niveauDefaut: null }) });
                    }}
                  >
                    <span>{m ? m.label : "Choisir un modèle"}</span>
                    {m && !m.disponible && <span className="ch-badge">sans clé</span>}
                    <Icone nom="chevron" />
                  </Choix>
                </div>
                <div className="adm-champ" style={{ flex: "1 1 18rem" }}>
                  <span>Niveaux proposés {m && !m.niveaux && "(ce modèle n'en a pas)"}</span>
                  <div className="adm-puces">
                    {(["low", "medium", "high"] as Niveau[]).map((n) => {
                      const on = o.niveaux.includes(n);
                      return (
                        <button
                          key={n}
                          type="button"
                          className="adm-puce"
                          data-on={on ? "oui" : "non"}
                          disabled={!m?.niveaux}
                          onClick={() => {
                            const niveaux = on ? o.niveaux.filter((x) => x !== n) : [...o.niveaux, n].sort((a, b) => ["low", "medium", "high"].indexOf(a) - ["low", "medium", "high"].indexOf(b));
                            maj({ niveaux, niveauDefaut: niveaux.includes(o.niveauDefaut as Niveau) ? o.niveauDefaut : (niveaux[0] ?? null) });
                          }}
                        >
                          {NOMS[n]}
                          {o.niveauDefaut === n && " · défaut"}
                        </button>
                      );
                    })}
                  </div>
                </div>
              </div>

              <div className="adm-ligne adm-bas">
                <div className="adm-bascules">
                  <button type="button" className="adm-bascule" data-on={o.actif ? "oui" : "non"} onClick={() => maj({ actif: !o.actif })}>
                    <i aria-hidden="true" /> Active
                  </button>
                  <button type="button" className="adm-bascule" data-on={o.invite ? "oui" : "non"} onClick={() => maj({ invite: !o.invite })}>
                    <i aria-hidden="true" /> Chat sans compte
                  </button>
                  {o.niveaux.length > 1 && (
                    <Choix
                      valeur={o.niveauDefaut}
                      titre="Niveau par défaut"
                      vers="haut"
                      options={o.niveaux.map((n) => ({ valeur: n, titre: NOMS[n] }))}
                      onChange={(v) => maj({ niveauDefaut: v })}
                    >
                      <span>Par défaut : {o.niveauDefaut ? NOMS[o.niveauDefaut] : "aucun"}</span>
                      <Icone nom="chevron" />
                    </Choix>
                  )}
                </div>
                <div className="adm-actions">
                  <button type="button" className="lt-bouton lt-bouton-secondaire" onClick={() => setASupprimer(o)}>
                    Supprimer
                  </button>
                  <button type="button" className="lt-bouton lt-bouton-principal" onClick={() => void enregistrer(o, i)} disabled={!o.nom.trim() || !o.modeleId}>
                    Enregistrer
                  </button>
                </div>
              </div>
            </div>
          );
        })}
      </div>

      {aSupprimer && (
        <>
          <div className="cv-fond" onClick={() => setASupprimer(null)} aria-hidden="true" />
          <div className="adm-modale" role="dialog" aria-label="Supprimer l'offre">
            <p className="lt-titre lt-titre-3">Supprimer « {aSupprimer.nom || "Nouvelle offre"} » ?</p>
            <p className="lt-texte" style={{ marginTop: "0.5rem" }}>
              Les clients ne la verront plus. Les projets qui l&apos;utilisaient prendront la première offre disponible.
            </p>
            <div className="adm-actions" style={{ marginTop: "1.25rem" }}>
              <button type="button" className="lt-bouton lt-bouton-secondaire" onClick={() => setASupprimer(null)}>
                Annuler
              </button>
              <button type="button" className="lt-bouton lt-bouton-principal" onClick={() => void supprimer(aSupprimer)}>
                Supprimer
              </button>
            </div>
          </div>
        </>
      )}
    </div>
  );
}
