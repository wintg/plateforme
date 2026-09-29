import type { Metadata, Viewport } from "next";
import { Instrument_Serif, Plus_Jakarta_Sans } from "next/font/google";
import "./globals.css";

const jakarta = Plus_Jakarta_Sans({ subsets: ["latin"], variable: "--font-jakarta" });
const serif = Instrument_Serif({ subsets: ["latin"], weight: "400", style: ["normal", "italic"], variable: "--font-serif" });

export const metadata: Metadata = {
  title: { default: "Lètou · Crée ton site web avec l'IA", template: "%s · Lètou" },
  description:
    "Décris ton activité, Lètou crée ton site web en quelques minutes grâce à l'IA. Paiement en FCFA par mobile money. Togo, Bénin, Burkina Faso, Sénégal, Côte d'Ivoire.",
};

export const viewport: Viewport = { themeColor: "#e07920" };

export default function RootLayout({ children }: Readonly<{ children: React.ReactNode }>) {
  return (
    <html lang="fr" className={`${jakarta.variable} ${serif.variable}`}>
      <body className="min-h-screen">{children}</body>
    </html>
  );
}
