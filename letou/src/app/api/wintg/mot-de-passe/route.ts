import { NextResponse } from "next/server";
import { z } from "zod";
import { hacher, requireAdminApi, verifier } from "@/lib/admin";
import { db } from "@/lib/db";
import { handle, HttpError, readJson } from "@/lib/http";

const schema = z.object({
  actuel: z.string().max(200),
  nouveau: z.string().min(12, "12 caractères au moins").max(200),
});

/** Changer le mot de passe de l'admin : les autres sessions de ce compte sont fermées. */
export const POST = handle(async (req: Request) => {
  const admin = await requireAdminApi();
  const d = await readJson(req, schema);
  const compte = await db.adminCompte.findUniqueOrThrow({ where: { id: admin.id } });
  if (!verifier(d.actuel, compte.hash)) throw new HttpError(400, "Le mot de passe actuel est incorrect.");
  await db.$transaction([
    db.adminCompte.update({ where: { id: admin.id }, data: { hash: hacher(d.nouveau) } }),
    db.adminSession.deleteMany({ where: { adminId: admin.id, id: { not: admin.sessionId } } }),
  ]);
  return NextResponse.json({ ok: true });
});
