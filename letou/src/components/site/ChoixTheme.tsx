"use client";

import { useState } from "react";
import { Icone } from "./Icone";

export type Theme = "sombre" | "clair";

/** Le choix du thème, dans le pied de page : gardé un an dans le cookie letou_theme (lu par le layout, sans clignement). */
export function ChoixTheme({ depart }: { depart: Theme }) {
  const [theme, setTheme] = useState<Theme>(depart);

  function choisir(t: Theme) {
    setTheme(t);
    document.documentElement.dataset.theme = t;
    document.cookie = `letou_theme=${t}; path=/; max-age=31536000; samesite=lax`;
    document.querySelector('meta[name="theme-color"]')?.setAttribute("content", t === "clair" ? "#fff4e3" : "#171310");
  }

  return (
    <div className="lp-theme" role="group" aria-label="Thème">
      <button type="button" aria-pressed={theme === "clair"} aria-label="Mode clair" title="Mode clair" onClick={() => choisir("clair")}>
        <Icone nom="soleil" />
      </button>
      <button type="button" aria-pressed={theme === "sombre"} aria-label="Mode sombre" title="Mode sombre" onClick={() => choisir("sombre")}>
        <Icone nom="lune" />
      </button>
    </div>
  );
}
