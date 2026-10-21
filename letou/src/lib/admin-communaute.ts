import { z } from "zod";

/** Ce que l'admin envoie pour un événement de la communauté. */
export const evenementSchema = z.object({
  titre: z.string().trim().min(2, "Donne un titre à l'événement").max(120),
  description: z.string().trim().max(600).default(""),
  date: z.coerce.date({ message: "Choisis la date et l'heure" }),
  lieu: z.string().trim().max(80).default(""),
  enLigne: z.boolean().default(false),
  lien: z
    .string()
    .trim()
    .max(300)
    .nullable()
    .default(null)
    .transform((v) => (v ? (/^https?:\/\//i.test(v) ? v : `https://${v}`) : null)),
  actif: z.boolean().default(true),
});
