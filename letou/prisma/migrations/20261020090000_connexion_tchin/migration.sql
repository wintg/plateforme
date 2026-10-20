-- Connexion par le compte Tchin : plus de mot de passe ni de pays obligatoires
ALTER TABLE "User" ALTER COLUMN "passwordHash" DROP NOT NULL;
ALTER TABLE "User" ALTER COLUMN "country" DROP NOT NULL;
ALTER TABLE "User" ADD COLUMN "tchinId" INTEGER;
CREATE UNIQUE INDEX "User_tchinId_key" ON "User"("tchinId");
