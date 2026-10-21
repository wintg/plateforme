"use client";

import { useState } from "react";
import { Icone } from "@/components/site/Icone";
import { toast } from "@/components/site/Toasts";
import { postJson } from "@/lib/client";
import { STATUTS, type Statut } from "@/lib/communaute";

type Evenement = { id: string; titre: string; description: string; date: string; lieu: string; enLigne: boolean; lien: string | null; actif: boolean };
type Candidature = { id: string; nom: string; email: string; telephone: string; pays: string; ville: string; profil: string; motivation: string; lien: string | null; statut: string; createdAt: string };

// La date de l'événement, à l'heure de Lomé (UTC), pour le champ « date et heure ».
const versChamp = (iso: string) => iso.slice(0, 16);
const versIso = (champ: string) => (champ ? new Date(`${champ}:00Z`).toISOString() : "");
const affiche = new Intl.DateTimeFormat("fr-FR", { dateStyle: "full", timeStyle: "short", timeZone: "Africa/Lome" });
const court = new Intl.DateTimeFormat("fr-FR", { dateStyle: "medium", timeStyle: "short", timeZone: "Africa/Lome" });

function vide(): Evenement {
  return { id: "", titre: "", description: "", date: "", lieu: "Lomé, Togo", enLigne: false, lien: "", actif: true };
}

/** Admin de la communauté : créer les événements (montrés sur /communaute) et lire les candidatures d'ambassadeurs. */
export function CommunauteAdmin({ evenements: depart, candidatures: candDepart }: { evenements: Evenement[]; candidatures: Candidature[] }) {
  const [evenements, setEvenements] = useState(depart);
  const [edition, setEdition] = useState<Evenement | null>(null);
  const [aSupprimer, setASupprimer] = useState<Evenement | null>(null);
  const [candidatures, setCandidatures] = useState(candDepart);
  const [ouverte, setOuverte] = useState<string | null>(null);
  const [envoi, setEnvoi] = useState(false);

  async function enregistrer() {
    if (!edition) return;
    setEnvoi(true);
    const corps = {
      titre: edition.titre,
      description: edition.description,
      date: edition.date,
      lieu: edition.enLigne ? "" : edition.lieu,
      enLigne: edition.enLigne,
      lien: edition.lien || null,
      actif: edition.actif,
    };
    try {
      const { evenement } = edition.id
        ? await postJson<{ evenement: Evenement }>(`/api/admin/evenements/${edition.id}`, { ...corps, date: versIso(edition.date) }, "PATCH")
        : await postJson<{ evenement: Evenement }>("/api/admin/evenements", { ...corps, date: versIso(edition.date) });
      setEvenements((l) => [evenement, ...l.filter((x) => x.id !== evenement.id)].sort((a, b) => b.date.localeCompare(a.date)));
      setEdition(null);
      toast(`« ${evenement.titre} » est enregistré.`);
    } catch (err) {
      toast((err as Error).message, "erreur");
    } finally {
      setEnvoi(false);
    }
  }

  async function supprimer(e: Evenement) {
    setASupprimer(null);
    try {
      await postJson(`/api/admin/evenements/${e.id}`, {}, "DELETE");
      setEvenements((l) => l.filter((x) => x.id !== e.id));
      toast(`« ${e.titre} » est supprimé.`);
    } catch (err) {
      toast((err as Error).message, "erreur");
    }
  }

  async function statut(c: Candidature, s: Statut) {
    try {
      await postJson(`/api/admin/ambassadeurs/${c.id}`, { statut: s }, "PATCH");
      setCandidatures((l) => l.map((x) => (x.id === c.id ? { ...x, statut: s } : x)));
      toast(`Candidature de ${c.nom} : ${STATUTS[s].toLowerCase()}.`);
    } catch (err) {
      toast((err as Error).message, "erreur");
    }
  }

  const maintenant = new Date().toISOString();
  const nouvelles = candidatures.filter((c) => c.statut === "nouveau").length;

  return (
    <div className="adm">
      <div className="adm-tete">
        <div>
          <p className="lt-label">Admin</p>
          <h1 className="lt-titre lt-titre-2">La communauté</h1>
          <p className="lt-texte" style={{ marginTop: "0.5rem", maxWidth: "44rem" }}>
            Les événements actifs et à venir s&apos;affichent sur la page Communauté (les 6 prochains). Le bouton « Je m&apos;inscris » mène
            au lien de l&apos;événement, sinon à event.wintg.group. Les liens des réseaux se règlent dans l&apos;onglet Pied de page.
          </p>
        </div>
        <button type="button" className="lt-bouton lt-bouton-principal" onClick={() => setEdition(vide())}>
          Nouvel événement
        </button>
      </div>

      {/* ---------- Les événements ---------- */}
      <section className="adm-carte">
        <h2 className="lt-titre lt-titre-3">Événements ({evenements.length})</h2>
        {evenements.length === 0 ? (
          <p className="lt-texte">Aucun événement pour le moment. Crée le premier avec « Nouvel événement ».</p>
        ) : (
          <ul className="cma-liste">
            {evenements.map((e) => (
              <li key={e.id} className="cma-ligne" data-passe={e.date < maintenant ? "oui" : "non"}>
                <div>
                  <b>{e.titre}</b>
                  <span>
                    {affiche.format(new Date(e.date))} · {e.enLigne ? "En ligne" : e.lieu || "Lieu à venir"}
                    {!e.actif && " · masqué"}
                    {e.date < maintenant && " · passé"}
                  </span>
                </div>
                <div className="adm-actions">
                  <button type="button" className="lt-bouton lt-bouton-secondaire" onClick={() => setEdition({ ...e, date: versChamp(e.date), lien: e.lien ?? "" })}>
                    Modifier
                  </button>
                  <button type="button" className="lt-bouton lt-bouton-secondaire" onClick={() => setASupprimer(e)}>
                    Supprimer
                  </button>
                </div>
              </li>
            ))}
          </ul>
        )}
      </section>

      {/* ---------- Les candidatures d'ambassadeurs ---------- */}
      <section className="adm-carte" style={{ marginTop: "1rem" }}>
        <h2 className="lt-titre lt-titre-3">
          Candidatures d&apos;ambassadeurs ({candidatures.length}
          {nouvelles > 0 ? `, ${nouvelles} nouvelle${nouvelles > 1 ? "s" : ""}` : ""})
        </h2>
        {candidatures.length === 0 ? (
          <p className="lt-texte">Pas encore de candidature. Elles arrivent par le formulaire de la page Communauté.</p>
        ) : (
          <ul className="cma-liste">
            {candidatures.map((c) => (
              <li key={c.id} className="cma-cand" data-statut={c.statut}>
                <button type="button" className="cma-cand-tete" aria-expanded={ouverte === c.id} onClick={() => setOuverte((o) => (o === c.id ? null : c.id))}>
                  <span className="cma-pastille">{STATUTS[c.statut as Statut] ?? c.statut}</span>
                  <b>{c.nom}</b>
                  <span>
                    {c.profil} · {c.ville}, {c.pays} · {court.format(new Date(c.createdAt))}
                  </span>
                  <Icone nom="chevron" />
                </button>
                {ouverte === c.id && (
                  <div className="cma-cand-corps">
                    <p className="cma-motivation">{c.motivation}</p>
                    <p className="cma-contacts">
                      <a href={`mailto:${c.email}`}>{c.email}</a>
                      <a href={`https://wa.me/${c.telephone.replace(/\D/g, "")}`} target="_blank" rel="noopener">
                        WhatsApp {c.telephone}
                      </a>
                      {c.lien && (
                        <a href={c.lien} target="_blank" rel="noopener noreferrer">
                          {c.lien.replace(/^https?:\/\//, "")}
                        </a>
                      )}
                    </p>
                    <div className="adm-actions" style={{ justifyContent: "flex-start" }}>
                      <button type="button" className="lt-bouton lt-bouton-principal" disabled={c.statut === "accepte"} onClick={() => void statut(c, "accepte")}>
                        Accepter
                      </button>
                      <button type="button" className="lt-bouton lt-bouton-secondaire" disabled={c.statut === "refuse"} onClick={() => void statut(c, "refuse")}>
                        Refuser
                      </button>
                    </div>
                  </div>
                )}
              </li>
            ))}
          </ul>
        )}
      </section>

      {/* ---------- Créer / modifier un événement ---------- */}
      {edition && (
        <>
          <div className="cv-fond" onClick={() => setEdition(null)} aria-hidden="true" />
          <div className="adm-modale cma-modale" role="dialog" aria-label={edition.id ? "Modifier l'événement" : "Nouvel événement"}>
            <p className="lt-titre lt-titre-3">{edition.id ? "Modifier l'événement" : "Nouvel événement"}</p>
            <div className="cma-form">
              <label className="adm-champ">
                <span>Titre</span>
                <input value={edition.titre} maxLength={120} placeholder="Atelier : ton site en une soirée" onChange={(e) => setEdition({ ...edition, titre: e.target.value })} />
              </label>
              <label className="adm-champ">
                <span>Date et heure (heure de Lomé)</span>
                <input type="datetime-local" value={edition.date} onChange={(e) => setEdition({ ...edition, date: e.target.value })} />
              </label>
              <div className="adm-bascules">
                <button type="button" className="adm-bascule" data-on={edition.enLigne ? "oui" : "non"} onClick={() => setEdition({ ...edition, enLigne: !edition.enLigne })}>
                  <i aria-hidden="true" /> En ligne
                </button>
                <button type="button" className="adm-bascule" data-on={edition.actif ? "oui" : "non"} onClick={() => setEdition({ ...edition, actif: !edition.actif })}>
                  <i aria-hidden="true" /> Visible sur le site
                </button>
              </div>
              {!edition.enLigne && (
                <label className="adm-champ">
                  <span>Lieu</span>
                  <input value={edition.lieu} maxLength={80} placeholder="Lomé, Togo" onChange={(e) => setEdition({ ...edition, lieu: e.target.value })} />
                </label>
              )}
              <label className="adm-champ">
                <span>Lien d&apos;inscription (facultatif)</span>
                <input value={edition.lien ?? ""} maxLength={300} placeholder="https://event.wintg.group/…" onChange={(e) => setEdition({ ...edition, lien: e.target.value })} />
              </label>
              <label className="adm-champ">
                <span>Description courte (facultatif)</span>
                <textarea rows={3} maxLength={600} value={edition.description} onChange={(e) => setEdition({ ...edition, description: e.target.value })} />
              </label>
            </div>
            <div className="adm-actions" style={{ marginTop: "1.25rem" }}>
              <button type="button" className="lt-bouton lt-bouton-secondaire" onClick={() => setEdition(null)}>
                Annuler
              </button>
              <button type="button" className="lt-bouton lt-bouton-principal" disabled={envoi || !edition.titre.trim() || !edition.date} onClick={() => void enregistrer()}>
                Enregistrer
              </button>
            </div>
          </div>
        </>
      )}

      {aSupprimer && (
        <>
          <div className="cv-fond" onClick={() => setASupprimer(null)} aria-hidden="true" />
          <div className="adm-modale" role="dialog" aria-label="Supprimer l'événement">
            <p className="lt-titre lt-titre-3">Supprimer « {aSupprimer.titre} » ?</p>
            <p className="lt-texte" style={{ marginTop: "0.5rem" }}>
              Il disparaît de la page Communauté. Pour seulement le cacher, modifie-le et coupe « Visible sur le site ».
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
