/**
 * La communauté letou (21 oct. 2026) : les événements (créés dans /wintg/communaute, billetterie sur
 * event.wintg.group) et les ambassadeurs (formulaire de /communaute).
 */
export const SITE_EVENEMENTS = "https://event.wintg.group";

export const PAYS = ["Togo", "Bénin", "Burkina Faso", "Côte d'Ivoire", "Sénégal", "Ghana", "Niger", "Mali", "Cameroun", "Autre pays"] as const;
export const PROFILS = ["Étudiant", "Développeur", "Designer", "Entrepreneur", "Créateur de contenu", "Enseignant ou formateur", "Autre"] as const;
export const STATUTS = { nouveau: "Nouvelle", accepte: "Acceptée", refuse: "Refusée" } as const;
export type Statut = keyof typeof STATUTS;
