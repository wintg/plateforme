import Link from "next/link";
import { Flag } from "@/components/Flag";
import { COUNTRIES, COUNTRY_CODES } from "@/lib/countries";
import { BrandLogo } from "./BrandLogo";

const COLUMNS = [
  {
    title: "Produit",
    links: [
      { href: "/#produit", label: "Fonctionnalités" },
      { href: "/#exemples", label: "Exemples" },
      { href: "/#tarifs", label: "Tarifs" },
      { href: "/#faq", label: "Questions fréquentes" },
    ],
  },
  {
    title: "Compte",
    links: [
      { href: "/inscription", label: "Créer un compte" },
      { href: "/connexion", label: "Connexion" },
      { href: "/tableau-de-bord", label: "Mes sites" },
    ],
  },
];

export function SiteFooter() {
  return (
    <footer className="border-t border-white/10 bg-night text-white/60">
      <div className="mx-auto grid max-w-7xl gap-10 px-4 py-14 sm:px-6 md:grid-cols-[1.5fr_1fr_1fr]">
        <div>
          <BrandLogo height={40} />
          <p className="mt-4 max-w-sm text-sm leading-relaxed">
            La façon la plus simple de mettre ton activité en ligne. Décris ton idée, l&apos;IA crée ton site, tu le
            publies. Pensé pour l&apos;Afrique de l&apos;Ouest.
          </p>
          <p className="mt-4 flex flex-wrap gap-x-3 gap-y-1 text-sm">
            {COUNTRY_CODES.map((code) => (
              <span key={code} className="inline-flex items-center gap-1.5 whitespace-nowrap">
                <Flag country={code} /> {COUNTRIES[code].name}
              </span>
            ))}
          </p>
        </div>
        {COLUMNS.map((col) => (
          <div key={col.title}>
            <p className="text-sm font-semibold text-white">{col.title}</p>
            <ul className="mt-4 space-y-2.5 text-sm">
              {col.links.map((l) => (
                <li key={l.href}>
                  <Link href={l.href} className="transition hover:text-brand-300">
                    {l.label}
                  </Link>
                </li>
              ))}
            </ul>
          </div>
        ))}
      </div>
      <div className="border-t border-white/10">
        <p className="mx-auto max-w-7xl px-4 py-6 text-xs sm:px-6">© {new Date().getFullYear()} Lètou. Tous droits réservés.</p>
      </div>
    </footer>
  );
}
