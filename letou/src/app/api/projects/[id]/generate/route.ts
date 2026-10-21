import { z } from "zod";
import { isGenerating, startGeneration } from "@/lib/ai/generate";
import { referenceImagesSchema } from "@/lib/ai/images";
import { NIVEAUX, resoudre } from "@/lib/ai/offres";
import { minimumCredits } from "@/lib/credits";
import { db } from "@/lib/db";
import { handle, HttpError, readJson, requireApiUser } from "@/lib/http";
import { getOwnedProject } from "@/lib/projects";

const schema = z.object({
  prompt: z.string().trim().min(2, "Écris ta demande").max(20000, "Demande trop longue (20 000 caractères max)"),
  modelId: z.string(),
  niveau: z.enum(NIVEAUX).optional(),
  images: referenceImagesSchema,
});

// Les générations peuvent durer plusieurs minutes
export const maxDuration = 300;

export const POST = handle(async (req: Request, ctx: RouteContext<"/api/projects/[id]/generate">) => {
  const sessionUser = await requireApiUser();
  const { id } = await ctx.params;
  const { prompt, modelId, niveau, images } = await readJson(req, schema);
  await getOwnedProject(sessionUser.id, id);

  // Une offre letou (avec son niveau) : ses modèles, essayés dans l'ordre jusqu'à ce que l'un réponde.
  const choisi = await resoudre(modelId, niveau);
  if (!choisi) throw new HttpError(503, "letou est très demandé en ce moment. Réessaie dans un instant.");
  const model = choisi.modeles[0];

  // Solde relu en base (pas depuis la session) pour être à jour
  const { credits } = await db.user.findUniqueOrThrow({
    where: { id: sessionUser.id },
    select: { credits: true },
  });
  const needed = minimumCredits(model);
  if (credits < needed) {
    throw new HttpError(402, `Crédits insuffisants : il faut au moins ${needed} crédits pour ce modèle.`);
  }
  if (isGenerating(sessionUser.id)) {
    throw new HttpError(409, "Une génération est déjà en cours, patiente quelques secondes");
  }

  const stream = startGeneration({ userId: sessionUser.id, projectId: id, request: prompt, modeles: choisi.modeles, offreId: choisi.offre.id, offreNom: choisi.offre.nom, images });
  return new Response(stream, {
    headers: {
      "Content-Type": "application/x-ndjson; charset=utf-8",
      "Cache-Control": "no-cache, no-transform",
      "X-Accel-Buffering": "no",
    },
  });
});
