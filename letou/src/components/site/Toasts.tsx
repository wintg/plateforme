"use client";

import { useEffect, useState } from "react";

type Toast = { id: number; texte: string; ton: "ok" | "erreur" };

const EVENEMENT = "letou:toast";

/** Affiche un message en haut de l'écran (jamais de bandeau dans la page). */
export function toast(texte: string, ton: Toast["ton"] = "ok") {
  window.dispatchEvent(new CustomEvent(EVENEMENT, { detail: { texte, ton } }));
}

export function Toasts() {
  const [liste, setListe] = useState<Toast[]>([]);

  useEffect(() => {
    let n = 0;
    const recevoir = (e: Event) => {
      const { texte, ton } = (e as CustomEvent<Omit<Toast, "id">>).detail;
      const id = ++n;
      setListe((l) => [...l.slice(-2), { id, texte, ton }]);
      setTimeout(() => setListe((l) => l.filter((t) => t.id !== id)), 4500);
    };
    window.addEventListener(EVENEMENT, recevoir);
    return () => window.removeEventListener(EVENEMENT, recevoir);
  }, []);

  return (
    <div className="lt-toasts" role="status" aria-live="polite">
      {liste.map((t) => (
        <p key={t.id} className="lt-toast" data-ton={t.ton}>
          <i aria-hidden="true" />
          {t.texte}
        </p>
      ))}
    </div>
  );
}
