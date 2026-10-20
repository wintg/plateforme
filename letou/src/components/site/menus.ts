import type { NomIcone } from "./Icone";

// Contenu provisoire des méga-menus (22 oct. 2026) : à revoir ensemble.
export type EntreeMenu = { nom: string; desc: string; icone: NomIcone; href?: string; bientot?: boolean; externe?: boolean };

export const SOLUTIONS: EntreeMenu[] = [
  { nom: "Site vitrine", desc: "Ton activité, tes services et tes contacts, sur une belle page.", icone: "site", href: "/#exemples" },
  { nom: "Boutique en ligne", desc: "Tes produits et tes prix en F CFA, la commande en un clic.", icone: "boutique", href: "/#exemples" },
  { nom: "Paiements Tchin", desc: "Mobile Money et crypto déjà branchés sur ton site.", icone: "portefeuille", href: "/#paiements" },
  { nom: "Réservations", desc: "Rendez-vous, tables, chambres : tes clients réservent seuls.", icone: "calendrier", href: "/#exemples" },
  { nom: "Portfolio et CV", desc: "Tes réalisations, ton parcours, un moyen de te joindre.", icone: "mallette", href: "/#exemples" },
  { nom: "Écoles et associations", desc: "Inscriptions, cotisations, actualités et événements.", icone: "ecole", href: "/#exemples" },
];

export const RESSOURCES: EntreeMenu[] = [
  { nom: "Comment ça marche", desc: "De la description au site en ligne, en trois étapes.", icone: "couches", href: "/#comment" },
  { nom: "Questions fréquentes", desc: "Prix, paiements, propriété du site : les réponses.", icone: "question", href: "/#questions" },
  { nom: "Guide de démarrage", desc: "Bien décrire ton activité pour un site réussi.", icone: "livre", bientot: true },
  { nom: "Modèles de sites", desc: "Des sites prêts à adapter, métier par métier.", icone: "site", bientot: true },
  { nom: "Tchin", desc: "La plateforme de paiement de Wintg.", icone: "portefeuille", href: "https://tchin.tech", externe: true },
  { nom: "Wintg", desc: "L'entreprise qui fait letou, Tchin et les autres.", icone: "etincelle", href: "https://wintg.group", externe: true },
];

// Le méga-menu de l'ordinateur (23 oct. 2026), façon catalogue : des groupes de liens à gauche, deux cartes à droite.
export type Groupe = { titre: string; liens: EntreeMenu[] };
export type Carte = { titre: string; texte: string; href: string; icone: NomIcone; externe?: boolean };
export type Mega = { titre: string; groupes: Groupe[]; tout: { label: string; href: string }; cartes: Carte[] };

const BIENTOT = (nom: string, icone: NomIcone): EntreeMenu => ({ nom, desc: "", icone, bientot: true });

export function megas(communaute: string): Record<"solutions" | "ressources", Mega> {
  return {
    solutions: {
      titre: "Solutions",
      groupes: [
        { titre: "Pour ton activité", liens: SOLUTIONS.filter((s) => s.nom !== "Paiements Tchin") },
        { titre: "Bientôt avec letou", liens: [BIENTOT("Vidéos motion design", "film"), BIENTOT("Logos", "plume"), BIENTOT("Applications mobiles", "telephone"), BIENTOT("Diapositives", "diapo"), BIENTOT("Design", "palette")] },
      ],
      tout: { label: "Toutes les solutions", href: "/#exemples" },
      cartes: [
        { titre: "Paiements Tchin", texte: "Mobile Money et crypto, branchés sur ton site.", href: "/#paiements", icone: "portefeuille" },
        { titre: "Sur mesure", texte: "Un projet particulier ? Parlons-en.", href: "mailto:contact@wintg.group", icone: "plume", externe: true },
      ],
    },
    ressources: {
      titre: "Ressources",
      groupes: [
        { titre: "Apprendre", liens: RESSOURCES.filter((r) => !r.externe) },
        { titre: "L'écosystème Wintg", liens: RESSOURCES.filter((r) => r.externe) },
      ],
      tout: { label: "Toutes les questions", href: "/#questions" },
      cartes: [
        { titre: "Communauté", texte: "Pose tes questions aux autres créateurs.", href: communaute, icone: "groupe", externe: communaute.startsWith("http") },
        { titre: "Tchin", texte: "La plateforme de paiement de Wintg.", href: "https://tchin.tech", icone: "portefeuille", externe: true },
      ],
    },
  };
}
