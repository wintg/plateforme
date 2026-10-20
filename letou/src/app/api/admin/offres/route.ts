import { NextResponse } from "next/server";
import { requireAdminApi } from "@/lib/admin";
import { catalogue, toutesLesOffres } from "@/lib/ai/offres";
import { offreSchema, verifier } from "@/lib/admin-offres";
import { db } from "@/lib/db";
import { handle, readJson } from "@/lib/http";

/** Les offres et le catalogue des modèles. */
export const GET = handle(async () => {
  await requireAdminApi();
  return NextResponse.json({ offres: await toutesLesOffres(), catalogue: catalogue() });
});

/** Nouvelle offre. Une seule offre sert le chat sans compte. */
export const POST = handle(async (req: Request) => {
  await requireAdminApi();
  const d = verifier(await readJson(req, offreSchema));
  const offre = await db.$transaction(async (tx) => {
    if (d.invite) await tx.offre.updateMany({ data: { invite: false } });
    return tx.offre.create({ data: d });
  });
  return NextResponse.json({ offre });
});
