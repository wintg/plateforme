-- La discussion de l'accueil passe sur l'offre la plus légère (OpenAI), effort faible (21 oct. 2026).
UPDATE "Offre" SET "invite" = false, "updatedAt" = CURRENT_TIMESTAMP WHERE "invite" = true;
UPDATE "Offre" SET "invite" = true, "updatedAt" = CURRENT_TIMESTAMP WHERE "modeleId" = 'gpt-mini';
