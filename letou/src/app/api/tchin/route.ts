import { NextResponse } from "next/server";
import { handle, HttpError, requireApiUser } from "@/lib/http";
import { listTchinTools, TchinError } from "@/lib/tchin";

/** Ce que letou peut faire sur le compte Tchin de l'utilisateur (outils de l'API partenaire). */
export const GET = handle(async () => {
  await requireApiUser();
  try {
    return NextResponse.json({ ok: true, outils: await listTchinTools() });
  } catch (err) {
    if (err instanceof TchinError) throw new HttpError(err.status, err.message);
    throw err;
  }
});
