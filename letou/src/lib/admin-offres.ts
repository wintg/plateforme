import { z } from "zod";
import { fournisseurDe } from "./ai/models";
import { HttpError } from "./http";

/** Ce que l'admin envoie pour une offre : son nom et ses modèles réels, écrits à la main, dans l'ordre de repli. */
export const offreSchema = z.object({
  nom: z.string().trim().min(1, "Donne un nom à l'offre").max(40),
  modeles: z
    .array(
      z.object({
        id: z.string().trim().min(1, "Écris le nom du modèle").max(80),
        entree: z.number().min(0).max(1000).default(0),
        sortie: z.number().min(0).max(1000).default(0),
      }),
    )
    .min(1, "Ajoute au moins un modèle")
    .max(8, "8 modèles au plus"),
  niveaux: z.array(z.enum(["low", "medium", "high"])).max(3).default([]),
  niveauDefaut: z.enum(["low", "medium", "high"]).nullable().default(null),
  invite: z.boolean().default(false),
  actif: z.boolean().default(true),
  ordre: z.number().int().min(0).max(999).default(0),
});

/** Chaque modèle doit avoir un fournisseur reconnu ; le niveau par défaut est l'un des niveaux proposés. */
export function verifier(d: z.infer<typeof offreSchema>) {
  for (const m of d.modeles) {
    if (!fournisseurDe(m.id)) {
      throw new HttpError(400, `« ${m.id} » : le nom doit commencer par gpt-, o (o3, o4…), gemini- ou claude-.`);
    }
  }
  const niveauDefaut = d.niveauDefaut && d.niveaux.includes(d.niveauDefaut) ? d.niveauDefaut : (d.niveaux[0] ?? null);
  return { ...d, niveauDefaut, modeleId: d.modeles[0].id, description: "" };
}
