import Anthropic from "@anthropic-ai/sdk";
import { GoogleGenAI } from "@google/genai";
import { NextResponse } from "next/server";
import OpenAI from "openai";
import { requireAdminApi } from "@/lib/admin";
import { cle, FOURNISSEURS, type Fournisseur } from "@/lib/cles";
import { handle, HttpError } from "@/lib/http";

/** Les modèles que la clé d'un fournisseur peut appeler (pour écrire le bon nom dans une offre). */
export const GET = handle(async (req: Request) => {
  await requireAdminApi();
  const f = new URL(req.url).searchParams.get("fournisseur") as Fournisseur;
  if (!FOURNISSEURS.includes(f)) throw new HttpError(400, "Fournisseur inconnu");
  const apiKey = await cle(f);
  if (!apiKey) throw new HttpError(400, "Aucune clé pour ce fournisseur.");
  const ids: string[] = [];
  if (f === "openai") {
    for await (const m of new OpenAI({ apiKey }).models.list()) ids.push(m.id);
  } else if (f === "anthropic") {
    for await (const m of new Anthropic({ apiKey }).models.list({ limit: 100 })) ids.push(m.id);
  } else {
    // Seulement les modèles qui écrivent du texte (generateContent).
    const pager = await new GoogleGenAI({ apiKey }).models.list({ config: { pageSize: 200 } });
    for await (const m of pager) {
      if (m.name && (m.supportedActions ?? []).includes("generateContent")) ids.push(m.name.replace(/^models\//, ""));
    }
  }
  return NextResponse.json({ modeles: ids.sort() });
});
