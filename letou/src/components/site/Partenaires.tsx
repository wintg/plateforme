import type { Partenaire } from "@/lib/partenaires";

/**
 * Les logos des partenaires (espace Wintg, sans letou), sous la grande carte du haut : une ligne qui défile sans fin,
 * en silhouette d'une seule couleur pour rester lisible en sombre comme en clair. Deux moitiés identiques : la boucle
 * ne se voit pas.
 */
export function Partenaires({ liste }: { liste: Partenaire[] }) {
  if (liste.length === 0) return null;
  const passes = Math.max(2, Math.ceil(8 / liste.length));
  const moitie = Array.from({ length: passes }, () => liste).flat();
  return (
    <section className="lt-partenaires" aria-label="Nos partenaires">
      <p>Ils avancent avec nous</p>
      <div className="lt-partenaires-ligne">
        <ul>
          {[0, 1].map((m) =>
            moitie.map((p, i) => (
              <li key={`${m}-${i}`} aria-hidden={m === 1 || i >= liste.length ? true : undefined}>
                {/* eslint-disable-next-line @next/next/no-img-element */}
                <img src={p.src} alt={m === 0 && i < liste.length ? p.nom : ""} width={p.largeur} height={p.hauteur} loading="lazy" decoding="async" />
              </li>
            )),
          )}
        </ul>
      </div>
    </section>
  );
}
