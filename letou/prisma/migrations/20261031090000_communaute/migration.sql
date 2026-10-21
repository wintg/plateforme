-- La communauté (21 oct. 2026) : les événements créés dans l'admin et les candidatures d'ambassadeurs.
CREATE TABLE "Evenement" (
    "id" TEXT NOT NULL,
    "titre" TEXT NOT NULL,
    "description" TEXT NOT NULL DEFAULT '',
    "date" TIMESTAMP(3) NOT NULL,
    "lieu" TEXT NOT NULL DEFAULT '',
    "enLigne" BOOLEAN NOT NULL DEFAULT false,
    "lien" TEXT,
    "actif" BOOLEAN NOT NULL DEFAULT true,
    "createdAt" TIMESTAMP(3) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "updatedAt" TIMESTAMP(3) NOT NULL,
    CONSTRAINT "Evenement_pkey" PRIMARY KEY ("id")
);
CREATE INDEX "Evenement_date_idx" ON "Evenement"("date");

CREATE TABLE "Ambassadeur" (
    "id" TEXT NOT NULL,
    "nom" TEXT NOT NULL,
    "email" TEXT NOT NULL,
    "telephone" TEXT NOT NULL,
    "pays" TEXT NOT NULL,
    "ville" TEXT NOT NULL,
    "profil" TEXT NOT NULL,
    "motivation" TEXT NOT NULL,
    "lien" TEXT,
    "statut" TEXT NOT NULL DEFAULT 'nouveau',
    "createdAt" TIMESTAMP(3) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT "Ambassadeur_pkey" PRIMARY KEY ("id")
);
CREATE INDEX "Ambassadeur_createdAt_idx" ON "Ambassadeur"("createdAt");
