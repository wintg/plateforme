import type { Metadata, Viewport } from "next";
import { Slabo_13px, Slabo_27px } from "next/font/google";
import localFont from "next/font/local";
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

export const viewport: Viewport = {
  // Le site reste en clair, même quand le téléphone est en mode sombre.
  themeColor: "#E67A1E",
  colorScheme: "light",
};

export default function RootLayout({ children }: Readonly<{ children: React.ReactNode }>) {
  return (
    <html lang="fr" className={`${slabo27.variable} ${slabo13.variable} ${figtree.variable} ${mono.variable}`}>
      <body className="min-h-screen">
        <BandeauTest />
        {children}
      </body>
    </html>
  );
}
