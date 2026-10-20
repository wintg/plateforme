import { NextResponse } from "next/server";
import { z } from "zod";
import { db } from "@/lib/db";
import { handle, HttpError, readJson, requireApiUser } from "@/lib/http";
import { getOwnedProject } from "@/lib/projects";

// Restaurer = créer une nouvelle version identique à l'ancienne (l'historique n'est jamais réécrit)
export const POST = handle(
  async (req: Request, ctx: RouteContext<"/api/projects/[id]/versions/[number]/restore">) => {
    const user = await requireApiUser();
    const { id, number } = await ctx.params;
    await readJson(req, z.object({}).passthrough());
    await getOwnedProject(user.id, id);

    const source = await db.version.findUnique({
      where: { projectId_number: { projectId: id, number: Number(number) || 0 } },
    });
    if (!source) throw new HttpError(404, "Version introuvable");

    const version = await db.$transaction(async (tx) => {
      const last = await tx.version.findFirstOrThrow({
        where: { projectId: id },
        orderBy: { number: "desc" },
        select: { number: true },
      });
      const created = await tx.version.create({
        data: {
          projectId: id,
          number: last.number + 1,
          html: source.html,
          prompt: `Restauration de la version ${source.number}`,
          modelId: source.modelId,
        },
      });
      await tx.project.update({ where: { id }, data: { currentHtml: source.html } });
      await tx.message.create({
        data: {
          projectId: id,
          role: "ASSISTANT",
          content: `Version ${source.number} restaurée (nouvelle version ${created.number}).`,
          versionId: created.id,
        },
      });
      return created;
    });

    return NextResponse.json({ versionNumber: version.number, html: version.html });
  },
);
