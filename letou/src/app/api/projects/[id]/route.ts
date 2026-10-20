import { NextResponse } from "next/server";
import { z } from "zod";
import { db } from "@/lib/db";
import { handle, readJson, requireApiUser } from "@/lib/http";
import { getOwnedProject } from "@/lib/projects";

const patchSchema = z.object({
  name: z.string().trim().min(1, "Le nom ne peut pas être vide").max(80),
});

export const PATCH = handle(async (req: Request, ctx: RouteContext<"/api/projects/[id]">) => {
  const user = await requireApiUser();
  const { id } = await ctx.params;
  const { name } = await readJson(req, patchSchema);
  await getOwnedProject(user.id, id);
  await db.project.update({ where: { id }, data: { name } });
  return NextResponse.json({ ok: true });
});

export const DELETE = handle(async (req: Request, ctx: RouteContext<"/api/projects/[id]">) => {
  const user = await requireApiUser();
  const { id } = await ctx.params;
  await readJson(req, z.object({}).passthrough());
  await getOwnedProject(user.id, id);
  await db.project.delete({ where: { id } });
  return NextResponse.json({ ok: true });
});
