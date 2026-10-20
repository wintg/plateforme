import { PrismaClient } from "@prisma/client";

// Une seule instance en dev (le hot-reload recrée les modules)
const globalForPrisma = globalThis as unknown as { prisma?: PrismaClient };

// Délais généreux pour les transactions : la base peut être distante (ex : Neon)
export const db =
  globalForPrisma.prisma ??
  new PrismaClient({ transactionOptions: { maxWait: 10_000, timeout: 20_000 } });

if (process.env.NODE_ENV !== "production") globalForPrisma.prisma = db;
