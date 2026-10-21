-- L'admin de letou, séparée des comptes utilisateurs : /wintg, e-mail + mot de passe (21 oct. 2026).
CREATE TABLE "AdminCompte" (
    "id" TEXT NOT NULL,
    "email" TEXT NOT NULL,
    "hash" TEXT NOT NULL,
    "createdAt" TIMESTAMP(3) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "updatedAt" TIMESTAMP(3) NOT NULL,
    CONSTRAINT "AdminCompte_pkey" PRIMARY KEY ("id")
);
CREATE UNIQUE INDEX "AdminCompte_email_key" ON "AdminCompte"("email");

CREATE TABLE "AdminSession" (
    "id" TEXT NOT NULL,
    "tokenHash" TEXT NOT NULL,
    "adminId" TEXT NOT NULL,
    "expiresAt" TIMESTAMP(3) NOT NULL,
    "createdAt" TIMESTAMP(3) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT "AdminSession_pkey" PRIMARY KEY ("id")
);
CREATE UNIQUE INDEX "AdminSession_tokenHash_key" ON "AdminSession"("tokenHash");
CREATE INDEX "AdminSession_adminId_idx" ON "AdminSession"("adminId");
ALTER TABLE "AdminSession" ADD CONSTRAINT "AdminSession_adminId_fkey" FOREIGN KEY ("adminId") REFERENCES "AdminCompte"("id") ON DELETE CASCADE ON UPDATE CASCADE;

-- Le premier compte. Seule l'empreinte scrypt est ici (jamais le mot de passe) ; à changer dans /wintg/compte.
INSERT INTO "AdminCompte" ("id", "email", "hash", "updatedAt") VALUES ('admin-wintg', 'admin@wintg.group', 'scrypt$16384$8$1$XqbQhtg5LU1P8zZLePkvDw$R82UA3zPtEhseeKziihSVFlpWSkUmOFAbPvgzRmOQGqQefA_QY-JlBFrHNUazhYP1zcLbwvIxY4SetPrYEZQbw', CURRENT_TIMESTAMP);
