import { NextResponse, type NextRequest } from "next/server";
import { signInWithTchin } from "@/lib/auth";
import { env } from "@/lib/env";
import { readTchinToken } from "@/lib/tchin";

/** Retour de Tchin : avec un jeton on ouvre la session, sinon on demande l'adresse. */
export async function GET(req: NextRequest) {
  // Parti de l'accueil : on y revient, la conversation s'ouvre à l'adresse (jamais d'adresse libre ici).
  const adresse = req.nextUrl.searchParams.get("depuis") === "accueil" ? `${env.appUrl}/?connexion=email` : `${env.appUrl}/connexion?etape=email`;
  const jeton = req.nextUrl.searchParams.get("sso");
  const account = readTchinToken(jeton);
  if (!account || !jeton) return NextResponse.redirect(adresse);

  try {
    await signInWithTchin(account, jeton);
  } catch (err) {
    console.error("Connexion Tchin :", err);
    return NextResponse.redirect(`${adresse}&erreur=compte`);
  }
  return NextResponse.redirect(`${env.appUrl}/tableau-de-bord`);
}
