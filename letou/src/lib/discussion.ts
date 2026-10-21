import { type Niveau, NIVEAUX, NOM_NIVEAU } from "./ai/models";

/**
 * La discussion libre (navigateur et serveur) : quels efforts on peut choisir. Tous les niveaux sont affichés ;
 * sans compte on reste sur Faible, connecté on va jusqu'à Moyen. Élevé et plus servent aux créations (payantes).
 */
export const EFFORTS_DISCUSSION = {
  invite: ["low"],
  connecte: ["low", "medium"],
} as const satisfies Record<string, readonly Niveau[]>;

export const TOUS_LES_EFFORTS = NIVEAUX.map((n) => ({ valeur: n, titre: NOM_NIVEAU[n] }));

export type PieceJointe = { id: string; type: "image/jpeg" | "application/pdf"; nom: string; data: string; apercu?: string };

/** Ce que l'accueil passe à la page de discussion (gardé en mémoire le temps de changer de page). */
let depart: { texte: string; pieces: PieceJointe[]; effort: Niveau } | null = null;
export const poserDepart = (d: NonNullable<typeof depart>) => {
  depart = d;
};
/** Le message de l'accueil, sans le retirer (pour l'affichage de départ). */
export const voirDepart = () => depart;
export const prendreDepart = () => {
  const d = depart;
  depart = null;
  return d;
};
