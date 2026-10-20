import type { Metadata } from "next";
import { redirect } from "next/navigation";
import { ConnexionTchin } from "@/components/auth/ConnexionTchin";
import { getCurrentUser } from "@/lib/auth";

export const metadata: Metadata = { title: "Connexion" };

export default async function LoginPage({ searchParams }: { searchParams: Promise<Record<string, string | undefined>> }) {
  if (await getCurrentUser()) redirect("/tableau-de-bord");
  const { etape, erreur } = await searchParams;

  return (
    <main className="connexion-letou">
      <ConnexionTchin
        depart={etape === "email" ? "email" : "connexion"}
        erreur={erreur === "compte" ? "Cette adresse est déjà reliée à un autre compte Tchin." : null}
      />
    </main>
  );
}
