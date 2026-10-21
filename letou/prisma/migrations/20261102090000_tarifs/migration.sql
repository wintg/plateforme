-- La page Tarifs : plans d'abonnement, avantages cochés par plan, packs de crédits, remises.
CREATE TABLE "PlanAbonnement" (
    "id" TEXT NOT NULL,
    "nom" TEXT NOT NULL,
    "slogan" TEXT NOT NULL DEFAULT '',
    "prixMensuel" INTEGER NOT NULL,
    "parPersonne" BOOLEAN NOT NULL DEFAULT false,
    "enAvant" BOOLEAN NOT NULL DEFAULT false,
    "ordre" INTEGER NOT NULL DEFAULT 0,
    "createdAt" TIMESTAMP(3) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "updatedAt" TIMESTAMP(3) NOT NULL,
    CONSTRAINT "PlanAbonnement_pkey" PRIMARY KEY ("id")
);

CREATE TABLE "AvantagePlan" (
    "id" TEXT NOT NULL,
    "texte" TEXT NOT NULL,
    "plans" TEXT[] DEFAULT ARRAY[]::TEXT[],
    "ordre" INTEGER NOT NULL DEFAULT 0,
    "createdAt" TIMESTAMP(3) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "updatedAt" TIMESTAMP(3) NOT NULL,
    CONSTRAINT "AvantagePlan_pkey" PRIMARY KEY ("id")
);

CREATE TABLE "PackCredits" (
    "id" TEXT NOT NULL,
    "prix" INTEGER NOT NULL,
    "nom" TEXT NOT NULL DEFAULT '',
    "lignes" TEXT[] DEFAULT ARRAY[]::TEXT[],
    "ordre" INTEGER NOT NULL DEFAULT 0,
    "createdAt" TIMESTAMP(3) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "updatedAt" TIMESTAMP(3) NOT NULL,
    CONSTRAINT "PackCredits_pkey" PRIMARY KEY ("id")
);

-- Les plans de départ (noms et textes modifiables dans /wintg/tarifs)
INSERT INTO "PlanAbonnement" ("id", "nom", "slogan", "prixMensuel", "parPersonne", "enAvant", "ordre", "updatedAt") VALUES
  ('plan_eveil', 'Éveil', 'Pour lancer ta première idée.', 2000, false, false, 0, CURRENT_TIMESTAMP),
  ('plan_batisseur', 'Bâtisseur', 'Construis sans t''arrêter.', 5000, false, false, 1, CURRENT_TIMESTAMP),
  ('plan_maitre', 'Maître', 'Pour ceux qui en vivent.', 10000, false, false, 2, CURRENT_TIMESTAMP),
  ('plan_envol', 'Envol', 'Tout, sans compter.', 35000, false, true, 3, CURRENT_TIMESTAMP),
  ('plan_equipe', 'Équipe', 'Créez ensemble, payez par personne.', 9000, true, false, 4, CURRENT_TIMESTAMP);

INSERT INTO "PackCredits" ("id", "prix", "nom", "ordre", "updatedAt") VALUES
  ('pack_1000', 1000, '', 0, CURRENT_TIMESTAMP),
  ('pack_3000', 3000, '', 1, CURRENT_TIMESTAMP),
  ('pack_8000', 8000, '', 2, CURRENT_TIMESTAMP),
  ('pack_15000', 15000, '', 3, CURRENT_TIMESTAMP);

-- Remises en % (trimestre, semestre, année, premier abonnement) et recharge minimale de l'API en FCFA
INSERT INTO "Reglage" ("cle", "valeur", "updatedAt") VALUES
  ('tarif_trimestre', '5', CURRENT_TIMESTAMP),
  ('tarif_semestre', '10', CURRENT_TIMESTAMP),
  ('tarif_annee', '20', CURRENT_TIMESTAMP),
  ('tarif_premier', '10', CURRENT_TIMESTAMP),
  ('api_minimum', '5000', CURRENT_TIMESTAMP)
ON CONFLICT ("cle") DO NOTHING;
