"use client";

import Script from "next/script";
import { useEffect, useState } from "react";

export type EtatO =
  | "repos" | "salut" | "ecoute" | "reflexion" | "recherche" | "ecrit" | "parle"
  | "code" | "chargement" | "succes" | "erreur" | "incompris" | "attente" | "hors-ligne";

/**
 * Le « o » animé du kit (public/kit/letou-o.js). Il se dessine sur un canevas en pixels :
 * sa taille vient d'une taille en rem, donc proportionnelle à l'écran comme le reste.
 */
export function LetouO({ etat = "repos", taille = 2 }: { etat?: EtatO; taille?: number }) {
  const [px, setPx] = useState(0);

  useEffect(() => {
    const mesurer = () => setPx(Math.round(parseFloat(getComputedStyle(document.documentElement).fontSize) * taille));
    mesurer();
    window.addEventListener("resize", mesurer);
    return () => window.removeEventListener("resize", mesurer);
  }, [taille]);

  return (
    <>
      <Script src="/kit/letou-o.js" strategy="afterInteractive" />
      <span style={{ display: "inline-grid", width: `${taille}rem`, height: `${taille}rem`, placeItems: "center" }}>
        {px > 0 && <letou-o etat={etat} size={String(px)} />}
      </span>
    </>
  );
}
