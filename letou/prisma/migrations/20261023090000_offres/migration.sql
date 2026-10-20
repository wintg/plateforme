-- Les offres letou : nos noms de modèles, gérés dans /admin/modeles
CREATE TABLE "Offre" (
    "id" TEXT NOT NULL,
    "nom" TEXT NOT NULL,
    "description" TEXT NOT NULL DEFAULT '',
    "modeleId" TEXT NOT NULL,
    "niveaux" TEXT[] DEFAULT ARRAY[]::TEXT[],
    "niveauDefaut" TEXT,
    "invite" BOOLEAN NOT NULL DEFAULT false,
    "actif" BOOLEAN NOT NULL DEFAULT true,
    "ordre" INTEGER NOT NULL DEFAULT 0,
    "createdAt" TIMESTAMP(3) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "updatedAt" TIMESTAMP(3) NOT NULL,
    CONSTRAINT "Offre_pkey" PRIMARY KEY ("id")
);
