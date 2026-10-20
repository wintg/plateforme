import type { Metadata } from "next";
import localFont from "next/font/local";
import { redirect } from "next/navigation";
import { ConnexionTchin } from "@/components/auth/ConnexionTchin";
import { getCurrentUser } from "@/lib/auth";

export const metadata: Metadata = { title: "Connexion" };

// Polices du kit letou v2.0 (SIL OFL 1.1)
const figtree = localFont({ src: "../fonts/Figtree.ttf", variable: "--font-figtree", weight: "300 900" });
const mono = localFont({ src: "../fonts/JetBrainsMono.ttf", variable: "--font-jetbrains", weight: "100 800" });

export default async function LoginPage({ searchParams }: { searchParams: Promise<Record<string, string | undefined>> }) {
  if (await getCurrentUser()) redirect("/tableau-de-bord");
  const { etape, erreur } = await searchParams;

  return (
    <main className={`${figtree.variable} ${mono.variable} connexion-letou`}>
      <ConnexionTchin
        depart={etape === "email" ? "email" : "connexion"}
        erreur={erreur === "compte" ? "Cette adresse est déjà reliée à un autre compte Tchin." : null}
      />
    </main>
  );
}
