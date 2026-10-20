import { NextResponse } from "next/server";
import { z } from "zod";
import { requireAdminApi } from "@/lib/admin";
import { db } from "@/lib/db";
import { handle, HttpError, readJson } from "@/lib/http";
import { offreSchema, verifier } from "@/lib/admin-offres";

async function trouver(id: string) {
  const o = await db.offre.findUnique({ where: { id } });
  if (!o) throw new HttpError(404, "Offre introuvable");
  return o;
}

export const PATCH = handle(async (req: Request, ctx: RouteContext<"/api/admin/offres/[id]">) => {
  await requireAdminApi();
  const { id } = await ctx.params;
  await trouver(id);
  const d = verifier(await readJson(req, offreSchema));
  const offre = await db.$transaction(async (tx) => {
    if (d.invite) await tx.offre.updateMany({ where: { id: { not: id } }, data: { invite: false } });
    return tx.offre.update({ where: { id }, data: d });
  });
  return NextResponse.json({ offre });
});

export const DELETE = handle(async (req: Request, ctx: RouteContext<"/api/admin/offres/[id]">) => {
  await requireAdminApi();
  const { id } = await ctx.params;
  await readJson(req, z.object({}).passthrough());
  await trouver(id);
  // Les messages gardent l'identifiant comme simple texte : rien à défaire ailleurs.
  await db.offre.delete({ where: { id } });
  return NextResponse.json({ ok: true });
});
