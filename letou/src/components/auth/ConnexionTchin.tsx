"use client";

import Link from "next/link";
import Script from "next/script";
import { useEffect, useRef, useState } from "react";
import { postJson } from "@/lib/client";

type Etape = "connexion" | "email" | "code";

/**
 * La connexion. Un seul geste pour se connecter et créer un compte : le compte
 * letou est un compte Tchin. On commence par aller voir chez Tchin si la session
 * est déjà ouverte ; ce n'est que si elle ne l'est pas qu'on demande l'adresse.
 */
export function ConnexionTchin({ depart, erreur: erreurDepart }: { depart: "connexion" | "email"; erreur: string | null }) {
  const [etape, setEtape] = useState<Etape>(depart);
  const [email, setEmail] = useState("");
  const [code, setCode] = useState("");
  const [occupe, setOccupe] = useState(false);
  const [erreur, setErreur] = useState<string | null>(erreurDepart);
  const [attente, setAttente] = useState(0);
  const [taille, setTaille] = useState(0);
  const champEmail = useRef<HTMLInputElement>(null);
  const champCode = useRef<HTMLInputElement>(null);

  // Le « o » se dessine sur un canevas en pixels : on lui donne une taille
  // tirée de la police racine, elle-même proportionnelle à l'écran.
  useEffect(() => {
    const mesurer = () => setTaille(Math.round(parseFloat(getComputedStyle(document.documentElement).fontSize) * 3.4));
    mesurer();
    window.addEventListener("resize", mesurer);
    return () => window.removeEventListener("resize", mesurer);
  }, []);

  // Premier passage : un court instant pour voir ce qui se passe, puis on part chez Tchin.
  useEffect(() => {
    if (etape !== "connexion") return;
    // /connexion/tchin est une route serveur qui redirige vers tchin.tech : vraie navigation.
    // eslint-disable-next-line @next/next/no-location-assign-relative-destination
    const t = setTimeout(() => window.location.assign("/connexion/tchin"), 1800);
    return () => clearTimeout(t);
  }, [etape]);

  useEffect(() => {
    if (etape === "email") champEmail.current?.focus();
    if (etape === "code") champCode.current?.focus();
  }, [etape]);

  useEffect(() => {
    if (attente <= 0) return;
    const t = setTimeout(() => setAttente((s) => s - 1), 1000);
    return () => clearTimeout(t);
  }, [attente]);

  async function demanderCode(e?: React.FormEvent) {
    e?.preventDefault();
    setOccupe(true);
    setErreur(null);
    try {
      await postJson("/api/auth/tchin/code", { email });
      setCode("");
      setEtape("code");
      setAttente(30);
    } catch (err) {
      setErreur((err as Error).message);
    } finally {
      setOccupe(false);
    }
  }

  async function verifier(e: React.FormEvent) {
    e.preventDefault();
    setOccupe(true);
    setErreur(null);
    try {
      const { redirect } = await postJson<{ redirect?: string }>("/api/auth/tchin/verifier", { email, code });
      // Le lien passe par tchin.tech pour y ouvrir aussi la session : vraie navigation.
      window.location.assign(redirect ?? "/tableau-de-bord");
    } catch (err) {
      setErreur((err as Error).message);
      setOccupe(false);
    }
  }

  return (
    <div className="cx-page">
      <Script src="/kit/letou-o.js" strategy="afterInteractive" />

      <Link href="/" className="cx-logo" aria-label="letou, accueil">
        {/* eslint-disable-next-line @next/next/no-img-element */}
        <img src="/kit/letou_logo_clair.svg" alt="letou" />
      </Link>

      <section className="cx-carte" aria-live="polite">
        {etape === "connexion" && (
          <div className="cx-attente">
            <div className="cx-pont">
              <span className="cx-tuile">{taille > 0 && <letou-o etat="chargement" size={String(taille)} />}</span>
              <span className="cx-points" aria-hidden="true">
                <i />
                <i />
                <i />
              </span>
              <span className="cx-tuile">
                {/* eslint-disable-next-line @next/next/no-img-element */}
                <img src="/kit/tchin_symbole_orange.svg" alt="Tchin" className="cx-tchin" />
              </span>
            </div>
            <p className="cx-texte cx-centre">Connexion à ton compte Tchin...</p>
          </div>
        )}

        {etape === "email" && (
          <form onSubmit={demanderCode}>
            <p className="cx-label">Connexion / Inscription</p>
            <h1 className="cx-titre">Bienvenue.</h1>
            <p className="cx-texte">
              Ton adresse suffit. Ton compte letou est ton compte Tchin : si tu n&apos;en as pas encore, il se crée tout
              seul.
            </p>
            <input
              ref={champEmail}
              type="email"
              required
              autoComplete="email"
              placeholder="toi@exemple.com"
              value={email}
              onChange={(e) => setEmail(e.target.value)}
              className="cx-champ"
            />
            {erreur && <p className="cx-erreur">{erreur}</p>}
            <button type="submit" disabled={occupe} className="cx-bouton">
              {occupe ? "Envoi du code..." : "Continuer"}
            </button>
          </form>
        )}

        {etape === "code" && (
          <form onSubmit={verifier}>
            <button
              type="button"
              className="cx-retour"
              onClick={() => {
                setEtape("email");
                setErreur(null);
              }}
            >
              ← Changer d&apos;adresse
            </button>
            <h1 className="cx-titre">Ton code</h1>
            <p className="cx-texte">
              Six chiffres envoyés par Tchin à <strong>{email}</strong>.
            </p>
            <div className="cx-champ-code">
              <input
                ref={champCode}
                inputMode="numeric"
                maxLength={6}
                autoComplete="one-time-code"
                placeholder="••••••"
                value={code}
                onChange={(e) => setCode(e.target.value.replace(/\D/g, ""))}
                className="cx-champ cx-code"
              />
              <button type="button" className="cx-renvoyer" disabled={occupe || attente > 0} onClick={() => demanderCode()}>
                {attente > 0 ? `${attente} s` : "Renvoyer"}
              </button>
            </div>
            {erreur && <p className="cx-erreur">{erreur}</p>}
            <button type="submit" disabled={occupe || code.length !== 6} className="cx-bouton">
              {occupe ? "Vérification..." : "Se connecter"}
            </button>
          </form>
        )}

        <p className="cx-pied">
          {/* eslint-disable-next-line @next/next/no-img-element */}
          <img src="/kit/tchin_symbole_orange.svg" alt="" />
          Connexion sécurisée par Tchin, une solution Wintg
        </p>
      </section>
    </div>
  );
}
