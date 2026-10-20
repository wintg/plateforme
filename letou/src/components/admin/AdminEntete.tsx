import Link from "next/link";
import { Logo } from "@/components/site/Entete";

const PAGES = [
  { href: "/admin/modeles", nom: "Modèles" },
  { href: "/admin/pied", nom: "Pied de page" },
];

/** L'en-tête des pages d'admin, avec les onglets. */
export function AdminEntete({ actif }: { actif: string }) {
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
        </nav>
      </div>
    </header>
  );
}
