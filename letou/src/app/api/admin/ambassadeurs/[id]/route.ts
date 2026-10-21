import { NextResponse } from "next/server";
import { z } from "zod";
import { requireAdminApi } from "@/lib/admin";
import { db } from "@/lib/db";
import { handle, readJson } from "@/lib/http";

/** Accepter ou refuser une candidature d'ambassadeur. */
export const PATCH = handle(async (req: Request, ctx: RouteContext<"/api/admin/ambassadeurs/[id]">) => {
  await requireAdminApi();
  const { id } = await ctx.params;
  const { statut } = await readJson(req, z.object({ statut: z.enum(["nouveau", "accepte", "refuse"]) }));
  await db.ambassadeur.update({ where: { id }, data: { statut } });
  return NextResponse.json({ ok: true });
});
