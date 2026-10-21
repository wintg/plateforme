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

/**
 * Sans compte, on ne discute pas (21 oct. 2026) : le message tapé est gardé dans l'onglet, la connexion s'ouvre,
 * et après la connexion on arrive sur /tableau-de-bord/discussion où il part tout seul (cookie letou_apres, 15 min).
 */
const ATTENTE = "letou_message_attente";
export function garderPourApresConnexion(texte: string, effort: Niveau) {
  try {
    if (texte) sessionStorage.setItem(ATTENTE, JSON.stringify({ texte, effort }));
  } catch {
    // stockage indisponible : le message sera simplement à retaper
  }
  document.cookie = "letou_apres=discussion; path=/; max-age=900; samesite=lax";
}
export const messageEnAttente = () => {
  try {
    return sessionStorage.getItem(ATTENTE) !== null;
  } catch {
    return false;
  }
};
export function reprendreApresConnexion(): { texte: string; effort: Niveau } | null {
  document.cookie = "letou_apres=; path=/; max-age=0";
  try {
    const v = sessionStorage.getItem(ATTENTE);
    sessionStorage.removeItem(ATTENTE);
    return v ? (JSON.parse(v) as { texte: string; effort: Niveau }) : null;
  } catch {
    return null;
  }
}
