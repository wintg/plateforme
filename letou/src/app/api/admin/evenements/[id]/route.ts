import { NextResponse } from "next/server";
import { requireAdminApi } from "@/lib/admin";
import { evenementSchema } from "@/lib/admin-communaute";
import { db } from "@/lib/db";
import { handle, readJson } from "@/lib/http";

/** Modifier ou supprimer un événement. */
export const PATCH = handle(async (req: Request, ctx: RouteContext<"/api/admin/evenements/[id]">) => {
  await requireAdminApi();
  const { id } = await ctx.params;
  const d = await readJson(req, evenementSchema);
  const evenement = await db.evenement.update({ where: { id }, data: d });
  return NextResponse.json({ evenement });
});

export const DELETE = handle(async (_req: Request, ctx: RouteContext<"/api/admin/evenements/[id]">) => {
  await requireAdminApi();
  const { id } = await ctx.params;
  await db.evenement.delete({ where: { id } }).catch(() => null);
  return NextResponse.json({ ok: true });
});
