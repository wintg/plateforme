-- Le journal des appels à l'IA (page Dépenses de l'admin) et les nouveaux niveaux d'effort (21 oct. 2026).
CREATE TABLE "AppelIA" (
    "id" TEXT NOT NULL,
    "createdAt" TIMESTAMP(3) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "origine" TEXT NOT NULL,
    "offre" TEXT,
    "modele" TEXT NOT NULL,
    "fournisseur" TEXT NOT NULL,
    "effort" TEXT,
    "statut" TEXT NOT NULL,
    "raison" TEXT,
    "entree" INTEGER NOT NULL DEFAULT 0,
    "sortie" INTEGER NOT NULL DEFAULT 0,
    "coutUsd" DOUBLE PRECISION NOT NULL DEFAULT 0,
    "dureeMs" INTEGER NOT NULL DEFAULT 0,
    "connecte" BOOLEAN NOT NULL DEFAULT false,
    "userId" TEXT,
    "visiteur" TEXT,
    CONSTRAINT "AppelIA_pkey" PRIMARY KEY ("id")
);
CREATE INDEX "AppelIA_createdAt_idx" ON "AppelIA"("createdAt");
CREATE INDEX "AppelIA_origine_createdAt_idx" ON "AppelIA"("origine", "createdAt");

-- Extra, Max et Ultra code rejoignent Faible, Moyen et Élevé dans toutes les offres.
UPDATE "Offre" SET "niveaux" = ARRAY['low','medium','high','xhigh','max','ultracode'], "updatedAt" = CURRENT_TIMESTAMP;
