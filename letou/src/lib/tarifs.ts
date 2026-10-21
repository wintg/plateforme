/**
 * Les tarifs de letou (navigateur et serveur) : plans, avantages, packs, et le calcul des prix selon le rythme de
 * paiement. Tout est en FCFA, arrondi au franc.
 *
 * Remise par rythme sur tout le prix : trimestre -5 %, semestre -10 %, année -20 % (réglables dans /wintg/tarifs).
 * Premier abonnement : -10 % en plus sur le premier mois (déjà remisé) de la période payée.
 * Ex. Bâtisseur (5 000 / mois) payé au semestre la première fois :
 *   5 000 × 0,90 = 4 500 par mois ; 4 500 × 6 = 27 000 ; premier mois -10 % = -450 ; premier paiement 26 550.
 */

export type Plan = { id: string; nom: string; slogan: string; prixMensuel: number; parPersonne: boolean; enAvant: boolean };
export type Avantage = { id: string; texte: string; plans: string[] };
export type Pack = { id: string; prix: number; nom: string; lignes: string[] };
export type Remises = { trimestre: number; semestre: number; annee: number; premier: number };
export type Tarifs = { plans: Plan[]; avantages: Avantage[]; packs: Pack[]; remises: Remises; apiMinimum: number };

export const RYTHMES = [
  { cle: "mois", nom: "Mensuel", mois: 1 },
  { cle: "trimestre", nom: "Trimestriel", mois: 3 },
  { cle: "semestre", nom: "Semestriel", mois: 6 },
  { cle: "annee", nom: "Annuel", mois: 12 },
] as const;
export type Rythme = (typeof RYTHMES)[number]["cle"];

export const REMISES_DEFAUT: Remises = { trimestre: 5, semestre: 10, annee: 20, premier: 10 };
export const API_MINIMUM_DEFAUT = 5000;

export function remiseDu(rythme: Rythme, r: Remises) {
  return rythme === "mois" ? 0 : r[rythme];
}

/** Le prix d'un plan pour un rythme : par mois (remisé), pour toute la période, et le premier paiement. */
export function calculer(prixMensuel: number, rythme: Rythme, r: Remises, premier: boolean, personnes = 1) {
  const mois = RYTHMES.find((x) => x.cle === rythme)!.mois;
  const remise = remiseDu(rythme, r);
  const base = prixMensuel * personnes;
  const parMois = (base * (100 - remise)) / 100;
  const periode = parMois * mois;
  const premierPaiement = premier ? periode - (parMois * r.premier) / 100 : periode;
  return { base, mois, remise, parMois: Math.round(parMois), periode: Math.round(periode), premierPaiement: Math.round(premierPaiement) };
}

const NOMBRE = new Intl.NumberFormat("fr-FR", { maximumFractionDigits: 0 });
/** 35000 -> « 35 000 » (espace fine insécable, comme partout en français). */
export const fcfa = (n: number) => NOMBRE.format(n);
