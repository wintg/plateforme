import { z } from "zod";

// Images de référence jointes par l'utilisateur (maquette, capture d'un site, charte...).
// Elles sont compressées dans le navigateur avant l'envoi (voir src/lib/image-client.ts).

export const MAX_IMAGES = 4;
/** ~1,5 Mo par image une fois décodée */
const MAX_BASE64_LENGTH = 2_000_000;

export const referenceImageSchema = z.object({
  mediaType: z.enum(["image/jpeg", "image/png", "image/webp"], { message: "Format d'image non pris en charge (JPEG, PNG ou WebP)" }),
  data: z
    .string()
    .max(MAX_BASE64_LENGTH, "Image trop lourde (1,5 Mo maximum)")
    .regex(/^[A-Za-z0-9+/]+={0,2}$/, "Image invalide"),
});

export const referenceImagesSchema = z
  .array(referenceImageSchema)
  .max(MAX_IMAGES, `${MAX_IMAGES} images maximum`)
  .optional()
  .default([]);

export type ReferenceImage = z.infer<typeof referenceImageSchema>;
