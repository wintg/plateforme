import Anthropic from "@anthropic-ai/sdk";
import { GoogleGenAI } from "@google/genai";
import { NextResponse } from "next/server";
import OpenAI from "openai";
import { z } from "zod";
import { requireAdminApi } from "@/lib/admin";
import { cle, enregistrerCle, etatDesCles, FOURNISSEURS } from "@/lib/cles";
import { handle, HttpError, readJson } from "@/lib/http";

const fournisseur = z.enum(FOURNISSEURS);

/** L'état des clés (jamais les clés elles-mêmes). */
export const GET = handle(async () => {
  await requireAdminApi();
  return NextResponse.json({ cles: await etatDesCles() });
});

/** Coller (ou retirer, si vide) la clé d'un fournisseur. */
export const PUT = handle(async (req: Request) => {
  await requireAdminApi();
  const d = await readJson(req, z.object({ fournisseur, valeur: z.string().max(400).nullable() }));
  await enregistrerCle(d.fournisseur, d.valeur);
  return NextResponse.json({ cles: await etatDesCles() });
});

/** Tester une clé : on demande la liste des modèles au fournisseur (gratuit, aucun token consommé). */
export const POST = handle(async (req: Request) => {
  await requireAdminApi();
  const { fournisseur: f } = await readJson(req, z.object({ fournisseur }));
  const apiKey = await cle(f);
  if (!apiKey) throw new HttpError(400, "Aucune clé pour ce fournisseur.");
  try {
    if (f === "openai") await new OpenAI({ apiKey }).models.list();
    else if (f === "anthropic") await new Anthropic({ apiKey }).models.list({ limit: 1 });
    else await new GoogleGenAI({ apiKey }).models.list({ config: { pageSize: 1 } });
    return NextResponse.json({ ok: true });
  } catch (err) {
    const status = (err as { status?: number }).status;
    throw new HttpError(400, status === 401 || status === 403 ? "Clé refusée par le fournisseur (invalide ou désactivée)." : "Le fournisseur ne répond pas pour le moment. Réessaie.");
  }
});
