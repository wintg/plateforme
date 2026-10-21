"use client";

import { useCallback, useEffect, useRef, useState } from "react";
import { postJson } from "@/lib/client";
import { Icone } from "./Icone";
import { LetouO } from "./LetouO";

const EVENEMENT = "letou:connexion";
const MEMOIRE = "letou_connexion";
const QUINZE_MINUTES = 15 * 60 * 1000;

/** Ouvre la connexion depuis n'importe quel bouton de la page. */
export function ouvrirConnexion() {
  window.dispatchEvent(new Event(EVENEMENT));
}

type Etape = "verification" | "email" | "code" | "fini";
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

/** Le chargement de la connexion : le « o » de letou, puis les pièces de Tchin qui se posent l'une après l'autre. */
function Liaison({ fini }: { fini: boolean }) {
  return (
    <div className="cv-liaison" aria-hidden="true">
      <LetouO etat={fini ? "succes" : "chargement"} taille={3.2} />
      <span className="cv-points">
        <i />
        <i />
        <i />
      </span>
      <span className="cv-pile">
        {/* eslint-disable-next-line @next/next/no-img-element */}
        <img src="/kit/tchin_symbole_orange.svg" alt="" className="cv-pile-fond" />
        {[0, 1, 2].map((k) => (
          // eslint-disable-next-line @next/next/no-img-element
          <img key={k} src="/kit/tchin_symbole_orange.svg" alt="" className={`cv-piece cv-piece-${k}`} />
        ))}
      </span>
    </div>
  );
}

/**
 * Connexion / Inscription (21 oct. 2026), simple comme sur Tchin : bulle sous l'en-tête sur ordinateur, feuille en
 * bas sur téléphone (un seul bouton « Fermer », bien visible).
 * 1. On regarde chez Tchin si la session est déjà ouverte (le « o » de letou et les pièces de Tchin se chargent) :
 *    si oui, on arrive dans l'espace ; sinon Tchin nous renvoie sur /?connexion=email.
 * 2. L'adresse, puis le code à six chiffres envoyé par Tchin. Le compte se crée s'il n'existait pas.
 */
export function Connexion({ depart, erreur: erreurDepart }: { depart: "email" | null; erreur: string | null }) {
  const [ouvert, setOuvert] = useState(false);
  const [forme, setForme] = useState<"bulle" | "feuille">("feuille");
  const [haut, setHaut] = useState<number | null>(null);
  const [etape, setEtape] = useState<Etape>("email");
  const [email, setEmail] = useState("");
  const [code, setCode] = useState("");
  const [erreur, setErreur] = useState<string | null>(null);
  const [occupe, setOccupe] = useState(false);
  const [renvoi, setRenvoi] = useState(0);
  const [maintenant, setMaintenant] = useState(() => Date.now());
  const champ = useRef<HTMLInputElement>(null);
  const boite = useRef<HTMLDivElement>(null);

  const ouvrir = useCallback(() => {
    setForme(window.matchMedia("(min-width: 1024px)").matches ? "bulle" : "feuille");
    // La bulle se pose sous l'en-tête, où qu'il soit (la bannière de test le pousse vers le bas).
    const bas = document.querySelector(".lt-entete")?.getBoundingClientRect().bottom;
    setHaut(bas === undefined ? null : Math.max(bas, 20));
    setOuvert(true);
    setErreur(null);
    setCode("");
    const m = lireMemoire();
    if (m.etape === "code" && m.email) {
      setEmail(m.email);
      setRenvoi(m.renvoi ?? 0);
      setEtape("code");
    } else if (m.tchinVu) {
      setEmail(m.email ?? "");
      setEtape("email");
    } else {
      // Première ouverture : on va voir chez Tchin si la session est déjà ouverte.
      setEtape("verification");
    }
  }, []);

  const fermer = useCallback(() => setOuvert(false), []);

  // Les boutons de la page ouvrent la connexion par un événement.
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
      if (erreurDepart) setErreur(erreurDepart);
    }, 0);
    return () => clearTimeout(t);
  }, [depart, erreurDepart, ouvrir]);

  // Vérification chez Tchin : le temps de voir le chargement, puis vraie navigation (route serveur).
  useEffect(() => {
    if (!ouvert || etape !== "verification") return;
    // /connexion/tchin est une route serveur qui redirige vers tchin.tech : vraie navigation.
    // eslint-disable-next-line @next/next/no-location-assign-relative-destination
    const t = setTimeout(() => window.location.assign("/connexion/tchin?depuis=accueil"), 1600);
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
    if (ouvert && (etape === "email" || etape === "code") && !occupe) champ.current?.focus({ preventScroll: true });
  }, [ouvert, etape, occupe]);

  // Le compte à rebours de « Renvoyer ».
  useEffect(() => {
    if (!ouvert || renvoi <= Date.now()) return;
    const t = setInterval(() => setMaintenant(Date.now()), 1000);
    return () => clearInterval(t);
  }, [ouvert, renvoi]);
  const attente = Math.max(0, Math.ceil((renvoi - maintenant) / 1000));

  async function envoyerCode(adresse: string) {
    setOccupe(true);
    setErreur(null);
    try {
      await postJson("/api/auth/tchin/code", { email: adresse });
      const fin = Date.now() + 30_000;
      setRenvoi(fin);
      setMaintenant(Date.now());
      setCode("");
      setEtape("code");
      ecrireMemoire({ etape: "code", email: adresse, renvoi: fin, tchinVu: true });
    } catch (err) {
      setErreur((err as Error).message);
    } finally {
      setOccupe(false);
    }
  }

  async function verifier(valeur: string) {
    setOccupe(true);
    setErreur(null);
    try {
      const { redirect } = await postJson<{ redirect?: string }>("/api/auth/tchin/verifier", { email, code: valeur });
      ecrireMemoire(null);
      setEtape("fini");
      // Venu d'un message tapé sans compte : on va le discuter tout de suite ; sinon le tableau de bord.
      const apres = document.cookie.includes("letou_apres=discussion") ? "/tableau-de-bord/discussion" : "/tableau-de-bord";
      setTimeout(() => window.location.assign(redirect ?? apres), 1200);
    } catch (err) {
      setCode("");
      setOccupe(false);
      setErreur((err as Error).message);
    }
  }

  function soumettre(e: React.FormEvent) {
    e.preventDefault();
    if (occupe) return;
    if (etape === "email") {
      const adresse = email.trim().toLowerCase();
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(adresse)) return setErreur("Cette adresse e-mail ne semble pas valide.");
      setEmail(adresse);
      void envoyerCode(adresse);
    } else if (etape === "code") {
      if (code.length !== 6) return setErreur("Le code fait 6 chiffres.");
      void verifier(code);
    }
  }

  function changerAdresse() {
    ecrireMemoire({ etape: "email", email, renvoi: 0, tchinVu: true });
    setCode("");
    setRenvoi(0);
    setErreur(null);
    setEtape("email");
  }

  if (!ouvert) return null;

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
          {/* eslint-disable-next-line @next/next/no-img-element */}
          <img src="/kit/letou_logo_sombre.svg" alt="letou" className="cv-logo lt-sombre" />
          {/* eslint-disable-next-line @next/next/no-img-element */}
          <img src="/kit/letou_logo_clair.svg" alt="letou" className="cv-logo lt-clair" />
          <button type="button" className="cv-fermer" onClick={fermer}>
            Fermer
          </button>
        </div>

        <div className="cv-corps" aria-live="polite">
          {etape === "verification" || etape === "fini" ? (
            <div className="cv-attente">
              <Liaison fini={etape === "fini"} />
              <h2 className="cv-titre">{etape === "fini" ? "C'est bon." : "Connexion…"}</h2>
              <p className="cv-texte">{etape === "fini" ? "J'ouvre ton espace." : "Je regarde si tu es déjà connecté à Tchin."}</p>
            </div>
          ) : (
            <form onSubmit={soumettre} noValidate>
              {etape === "email" ? (
                <>
                  <p className="cv-etiquette">Connexion · Inscription</p>
                  <h2 className="cv-titre">Bienvenue.</h2>
                  <p className="cv-texte">Ton adresse suffit, le compte se crée tout seul.</p>
                  <input
                    ref={champ}
                    key="email"
                    className="cv-champ"
                    type="email"
                    inputMode="email"
                    autoComplete="email"
                    placeholder="toi@exemple.com"
                    aria-label="Ton adresse e-mail"
                    value={email}
                    disabled={occupe}
                    onChange={(e) => setEmail(e.target.value)}
                  />
                  <button type="submit" className="cv-bouton" disabled={occupe || !email.trim()}>
                    {occupe ? "Envoi…" : "Recevoir le code"}
                    {!occupe && <Icone nom="fleche" />}
                  </button>
                </>
              ) : (
                <>
                  <button type="button" className="cv-retour" onClick={changerAdresse} disabled={occupe}>
                    <Icone nom="fleche" />
                    Changer d&apos;adresse
                  </button>
                  <h2 className="cv-titre">Ton code.</h2>
                  <p className="cv-texte">
                    Six chiffres envoyés à <strong>{masquer(email)}</strong>
                  </p>
                  <div className="cv-champ-boite">
                    <input
                      ref={champ}
                      key="code"
                      className="cv-champ cv-champ-code"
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
                    <button type="button" className="cv-renvoyer" disabled={occupe || attente > 0} onClick={() => void envoyerCode(email)}>
                      {attente > 0 ? `${attente} s` : "Renvoyer"}
                    </button>
                  </div>
                  <button type="submit" className="cv-bouton" disabled={occupe || code.length !== 6}>
                    {occupe ? "Vérification…" : "Se connecter"}
                    {!occupe && <Icone nom="fleche" />}
                  </button>
                </>
              )}
              {erreur && (
                <p className="cv-erreur" role="alert">
                  {erreur}
                </p>
              )}
            </form>
          )}
        </div>

        <p className="cv-pied">
          {/* eslint-disable-next-line @next/next/no-img-element */}
          <img src="/kit/tchin_symbole_orange.svg" alt="" />
          Connexion sécurisée par Tchin, une solution Wintg
        </p>
      </div>
    </>
  );
}

/** Un bouton qui ouvre la connexion (marqué pour ne pas la refermer au même clic). */
export function BoutonConnexion({ className, children }: { className?: string; children: React.ReactNode }) {
  return (
    <button type="button" className={className} data-ouvre-connexion onClick={ouvrirConnexion}>
      {children}
    </button>
  );
}
