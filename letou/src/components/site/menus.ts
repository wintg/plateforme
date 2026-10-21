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
  { nom: "Partenaires", desc: "Les entreprises qui avancent avec Wintg.", icone: "groupe", href: "https://wintg.group/partenaires", externe: true },
  { nom: "Wintg", desc: "L'entreprise qui fait letou, Tchin et les autres.", icone: "etincelle", href: "https://wintg.group", externe: true },
];

// Le méga-menu de l'ordinateur (23 oct. 2026) : deux groupes de liens, une carte orange, un lien « tout voir ».
export type Groupe = { titre: string; liens: EntreeMenu[] };
export type Une = { label: string; titre: string; texte: string; bouton: string; href: string; externe?: boolean };
export type Mega = { groupes: Groupe[]; tout: { label: string; href: string }; une: Une };

const BIENTOT = (nom: string, desc: string, icone: NomIcone): EntreeMenu => ({ nom, desc, icone, bientot: true });

export function megas(communaute: string): Record<"solutions" | "ressources", Mega> {
  return {
    solutions: {
      groupes: [
        { titre: "Pour ton activité", liens: SOLUTIONS.filter((s) => s.nom !== "Paiements Tchin").slice(0, 4) },
        {
          titre: "Bientôt avec letou",
          liens: [
            BIENTOT("Vidéos motion design", "Tes vidéos animées, à partir d'une idée.", "film"),
            BIENTOT("Logos", "Une identité qui te ressemble.", "plume"),
            BIENTOT("Applications mobiles", "Ton activité dans la poche de tes clients.", "telephone"),
            BIENTOT("Diapositives et design", "Présentations et visuels prêts à partager.", "palette"),
          ],
        },
      ],
      tout: { label: "Toutes les solutions", href: "/#exemples" },
      une: { label: "Nouveau", titre: "Ton site encaisse dès le premier jour", texte: "letou crée tes liens de paiement Tchin et les place sur ton site : Mobile Money et crypto.", bouton: "Voir comment", href: "/#paiements" },
    },
    ressources: {
      groupes: [
        { titre: "Apprendre", liens: RESSOURCES.filter((r) => !r.externe) },
        { titre: "L'écosystème Wintg", liens: RESSOURCES.filter((r) => r.externe) },
      ],
      tout: { label: "Toutes les questions", href: "/#questions" },
      une: { label: "Communauté", titre: "Tu ne crées pas seul", texte: "Événements, entraide et ambassadeurs letou partout en Afrique de l'Ouest.", bouton: "Rejoindre", href: "/communaute", externe: false },
    },
  };
}
