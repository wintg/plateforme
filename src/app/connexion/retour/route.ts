import { NextResponse, type NextRequest } from "next/server";
import { signInWithTchin } from "@/lib/auth";
import { env } from "@/lib/env";
import { readTchinToken } from "@/lib/tchin";

/** Retour de Tchin : avec un jeton on ouvre la session, sinon on demande l'adresse. */
export async function GET(req: NextRequest) {
  const account = readTchinToken(req.nextUrl.searchParams.get("sso"));
  if (!account) return NextResponse.redirect(`${env.appUrl}/connexion?etape=email`);

  try {
    await signInWithTchin(account);
  } catch (err) {
    console.error("Connexion Tchin :", err);
    return NextResponse.redirect(`${env.appUrl}/connexion?etape=email&erreur=compte`);
  }
  return NextResponse.redirect(`${env.appUrl}/tableau-de-bord`);
}
