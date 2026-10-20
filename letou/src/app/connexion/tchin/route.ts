import { NextResponse } from "next/server";
import { env } from "@/lib/env";
import { tchinSsoUrl } from "@/lib/tchin";

/** Départ : on va voir chez Tchin si la session est déjà ouverte. */
export function GET() {
  return NextResponse.redirect(tchinSsoUrl(`${env.appUrl}/connexion/retour`));
}
