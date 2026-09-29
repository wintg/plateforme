import type { ModelDef, PublicModel } from "./ai/models";
import { env } from "./env";

/** Coût en crédits (1 crédit = 1 FCFA) d'une génération, à partir des tokens réels. */
export function creditsForUsage(model: ModelDef, inputTokens: number, outputTokens: number) {
  const usd = (inputTokens * model.priceIn + outputTokens * model.priceOut) / 1_000_000;
  return Math.max(1, Math.ceil(usd * env.usdToXof * env.creditMargin));
}

/** Estimation d'une génération typique (~6k tokens en entrée, ~12k en sortie) */
export function estimateCredits(model: ModelDef) {
  return creditsForUsage(model, 6_000, 12_000);
}

/** Solde minimum exigé avant de lancer une génération */
export function minimumCredits(model: ModelDef) {
  return Math.ceil(estimateCredits(model) * 0.5);
}

export function toPublicModel(model: ModelDef): PublicModel {
  return {
    id: model.id,
    label: model.label,
    description: model.description,
    premium: model.premium,
    provider: model.provider,
    estimatedCredits: estimateCredits(model),
  };
}

// Packs de crédits (montants multiples de 5 FCFA, requis par les agrégateurs mobile money)
export const CREDIT_PACKS = [
  { id: "decouverte", name: "Découverte", priceXof: 1000, credits: 1000, highlight: false },
  { id: "starter", name: "Starter", priceXof: 2500, credits: 2750, highlight: false },
  { id: "pro", name: "Pro", priceXof: 5000, credits: 6000, highlight: true },
  { id: "business", name: "Business", priceXof: 10000, credits: 13000, highlight: false },
] as const;

export type CreditPack = (typeof CREDIT_PACKS)[number];

export function getPack(id: string): CreditPack | undefined {
  return CREDIT_PACKS.find((p) => p.id === id);
}
