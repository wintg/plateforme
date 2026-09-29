// Ajoute (ou retire) des crédits à un utilisateur.
// Usage : node scripts/add-credits.mjs email@exemple.com 1000
// En prod : docker compose run --rm migrate node scripts/add-credits.mjs email@exemple.com 1000
import { PrismaClient } from "@prisma/client";

const [email, rawAmount] = process.argv.slice(2);
const amount = Number(rawAmount);
if (!email || !Number.isInteger(amount) || amount === 0) {
  console.error("Usage : node scripts/add-credits.mjs <email> <montant entier>");
  process.exit(1);
}

const db = new PrismaClient();
try {
  const user = await db.user.findUnique({ where: { email: email.toLowerCase() } });
  if (!user) throw new Error(`Aucun utilisateur avec l'e-mail ${email}`);
  const [updated] = await db.$transaction([
    db.user.update({ where: { id: user.id }, data: { credits: { increment: amount } } }),
    db.creditTransaction.create({ data: { userId: user.id, amount, reason: "ADMIN" } }),
  ]);
  console.log(`✔ ${email} : nouveau solde = ${updated.credits} crédits`);
} catch (err) {
  console.error("✘", err.message);
  process.exitCode = 1;
} finally {
  await db.$disconnect();
}
