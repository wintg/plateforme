"use client";

import { usePathname } from "next/navigation";
import { useState } from "react";

// Fin de la période de test : le 26 octobre 2026 à minuit, heure de Lomé (UTC).
const FIN = Date.UTC(2026, 9, 27, 0, 0, 0);

/** La bannière de la période de test (accès gratuit), en haut de toutes les pages sauf l'éditeur et la discussion (plein écran). */
export function BandeauTest() {
  const chemin = usePathname();
  const [enTest] = useState(() => Date.now() < FIN);
  if (!enTest || chemin.startsWith("/projets/") || chemin.startsWith("/wintg") || chemin === "/tableau-de-bord/discussion") return null;
  return (
    <div className="lt-bandeau" role="status">
      <span className="lt-bandeau-point" aria-hidden="true" />
      Accès gratuit pendant le test, du 23 au 26 octobre. Ensuite, letou sera suspendu et relancé en 2027.
    </div>
  );
}
