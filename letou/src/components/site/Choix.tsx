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
  lecture = false,
  pied,
  panneau,
  surFermeture,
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
  /** On voit les choix mais on ne peut pas choisir : un clic sur une option appelle surDesactive. */
  lecture?: boolean;
  /** Sous la liste (ex. le choix de l'effort, comme sur Claude). */
  pied?: React.ReactNode;
  /** Un second écran qui remplace la liste (ex. l'effort, avec sa flèche retour, comme sur Claude). */
  panneau?: React.ReactNode;
  /** Appelé quand la liste se referme. */
  surFermeture?: () => void;
}) {
  const [ouvert, setOuvert] = useState(false);
  const [tel, setTel] = useState(false);
  const zone = useRef<HTMLDivElement>(null);
  const fermeture = useRef(surFermeture);

  useEffect(() => {
    fermeture.current = surFermeture;
  });

  useEffect(() => {
    if (!ouvert) fermeture.current?.();
  }, [ouvert]);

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
            disabled={o.desactive && !lecture}
            data-lecture={lecture ? "oui" : "non"}
            onClick={() => {
              setOuvert(false);
              if (lecture) return surDesactive?.();
              onChange(o.valeur);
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
        data-verrou={desactive || lecture ? "oui" : "non"}
      >
        {children}
      </button>
      {ouvert && !tel && (
        <div className="ch-bulle" data-vers={vers}>
          {panneau ?? (
            <>
              <p className="ch-entete">{titre}</p>
              {lecture && <p className="ch-note">Connecte-toi pour choisir</p>}
              {liste}
              {pied}
            </>
          )}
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
                <p>{titre}{lecture && <span className="ch-note"> · connecte-toi pour choisir</span>}</p>
                <button
                  type="button"
                  className="ch-fermer"
                  onClick={() => setOuvert(false)}
                >
                  Fermer
                </button>
              </div>
              {panneau ?? (
                <>
                  {liste}
                  {pied}
                </>
              )}
            </div>
          </>,
          document.body,
        )}
    </div>
  );
}
