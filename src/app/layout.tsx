import type { Metadata, Viewport } from "next";
import { Slabo_13px, Slabo_27px } from "next/font/google";
import "./globals.css";

const slabo27 = Slabo_27px({ subsets: ["latin"], weight: "400", variable: "--font-slabo27" });
const slabo13 = Slabo_13px({ subsets: ["latin"], weight: "400", variable: "--font-slabo13" });

export const metadata: Metadata = {
  title: { default: "Lètou — Créez votre site web avec l'IA, en quelques minutes.", template: "%s · Lètou" },
  description:
    "Décrivez votre activité, Lètou crée votre site web grâce à l'IA. Paiement en FCFA par Mobile Money. Togo, Bénin, Burkina Faso, Sénégal, Côte d'Ivoire.",
};

export const viewport: Viewport = { themeColor: "#fdf6ec" };

export default function RootLayout({ children }: Readonly<{ children: React.ReactNode }>) {
  return (
    <html lang="fr" className={`${slabo27.variable} ${slabo13.variable}`}>
      <body className="min-h-screen">{children}</body>
    </html>
  );
}
