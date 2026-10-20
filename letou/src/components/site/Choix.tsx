"use client";

import { useEffect, useRef, useState } from "react";
import { createPortal } from "react-dom";
import { Icone } from "./Icone";

export type Option<V extends string> = {
  valeur: V;
  titre: string;
  detail?: string;
  badge?: string;
  desactive?: boolean;
};

/**
 * Liste déroulante faite main (jamais de <select> natif) : une bulle au-dessus ou en dessous du bouton sur
 * ordinateur, une feuille en bas de l'écran sur téléphone, avec un seul bouton « Fermer ».
 */
export function Choix<V extends string>({
  valeur,
  options,
  onChange,
  titre,
  children,
  vers = "haut",
  className = "",
  desactive = false,
  surDesactive,
}: {
  valeur: V | null;
  options: Option<V>[];
  onChange: (v: V) => void;
  titre: string;
  children: React.ReactNode;
  vers?: "haut" | "bas";
  className?: string;
  desactive?: boolean;
  /** Appelé au lieu d'ouvrir quand le choix est verrouillé (ex. sans compte). */
  surDesactive?: () => void;
}) {
  const [ouvert, setOuvert] = useState(false);
  const [tel, setTel] = useState(false);
  const zone = useRef<HTMLDivElement>(null);

  useEffect(() => {
    if (!ouvert) return;
    const clavier = (e: KeyboardEvent) =>
      e.key === "Escape" && setOuvert(false);
    const clic = (e: MouseEvent) =>
      !tel && !zone.current?.contains(e.target as Node) && setOuvert(false);
    window.addEventListener("keydown", clavier);
    document.addEventListener("mousedown", clic);
    return () => {
      window.removeEventListener("keydown", clavier);
      document.removeEventListener("mousedown", clic);
    };
  }, [ouvert, tel]);

  function basculer() {
    if (desactive) return surDesactive?.();
    setTel(!window.matchMedia("(min-width: 1024px)").matches);
    setOuvert((o) => !o);
  }

  const liste = (
    <ul className="ch-liste" role="listbox" aria-label={titre}>
      {options.map((o) => (
        <li key={o.valeur}>
          <button
            type="button"
            role="option"
            aria-selected={o.valeur === valeur}
            className="ch-option"
            disabled={o.desactive}
            onClick={() => {
              onChange(o.valeur);
              setOuvert(false);
            }}
          >
            <span className="ch-texte">
              <span className="ch-titre">
                {o.titre}
                {o.badge && <span className="ch-badge">{o.badge}</span>}
              </span>
              {o.detail && <span className="ch-detail">{o.detail}</span>}
            </span>
            {o.valeur === valeur && <Icone nom="coche" className="ch-coche" />}
          </button>
        </li>
      ))}
    </ul>
  );

  return (
    <div ref={zone} className={`ch ${className}`}>
      <button
        type="button"
        className="ch-bouton"
        aria-haspopup="listbox"
        aria-expanded={ouvert}
        onClick={basculer}
        data-verrou={desactive ? "oui" : "non"}
      >
        {children}
      </button>
      {ouvert && !tel && (
        <div className="ch-bulle" data-vers={vers}>
          <p className="ch-entete">{titre}</p>
          {liste}
        </div>
      )}
      {/* La feuille sort du composant (portail) : un parent flouté ou transformé piégerait son « position: fixed ». */}
      {ouvert &&
        tel &&
        createPortal(
          <>
            <div
              className="cv-fond"
              onClick={() => setOuvert(false)}
              aria-hidden="true"
            />
            <div className="ch-feuille" role="dialog" aria-label={titre}>
              <div className="ch-feuille-tete">
                <p>{titre}</p>
                <button
                  type="button"
                  className="ch-fermer"
                  onClick={() => setOuvert(false)}
                >
                  Fermer
                </button>
              </div>
              {liste}
            </div>
          </>,
          document.body,
        )}
    </div>
  );
}
