import { NextResponse, type NextRequest } from "next/server";
import { signInWithTchin } from "@/lib/auth";
import { env } from "@/lib/env";
import { readTchinToken } from "@/lib/tchin";

/** Retour de Tchin : avec un jeton on ouvre la session, sinon on demande l'adresse. */
export async function GET(req: NextRequest) {
  // Parti de l'accueil (cookie posé par /connexion/tchin) : on y revient, la conversation s'ouvre à l'adresse.
  const accueil = req.cookies.get("letou_depuis")?.value === "accueil";
  const adresse = accueil ? `${env.appUrl}/?connexion=email` : `${env.appUrl}/connexion?etape=email`;
  // Un message tapé sans compte attend sur /tableau-de-bord/discussion (cookie posé par la zone de saisie).
  const discussion = req.cookies.get("letou_apres")?.value === "discussion";
  const vers = (url: string) => {
    const res = NextResponse.redirect(url);
    if (accueil) res.cookies.delete("letou_depuis");
    return res;
  };

  const account = readTchinToken(req.nextUrl.searchParams.get("sso"));
  if (!account) return vers(adresse);

  try {
    await signInWithTchin(account);
  } catch (err) {
    console.error("Connexion Tchin :", err);
    return vers(`${adresse}&erreur=compte`);
  }
  return vers(`${env.appUrl}${discussion ? "/tableau-de-bord/discussion" : "/tableau-de-bord"}`);
}
