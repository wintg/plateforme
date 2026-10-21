import { NextResponse } from "next/server";
import { z } from "zod";
import { requireAdminApi } from "@/lib/admin";
import { raisonEchec } from "@/lib/ai/journal";
import { modeleDepuis, NIVEAUX } from "@/lib/ai/models";
import { streamCompletion } from "@/lib/ai/providers";
import { handle, HttpError, readJson } from "@/lib/http";

/**
 * Tester un modèle depuis l'admin : un vrai petit appel, fait exactement comme pour les utilisateurs (même réglages,
 * réflexion demandée). Renvoie sa réponse, ou le message d'erreur du fournisseur pour comprendre ce qui bloque.
 */
export const POST = handle(async (req: Request) => {
  await requireAdminApi();
  const d = await readJson(req, z.object({ id: z.string().trim().min(1).max(80), effort: z.enum(NIVEAUX).default("low") }));
  const modele = modeleDepuis({ id: d.id, entree: 0, sortie: 0 }, d.effort);
  if (!modele) throw new HttpError(400, "Le nom doit commencer par gpt-, o (o3, o4…), gemini- ou claude-.");
  const debut = Date.now();
  let texte = "";
  let reflexion = false;
  try {
    for await (const ev of streamCompletion({
      model: { ...modele, maxOutput: 4000 },
      system: "Tu es letou. Réponds en une phrase courte, en français.",
      prompt: "Dis bonjour.",
      reflexion: true,
    })) {
      if (ev.type === "text") texte += ev.text;
      else if (ev.type === "reflexion") reflexion = true;
    }
    return NextResponse.json({ ok: true, texte: texte.trim().slice(0, 200), reflexion, ms: Date.now() - debut });
  } catch (err) {
    return NextResponse.json({ ok: false, raison: raisonEchec(err), ms: Date.now() - debut });
  }
});
