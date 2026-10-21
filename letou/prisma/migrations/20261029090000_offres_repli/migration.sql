-- Les offres deviennent des listes de modèles avec repli, et les clés d'API se collent dans l'admin (21 oct. 2026).
ALTER TABLE "Offre" ADD COLUMN "modeles" JSONB NOT NULL DEFAULT '[]';

CREATE TABLE "CleApi" (
    "fournisseur" TEXT NOT NULL,
    "chiffre" TEXT NOT NULL,
    "fin" TEXT NOT NULL,
    "updatedAt" TIMESTAMP(3) NOT NULL,
    CONSTRAINT "CleApi_pkey" PRIMARY KEY ("fournisseur")
);

-- Léger : GPT-6 Luna, puis Gemini 2.5 Flash-Lite, puis Claude Haiku 5.5.
UPDATE "Offre" SET "modeleId" = 'gpt-6-luna', "description" = '', "niveaux" = ARRAY['low','medium','high'], "niveauDefaut" = 'low', "ordre" = 1, "updatedAt" = CURRENT_TIMESTAMP,
  "modeles" = '[{"id":"gpt-6-luna","entree":0.1,"sortie":0.5},{"id":"gemini-2.5-flash-lite","entree":0.1,"sortie":0.4},{"id":"claude-haiku-5-5","entree":0.1,"sortie":0.5}]'
  WHERE "nom" = 'Proverbe';
-- Milieu : Gemini 3.8 Flash, puis Claude Sonnet 5.5, puis GPT-6.1 Sol.
UPDATE "Offre" SET "modeleId" = 'gemini-3.8-flash', "description" = '', "niveaux" = ARRAY['low','medium','high'], "niveauDefaut" = 'medium', "ordre" = 2, "updatedAt" = CURRENT_TIMESTAMP,
  "modeles" = '[{"id":"gemini-3.8-flash","entree":1.5,"sortie":7.5},{"id":"claude-sonnet-5-5","entree":2,"sortie":10},{"id":"gpt-6.1-sol","entree":2,"sortie":10}]'
  WHERE "nom" = 'Conte';
-- Puissant : GPT-6 Astra, puis Gemini 4 Argon, puis Claude Opus 5.5.
UPDATE "Offre" SET "modeleId" = 'gpt-6-astra', "description" = '', "niveaux" = ARRAY['low','medium','high'], "niveauDefaut" = 'medium', "ordre" = 3, "updatedAt" = CURRENT_TIMESTAMP,
  "modeles" = '[{"id":"gpt-6-astra","entree":10,"sortie":50},{"id":"gemini-4-argon","entree":4,"sortie":20},{"id":"claude-opus-5-5","entree":4,"sortie":20}]'
  WHERE "nom" = 'Épopée';
-- Le plus puissant de tous : seulement Claude Fable 5.1.
INSERT INTO "Offre" ("id", "nom", "description", "modeleId", "niveaux", "niveauDefaut", "invite", "actif", "ordre", "updatedAt", "modeles")
  SELECT 'offre-legende', 'Légende', '', 'claude-fable-5-1', ARRAY['low','medium','high'], 'medium', false, true, 4, CURRENT_TIMESTAMP,
  '[{"id":"claude-fable-5-1","entree":10,"sortie":50}]'
  WHERE NOT EXISTS (SELECT 1 FROM "Offre" WHERE "nom" = 'Légende');
