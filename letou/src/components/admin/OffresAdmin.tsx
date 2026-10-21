"use client";

import { useState } from "react";
import { postJson } from "@/lib/client";
import { Choix } from "@/components/site/Choix";
import { Icone } from "@/components/site/Icone";
import { toast } from "@/components/site/Toasts";
import { type Niveau, NIVEAUX, NOM_NIVEAU as NOMS } from "@/lib/ai/models";

type Modele = { id: string; entree: number; sortie: number };
type Offre = {
  id: string;
  nom: string;
  modeles: Modele[];
  niveaux: Niveau[];
  niveauDefaut: Niveau | null;
  invite: boolean;
  actif: boolean;
  ordre: number;
};

const NOM_FOURNISSEUR = { openai: "OpenAI", gemini: "Google", anthropic: "Anthropic" } as const;
type Fournisseur = keyof typeof NOM_FOURNISSEUR;

/** Le fournisseur d'après le nom du modèle (même règle que le serveur). */
function fournisseurDe(id: string): Fournisseur | null {
  const n = id.trim().toLowerCase();
  if (/^(gpt|o\d|chatgpt)/.test(n)) return "openai";
  if (n.startsWith("gemini")) return "gemini";
  if (n.startsWith("claude")) return "anthropic";
  return null;
}

function vide(ordre: number): Offre {
  return { id: "", nom: "", modeles: [{ id: "", entree: 0, sortie: 0 }], niveaux: [...NIVEAUX], niveauDefaut: "medium", invite: false, actif: true, ordre };
}

/**
 * Les offres letou : notre nom, et les modèles réels écrits à la main (un nouveau modèle sort ? on l'écrit), essayés
 * dans l'ordre. Si le premier ne répond pas (pas de clé, crédit épuisé, panne), le suivant prend le relais.
 */
export function OffresAdmin({
  offres: depart,
  prixConnus,
  fournisseursActifs,
}: {
  offres: Offre[];
  prixConnus: Record<string, [number, number]>;
  fournisseursActifs: string[];
}) {
  const [offres, setOffres] = useState<Offre[]>(depart);
  const [aSupprimer, setASupprimer] = useState<Offre | null>(null);

  function ajouter() {
    setOffres((l) => [...l, vide(Math.max(0, ...l.map((o) => o.ordre)) + 1)]);
  }

  async function enregistrer(o: Offre, i: number) {
    const corps = {
      nom: o.nom,
      modeles: o.modeles.filter((m) => m.id.trim()),
      niveaux: o.niveaux,
      niveauDefaut: o.niveauDefaut,
      invite: o.invite,
      actif: o.actif,
      ordre: o.ordre,
    };
    try {
      const { offre } = o.id
        ? await postJson<{ offre: Offre }>(`/api/admin/offres/${o.id}`, corps, "PATCH")
        : await postJson<{ offre: Offre }>("/api/admin/offres", corps);
      // Une seule offre sert la discussion de l'accueil : on reflète le changement sur les autres.
      setOffres((l) =>
        l
          .map((x, k) => (k === i ? { ...x, id: offre.id, modeles: corps.modeles } : offre.invite ? { ...x, invite: false } : x))
          .sort((a, b) => a.ordre - b.ordre),
      );
      toast(`« ${o.nom} » est enregistrée.`);
    } catch (err) {
      toast((err as Error).message, "erreur");
    }
  }

  /** Un vrai petit appel au modèle, réglé comme pour les utilisateurs : sa réponse ou l'erreur du fournisseur. */
  async function tester(id: string, effort: Niveau | null) {
    if (!id.trim()) return;
    toast(`Test de ${id.trim()}…`);
    try {
      const r = await postJson<{ ok: boolean; texte?: string; raison?: string; reflexion?: boolean; ms: number }>("/api/admin/modeles/tester", { id, effort: effort ?? "low" });
      const s = (r.ms / 1000).toFixed(1).replace(".", ",");
      if (r.ok) toast(`${id.trim()} répond en ${s} s${r.reflexion ? " (avec sa réflexion)" : ""} : « ${r.texte} »`);
      else toast(`${id.trim()} ne répond pas : ${r.raison}`, "erreur");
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
          <p className="lt-texte" style={{ marginTop: "0.5rem", maxWidth: "44rem" }}>
            Chaque offre porte notre nom et une liste de modèles réels, que tu écris toi-même. letou essaie le premier ;
            s&apos;il ne répond pas (pas de clé, plus de crédit chez le fournisseur, panne), il passe au suivant. Les prix
            (en dollars par million de tokens) servent à décompter les crédits ; ceux des modèles connus se remplissent
            seuls.
          </p>
        </div>
        <button type="button" className="lt-bouton lt-bouton-principal" onClick={ajouter}>
          Nouvelle offre
        </button>
      </div>

      <div className="adm-liste">
        {offres.map((o, i) => {
          const maj = (p: Partial<Offre>) => setOffres((l) => l.map((x, k) => (k === i ? { ...x, ...p } : x)));
          const majModele = (j: number, p: Partial<Modele>) => maj({ modeles: o.modeles.map((m, k) => (k === j ? { ...m, ...p } : m)) });
          const deplacer = (j: number, sens: -1 | 1) => {
            const l = [...o.modeles];
            [l[j], l[j + sens]] = [l[j + sens], l[j]];
            maj({ modeles: l });
          };
          return (
            <div key={o.id || `nouvelle-${i}`} className="adm-carte" data-inactive={o.actif ? "non" : "oui"}>
              <div className="adm-ligne">
                <label className="adm-champ" style={{ flex: "1 1 14rem" }}>
                  <span>Nom de l&apos;offre</span>
                  <input value={o.nom} maxLength={40} placeholder="Ex. Conte" onChange={(e) => maj({ nom: e.target.value })} />
                </label>
                <label className="adm-champ" style={{ flex: "0 0 6rem" }}>
                  <span>Ordre</span>
                  <input type="number" min={0} max={999} value={o.ordre} onChange={(e) => maj({ ordre: Number(e.target.value) || 0 })} />
                </label>
              </div>

              <div className="adm-champ">
                <span>Modèles réels, essayés dans l&apos;ordre</span>
                <ol className="adm-modeles">
                  {o.modeles.map((m, j) => {
                    const f = fournisseurDe(m.id);
                    const actif = f ? fournisseursActifs.includes(f) : false;
                    return (
                      <li key={j}>
                        <span className="adm-modele-n">{j + 1}</span>
                        <input
                          className="adm-modele-id"
                          value={m.id}
                          placeholder="ex. gpt-6-luna"
                          spellCheck={false}
                          autoCapitalize="off"
                          onChange={(e) => {
                            const id = e.target.value.trim();
                            const prix = prixConnus[id];
                            majModele(j, { id: e.target.value, ...(prix && !m.entree && !m.sortie ? { entree: prix[0], sortie: prix[1] } : {}) });
                          }}
                        />
                        <span className="adm-fournisseur" data-etat={!m.id.trim() ? "vide" : !f ? "inconnu" : actif ? "ok" : "sans-cle"}>
                          {!m.id.trim() ? "" : !f ? "Inconnu" : `${NOM_FOURNISSEUR[f]}${actif ? "" : " · pas de clé"}`}
                        </span>
                        <label className="adm-prix" title="Prix en dollars par million de tokens en entrée">
                          <span>Entrée $</span>
                          <input type="number" min={0} step={0.01} value={m.entree} onChange={(e) => majModele(j, { entree: Number(e.target.value) || 0 })} />
                        </label>
                        <label className="adm-prix" title="Prix en dollars par million de tokens en sortie">
                          <span>Sortie $</span>
                          <input type="number" min={0} step={0.01} value={m.sortie} onChange={(e) => majModele(j, { sortie: Number(e.target.value) || 0 })} />
                        </label>
                        <span className="adm-modele-actions">
                          <button type="button" className="adm-tester" disabled={!f} onClick={() => void tester(m.id, o.niveauDefaut)}>
                            Tester
                          </button>
                          <button type="button" aria-label="Monter" disabled={j === 0} onClick={() => deplacer(j, -1)}>
                            ↑
                          </button>
                          <button type="button" aria-label="Descendre" disabled={j === o.modeles.length - 1} onClick={() => deplacer(j, 1)}>
                            ↓
                          </button>
                          <button type="button" aria-label="Retirer" disabled={o.modeles.length === 1} onClick={() => maj({ modeles: o.modeles.filter((_, k) => k !== j) })}>
                            <Icone nom="croix" />
                          </button>
                        </span>
                      </li>
                    );
                  })}
                </ol>
                {o.modeles.length < 8 && (
                  <button type="button" className="adm-ajout" onClick={() => maj({ modeles: [...o.modeles, { id: "", entree: 0, sortie: 0 }] })}>
                    <Icone nom="plus" /> Ajouter un modèle de repli
                  </button>
                )}
              </div>

              <div className="adm-champ">
                <span>Effort proposé (GPT, Claude et Gemini 3 et plus ; Ultra code = effort maximal et la plus longue réponse)</span>
                <div className="adm-puces">
                  {NIVEAUX.map((n) => {
                    const on = o.niveaux.includes(n);
                    return (
                      <button
                        key={n}
                        type="button"
                        className="adm-puce"
                        data-on={on ? "oui" : "non"}
                        onClick={() => {
                          const niveaux = on
                            ? o.niveaux.filter((x) => x !== n)
                            : [...o.niveaux, n].sort((a, b) => NIVEAUX.indexOf(a) - NIVEAUX.indexOf(b));
                          maj({ niveaux, niveauDefaut: niveaux.includes(o.niveauDefaut as Niveau) ? o.niveauDefaut : (niveaux[0] ?? null) });
                        }}
                      >
                        {NOMS[n]}
                        {o.niveauDefaut === n && " · par défaut"}
                      </button>
                    );
                  })}
                </div>
              </div>

              <div className="adm-ligne adm-bas">
                <div className="adm-bascules">
                  <button type="button" className="adm-bascule" data-on={o.actif ? "oui" : "non"} onClick={() => maj({ actif: !o.actif })}>
                    <i aria-hidden="true" /> Active
                  </button>
                  <button type="button" className="adm-bascule" data-on={o.invite ? "oui" : "non"} onClick={() => maj({ invite: !o.invite })}>
                    <i aria-hidden="true" /> Discussion de l&apos;accueil
                  </button>
                  {o.niveaux.length > 1 && (
                    <Choix
                      valeur={o.niveauDefaut}
                      titre="Effort par défaut"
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
                  <button
                    type="button"
                    className="lt-bouton lt-bouton-principal"
                    onClick={() => void enregistrer(o, i)}
                    disabled={!o.nom.trim() || !o.modeles.some((m) => m.id.trim())}
                  >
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
