import type { Offre } from "@prisma/client";
import { estimateCredits } from "../credits";
import { db } from "../db";
import { availableModels, MODELS, type ModelDef, type PublicModel } from "./models";

/**
 * Les offres letou : nos noms de modèles (comme Haiku, Sonnet, Opus chez Anthropic). Chacune pointe vers
 * un modèle du catalogue et peut proposer des niveaux de réflexion. Gérées par l'admin (/admin/modeles).
 * Une offre n'est proposée que si son modèle a une clé d'API configurée.
 */

export const NIVEAUX = ["low", "medium", "high"] as const;
export type Niveau = (typeof NIVEAUX)[number];
export const NOM_NIVEAU: Record<Niveau, string> = { low: "Rapide", medium: "Équilibré", high: "Approfondi" };

/** Les fournisseurs qui savent régler la réflexion (Claude et GPT ; pas Gemini ni la démo). */
export function accepteNiveaux(m: ModelDef) {
  return m.provider === "anthropic" || m.provider === "openai";
}

// Les offres de départ, créées la première fois que la table est vide. L'admin les renomme et les change.
const DEPART: Omit<Offre, "id" | "createdAt" | "updatedAt">[] = [
  // La plus légère sert la discussion de l'accueil (effort faible).
  { nom: "Proverbe", description: "Rapide et léger", modeleId: "gpt-mini", niveaux: ["low", "medium", "high"], niveauDefaut: "medium", invite: true, actif: true, ordre: 1 },
  { nom: "Conte", description: "Équilibré", modeleId: "gemini-pro", niveaux: [], niveauDefaut: null, invite: false, actif: true, ordre: 2 },
  { nom: "Épopée", description: "Le plus puissant", modeleId: "claude-opus", niveaux: ["low", "medium", "high"], niveauDefaut: "medium", invite: false, actif: true, ordre: 3 },
  { nom: "Démo", description: "Site d'exemple sans IA (développement uniquement)", modeleId: "demo", niveaux: [], niveauDefaut: null, invite: false, actif: true, ordre: 9 },
];

let pret: Promise<void> | null = null;
async function amorcer() {
  pret ??= (async () => {
    if ((await db.offre.count()) === 0) await db.offre.createMany({ data: DEPART, skipDuplicates: true });
  })().catch((err) => {
    pret = null;
    throw err;
  });
  await pret;
}

/** Toutes les offres (pour l'admin), dans l'ordre. */
export async function toutesLesOffres() {
  await amorcer();
  return db.offre.findMany({ orderBy: [{ ordre: "asc" }, { createdAt: "asc" }] });
}

/** Les offres proposées aux utilisateurs : actives, et dont le modèle est disponible. */
export async function offresDisponibles() {
  const dispo = new Set(availableModels().map((m) => m.id));
  return (await toutesLesOffres()).filter((o) => o.actif && dispo.has(o.modeleId));
}

function modeleDe(o: Offre) {
  return availableModels().find((m) => m.id === o.modeleId) ?? null;
}

/** Le niveau demandé s'il est proposé par l'offre, sinon son niveau par défaut. */
function niveauPour(o: Offre, demande?: string | null): Niveau | undefined {
  const n = demande && o.niveaux.includes(demande) ? demande : o.niveauDefaut;
  return NIVEAUX.includes(n as Niveau) ? (n as Niveau) : undefined;
}

/**
 * Le modèle à utiliser pour une offre (et un niveau). Accepte aussi un identifiant de modèle du catalogue :
 * les projets créés avant les offres gardent leur modèle.
 */
export async function resoudre(id: string, niveau?: string | null): Promise<{ model: ModelDef; offre: Offre | null } | null> {
  const o = (await offresDisponibles()).find((x) => x.id === id);
  if (o) {
    const m = modeleDe(o);
    if (!m) return null;
    const n = accepteNiveaux(m) ? niveauPour(o, niveau) : undefined;
    // L'identifiant devient celui de l'offre : c'est lui qu'on garde sur les messages (« dernière offre utilisée »).
    return { model: { ...m, id: o.id, effort: n ?? m.effort }, offre: o };
  }
  const m = availableModels().find((x) => x.id === id);
  return m ? { model: m, offre: null } : null;
}

/** L'offre du chat sans compte (sinon la première disponible). */
export async function offreInvite() {
  const liste = await offresDisponibles();
  return liste.find((o) => o.invite) ?? liste[0] ?? null;
}

export type OffrePublique = PublicModel & { niveaux: Niveau[]; niveauDefaut: Niveau | null };

/** Version pour le navigateur : le nom public, jamais le fournisseur ni le modèle réel. */
export function publique(o: Offre): OffrePublique | null {
  const m = modeleDe(o);
  if (!m) return null;
  const niveaux = accepteNiveaux(m) ? (o.niveaux.filter((n) => NIVEAUX.includes(n as Niveau)) as Niveau[]) : [];
  return {
    id: o.id,
    label: o.nom,
    description: o.description,
    premium: m.premium,
    provider: m.provider,
    estimatedCredits: estimateCredits(m),
    niveaux,
    niveauDefaut: niveauPour(o, null) ?? null,
  };
}

export async function offresPubliques() {
  return (await offresDisponibles()).map(publique).filter((x): x is OffrePublique => x !== null);
}

/** Nos modèles tels qu'on les montre sans compte : les offres actives, sans la démo de développement. */
export async function modelesVitrine() {
  return (await toutesLesOffres())
    .filter((o) => o.actif && o.modeleId !== "demo")
    .map((o) => {
      const m = MODELS.find((x) => x.id === o.modeleId);
      const niveaux = m && accepteNiveaux(m) ? (o.niveaux.filter((n) => NIVEAUX.includes(n as Niveau)) as Niveau[]) : [];
      return { nom: o.nom, invite: o.invite, niveaux, niveauDefaut: niveauPour(o, null) && niveaux.length ? niveauPour(o, null)! : null };
    });
}

/** Le catalogue complet, pour l'admin (avec l'état de la clé d'API). */
export function catalogue() {
  const dispo = new Set(availableModels().map((m) => m.id));
  return MODELS.map((m) => ({ id: m.id, label: m.label, provider: m.provider, disponible: dispo.has(m.id), niveaux: accepteNiveaux(m) }));
}
