import Link from "next/link";
import { BrandLogo } from "./BrandLogo";

const LINKS = [
  { href: "/#produit", label: "Produit" },
  { href: "/#exemples", label: "Exemples" },
  { href: "/#comment", label: "Comment ça marche" },
  { href: "/#tarifs", label: "Tarifs" },
];

export function SiteNav({ loggedIn }: { loggedIn: boolean }) {
  const cta = loggedIn
    ? { href: "/tableau-de-bord", label: "Mes sites" }
    : { href: "/inscription", label: "Commencer" };

  return (
    <header className="absolute inset-x-0 top-0 z-40">
      <div className="mx-auto flex h-20 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6">
        <BrandLogo />

        {/* Ordinateur : navigation en pilule "verre" */}
        <nav
          aria-label="Navigation principale"
          className="hidden items-center gap-1 rounded-full border border-white/10 bg-white/[0.04] p-1.5 pl-5 backdrop-blur-md lg:flex"
        >
          {LINKS.map((l) => (
            <Link key={l.href} href={l.href} className="rounded-full px-3.5 py-2 text-sm font-medium text-white/75 transition hover:text-white">
              {l.label}
            </Link>
          ))}
          {!loggedIn && (
            <Link href="/connexion" className="rounded-full px-3.5 py-2 text-sm font-medium text-white/75 transition hover:text-white">
              Connexion
            </Link>
          )}
          <Link
            href={cta.href}
            className="ml-2 rounded-full bg-white px-5 py-2 text-sm font-semibold text-night transition hover:bg-brand-100"
          >
            {cta.label}
          </Link>
        </nav>

        {/* Mobile : menu déroulant sans JavaScript */}
        <details className="group relative lg:hidden">
          <summary className="flex cursor-pointer list-none items-center gap-2 rounded-full border border-white/15 bg-white/5 px-4 py-2 text-sm font-semibold text-white backdrop-blur-md [&::-webkit-details-marker]:hidden">
            Menu
            <svg viewBox="0 0 24 24" className="h-4 w-4 transition group-open:rotate-180" fill="none" stroke="currentColor" strokeWidth="2">
              <path d="M6 9l6 6 6-6" strokeLinecap="round" strokeLinejoin="round" />
            </svg>
          </summary>
          <div className="absolute right-0 mt-2 w-64 rounded-2xl border border-white/10 bg-night/95 p-2 shadow-2xl backdrop-blur-xl">
            {LINKS.map((l) => (
              <Link key={l.href} href={l.href} className="block rounded-xl px-4 py-3 text-sm font-medium text-white/80 hover:bg-white/5 hover:text-white">
                {l.label}
              </Link>
            ))}
            {!loggedIn && (
              <Link href="/connexion" className="block rounded-xl px-4 py-3 text-sm font-medium text-white/80 hover:bg-white/5 hover:text-white">
                Connexion
              </Link>
            )}
            <Link href={cta.href} className="mt-1 block rounded-xl bg-brand-500 px-4 py-3 text-center text-sm font-semibold text-white">
              {cta.label}
            </Link>
          </div>
        </details>
      </div>
    </header>
  );
}
