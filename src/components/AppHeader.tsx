import Link from "next/link";
import type { SafeUser } from "@/lib/auth";
import { formatCredits } from "@/lib/format";
import { Logo } from "./Logo";
import { LogoutButton } from "./LogoutButton";

export function AppHeader({ user }: { user: SafeUser }) {
  return (
    <header className="sticky top-0 z-30 border-b border-stone-200 bg-white/90 backdrop-blur">
      <div className="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4">
        <Logo href="/tableau-de-bord" />
        <nav className="flex items-center gap-3 sm:gap-5">
          <Link href="/tableau-de-bord" className="hidden text-sm font-medium text-stone-600 hover:text-stone-900 sm:block">
            Mes sites
          </Link>
          <Link
            href="/credits"
            className="flex items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1.5 text-sm font-semibold text-brand-700 ring-1 ring-brand-200 hover:bg-brand-100"
          >
            <span aria-hidden>⚡</span>
            {formatCredits(user.credits)} crédits
          </Link>
          <LogoutButton />
        </nav>
      </div>
    </header>
  );
}
