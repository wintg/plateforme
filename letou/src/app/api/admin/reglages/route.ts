import { NextResponse } from "next/server";
import { z } from "zod";
import { requireAdminApi } from "@/lib/admin";
import { db } from "@/lib/db";
import { handle, readJson } from "@/lib/http";
import { CLES } from "@/lib/reglages";

// Un lien vide efface le réglage ; sinon une adresse http(s) (ou « # » pour masquer).
const lien = z.string().trim().max(500).refine((v) => v === "" || v === "#" || /^https?:\/\/\S+$/.test(v), "Un lien doit commencer par https://");
const schema = z.object(Object.fromEntries(CLES.map((c) => [c, lien.optional()])) as Record<(typeof CLES)[number], z.ZodOptional<typeof lien>>);

/** Enregistre les réglages du pied de page (réseaux, communauté). */
export const PUT = handle(async (req: Request) => {
  await requireAdminApi();
  const d = await readJson(req, schema);
  await db.$transaction(
    Object.entries(d).map(([cle, valeur]) =>
      valeur ? db.reglage.upsert({ where: { cle }, create: { cle, valeur }, update: { valeur } }) : db.reglage.deleteMany({ where: { cle } }),
    ),
  );
  return NextResponse.json({ ok: true });
});
