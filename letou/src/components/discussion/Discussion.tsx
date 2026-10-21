"use client";

import Link from "next/link";
import { useCallback, useEffect, useRef, useState } from "react";
import { Icone } from "@/components/site/Icone";
import { LetouO } from "@/components/site/LetouO";
import { Saisie } from "@/components/site/Saisie";
import type { Niveau } from "@/lib/ai/models";
import { type PieceJointe, prendreDepart, voirDepart } from "@/lib/discussion";
import { markdown } from "@/lib/markdown";

/**
 * La page de discussion avec letou (21 oct. 2026), au design de la page letou de Tchin : plein écran, ni pied de page
 * ni barre latérale. En haut le retour à l'accueil, au centre le titre, à droite « Nouvelle discussion ».
 * La réponse s'écrit au fil de l'eau (lettre après lettre, sans attendre la fin) ; la réflexion de letou se voit
 * (« letou réfléchit… »), son détail seulement pour un compte connecté. L'historique vit dans l'onglet (sessionStorage).
 */

type Etat = "attente" | "pense" | "ecrit" | "fini" | "erreur";
type Msg = {
  id: string;
  role: "user" | "assistant";
  content: string;
  pieces?: { nom: string; type: string; apercu?: string }[];
  etat?: Etat;
  reflexion?: string;
  pense?: boolean;
  /** Secondes de réflexion avant le premier mot. */
  duree?: number;
  erreur?: string;
};
type Envoi = { pieces: PieceJointe[]; effort: Niveau };

const CLE = "letou_discussion";
const IDEES = [
  { titre: "Idées", texte: "Trouver un nom pour ma boutique", demande: "Aide-moi à trouver un nom pour ma boutique. Pose-moi d'abord 2 questions." },
  { titre: "Texte", texte: "Écrire la description de mon activité", demande: "Écris une courte description de mon activité pour mon futur site." },
  { titre: "Clients", texte: "Attirer plus de clients", demande: "Comment attirer plus de clients dans mon commerce, avec un petit budget ?" },
  { titre: "En ligne", texte: "Vendre avec Mobile Money", demande: "Comment vendre en ligne et me faire payer par Mobile Money ?" },
];

const nouvelId = () => Math.random().toString(36).slice(2, 10);

/** Pendant l'écriture, un « ** » ou un « ` » encore ouvert ne s'affiche pas tel quel (il se fermera plus loin). */
function enCoursDEcriture(t: string) {
  if ((t.match(/\*\*/g) ?? []).length % 2) t = t.replace(/\*\*(?![\s\S]*\*\*)/, "");
  if ((t.match(/`/g) ?? []).length % 2) t = t.replace(/`(?![\s\S]*`)/, "");
  return t;
}

/** La discussion gardée dans l'onglet (sans les fichiers joints). */
function lireGarde(): Msg[] {
  try {
    const garde = JSON.parse(sessionStorage.getItem(CLE) ?? "[]") as Msg[];
    return Array.isArray(garde) ? garde.filter((m) => m.content).map((m) => ({ ...m, etat: m.role === "assistant" ? "fini" : undefined })) : [];
  } catch {
    return [];
  }
}

// Rendue seulement dans le navigateur (DiscussionPage) : elle lit l'onglet dès le départ.
export function Discussion({ connecte, prenom }: { connecte: boolean; prenom: string | null }) {
  // Un message venu de l'accueil ouvre une nouvelle discussion ; sinon on reprend celle de l'onglet.
  const [messages, setMessages] = useState<Msg[]>(() => (voirDepart() ? [] : lireGarde()));
  const [enCours, setEnCours] = useState(false);
  // Lettres déjà affichées de la réponse en cours (une discussion reprise s'affiche d'un coup).
  const [vu, setVu] = useState(() => (voirDepart() ? 0 : Number.MAX_SAFE_INTEGER));
  const [ouvert, setOuvert] = useState<string | null>(null); // la réflexion dépliée
  const fil = useRef<HTMLDivElement>(null);
  const collerEnBas = useRef(true);
  const arret = useRef<AbortController | null>(null);
  const dernierEnvoi = useRef<Envoi | null>(null);
  const demarre = useRef(false);

  // ---------------------------------------------------------------- l'envoi
  const envoyer = useCallback(
    async (texte: string, pieces: PieceJointe[], effort: Niveau, avant: Msg[]) => {
      const contenu = texte || "Regarde ce que je t'envoie et dis-moi ce que tu en penses.";
      const moi: Msg = { id: nouvelId(), role: "user", content: contenu, pieces: pieces.map((p) => ({ nom: p.nom, type: p.type, apercu: p.apercu })) };
      const lui: Msg = { id: nouvelId(), role: "assistant", content: "", etat: "attente", reflexion: "" };
      const historique = [...avant.filter((m) => m.content && m.etat !== "erreur"), moi];
      dernierEnvoi.current = { pieces, effort };
      collerEnBas.current = true;
      setMessages([...avant, moi, lui]);
      setVu(0);
      setEnCours(true);

      const maj = (p: Partial<Msg> | ((m: Msg) => Partial<Msg>)) =>
        setMessages((l) => l.map((m) => (m.id === lui.id ? { ...m, ...(typeof p === "function" ? p(m) : p) } : m)));
      const debut = Date.now();
      const controle = new AbortController();
      arret.current = controle;

      try {
        const res = await fetch("/api/discussion", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          signal: controle.signal,
          body: JSON.stringify({
            messages: historique.slice(-40).map((m) => ({ role: m.role, content: m.content })),
            pieces: pieces.map((p) => ({ type: p.type, nom: p.nom, data: p.data })),
            effort,
          }),
        });
        if (!res.ok || !res.body) {
          const d = (await res.json().catch(() => ({}))) as { error?: string };
          throw new Error(d.error ?? "letou est très demandé en ce moment. Réessaie dans un instant.");
        }
        const lecteur = res.body.getReader();
        const dec = new TextDecoder();
        let reste = "";
        let ecrit = false;
        for (;;) {
          const { done, value } = await lecteur.read();
          if (done) break;
          reste += dec.decode(value, { stream: true });
          const lignes = reste.split("\n");
          reste = lignes.pop() ?? "";
          for (const l of lignes) {
            if (!l.trim()) continue;
            const ev = JSON.parse(l) as { t: string; x?: string };
            if (ev.t === "r") {
              maj((m) => ({ etat: "pense", pense: true, reflexion: (m.reflexion ?? "") + (ev.x ?? "") }));
            } else if (ev.t === "x" && ev.x) {
              const premier = !ecrit;
              ecrit = true;
              maj((m) => ({ etat: "ecrit", content: m.content + ev.x, ...(premier && m.pense ? { duree: Math.max(1, Math.round((Date.now() - debut) / 1000)) } : {}) }));
            } else if (ev.t === "err") {
              maj({ etat: "erreur", erreur: ev.x });
            }
          }
        }
        maj((m) => (m.etat === "erreur" ? {} : m.content ? { etat: "fini" } : { etat: "erreur", erreur: "letou n'a rien répondu. Réessaie." }));
      } catch (err) {
        if (controle.signal.aborted) maj((m) => ({ etat: m.content ? "fini" : "erreur", erreur: m.content ? undefined : "Tu as arrêté la réponse." }));
        else maj({ etat: "erreur", erreur: (err as Error).message || "letou ne répond pas pour le moment." });
      } finally {
        arret.current = null;
        setEnCours(false);
      }
    },
    [],
  );

  // ---------------------------------------------------------------- au démarrage
  useEffect(() => {
    if (demarre.current) return;
    demarre.current = true;
    const depart = prendreDepart();
    // Le message de l'accueil part juste après le premier affichage de la page.
    if (depart) queueMicrotask(() => void envoyer(depart.texte, depart.pieces, depart.effort, []));
  }, [envoyer]);

  // On garde la discussion dans l'onglet (sans les fichiers joints), une fois la réponse finie.
  useEffect(() => {
    if (enCours) return;
    try {
      const propres = messages.filter((m) => m.etat !== "erreur").map((m) => ({ ...m, pieces: m.pieces?.map((p) => ({ nom: p.nom, type: p.type })) }));
      sessionStorage.setItem(CLE, JSON.stringify(propres.slice(-40)));
    } catch {
      // stockage plein ou indisponible
    }
  }, [messages, enCours]);

  // ---------------------------------------------------------------- l'écriture au fil de l'eau
  const derniere = messages.at(-1);
  const total = derniere?.role === "assistant" ? derniere.content.length : 0;
  useEffect(() => {
    if (vu >= total) return;
    // Plus il reste de texte en retard, plus on écrit vite : la réponse suit le modèle sans à-coups.
    const t = requestAnimationFrame(() => setVu((v) => Math.min(total, v + Math.max(1, Math.ceil((total - v) / 14)))));
    return () => cancelAnimationFrame(t);
  }, [vu, total]);

  // Le fil descend tout seul, sauf si on est remonté lire plus haut.
  useEffect(() => {
    const z = fil.current;
    if (z && collerEnBas.current) z.scrollTop = z.scrollHeight;
  }, [messages, vu]);

  function nouvelle() {
    arret.current?.abort();
    setMessages([]);
    setVu(0);
    try {
      sessionStorage.removeItem(CLE);
    } catch {
      // indisponible
    }
  }

  function reessayer() {
    const i = messages.findLastIndex((m) => m.role === "user");
    if (i < 0 || enCours) return;
    const e = dernierEnvoi.current ?? { pieces: [], effort: "low" as Niveau };
    void envoyer(messages[i].content, e.pieces, e.effort, messages.slice(0, i));
  }

  const ecrit = (m: Msg, i: number) => (i === messages.length - 1 && m.role === "assistant" && vu < m.content.length ? enCoursDEcriture(m.content.slice(0, vu)) : m.content);
  const enTrainDEcrire = (m: Msg, i: number) => i === messages.length - 1 && (m.etat === "ecrit" || (m.etat === "fini" && vu < m.content.length));
  const bonjour = `${new Date().getHours() < 18 ? "Bonjour" : "Bonsoir"}${prenom ? ` ${prenom}` : ""}`;

  return (
    <div className="dc">
      {/* ===== En-tête ===== */}
      <header className="dc-tete">
        <div className="dc-col">
          <Link href="/" className="dc-rond" aria-label="Retour à l'accueil">
            <Icone nom="chevron" className="dc-retour" />
          </Link>
          <p className="dc-titre-page">
            <span>letou</span>
            Discussion libre
          </p>
          <div className="dc-tete-droite">
            {messages.length > 0 && (
              <button type="button" className="dc-rond" onClick={nouvelle} aria-label="Nouvelle discussion" title="Nouvelle discussion">
                <Icone nom="nouveau" />
              </button>
            )}
            {!connecte && (
              <Link href="/connexion" className="dc-connexion">
                Connexion
              </Link>
            )}
          </div>
        </div>
      </header>

      {/* ===== Le fil ===== */}
      <div
        className="dc-fil"
        ref={fil}
        onScroll={(e) => {
          const z = e.currentTarget;
          collerEnBas.current = z.scrollHeight - z.scrollTop - z.clientHeight < 80;
        }}
      >
        <div className="dc-col dc-col-fil" aria-live="polite">
          {messages.length === 0 && (
            <div className="dc-accueil">
              <LetouO etat="salut" taille={6} />
              <h1>{bonjour}</h1>
              <p>Je suis letou. Pose-moi tes questions : des idées, des textes, des conseils pour ton activité.</p>
              <div className="dc-idees">
                {IDEES.map((x) => (
                  <button key={x.titre} type="button" className="dc-idee" onClick={() => void envoyer(x.demande, [], "low", [])}>
                    <b>{x.titre}</b>
                    {x.texte}
                  </button>
                ))}
              </div>
            </div>
          )}

          {messages.map((m, i) =>
            m.role === "user" ? (
              <div key={m.id} className="dc-msg dc-msg-moi">
                <div className="dc-moi">
                  {m.pieces && m.pieces.length > 0 && (
                    <div className="dc-pieces">
                      {m.pieces.map((p, k) =>
                        p.apercu ? (
                          // eslint-disable-next-line @next/next/no-img-element
                          <img key={k} src={p.apercu} alt={p.nom} className="dc-vignette" />
                        ) : (
                          <span key={k} className="dc-pj">
                            <i>{p.type === "application/pdf" ? "PDF" : "IMG"}</i>
                            <span>{p.nom}</span>
                          </span>
                        ),
                      )}
                    </div>
                  )}
                  <div className="dc-bulle">{m.content}</div>
                </div>
              </div>
            ) : (
              <div key={m.id} className="dc-msg">
                <span className="dc-avatar" aria-hidden="true">
                  {i === messages.length - 1 ? (
                    <LetouO
                      etat={m.etat === "erreur" ? "erreur" : m.etat === "attente" || m.etat === "pense" ? "reflexion" : enTrainDEcrire(m, i) ? "ecrit" : "repos"}
                      taille={2}
                    />
                  ) : (
                    // eslint-disable-next-line @next/next/no-img-element
                    <img src="/kit/letou_symbole.svg" alt="" width={28} height={28} />
                  )}
                </span>
                <div className="dc-corps">
                  {/* La réflexion : « letou réfléchit… », puis « Réflexion · 4 s » qu'on déplie (le détail, connecté). */}
                  {(m.etat === "attente" || m.pense) && (
                    <div className="dc-reflexion">
                      <button
                        type="button"
                        className="dc-reflexion-bouton"
                        aria-expanded={ouvert === m.id}
                        disabled={m.etat === "attente"}
                        onClick={() => setOuvert((o) => (o === m.id ? null : m.id))}
                      >
                        {m.etat === "attente" || m.etat === "pense" ? (
                          <span className="dc-pense">letou réfléchit…</span>
                        ) : (
                          <span>Réflexion{m.duree ? ` · ${m.duree} s` : ""}</span>
                        )}
                        {m.etat !== "attente" && <Icone nom="chevron" />}
                      </button>
                      {ouvert === m.id &&
                        (connecte ? (
                          <div
                            className="dc-reflexion-detail dc-texte"
                            dangerouslySetInnerHTML={{ __html: markdown(m.reflexion?.trim() || "letou a réfléchi sans laisser de notes.") }}
                          />
                        ) : (
                          <p className="dc-reflexion-verrou">
                            <Icone nom="cadenas" />
                            <span>
                              Le détail de ma réflexion est réservé aux comptes.{" "}
                              <Link href="/connexion" className="lt-lien">
                                Connecte-toi
                              </Link>{" "}
                              (gratuit, avec ton compte Tchin).
                            </span>
                          </p>
                        ))}
                    </div>
                  )}

                  {m.content && (
                    <div
                      className={`dc-texte${enTrainDEcrire(m, i) ? " dc-curseur" : ""}`}
                      dangerouslySetInnerHTML={{ __html: markdown(ecrit(m, i)) }}
                    />
                  )}

                  {m.etat === "erreur" && (
                    <div className="dc-erreur" role="alert">
                      <p>{m.erreur}</p>
                      {i === messages.length - 1 && !enCours && (
                        <button type="button" onClick={reessayer}>
                          Réessayer
                        </button>
                      )}
                    </div>
                  )}
                </div>
              </div>
            ),
          )}
        </div>
      </div>

      {/* ===== La zone de saisie ===== */}
      <footer className="dc-pied">
        <div className="dc-col">
          <Saisie
            connecte={connecte}
            focus
            lignes={1}
            placeholder="Écris à letou…"
            occupe={enCours}
            surArret={() => arret.current?.abort()}
            onEnvoyer={(texte, pieces, effort) => {
              if (enCours) return false;
              void envoyer(texte, pieces, effort, messages);
            }}
          />
          <p className="dc-note">letou peut se tromper : vérifie les informations importantes.</p>
        </div>
      </footer>
    </div>
  );
}
