"use client";

import { useCallback, useEffect, useRef, useState } from "react";
import { postJson } from "@/lib/client";
import { Icone } from "./Icone";
import { type EtatO, LetouO } from "./LetouO";

/**
 * Connexion / Inscription, en conversation avec letou (charte : la question dans une bulle, la réponse
 * de letou posée sur le fond, précédée du symbole). Bulle sous l'en-tête sur ordinateur, feuille qui
 * flotte en bas sur téléphone.
 *
 * 1. letou va voir chez Tchin si la session est déjà ouverte (tchin.tech/sso) : si oui, on arrive
 *    directement dans le tableau de bord ; sinon Tchin nous renvoie sur /?connexion=email.
 * 2. Adresse, puis code à six chiffres (e-mail aux couleurs de letou, envoyé par Tchin). Le compte
 *    Tchin se crée s'il n'existait pas, puis on passe par tchin.tech pour y ouvrir aussi la session.
 */

const EVENEMENT = "letou:connexion";
const MEMOIRE = "letou_connexion";
const QUINZE_MINUTES = 15 * 60 * 1000;

/** Ouvre la conversation de connexion depuis n'importe quel bouton de la page. */
export function ouvrirConnexion() {
  window.dispatchEvent(new Event(EVENEMENT));
}

type Etape = "verification" | "email" | "code" | "fini";
type Message = { id: number; de: "letou" | "moi"; texte: React.ReactNode; code?: boolean };
type Memoire = { etape: "email" | "code"; email: string; renvoi: number; tchinVu: boolean; quand: number };

function lireMemoire(): Partial<Memoire> {
  try {
    const m = JSON.parse(sessionStorage.getItem(MEMOIRE) ?? "null") as Memoire | null;
    return m && Date.now() - m.quand < QUINZE_MINUTES ? m : {};
  } catch {
    return {};
  }
}

function ecrireMemoire(m: Omit<Memoire, "quand"> | null) {
  try {
    if (m) sessionStorage.setItem(MEMOIRE, JSON.stringify({ ...m, quand: Date.now() }));
    else sessionStorage.removeItem(MEMOIRE);
  } catch {
    /* navigation privée : on fait sans */
  }
}

/** a•••@gmail.com : assez pour se reconnaître, pas pour être lu par-dessus l'épaule. */
function masquer(email: string) {
  const [nom, domaine] = email.split("@");
  return `${nom.slice(0, Math.min(3, Math.max(1, nom.length - 2)))}•••@${domaine}`;
}

export function Connexion({ depart, erreur }: { depart: "email" | null; erreur: string | null }) {
  const [ouvert, setOuvert] = useState(false);
  const [forme, setForme] = useState<"bulle" | "feuille">("feuille");
  const [haut, setHaut] = useState<number | null>(null);
  const [etape, setEtape] = useState<Etape>("email");
  const [messages, setMessages] = useState<Message[]>([]);
  const [ecrit, setEcrit] = useState(false);
  const [humeur, setHumeur] = useState<EtatO | null>(null);
  const [email, setEmail] = useState("");
  const [code, setCode] = useState("");
  const [occupe, setOccupe] = useState(false);
  const [renvoi, setRenvoi] = useState(0);
  const [maintenant, setMaintenant] = useState(() => Date.now());
  const champ = useRef<HTMLInputElement>(null);
  const fil = useRef<HTMLDivElement>(null);
  const boite = useRef<HTMLDivElement>(null);
  const suivant = useRef(0);

  const dire = useCallback((de: Message["de"], texte: React.ReactNode, code = false) => {
    setMessages((m) => [...m, { id: ++suivant.current, de, texte, code }]);
  }, []);

  /** letou « écrit » un court instant avant de répondre : la réponse arrive comme dans une discussion. */
  const repondre = useCallback(
    (texte: React.ReactNode, delai = 650) =>
      new Promise<void>((fin) => {
        setEcrit(true);
        setTimeout(() => {
          setEcrit(false);
          dire("letou", texte);
          fin();
        }, delai);
      }),
    [dire],
  );

  const demanderAdresse = useCallback(
    (tchinVu: boolean, emailConnu = "") => {
      setEtape("email");
      setEmail(emailConnu);
      setMessages([]);
      dire(
        "letou",
        tchinVu ? (
          <>Tu n&apos;es pas encore connecté à Tchin. Donne-moi ton adresse e-mail : je t&apos;envoie un code à 6 chiffres.</>
        ) : (
          <>Salut. Donne-moi ton adresse e-mail : je t&apos;envoie un code à 6 chiffres.</>
        ),
      );
      dire(
        "letou",
        <>Pas encore de compte ? Il se crée tout seul. Ton compte letou est ton compte Tchin, le même partout chez Wintg.</>,
      );
    },
    [dire],
  );

  const ouvrir = useCallback(() => {
    setForme(window.matchMedia("(min-width: 1024px)").matches ? "bulle" : "feuille");
    // La bulle se pose sous l'en-tête, où qu'il soit (la bannière de test le pousse vers le bas).
    // L'en-tête part quand on descend : la bulle reste alors en haut de l'écran.
    const bas = document.querySelector(".lt-entete")?.getBoundingClientRect().bottom;
    setHaut(bas === undefined ? null : Math.max(bas, 20));
    setOuvert(true);
    setHumeur(null);
    const m = lireMemoire();

    if (m.etape === "code" && m.email) {
      setMessages([]);
      setEmail(m.email);
      setRenvoi(m.renvoi ?? 0);
      setEtape("code");
      dire("letou", <>Je t&apos;ai envoyé un code à <strong>{masquer(m.email)}</strong>. Tape les 6 chiffres.</>);
      return;
    }
    if (m.tchinVu) {
      demanderAdresse(true, m.email ?? "");
      return;
    }

    // Première ouverture : on va voir chez Tchin si la session est déjà ouverte.
    setEtape("verification");
    setMessages([]);
    dire("letou", <>Salut. Je regarde si tu es déjà connecté à Tchin.</>);
    setEcrit(true);
  }, [demanderAdresse, dire]);

  const fermer = useCallback(() => setOuvert(false), []);

  // Les boutons de la page ouvrent la conversation par un événement.
  useEffect(() => {
    window.addEventListener(EVENEMENT, ouvrir);
    return () => window.removeEventListener(EVENEMENT, ouvrir);
  }, [ouvrir]);

  // Retour de Tchin sans session (/?connexion=email) : on ouvre directement à l'adresse.
  useEffect(() => {
    if (!depart) return;
    ecrireMemoire({ etape: "email", email: "", renvoi: 0, tchinVu: true });
    const url = new URL(window.location.href);
    url.searchParams.delete("connexion");
    url.searchParams.delete("erreur");
    window.history.replaceState(null, "", url.pathname + url.search + url.hash);
    // L'ouverture attend la fin du rendu : setState dans un effet doit rester asynchrone.
    const t = setTimeout(() => {
      ouvrir();
      if (erreur) dire("letou", erreur);
    }, 0);
    return () => clearTimeout(t);
  }, [depart, erreur, ouvrir, dire]);

  // Vérification chez Tchin : un court instant pour lire, puis vraie navigation (route serveur).
  useEffect(() => {
    if (!ouvert || etape !== "verification") return;
    // /connexion/tchin est une route serveur qui redirige vers tchin.tech : vraie navigation.
    // eslint-disable-next-line @next/next/no-location-assign-relative-destination
    const t = setTimeout(() => window.location.assign("/connexion/tchin?depuis=accueil"), 1400);
    return () => clearTimeout(t);
  }, [ouvert, etape]);

  // Fermer : Échap, clic hors de la bulle. La feuille se ferme par le fond ou « Fermer ».
  useEffect(() => {
    if (!ouvert) return;
    const clavier = (e: KeyboardEvent) => e.key === "Escape" && fermer();
    const clic = (e: MouseEvent) => {
      const cible = e.target as HTMLElement;
      if (forme === "bulle" && boite.current && !boite.current.contains(cible) && !cible.closest("[data-ouvre-connexion]")) fermer();
    };
    window.addEventListener("keydown", clavier);
    document.addEventListener("mousedown", clic);
    if (forme === "feuille") document.body.style.overflow = "hidden";
    return () => {
      window.removeEventListener("keydown", clavier);
      document.removeEventListener("mousedown", clic);
      document.body.style.overflow = "";
    };
  }, [ouvert, forme, fermer]);

  useEffect(() => {
    fil.current?.scrollTo({ top: fil.current.scrollHeight, behavior: "smooth" });
  }, [messages, ecrit]);

  useEffect(() => {
    if (ouvert && (etape === "email" || etape === "code") && !occupe) champ.current?.focus({ preventScroll: true });
  }, [ouvert, etape, occupe]);

  // Le compte à rebours de « Renvoyer le code ».
  useEffect(() => {
    if (!ouvert || renvoi <= Date.now()) return;
    const t = setInterval(() => setMaintenant(Date.now()), 1000);
    return () => clearInterval(t);
  }, [ouvert, renvoi]);
  const attente = Math.max(0, Math.ceil((renvoi - maintenant) / 1000));

  // Pas de notification en haut de l'écran : letou le dit dans la conversation.
  function echec(message: string) {
    dire("letou", message);
    setHumeur("erreur");
    setTimeout(() => setHumeur(null), 1600);
  }

  async function envoyerCode(adresse: string, renvoyer = false) {
    setOccupe(true);
    if (!renvoyer) dire("moi", adresse);
    setEcrit(true);
    try {
      await postJson("/api/auth/tchin/code", { email: adresse });
      const fin = Date.now() + 30_000;
      setRenvoi(fin);
      setMaintenant(Date.now());
      setCode("");
      setEcrit(false);
      dire(
        "letou",
        renvoyer ? (
          <>Nouveau code envoyé à <strong>{masquer(adresse)}</strong>.</>
        ) : (
          <>C&apos;est envoyé à <strong>{masquer(adresse)}</strong>. Tape le code à 6 chiffres : il reste valable 10 minutes.</>
        ),
      );
      setEtape("code");
      ecrireMemoire({ etape: "code", email: adresse, renvoi: fin, tchinVu: true });
    } catch (err) {
      setEcrit(false);
      if (!renvoyer) setMessages((m) => m.slice(0, -1));
      echec((err as Error).message);
    } finally {
      setOccupe(false);
    }
  }

  async function verifier(valeur: string) {
    setOccupe(true);
    dire("moi", valeur, true);
    setEcrit(true);
    try {
      const { redirect } = await postJson<{ redirect?: string }>("/api/auth/tchin/verifier", { email, code: valeur });
      ecrireMemoire(null);
      setEtape("fini");
      setHumeur("succes");
      await repondre(<>C&apos;est bon, tu es connecté. J&apos;ouvre ton espace.</>, 500);
      // Venu d'un message tapé sans compte : on va le discuter tout de suite.
      const apres = document.cookie.includes("letou_apres=discussion") ? "/discussion" : "/tableau-de-bord";
      setTimeout(() => window.location.assign(redirect ?? apres), 900);
    } catch (err) {
      setEcrit(false);
      setMessages((m) => m.slice(0, -1));
      setCode("");
      setOccupe(false);
      echec((err as Error).message);
    }
  }

  function soumettre(e: React.FormEvent) {
    e.preventDefault();
    if (occupe) return;
    if (etape === "email") {
      const adresse = email.trim().toLowerCase();
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(adresse)) return echec("Cette adresse e-mail ne semble pas valide.");
      setEmail(adresse);
      void envoyerCode(adresse);
    } else if (etape === "code" && code.length === 6) {
      void verifier(code);
    }
  }

  function changerAdresse() {
    ecrireMemoire({ etape: "email", email, renvoi: 0, tchinVu: true });
    setCode("");
    setRenvoi(0);
    setEtape("email");
    void repondre(<>D&apos;accord. Quelle adresse e-mail ?</>, 300);
  }

  if (!ouvert) return null;

  const etatO: EtatO =
    humeur ?? (etape === "verification" ? "chargement" : ecrit || occupe ? "reflexion" : etape === "fini" ? "succes" : "attente");

  return (
    <>
      {forme === "feuille" && <div className="cv-fond" onClick={fermer} aria-hidden="true" />}
      <div
        ref={boite}
        className="cv-boite"
        data-forme={forme}
        style={forme === "bulle" && haut !== null ? { top: haut - 4 } : undefined}
        role="dialog"
        aria-modal={forme === "feuille"}
        aria-label="Connexion ou inscription"
      >
        {forme === "bulle" && <span className="cv-pointe" aria-hidden="true" />}
        <div className="cv-bandeau">
          <div className="cv-qui">
            <LetouO etat={etatO} taille={2.1} />
            <div>
              <strong>letou</strong>
              <p className="cv-statut">
                <i aria-hidden="true" />
                {etape === "verification" ? "connexion à Tchin" : "en ligne"}
              </p>
            </div>
          </div>
          <button type="button" className="cv-fermer" onClick={fermer}>
            Fermer
          </button>
        </div>

        <div ref={fil} className="cv-fil" aria-live="polite">
          {messages.map((m) =>
            m.de === "letou" ? (
              <div key={m.id} className="cv-letou">
                <span className="cv-avatar" aria-hidden="true">
                  {/* eslint-disable-next-line @next/next/no-img-element */}
                  <img src="/kit/letou_symbole.svg" alt="" width={22} height={22} style={{ width: "1.35rem", height: "auto" }} />
                </span>
                <p>{m.texte}</p>
              </div>
            ) : (
              <p key={m.id} className={`cv-moi${m.code ? " cv-code" : ""}`}>
                {m.texte}
              </p>
            ),
          )}
          {ecrit && (
            <div className="cv-letou" aria-label="letou écrit">
              <span className="cv-avatar" aria-hidden="true">
                {/* eslint-disable-next-line @next/next/no-img-element */}
                <img src="/kit/letou_symbole.svg" alt="" width={22} height={22} style={{ width: "1.35rem", height: "auto" }} />
              </span>
              <span className="cv-ecrit">
                <i />
                <i />
                <i />
              </span>
            </div>
          )}
        </div>

        {etape === "code" && (
          <div className="cv-actions">
            <button type="button" className="cv-puce" disabled={occupe || attente > 0} onClick={() => void envoyerCode(email, true)}>
              {attente > 0 ? `Renvoyer le code (${attente} s)` : "Renvoyer le code"}
            </button>
            <button type="button" className="cv-puce" disabled={occupe} onClick={changerAdresse}>
              Changer d&apos;adresse
            </button>
          </div>
        )}

        {(etape === "email" || etape === "code") && (
          <form className="cv-saisie" onSubmit={soumettre}>
            {etape === "email" ? (
              <input
                ref={champ}
                key="email"
                type="email"
                inputMode="email"
                autoComplete="email"
                placeholder="Ton adresse e-mail"
                aria-label="Ton adresse e-mail"
                value={email}
                disabled={occupe}
                onChange={(e) => setEmail(e.target.value)}
              />
            ) : (
              <input
                ref={champ}
                key="code"
                className="cv-champ-code"
                inputMode="numeric"
                autoComplete="one-time-code"
                maxLength={6}
                placeholder="••••••"
                aria-label="Le code à 6 chiffres"
                value={code}
                disabled={occupe}
                onChange={(e) => {
                  const v = e.target.value.replace(/\D/g, "").slice(0, 6);
                  setCode(v);
                  if (v.length === 6 && !occupe) void verifier(v);
                }}
              />
            )}
            <button
              type="submit"
              className="cv-envoyer"
              aria-label={etape === "email" ? "Recevoir le code" : "Se connecter"}
              disabled={occupe || (etape === "email" ? !email.trim() : code.length !== 6)}
            >
              <Icone nom="envoyer" />
            </button>
          </form>
        )}

        <p className="cv-pied">
          {/* eslint-disable-next-line @next/next/no-img-element */}
          <img src="/kit/tchin_symbole_orange.svg" alt="" />
          Connexion sécurisée par Tchin, une solution Wintg
        </p>
      </div>
    </>
  );
}

/** Un bouton qui ouvre la conversation (marqué pour ne pas la refermer au même clic). */
export function BoutonConnexion({ className, children }: { className?: string; children: React.ReactNode }) {
  return (
    <button type="button" className={className} data-ouvre-connexion onClick={ouvrirConnexion}>
      {children}
    </button>
  );
}
