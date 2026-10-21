// Les liens du pied de page (24 oct. 2026). Il évolue avec letou : on ajoute ici les rubriques et les vrais liens
// au fur et à mesure. Un lien sans adresse s'affiche avec « Bientôt » ; la page « Plan du site » lit la même liste.
export type LienPied = { nom: string; href?: string; externe?: boolean };
export type ColonnePied = { titre: string; liens: LienPied[] };

const ext = (nom: string, href: string): LienPied => ({ nom, href, externe: true });

export const COLONNES: ColonnePied[] = [
  {
    titre: "Produits",
    liens: [
      { nom: "Sites web", href: "/#exemples" },
      { nom: "Design" },
      { nom: "Slides" },
      { nom: "Agents" },
      { nom: "Database" },
      { nom: "Tarifs", href: "/#tarifs" },
    ],
  },
  {
    titre: "Ressources",
    liens: [
      ext("Templates", "https://template.xn--ltou-5oa.dev"),
      ext("Docs", "https://doc.wintg.group"),
      ext("Académie", "https://etude.wintg.group"),
      { nom: "Communauté", href: "/communaute" },
      { nom: "Contact", href: "/contact" },
      ext("Statut", "https://statut.wintg.group"),
    ],
  },
  {
    titre: "Entreprise",
    liens: [
      ext("Wintg", "https://wintg.group"),
      ext("Tchin", "https://tchin.tech"),
      ext("Wintg Chain", "https://wintg.network"),
      ext("Event", "https://event.wintg.group"),
      ext("Partenariat", "https://wintg.group/partenaires"),
      { nom: "Affiliation" },
      { nom: "Intégration" },
      { nom: "Réduction étudiant" },
    ],
  },
];

/** Les liens du bas, à côté du copyright. */
export const LIENS_BAS: LienPied[] = [
  ext("Légal", "https://wintg.group/mentions-legales"),
  ext("Confidentialité", "https://wintg.group/confidentialite"),
  { nom: "Plan du site", href: "/plan-du-site" },
];
