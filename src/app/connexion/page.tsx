import type { Metadata } from "next";
import { redirect } from "next/navigation";
import { AuthShell } from "@/components/auth/AuthShell";
import { LoginForm } from "@/components/auth/LoginForm";
import { getCurrentUser } from "@/lib/auth";

export const metadata: Metadata = { title: "Connexion" };

export default async function LoginPage() {
  if (await getCurrentUser()) redirect("/tableau-de-bord");
  return (
    <AuthShell title="Bon retour 👋" subtitle="Connecte-toi pour retrouver tes sites.">
      <LoginForm />
    </AuthShell>
  );
}
