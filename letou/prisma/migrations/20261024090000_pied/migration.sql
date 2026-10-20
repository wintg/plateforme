-- Le pied de page : réglages de l'admin (réseaux, communauté) et abonnés WhatsApp
CREATE TABLE "Reglage" (
    "cle" TEXT NOT NULL,
    "valeur" TEXT NOT NULL,
    "updatedAt" TIMESTAMP(3) NOT NULL,
    CONSTRAINT "Reglage_pkey" PRIMARY KEY ("cle")
);

CREATE TABLE "AbonneWhatsapp" (
    "id" TEXT NOT NULL,
    "numero" TEXT NOT NULL,
    "source" TEXT NOT NULL DEFAULT 'letou',
    "createdAt" TIMESTAMP(3) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT "AbonneWhatsapp_pkey" PRIMARY KEY ("id")
);

CREATE UNIQUE INDEX "AbonneWhatsapp_numero_key" ON "AbonneWhatsapp"("numero");
