import type { Metadata, Viewport } from "next";
import { Slabo_13px, Slabo_27px } from "next/font/google";
import localFont from "next/font/local";
import { cookies } from "next/headers";
import { BandeauTest } from "@/components/site/BandeauTest";
import "./globals.css";

const slabo27 = Slabo_27px({ subsets: ["latin"], weight: "400", variable: "--font-slabo27" });
const slabo13 = Slabo_13px({ subsets: ["latin"], weight: "400", variable: "--font-slabo13" });

// Polices du kit letou v2.0 (SIL OFL 1.1) : Figtree pour le texte, JetBrains Mono pour les titres et les labels.
const figtree = localFont({ src: "./fonts/Figtree.ttf", variable: "--font-figtree", weight: "300 900" });
const mono = localFont({ src: "./fonts/JetBrainsMono.ttf", variable: "--font-jetbrains", weight: "100 800" });

export const metadata: Metadata = {
  title: { default: "letou - Décris ton activité, letou crée ton site", template: "%s · letou" },
  description:
    "Décris ton activité : letou crée ton site professionnel en moins d'une heure, avec les paiements Mobile Money de Tchin déjà branchés. Togo, Bénin, Burkina Faso, Sénégal, Côte d'Ivoire.",
};

// Le thème : sombre par défaut, clair si on l'a choisi dans le pied de page (cookie letou_theme).
async function themeChoisi() {
  return (await cookies()).get("letou_theme")?.value === "clair" ? "clair" : "sombre";
}

export async function generateViewport(): Promise<Viewport> {
  const clair = (await themeChoisi()) === "clair";
  return { themeColor: clair ? "#fff4e3" : "#171310", colorScheme: clair ? "light" : "dark" };
}

export default async function RootLayout({ children }: Readonly<{ children: React.ReactNode }>) {
  return (
    <html lang="fr" data-theme={await themeChoisi()} className={`${slabo27.variable} ${slabo13.variable} ${figtree.variable} ${mono.variable}`}>
      <body className="min-h-screen">
        <BandeauTest />
        {children}
      </body>
    </html>
  );
}
