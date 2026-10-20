import { NextResponse, type NextRequest } from "next/server";
import { env } from "@/lib/env";
import { tchinSsoUrl } from "@/lib/tchin";

/**
 * Départ : on va voir chez Tchin si la session est déjà ouverte. « depuis=accueil » : la conversation
 * de l'accueil ; sans session, Tchin nous ramène sur l'accueil, à l'étape de l'adresse.
 */
export function GET(req: NextRequest) {
  const depuis = req.nextUrl.searchParams.get("depuis") === "accueil" ? "?depuis=accueil" : "";
  return NextResponse.redirect(tchinSsoUrl(`${env.appUrl}/connexion/retour${depuis}`));
}
