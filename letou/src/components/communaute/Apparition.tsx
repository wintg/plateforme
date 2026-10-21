"use client";

import { useEffect, useRef } from "react";

/**
 * Les blocs de la page Communauté apparaissent en montant quand on arrive dessus (une seule fois).
 * `ordre` décale chaque bloc d'un même groupe pour un effet en cascade.
 */
export function Apparition({ children, className = "", ordre = 0, as: Balise = "div" }: { children: React.ReactNode; className?: string; ordre?: number; as?: "div" | "li" | "section" }) {
  const zone = useRef<HTMLElement>(null);
  useEffect(() => {
    const el = zone.current;
    if (!el) return;
    const obs = new IntersectionObserver(
      ([e]) => {
        if (e.isIntersecting) {
          el.dataset.vu = "oui";
          obs.disconnect();
        }
      },
      { rootMargin: "0px 0px -10% 0px" },
    );
    obs.observe(el);
    return () => obs.disconnect();
  }, []);
  return (
    <Balise ref={zone as React.Ref<never>} className={`cm-apparait ${className}`} style={{ "--i": ordre } as React.CSSProperties}>
      {children}
    </Balise>
  );
}
