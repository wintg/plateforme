import { NextResponse } from "next/server";
import { z } from "zod";
import { db } from "@/lib/db";
import { handle, readJson, requireApiUser } from "@/lib/http";
import { publicSlug } from "@/lib/slug";

const schema = z.object({
  prompt: z.string().trim().min(10, "Décris ton site en quelques phrases (10 caractères minimum)").max(10000, "Description trop longue (10 000 caractères max)"),
});

function nameFromPrompt(prompt: string) {
  const firstLine = prompt.split(/[.\n!?]/)[0]?.trim() ?? "Mon site";
  return firstLine.length > 50 ? `${firstLine.slice(0, 47)}...` : firstLine || "Mon site";
}

export const POST = handle(async (req: Request) => {
  const user = await requireApiUser();
  const { prompt } = await readJson(req, schema);

  const name = nameFromPrompt(prompt);
  const project = await db.project.create({
    data: { userId: user.id, name, slug: publicSlug(name) },
  });
  return NextResponse.json({ id: project.id });
});
