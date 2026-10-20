import { NextResponse } from "next/server";
import { z } from "zod";
import { db } from "@/lib/db";
import { handle, HttpError, readJson, requireApiUser } from "@/lib/http";
import { rateLimit } from "@/lib/rate-limit";
import { callTchinTool, TchinError } from "@/lib/tchin";

/**
 * Agit sur le compte Tchin de l'utilisateur connecté : POST /api/tchin/creer_lien_paiement { titre, montant }…
 * Les arguments passent tels quels : c'est Tchin qui les vérifie et qui refuse ce qui n'est pas permis.
 */
export const POST = handle(async (req: Request, ctx: RouteContext<"/api/tchin/[outil]">) => {
  const user = await requireApiUser();
  const { outil } = await ctx.params;
  if (!/^[a-z_]{2,40}$/.test(outil)) throw new HttpError(404, "Action inconnue");
  if (!rateLimit(`tchin-outil:${user.id}`, 120, 60 * 1000)) {
    throw new HttpError(429, "Trop d'actions d'un coup, patiente une minute");
  }
  const args = await readJson(req, z.record(z.string(), z.unknown()));

  const { tchinAcces } = await db.user.findUniqueOrThrow({ where: { id: user.id }, select: { tchinAcces: true } });
  try {
    const resultat = await callTchinTool({ tchinAcces }, outil, args);
    return NextResponse.json({ ok: true, resultat });
  } catch (err) {
    if (err instanceof TchinError) throw new HttpError(err.status, err.message);
    throw err;
  }
});
