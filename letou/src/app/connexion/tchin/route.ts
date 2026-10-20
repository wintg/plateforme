import { NextResponse, type NextRequest } from "next/server";
import { env } from "@/lib/env";
import { tchinSsoUrl } from "@/lib/tchin";

/**
 * Départ : on va voir chez Tchin si la session est déjà ouverte. L'adresse de retour reste celle que
 * Tchin connaît déjà ; « depuis=accueil » est gardé dans un cookie de 5 minutes, pour revenir sur
 * l'accueil (la conversation s'y rouvre à l'étape de l'adresse) au lieu de la page /connexion.
 */
export function GET(req: NextRequest) {
  const res = NextResponse.redirect(tchinSsoUrl(`${env.appUrl}/connexion/retour`));
  if (req.nextUrl.searchParams.get("depuis") === "accueil") {
    res.cookies.set("letou_depuis", "accueil", { httpOnly: true, secure: env.isProd, sameSite: "lax", path: "/", maxAge: 300 });
  }
  return res;
}
