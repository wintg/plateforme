import Link from "next/link";
import { BrandLogo } from "./BrandLogo";
import { MobileMenu } from "./MobileMenu";
import { NAV_LINKS } from "./nav-links";

export function SiteHeader({ loggedIn }: { loggedIn: boolean }) {
  const cta = loggedIn
    ? { href: "/tableau-de-bord", label: "Mes sites" }
    : { href: "/inscription", label: "Connexion / Inscription" };

  return (
    <header className="motif sticky top-0 z-50 shrink-0">
      <div className="px-4 sm:px-6 lg:px-8">
        <div className="flex h-16 items-center gap-4 sm:h-[4.3636rem] lg:gap-7">
          <BrandLogo />

          <nav aria-label="Navigation principale" className="hidden min-w-0 items-center gap-1 md:flex">
            {NAV_LINKS.map((l) => (
              <Link
                key={l.href}
                href={l.href}
                className="whitespace-nowrap rounded-full px-3.5 py-2 text-base text-ink/55 transition-colors hover:text-ink"
              >
                {l.label}
              </Link>
            ))}
          </nav>

          <div className="ml-auto hidden shrink-0 items-center md:flex">
            <Link
              href={loggedIn ? cta.href : "/connexion"}
              className="inline-flex h-10 items-center whitespace-nowrap rounded-full bg-ink px-5 text-base text-brand-50 transition-colors hover:bg-brand-500"
            >
              {cta.label}
            </Link>
          </div>

          {/* Mobile */}
          <Link
            href={loggedIn ? cta.href : "/connexion"}
            className="ml-auto inline-flex h-9 shrink-0 items-center whitespace-nowrap rounded-full bg-ink px-3.5 text-[0.7879rem] text-brand-50 transition-colors hover:bg-brand-500 md:hidden"
          >
            {loggedIn ? "Mes sites" : "Connexion"}
          </Link>
          <MobileMenu cta={{ href: loggedIn ? cta.href : "/inscription", label: loggedIn ? "Mes sites" : "Créer mon compte" }} />
        </div>
      </div>
    </header>
  );
}
