import { NextResponse } from "next/server";
import { z } from "zod";
import { db } from "@/lib/db";
import { env } from "@/lib/env";
import { handle, HttpError, readJson, requireApiUser } from "@/lib/http";
import { getOwnedProject } from "@/lib/projects";

const schema = z.object({ published: z.boolean() });

export const POST = handle(async (req: Request, ctx: RouteContext<"/api/projects/[id]/publish">) => {
  const user = await requireApiUser();
  const { id } = await ctx.params;
  const { published } = await readJson(req, schema);
  const project = await getOwnedProject(user.id, id);

  if (published && !project.currentHtml) {
    throw new HttpError(400, "Génère d'abord ton site avant de le publier");
  }
  await db.project.update({ where: { id }, data: { published } });
  return NextResponse.json({ published, url: `${env.sitesUrl}/p/${project.slug}` });
});
