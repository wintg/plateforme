import { env } from "../env";

export type Provider = "anthropic" | "openai" | "gemini" | "mock";

export type ModelDef = {
  /** Identifiant interne stable (stocké en base) */
  id: string;
  label: string;
  provider: Provider;
  /** Nom du modèle côté API du fournisseur */
  apiModel: string;
  description: string;
  /** Prix USD par million de tokens (entrée / sortie). À revérifier régulièrement sur les pages tarifs. */
  priceIn: number;
  priceOut: number;
  /** Niveau de réflexion demandé au modèle (si supporté) */
  effort?: "low" | "medium" | "high";
  /** Tokens de sortie max (réflexion comprise). 64 000 par défaut. */
  maxOutput?: number;
  premium: boolean;
};

// Catalogue des modèles. Les prix OpenAI/Gemini sont des estimations prudentes :
// vérifie-les sur openai.com/api/pricing et ai.google.dev/pricing avant la prod.
export const MODELS: ModelDef[] = [
  {
    id: "demo",
    label: "Mode démo (sans IA)",
    provider: "mock",
    apiModel: "demo",
    description: "Site d'exemple, pour tester sans clé API (développement uniquement)",
    priceIn: 1,
    priceOut: 1,
    premium: false,
  },
  {
    id: "gemini-flash",
    label: "Gemini Flash",
    provider: "gemini",
    apiModel: "gemini-flash-latest",
    maxOutput: 65_536,
    description: "Rapide et économique",
    priceIn: 0.5,
    priceOut: 3,
    premium: false,
  },
  {
    id: "claude-haiku",
    label: "Claude Haiku 4.5",
    provider: "anthropic",
    apiModel: "claude-haiku-4-5",
    description: "Rapide, bon rapport qualité/prix",
    priceIn: 1,
    priceOut: 5,
    premium: false,
  },
  {
    id: "gpt-mini",
    label: "GPT-5.4 mini",
    provider: "openai",
    apiModel: "gpt-5.4-mini",
    description: "Rapide et économique",
    priceIn: 0.75,
    priceOut: 4.5,
    effort: "low",
    premium: false,
  },
  {
    id: "claude-sonnet",
    label: "Claude Sonnet 5.5",
    provider: "anthropic",
    apiModel: "claude-sonnet-5-5",
    maxOutput: 128_000,
    description: "Excellent design, recommandé",
    priceIn: 2,
    priceOut: 10,
    effort: "low",
    premium: true,
  },
  {
    id: "gemini-pro",
    label: "Gemini Pro",
    provider: "gemini",
    apiModel: "gemini-pro-latest",
    maxOutput: 65_536,
    description: "Puissant, sites plus riches",
    priceIn: 2.5,
    priceOut: 15,
    premium: true,
  },
  {
    id: "gpt",
    label: "GPT-5.5",
    provider: "openai",
    apiModel: "gpt-5.5",
    maxOutput: 128_000,
    description: "Puissant, sites plus riches",
    priceIn: 5,
    priceOut: 30,
    effort: "low",
    premium: true,
  },
  {
    id: "gpt-6-astra",
    label: "GPT-6 Astra",
    provider: "openai",
    apiModel: "gpt-6-astra",
    maxOutput: 128_000,
    description: "Le plus puissant d'OpenAI, idéal pour la 3D et les animations (le plus cher)",
    // Tarif OpenAI standard (septembre 2026) : 10 $ / 50 $ par million de tokens
    priceIn: 10,
    priceOut: 50,
    effort: "medium",
    premium: true,
  },
  {
    id: "claude-opus",
    label: "Claude Opus 5.5",
    provider: "anthropic",
    apiModel: "claude-opus-5-5",
    maxOutput: 128_000,
    description: "Qualité maximale",
    priceIn: 4,
    priceOut: 20,
    effort: "medium",
    premium: true,
  },
];

function providerEnabled(provider: Provider) {
  if (provider === "anthropic") return Boolean(env.anthropicApiKey);
  if (provider === "openai") return Boolean(env.openaiApiKey);
  if (provider === "gemini") return Boolean(env.geminiApiKey);
  return env.aiMock;
}

/** Modèles disponibles = ceux dont la clé API est configurée */
export function availableModels() {
  return MODELS.filter((m) => providerEnabled(m.provider));
}

export function getModel(id: string) {
  return availableModels().find((m) => m.id === id) ?? null;
}

export function defaultModelId() {
  return availableModels()[0]?.id ?? null;
}

/** Version sérialisable pour le navigateur (sans détails internes) */
export type PublicModel = Pick<ModelDef, "id" | "label" | "description" | "premium" | "provider"> & {
  estimatedCredits: number;
};
