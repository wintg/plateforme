import { NextResponse } from "next/server";
import { z } from "zod";
import { signInWithTchin } from "@/lib/auth";
import { clientIp, handle, HttpError, readJson } from "@/lib/http";
import { rateLimit } from "@/lib/rate-limit";
import { env } from "@/lib/env";
import { callTchin, readTchinToken, tchinLoginUrl } from "@/lib/tchin";

const schema = z.object({
  email: z.string().trim().toLowerCase().email("Adresse e-mail invalide").max(120),
  code: z.string().trim().regex(/^\d{6}$/, "Le code a six chiffres"),
});

/** Vérification du code chez Tchin, puis ouverture de la session letou. */
export const POST = handle(async (req: Request) => {
  if (!rateLimit(`tchin-verifier:${clientIp(req)}`, 20, 15 * 60 * 1000)) {
    throw new HttpError(429, "Trop de tentatives, réessaie dans quelques minutes");
  }
  const data = await readJson(req, schema);

  const reply = await callTchin("/api/partner/otp/verify", data);
  if (!reply) throw new HttpError(503, "Connexion à Tchin impossible. Réessaie dans un instant");
  if (!reply.ok) throw new HttpError(422, reply.message ?? "Code incorrect");

  const account = readTchinToken(reply.jeton);
  if (!account || !reply.jeton) {
    console.error("Connexion Tchin : jeton illisible");
    throw new HttpError(502, "Réponse inattendue de Tchin");
  }

  try {
    await signInWithTchin(account, reply.jeton);
  } catch (err) {
    throw new HttpError(409, (err as Error).message);
  }
  return NextResponse.json({ ok: true, redirect: tchinLoginUrl(reply.connexion, `${env.appUrl}/tableau-de-bord`) });
});
