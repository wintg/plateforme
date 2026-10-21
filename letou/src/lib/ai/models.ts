import type { Fournisseur } from "../cles";

/**
 * Les modèles réels (21 oct. 2026) : l'admin les écrit à la main dans chaque offre (un nouveau modèle sort ? on
 * l'écrit, rien à changer dans le code). Le fournisseur se devine au nom : gpt-…, o3…, gemini-…, claude-….
 * Les prix (USD par million de tokens) servent à facturer les crédits ; ceux des modèles connus sont pré-remplis.
 */
export type Provider = Fournisseur;

/**
 * Les niveaux d'effort (comme sur Claude) : Faible, Moyen, Élevé, Extra, Max, et Ultra code (le plus haut niveau
 * de réflexion avec la plus grande réponse possible, pour les gros projets). Chaque fournisseur reçoit le niveau le
 * plus proche qu'il connaît (providers.ts).
 */
export const NIVEAUX = ["low", "medium", "high", "xhigh", "max", "ultracode"] as const;
export type Niveau = (typeof NIVEAUX)[number];
export const NOM_NIVEAU: Record<Niveau, string> = { low: "Faible", medium: "Moyen", high: "Élevé", xhigh: "Extra", max: "Max", ultracode: "Ultra code" };
export const estNiveau = (n: unknown): n is Niveau => NIVEAUX.includes(n as Niveau);

export type ModelDef = {
  /** Identifiant du modèle chez le fournisseur (ex. gpt-6-luna) */
  id: string;
  label: string;
  provider: Provider;
  /** Nom du modèle côté API du fournisseur */
  apiModel: string;
  description: string;
  /** Prix USD par million de tokens (entrée / sortie) */
  priceIn: number;
  priceOut: number;
  /** Niveau de réflexion demandé au modèle (si le modèle en accepte un) */
  effort?: Niveau;
  /** Tokens de sortie max (réflexion comprise). 64 000 par défaut. */
  maxOutput?: number;
  premium: boolean;
};

/** Ce que l'admin écrit pour chaque modèle d'une offre. */
export type EntreeModele = { id: string; entree: number; sortie: number };

/** Le fournisseur d'après le nom du modèle, ou null si on ne le reconnaît pas. */
export function fournisseurDe(id: string): Provider | null {
  const n = id.trim().toLowerCase();
  if (/^(gpt|o\d|chatgpt)/.test(n)) return "openai";
  if (n.startsWith("gemini")) return "gemini";
  if (n.startsWith("claude")) return "anthropic";
  return null;
}

/** Prix publics connus (USD / million de tokens, oct. 2026) : pour pré-remplir l'admin. */
export const PRIX_CONNUS: Record<string, [number, number]> = {
  "gpt-6-astra": [10, 50],
  "gpt-6.1-sol": [2, 10],
  "gpt-6-sol": [2, 10],
  "gpt-6-luna": [0.1, 0.5],
  "gpt-5.6-sol": [4, 20],
  "gpt-5.6-terra": [2, 12],
  "gpt-5.6-luna": [0.2, 1.2],
  "gpt-5.5": [5, 30],
  "gpt-5.4": [2.5, 15],
  "gpt-5.4-mini": [0.75, 4.5],
  "gpt-5.4-nano": [0.2, 1.25],
  "gemini-4-argon": [4, 20],
  "gemini-3.8-flash": [1.5, 7.5],
  "gemini-3.6-flash": [1.5, 7.5],
  "gemini-3.5-flash-lite": [0.3, 2.5],
  "gemini-3.1-flash-lite": [0.25, 1.5],
  "gemini-3.1-pro-preview": [2, 12],
  "gemini-2.5-pro": [1.25, 10],
  "gemini-2.5-flash": [0.3, 2.5],
  "gemini-2.5-flash-lite": [0.1, 0.4],
  "claude-fable-5-1": [10, 50],
  "claude-fable-5": [10, 50],
  "claude-opus-5-5": [4, 20],
  "claude-opus-5": [5, 25],
  "claude-opus-4-8": [5, 25],
  "claude-sonnet-5-5": [2, 10],
  "claude-sonnet-5": [2, 10],
  "claude-haiku-5-5": [0.1, 0.5],
  "claude-haiku-4-5": [1, 5],
};

// Un modèle inconnu sans prix est facturé prudemment, au prix des plus chers.
const PRIX_PRUDENT: [number, number] = [10, 50];

/** Les modèles qui acceptent un niveau de réflexion (effort) : GPT-5 et plus, o3…, Claude récents, Gemini 3 et plus. */
function accepteEffort(p: Provider, id: string) {
  if (p === "openai") return /^(gpt-[5-9]|o\d)/.test(id);
  if (p === "anthropic") return /^claude-(fable|mythos|opus|sonnet|haiku)-([5-9]|4-[6-9])/.test(id) || id.startsWith("claude-opus-4-5");
  return /^gemini-([3-9]|\d\d)/.test(id);
}

/** Le modèle réel prêt à appeler, à partir de ce que l'admin a écrit. */
export function modeleDepuis(e: EntreeModele, effort?: ModelDef["effort"]): ModelDef | null {
  const id = e.id.trim();
  const provider = fournisseurDe(id);
  if (!provider) return null;
  const [pIn, pOut] = e.entree > 0 || e.sortie > 0 ? [e.entree, e.sortie] : (PRIX_CONNUS[id] ?? PRIX_PRUDENT);
  return {
    id,
    label: id,
    provider,
    apiModel: id,
    description: "",
    priceIn: pIn,
    priceOut: pOut,
    effort: effort && accepteEffort(provider, id) ? effort : undefined,
    // Ultra code : la plus grande réponse que le fournisseur accepte.
    maxOutput: provider === "anthropic" ? 128_000 : provider === "gemini" ? 65_536 : effort === "ultracode" ? 128_000 : 64_000,
    premium: pOut >= 10,
  };
}

/** Version sérialisable pour le navigateur (sans détails internes) */
export type PublicModel = Pick<ModelDef, "id" | "label" | "description" | "premium" | "provider"> & {
  estimatedCredits: number;
};
