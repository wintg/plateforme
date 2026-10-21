"use client";

import Link from "next/link";
import { useRouter } from "next/navigation";
import { Logo } from "@/components/site/Entete";
import { postJson } from "@/lib/client";

const PAGES = [
  { href: "/wintg/modeles", nom: "Modèles" },
  { href: "/wintg/ressources", nom: "Ressources" },
  { href: "/wintg/depenses", nom: "Dépenses" },
  { href: "/wintg/communaute", nom: "Communauté" },
  { href: "/wintg/pied", nom: "Pied de page" },
  { href: "/wintg/compte", nom: "Mon compte" },
];

/** L'en-tête de l'admin (/wintg) : les onglets et la déconnexion. */
export function AdminEntete({ actif }: { actif: string }) {
  const router = useRouter();
  return (
    <header className="lt-entete">
      <div className="lt-conteneur lt-entete-ligne">
        <Logo />
        <nav className="adm-onglets" aria-label="Admin">
          {PAGES.map((p) => (
            <Link key={p.href} href={p.href} className="adm-onglet" aria-current={p.href === actif ? "page" : undefined}>
              {p.nom}
            </Link>
          ))}
          <button
            type="button"
            className="adm-onglet"
            onClick={async () => {
              await postJson("/api/wintg/deconnexion", {}).catch(() => {});
              router.replace("/wintg");
            }}
          >
            Sortir
          </button>
        </nav>
      </div>
    </header>
  );
}
