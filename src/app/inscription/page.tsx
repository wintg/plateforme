import type { Metadata } from "next";
import { redirect } from "next/navigation";
import { AuthShell } from "@/components/auth/AuthShell";
import { RegisterForm } from "@/components/auth/RegisterForm";
import { getCurrentUser } from "@/lib/auth";
import { env } from "@/lib/env";

export const metadata: Metadata = { title: "Inscription" };

export default async function RegisterPage() {
  if (await getCurrentUser()) redirect("/tableau-de-bord");
  return (
    <AuthShell title="Crée ton compte" subtitle="Ton premier site en quelques minutes, sans coder.">
      <RegisterForm bonus={env.signupBonusCredits} />
    </AuthShell>
  );
}
