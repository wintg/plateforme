"use client";

import dynamic from "next/dynamic";

// La discussion vit dans le navigateur (l'onglet garde l'historique) : pas de rendu côté serveur.
const Discussion = dynamic(() => import("./Discussion").then((m) => m.Discussion), { ssr: false, loading: () => <div className="dc" /> });

export function DiscussionPage(props: { connecte: boolean; prenom: string | null }) {
  return <Discussion {...props} />;
}
