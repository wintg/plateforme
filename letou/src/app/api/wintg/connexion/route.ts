import { NextResponse } from "next/server";
import { z } from "zod";
import { identifier, ouvrirSessionAdmin } from "@/lib/admin";
import { clientIp, handle, HttpError, readJson } from "@/lib/http";
import { rateLimit } from "@/lib/rate-limit";

const schema = z.object({ email: z.string().trim().max(200), motDePasse: z.string().max(200) });

/** La porte de l'admin (/wintg) : e-mail + mot de passe, 5 essais par quart d'heure. */
export const POST = handle(async (req: Request) => {
  const d = await readJson(req, schema);
  const ip = clientIp(req);
  if (!rateLimit(`wintg:${ip}`, 5, 15 * 60_000) || !rateLimit(`wintg:${d.email.toLowerCase()}`, 10, 60 * 60_000)) {
    throw new HttpError(429, "Trop d'essais. Réessaie dans un quart d'heure.");
  }
  const compte = await identifier(d.email, d.motDePasse);
  if (!compte) throw new HttpError(401, "E-mail ou mot de passe incorrect.");
  await ouvrirSessionAdmin(compte.id);
  return NextResponse.json({ ok: true });
});
