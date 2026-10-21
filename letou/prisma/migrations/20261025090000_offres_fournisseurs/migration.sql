-- Les 3 offres letou (21 oct. 2026) : la plus légère sur OpenAI, celle du milieu sur Gemini, la plus puissante sur Claude.
-- La plus puissante sert aussi la discussion libre. Les noms se changent ensuite dans /admin/modeles.
UPDATE "Offre" SET "modeleId" = 'gpt-mini', "niveaux" = ARRAY['low','medium','high'], "niveauDefaut" = 'medium', "invite" = false, "description" = 'Rapide et léger', "ordre" = 1, "updatedAt" = CURRENT_TIMESTAMP WHERE "nom" = 'Proverbe';
UPDATE "Offre" SET "modeleId" = 'gemini-pro', "niveaux" = ARRAY[]::TEXT[], "niveauDefaut" = NULL, "invite" = false, "description" = 'Équilibré', "ordre" = 2, "updatedAt" = CURRENT_TIMESTAMP WHERE "nom" = 'Conte';
UPDATE "Offre" SET "modeleId" = 'claude-opus', "niveaux" = ARRAY['low','medium','high'], "niveauDefaut" = 'medium', "invite" = true, "description" = 'Le plus puissant', "ordre" = 3, "updatedAt" = CURRENT_TIMESTAMP WHERE "nom" = 'Épopée';
