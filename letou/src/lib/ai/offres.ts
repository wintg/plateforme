import type { Offre } from "@prisma/client";
import { fournisseursActifs } from "../cles";
import { estimateCredits } from "../credits";
import { db } from "../db";
import { type EntreeModele, modeleDepuis, type ModelDef, type PublicModel, PRIX_CONNUS } from "./models";

/**
 * Les offres letou (21 oct. 2026) : nos noms (comme Haiku, Sonnet, Opus chez Anthropic). Chacune a une liste de
 * modèles réels, écrits à la main dans l'admin (/wintg/modeles) et essayés dans l'ordre : si l'un ne répond pas
 * (pas de clé, crédit épuisé chez le fournisseur, panne), le suivant prend le relais (streamAvecRepli).
 * Le niveau d'effort choisi s'applique aux modèles qui en acceptent un.
 */

export const NIVEAUX = ["low", "medium", "high"] as const;
export type Niveau = (typeof NIVEAUX)[number];
export const NOM_NIVEAU: Record<Niveau, string> = { low: "Faible", medium: "Moyen", high: "Élevé" };

const m = (id: string): EntreeModele => ({ id, entree: PRIX_CONNUS[id]?.[0] ?? 0, sortie: PRIX_CONNUS[id]?.[1] ?? 0 });

// Les offres de départ, créées la première fois que la table est vide (sur le serveur, la migration les a posées).
const DEPART = [
  { nom: "Proverbe", modeles: [m("gpt-6-luna"), m("gemini-2.5-flash-lite"), m("claude-haiku-5-5")], niveauDefaut: "low", invite: true, ordre: 1 },
  { nom: "Conte", modeles: [m("gemini-3.8-flash"), m("claude-sonnet-5-5"), m("gpt-6.1-sol")], niveauDefaut: "medium", invite: false, ordre: 2 },
  { nom: "Épopée", modeles: [m("gpt-6-astra"), m("gemini-4-argon"), m("claude-opus-5-5")], niveauDefaut: "medium", invite: false, ordre: 3 },
  { nom: "Légende", modeles: [m("claude-fable-5-1")], niveauDefaut: "medium", invite: false, ordre: 4 },
];

let pret: Promise<void> | null = null;
async function amorcer() {
  pret ??= (async () => {
    if ((await db.offre.count()) > 0) return;
    await db.offre.createMany({
      data: DEPART.map((d) => ({ ...d, description: "", modeleId: d.modeles[0].id, niveaux: [...NIVEAUX], actif: true })),
      skipDuplicates: true,
    });
  })().catch((err) => {
    pret = null;
    throw err;
  });
  await pret;
}

/** La liste des modèles d'une offre (les très anciennes offres n'ont que modeleId). */
export function modelesDe(o: Offre): EntreeModele[] {
  const liste = Array.isArray(o.modeles) ? (o.modeles as unknown as EntreeModele[]) : [];
  const propres = liste.filter((x) => x && typeof x.id === "string" && x.id.trim());
  return propres.length ? propres : [m(o.modeleId)];
}

/** Toutes les offres (pour l'admin), dans l'ordre. */
export async function toutesLesOffres() {
  await amorcer();
  return db.offre.findMany({ orderBy: [{ ordre: "asc" }, { createdAt: "asc" }] });
}

/** Le niveau demandé s'il est proposé par l'offre, sinon son niveau par défaut. */
function niveauPour(o: Offre, demande?: string | null): Niveau | undefined {
  const n = demande && o.niveaux.includes(demande) ? demande : o.niveauDefaut;
  return NIVEAUX.includes(n as Niveau) ? (n as Niveau) : undefined;
}

/** Les modèles d'une offre qu'on peut appeler maintenant (fournisseur reconnu et clé présente), dans l'ordre. */
export async function candidats(o: Offre, niveau?: string | null): Promise<ModelDef[]> {
  const actifs = await fournisseursActifs();
  const effort = niveauPour(o, niveau);
  return modelesDe(o)
    .map((e) => modeleDepuis(e, effort))
    .filter((x): x is ModelDef => x !== null && actifs.has(x.provider));
}

/** Les offres proposées aux utilisateurs : actives, et dont au moins un modèle a une clé. */
export async function offresDisponibles() {
  const liste = await toutesLesOffres();
  const ok = await Promise.all(liste.map(async (o) => o.actif && (await candidats(o)).length > 0));
  return liste.filter((_, i) => ok[i]);
}

/**
 * Les modèles à essayer pour une offre (et un niveau). Un identifiant inconnu (projet ancien) prend la première
 * offre disponible.
 */
export async function resoudre(id: string, niveau?: string | null): Promise<{ modeles: ModelDef[]; offre: Offre } | null> {
  const dispo = await offresDisponibles();
  const o = dispo.find((x) => x.id === id) ?? dispo[0];
  if (!o) return null;
  const modeles = await candidats(o, niveau);
  return modeles.length ? { modeles, offre: o } : null;
}

/** L'offre de la discussion de l'accueil (« chat sans compte »), sinon la première disponible. */
export async function offreInvite() {
  const liste = await offresDisponibles();
  return liste.find((o) => o.invite) ?? liste[0] ?? null;
}

export type OffrePublique = PublicModel & { niveaux: Niveau[]; niveauDefaut: Niveau | null };

/** Version pour le navigateur : le nom public, jamais les modèles réels ni les fournisseurs. */
export async function publique(o: Offre): Promise<OffrePublique | null> {
  const [premier] = await candidats(o);
  if (!premier) return null;
  return {
    id: o.id,
    label: o.nom,
    description: "",
    premium: premier.premium,
    provider: premier.provider,
    estimatedCredits: estimateCredits(premier),
    niveaux: o.niveaux.filter((n) => NIVEAUX.includes(n as Niveau)) as Niveau[],
    niveauDefaut: niveauPour(o, null) ?? null,
  };
}

export async function offresPubliques() {
  const liste = await Promise.all((await offresDisponibles()).map(publique));
  return liste.filter((x): x is OffrePublique => x !== null);
}

/** Nos modèles tels qu'on les montre sans compte : les offres actives. */
export async function modelesVitrine() {
  return (await toutesLesOffres())
    .filter((o) => o.actif)
    .map((o) => ({ nom: o.nom, invite: o.invite, niveaux: o.niveaux.filter((n) => NIVEAUX.includes(n as Niveau)) as Niveau[], niveauDefaut: niveauPour(o, null) ?? null }));
}
