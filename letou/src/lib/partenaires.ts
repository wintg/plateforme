/**
 * Les logos des partenaires de Wintg, gérés par les administrateurs dans l'espace interne de Wintg et publiés sur
 * wintg.group/partenaires.json (comme sur Tchin et wintg.group). Le logo de letou lui-même est écarté.
 * Gardés cinq minutes ; si wintg.group ne répond pas, rien ne s'affiche.
 */
const SOURCE = "https://wintg.group";

export type Partenaire = { nom: string; src: string; largeur: number; hauteur: number };

// « Letou », « lètou », « letou_ »… : on compare sans accents, sans casse et sans ponctuation.
const cle = (nom: string) => nom.normalize("NFD").replace(/[̀-ͯ]/g, "").toLowerCase().replace(/[^a-z0-9]/g, "");

export async function partenaires(): Promise<Partenaire[]> {
  try {
    const res = await fetch(`${SOURCE}/partenaires.json`, { next: { revalidate: 300 }, signal: AbortSignal.timeout(3000) });
    if (!res.ok) return [];
    const data = (await res.json()) as { partenaires?: Partial<Partenaire>[] };
    return (data.partenaires ?? [])
      .filter((p): p is Partenaire => typeof p.nom === "string" && typeof p.src === "string" && cle(p.nom) !== "letou")
      .map((p) => ({ nom: p.nom, src: new URL(p.src, SOURCE).toString(), largeur: Number(p.largeur) || 400, hauteur: Number(p.hauteur) || 160 }));
  } catch {
    return [];
  }
}
