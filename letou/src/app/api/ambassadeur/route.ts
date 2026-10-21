import { NextResponse } from "next/server";
import { z } from "zod";
import { PAYS, PROFILS } from "@/lib/communaute";
import { db } from "@/lib/db";
import { assertSameOrigin, clientIp, handle, HttpError, readJson } from "@/lib/http";
import { rateLimit } from "@/lib/rate-limit";

/** Devenir ambassadeur letou (formulaire de /communaute) : la candidature est lue dans /wintg/communaute. */
const schema = z.object({
  nom: z.string().trim().min(2, "Écris ton nom").max(80),
  email: z.string().trim().toLowerCase().email("Cette adresse e-mail ne semble pas valide").max(160),
  telephone: z.string().trim().min(8, "Écris ton numéro WhatsApp").max(24),
  pays: z.enum(PAYS, { message: "Choisis ton pays" }),
  ville: z.string().trim().min(2, "Écris ta ville").max(60),
  profil: z.enum(PROFILS, { message: "Choisis ton profil" }),
  motivation: z.string().trim().min(30, "Dis-nous en quelques phrases pourquoi (30 caractères au moins)").max(2000),
  lien: z.string().trim().max(300).optional().default(""),
  // Champ invisible : seul un robot le remplit.
  site_web: z.string().max(200).optional(),
});

export const POST = handle(async (req: Request) => {
  assertSameOrigin(req);
  if (!rateLimit(`ambassadeur:${clientIp(req)}`, 5, 60 * 60 * 1000)) throw new HttpError(429, "Tu as déjà envoyé plusieurs candidatures. Réessaie dans une heure.");
  const d = await readJson(req, schema);
  if (d.site_web) return NextResponse.json({ ok: true });
  const lien = d.lien && /^https?:\/\//i.test(d.lien) ? d.lien : d.lien ? `https://${d.lien}` : null;
  const deja = await db.ambassadeur.findFirst({ where: { email: d.email, createdAt: { gte: new Date(Date.now() - 7 * 24 * 3600 * 1000) } } });
  if (deja) return NextResponse.json({ ok: true, deja: true });
  await db.ambassadeur.create({
    data: { nom: d.nom, email: d.email, telephone: d.telephone, pays: d.pays, ville: d.ville, profil: d.profil, motivation: d.motivation, lien },
  });
  return NextResponse.json({ ok: true });
});
