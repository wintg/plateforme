import { z } from "zod";
import { catalogue } from "./ai/offres";
import { HttpError } from "./http";

/** Ce que l'admin envoie pour une offre. */
export const offreSchema = z.object({
  nom: z.string().trim().min(1, "Donne un nom à l'offre").max(40),
  description: z.string().trim().max(160).default(""),
  modeleId: z.string().min(1),
  niveaux: z.array(z.enum(["low", "medium", "high"])).max(3).default([]),
  niveauDefaut: z.enum(["low", "medium", "high"]).nullable().default(null),
  invite: z.boolean().default(false),
  actif: z.boolean().default(true),
  ordre: z.number().int().min(0).max(999).default(0),
});

/** Les niveaux ne valent que pour les modèles qui les acceptent ; le niveau par défaut est l'un d'eux. */
export function verifier(d: z.infer<typeof offreSchema>) {
  const m = catalogue().find((x) => x.id === d.modeleId);
  if (!m) throw new HttpError(400, "Ce modèle n'existe pas dans le catalogue");
  const niveaux = m.niveaux ? d.niveaux : [];
  const niveauDefaut = d.niveauDefaut && niveaux.includes(d.niveauDefaut) ? d.niveauDefaut : (niveaux[0] ?? null);
  return { ...d, niveaux, niveauDefaut };
}

