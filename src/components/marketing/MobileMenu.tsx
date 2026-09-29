"use client";

import Link from "next/link";
import { useEffect, useState } from "react";
import { BrandLogo } from "./BrandLogo";
import { NAV_LINKS } from "./nav-links";

export function MobileMenu({ cta }: { cta: { href: string; label: string } }) {
  const [open, setOpen] = useState(false);

  // Bloque le défilement de la page quand le menu est ouvert
  useEffect(() => {
    document.body.style.overflow = open ? "hidden" : "";
    return () => {
      document.body.style.overflow = "";
    };
  }, [open]);

  return (
    <>
      <button
        type="button"
        aria-label="Ouvrir le menu"
        aria-expanded={open}
        onClick={() => setOpen(true)}
        className="grid h-10 w-10 shrink-0 place-items-center rounded-xl border border-ink/15 text-ink transition-colors hover:bg-ink hover:text-brand-50 md:hidden"
      >
        <svg viewBox="0 0 24 24" className="h-5 w-5" fill="none" stroke="currentColor" strokeWidth="1.8">
          <path d="M4 7h16M4 12h16M4 17h16" strokeLinecap="round" />
        </svg>
      </button>

      {open && (
        <div className="motif fixed inset-0 z-[60] flex flex-col text-ink md:hidden" role="dialog" aria-modal="true" aria-label="Menu">
          <div className="flex h-16 shrink-0 items-center justify-between px-4 sm:px-6">
            <BrandLogo />
            <button
              type="button"
              aria-label="Fermer le menu"
              onClick={() => setOpen(false)}
              className="grid h-10 w-10 place-items-center rounded-xl border border-ink/15 text-ink transition-colors hover:bg-ink hover:text-brand-50"
            >
              <svg viewBox="0 0 24 24" className="h-5 w-5" fill="none" stroke="currentColor" strokeWidth="1.8">
                <path d="M6 6l12 12M18 6L6 18" strokeLinecap="round" />
              </svg>
            </button>
          </div>
          <div className="flex-1 overflow-y-auto px-4 pt-2 sm:px-6">
            <div className="overflow-hidden rounded-3xl bg-white">
              {NAV_LINKS.map((l, i) => (
                <Link
                  key={l.href}
                  href={l.href}
                  onClick={() => setOpen(false)}
                  className={`flex items-center justify-between gap-3 px-5 py-4 text-lg text-ink transition-colors hover:text-brand-500 ${
                    i > 0 ? "border-t border-ink/[.07]" : ""
                  }`}
                >
                  {l.label}
                  <svg viewBox="0 0 24 24" className="h-4 w-4 text-ink/35" fill="none" stroke="currentColor" strokeWidth="2">
                    <path d="M9 6l6 6-6 6" strokeLinecap="round" strokeLinejoin="round" />
                  </svg>
                </Link>
              ))}
            </div>
          </div>
          <div className="shrink-0 px-4 py-5 sm:px-6">
            <Link
              href={cta.href}
              onClick={() => setOpen(false)}
              className="flex h-12 w-full items-center justify-center rounded-full bg-ink text-base text-brand-50 transition-colors hover:bg-brand-500"
            >
              {cta.label}
            </Link>
          </div>
        </div>
      )}
    </>
  );
}
