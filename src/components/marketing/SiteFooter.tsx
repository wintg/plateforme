import Image from "next/image";
import Link from "next/link";
import { BrandLogo } from "./BrandLogo";

const LINKS = [
  { href: "/#tarifs", label: "Tarifs" },
  { href: "/#exemples", label: "Exemples" },
  { href: "/#comment", label: "Comment ça marche" },
  { href: "/#faq", label: "Questions" },
  { href: "/inscription", label: "Créer un compte" },
  { href: "/connexion", label: "Connexion" },
];

export function SiteFooter({ whatsappUrl }: { whatsappUrl?: string | null }) {
  return (
    <footer className="mx-auto w-[92%] pb-10">
      <div className="rounded-[2rem] bg-ink px-7 py-10 text-brand-50 sm:px-10 sm:py-12">
        <div className="flex flex-col gap-10 md:flex-row md:justify-between">
          <div>
            <BrandLogo height={30} />
            <p className="mt-5 text-lg text-brand-500">Votre activité mérite d&apos;être vue.</p>
            {whatsappUrl && (
              <a
                href={whatsappUrl}
                target="_blank"
                rel="noopener"
                aria-label="WhatsApp"
                className="mt-5 grid h-10 w-10 place-items-center rounded-full border border-white/15 text-brand-50 transition-colors hover:bg-brand-500"
              >
                <WhatsAppIcon className="h-[18px] w-[18px]" />
              </a>
            )}
          </div>
          <ul className="grid grid-cols-2 gap-x-14 gap-y-4 text-[15px]">
            {LINKS.map((l) => (
              <li key={l.href}>
                <Link href={l.href} className="text-brand-50/75 transition-colors hover:text-brand-300">
                  {l.label}
                </Link>
              </li>
            ))}
          </ul>
        </div>

        <div className="mt-10 flex flex-col gap-4 border-t border-white/10 pt-6 sm:flex-row sm:items-center sm:justify-between">
          <p className="text-[13px] text-brand-50/45">© {new Date().getFullYear()} Lètou — Tous droits réservés.</p>
          <a
            href="https://wintg.group"
            target="_blank"
            rel="noopener"
            className="inline-flex h-11 items-center justify-center gap-3 rounded-full border border-white/10 px-5 text-[15px] text-brand-50/70 transition-colors hover:border-white/25"
          >
            Propulsé par
            <Image src="/brand/wintg.png" alt="WINTG" width={55} height={20} className="h-5 w-auto" />
          </a>
        </div>
      </div>
    </footer>
  );
}

export function WhatsAppIcon({ className }: { className?: string }) {
  return (
    <svg viewBox="0 0 24 24" className={className} fill="currentColor" aria-hidden>
      <path d="M17.47 14.38c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.49 0 1.47 1.07 2.89 1.22 3.09.15.2 2.1 3.2 5.08 4.49.71.31 1.26.49 1.69.63.71.23 1.36.2 1.87.12.57-.08 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.41-.07-.13-.27-.2-.57-.35zM12.05 21.5h-.01a9.4 9.4 0 01-4.79-1.31l-.34-.2-3.56.93.95-3.47-.22-.36a9.38 9.38 0 01-1.44-5.01c0-5.19 4.23-9.41 9.42-9.41 2.51 0 4.88.98 6.65 2.76a9.35 9.35 0 012.75 6.66c0 5.19-4.23 9.41-9.41 9.41zm8.01-17.42A11.26 11.26 0 0012.05.75C5.8.75.72 5.83.72 12.08c0 2 .52 3.95 1.52 5.66L.62 23.25l5.64-1.48a11.3 11.3 0 005.4 1.37h.01c6.25 0 11.33-5.08 11.33-11.33 0-3.03-1.18-5.87-3.32-8.01z" />
    </svg>
  );
}
