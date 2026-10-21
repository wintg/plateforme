"use client";

import { useRouter } from "next/navigation";
import { poserDepart } from "@/lib/discussion";
import { Saisie } from "./Saisie";

/**
 * Le haut de l'accueil (21 oct. 2026) : le titre et la zone de saisie de la discussion libre. Envoyer ouvre la page
 * de discussion privée (/tableau-de-bord/discussion), qui envoie aussitôt le message ; sans compte, la connexion s'ouvre d'abord.
 */

const EXEMPLES = [
  "Comment attirer plus de clients dans mon salon de coiffure ?",
  "Écris-moi une description pour ma boutique de pagnes",
  "Quels plats mettre en avant sur le menu de mon maquis ?",
  "Comment vendre en ligne avec Mobile Money ?",
];

export function Createur({ connecte }: { connecte: boolean }) {
  const router = useRouter();

  return (
    <div className="cr-contenu" data-discussion="non">
      <div className="cr-titres">
        <h1 className="cr-titre">Que vas-tu créer aujourd&apos;hui ?</h1>
        <p className="cr-sous">Sites web, apps, motion design et logos.</p>
      </div>
      <Saisie
        connecte={connecte}
        exemples={EXEMPLES}
        onEnvoyer={(texte, pieces, effort) => {
          poserDepart({ texte, pieces, effort });
          router.push("/tableau-de-bord/discussion");
        }}
      />
    </div>
  );
}
