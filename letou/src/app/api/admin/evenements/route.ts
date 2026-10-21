import { NextResponse } from "next/server";
import { requireAdminApi } from "@/lib/admin";
import { evenementSchema } from "@/lib/admin-communaute";
import { db } from "@/lib/db";
import { handle, readJson } from "@/lib/http";

/** Créer un événement de la communauté. */
export const POST = handle(async (req: Request) => {
  await requireAdminApi();
  const d = await readJson(req, evenementSchema);
  const evenement = await db.evenement.create({ data: d });
  return NextResponse.json({ evenement });
});
