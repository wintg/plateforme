import { NextResponse } from "next/server";
import { z } from "zod";
import { clientIp, handle, HttpError, readJson } from "@/lib/http";
import { rateLimit } from "@/lib/rate-limit";
import { callTchin } from "@/lib/tchin";

const schema = z.object({
  email: z.string().trim().toLowerCase().email("Adresse e-mail invalide").max(120),
});

/** Demande d'un code à six chiffres : c'est Tchin qui l'envoie. */
export const POST = handle(async (req: Request) => {
  if (!rateLimit(`tchin-code:${clientIp(req)}`, 10, 15 * 60 * 1000)) {
    throw new HttpError(429, "Trop de demandes, réessaie dans quelques minutes");
  }
  const { email } = await readJson(req, schema);

  // « letou » : Tchin envoie le code dans l'e-mail aux couleurs de letou (kit v2.0).
  const reply = await callTchin("/api/partner/otp/request", { email, partenaire: "letou" });
  if (!reply) throw new HttpError(503, "Connexion à Tchin impossible. Réessaie dans un instant");
  if (!reply.ok) throw new HttpError(422, reply.message ?? "Impossible d'envoyer le code");

  return NextResponse.json({ ok: true, nouveau: Boolean(reply.nouveau) });
});
