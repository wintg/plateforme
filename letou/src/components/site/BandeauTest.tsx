"use client";

import { usePathname } from "next/navigation";
import { useState } from "react";

// Fin de la période de test : le 26 octobre 2026 à minuit, heure de Lomé (UTC).
const FIN = Date.UTC(2026, 9, 27, 0, 0, 0);

/** La bannière « site en test », en haut de toutes les pages sauf l'éditeur (qui occupe tout l'écran). */
export function BandeauTest() {
  const chemin = usePathname();
  const [enTest] = useState(() => Date.now() < FIN);
  if (!enTest || chemin.startsWith("/projets/")) return null;
  return (
    <div className="lt-bandeau" role="status">
      <span className="lt-bandeau-point" aria-hidden="true" />
      Le site est en test du 23 au 26 octobre : certaines fonctions peuvent encore changer.
    </div>
  );
}
