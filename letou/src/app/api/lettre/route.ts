import { NextResponse } from "next/server";
import { z } from "zod";
import { db } from "@/lib/db";
import { clientIp, handle, HttpError, readJson } from "@/lib/http";
import { rateLimit } from "@/lib/rate-limit";

/**
 * Les nouvelles de letou sur WhatsApp (formulaire du pied de page). Même règle de numéro que Tchin
 * (App\Support\LettreWintg) ; les numéros sont gardés dans la base de letou et visibles dans /wintg/pied.
 */
const schema = z.object({
  indicatif: z.string().max(8).default(""),
  numero: z.string().max(24),
  // Champ invisible : seul un robot le remplit.
  site_web: z.string().max(200).optional(),
});

function numeroComplet(indicatif: string, numero: string): string | null {
  const ind = indicatif.replace(/\D/g, "");
  const chiffres = numero.replace(/\D/g, "");
  let complet: string;
  if (numero.trim().startsWith("+")) complet = `+${chiffres}`;
  else if (chiffres.startsWith("00")) complet = `+${chiffres.slice(2)}`;
  // Au Bénin le numéro commence par 01 : on garde le zéro.
  else if (ind && ind.length <= 4) complet = `+${ind.replace(/^0+/, "")}${chiffres}`;
  else return null;
  return /^\+[1-9]\d{7,14}$/.test(complet) ? complet : null;
}

export const POST = handle(async (req: Request) => {
  if (!rateLimit(`lettre:${clientIp(req)}`, 5, 10 * 60_000)) {
    throw new HttpError(429, "Trop d'essais. Réessaie dans quelques minutes.");
  }
  const d = await readJson(req, schema);
  if (d.site_web) return NextResponse.json({ ok: true, message: "C'est noté." });
  const numero = numeroComplet(d.indicatif, d.numero);
  if (!numero) throw new HttpError(400, "Écris l'indicatif de ton pays (par exemple 228) et ton numéro.");
  await db.abonneWhatsapp.upsert({ where: { numero }, create: { numero }, update: {} });
  return NextResponse.json({ ok: true, message: `C'est noté : les nouvelles de letou t'arriveront sur WhatsApp, au ${numero}.` });
});
