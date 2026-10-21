import { db } from "./db";
import { API_MINIMUM_DEFAUT, REMISES_DEFAUT, type Remises, type Tarifs } from "./tarifs";

/** Les clés de Reglage qui portent les remises (en %) et la recharge minimale de l'API (en FCFA). */
export const CLES_TARIFS = { trimestre: "tarif_trimestre", semestre: "tarif_semestre", annee: "tarif_annee", premier: "tarif_premier", apiMinimum: "api_minimum" } as const;

const entier = (v: string | undefined, defaut: number) => {
  const n = Number(v);
  return v !== undefined && Number.isFinite(n) && n >= 0 ? Math.round(n) : defaut;
};

/** Tous les tarifs, dans l'ordre de l'admin ; une base en panne donne une page vide plutôt qu'une erreur. */
export async function lireTarifs(): Promise<Tarifs> {
  const [plans, avantages, packs, reglages] = await Promise.all([
    db.planAbonnement.findMany({ orderBy: [{ ordre: "asc" }, { createdAt: "asc" }] }).catch(() => []),
    db.avantagePlan.findMany({ orderBy: [{ ordre: "asc" }, { createdAt: "asc" }] }).catch(() => []),
    db.packCredits.findMany({ orderBy: [{ ordre: "asc" }, { createdAt: "asc" }] }).catch(() => []),
    db.reglage.findMany({ where: { cle: { in: Object.values(CLES_TARIFS) } } }).catch(() => []),
  ]);
  const r = Object.fromEntries(reglages.map((l) => [l.cle, l.valeur]));
  const remises: Remises = {
    trimestre: entier(r[CLES_TARIFS.trimestre], REMISES_DEFAUT.trimestre),
    semestre: entier(r[CLES_TARIFS.semestre], REMISES_DEFAUT.semestre),
    annee: entier(r[CLES_TARIFS.annee], REMISES_DEFAUT.annee),
    premier: entier(r[CLES_TARIFS.premier], REMISES_DEFAUT.premier),
  };
  return {
    plans: plans.map((p) => ({ id: p.id, nom: p.nom, slogan: p.slogan, prixMensuel: p.prixMensuel, parPersonne: p.parPersonne, enAvant: p.enAvant })),
    avantages: avantages.map((a) => ({ id: a.id, texte: a.texte, plans: a.plans })),
    packs: packs.map((p) => ({ id: p.id, prix: p.prix, nom: p.nom, lignes: p.lignes })),
    remises,
    apiMinimum: entier(r[CLES_TARIFS.apiMinimum], API_MINIMUM_DEFAUT),
  };
}
