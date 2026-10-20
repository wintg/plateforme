import { createHash, randomBytes } from "node:crypto";
import { cookies } from "next/headers";
import { redirect } from "next/navigation";
import type { User } from "@prisma/client";
import { db } from "./db";
import { env } from "./env";
import { closeTchinAccess, exchangeTchinAccess, openTchinAccess, sealTchinAccess, type TchinAccount } from "./tchin";

const COOKIE_NAME = "letou_session";
const SESSION_DAYS = 30;

export type SafeUser = Omit<User, "passwordHash" | "tchinAcces">;

function hashToken(token: string) {
  return createHash("sha256").update(token).digest("hex");
}

export async function createSession(userId: string) {
  const token = randomBytes(32).toString("base64url");
  const expiresAt = new Date(Date.now() + SESSION_DAYS * 24 * 60 * 60 * 1000);
  await db.session.create({ data: { tokenHash: hashToken(token), userId, expiresAt } });

  const store = await cookies();
  store.set(COOKIE_NAME, token, {
    httpOnly: true,
    secure: env.isProd,
    sameSite: "lax",
    path: "/",
    expires: expiresAt,
  });
}

export async function destroySession() {
  const store = await cookies();
  const token = store.get(COOKIE_NAME)?.value;
  if (token) {
    await db.session.deleteMany({ where: { tokenHash: hashToken(token) } });
  }
  store.delete(COOKIE_NAME);
}

/** Retourne l'utilisateur connecté, ou null. */
export async function getCurrentUser(): Promise<SafeUser | null> {
  const store = await cookies();
  const token = store.get(COOKIE_NAME)?.value;
  if (!token) return null;

  const session = await db.session.findUnique({
    where: { tokenHash: hashToken(token) },
    include: { user: true },
  });
  if (!session || session.expiresAt < new Date()) return null;

  const { passwordHash: _omit, tchinAcces: _acces, ...user } = session.user;
  void _omit;
  void _acces;
  return user;
}

/** Pour les pages : redirige vers la connexion si non connecté. */
export async function requireUser(): Promise<SafeUser> {
  const user = await getCurrentUser();
  if (!user) redirect("/connexion");
  return user;
}

/**
 * Ouvre la session d'un compte Tchin. On retrouve le compte letou par son
 * identifiant Tchin, sinon par l'adresse (comptes créés avant la connexion Tchin),
 * sinon on le crée avec les crédits de bienvenue.
 */
export async function signInWithTchin(account: TchinAccount, jeton: string) {
  const name = account.nom.trim() || account.email.split("@")[0];

  let user = await db.user.findUnique({ where: { tchinId: account.id } });
  if (user) {
    if (user.email !== account.email) {
      // L'adresse a changé chez Tchin : on suit, sauf si un autre compte letou la porte déjà.
      const taken = await db.user.findUnique({ where: { email: account.email } });
      if (!taken) user = await db.user.update({ where: { id: user.id }, data: { email: account.email } });
    }
  } else {
    const byEmail = await db.user.findUnique({ where: { email: account.email } });
    if (byEmail && byEmail.tchinId === null) {
      user = await db.user.update({ where: { id: byEmail.id }, data: { tchinId: account.id } });
    } else if (byEmail) {
      throw new Error("Cette adresse est déjà reliée à un autre compte Tchin.");
    } else {
      user = await db.user.create({
        data: {
          tchinId: account.id,
          email: account.email,
          name,
          credits: env.signupBonusCredits,
          transactions:
            env.signupBonusCredits > 0
              ? { create: { amount: env.signupBonusCredits, reason: "SIGNUP_BONUS" } }
              : undefined,
        },
      });
    }
  }

  await linkTchinAccess(user.id, user.tchinAcces, jeton);
  await createSession(user.id);
  return user;
}

/**
 * Échange le jeton de connexion contre l'accès de letou au compte Tchin (créer ses liens de paiement,
 * lire ses ventes…) et rend l'ancien. Un échec n'empêche pas la connexion : letou redemandera plus tard.
 */
async function linkTchinAccess(userId: string, previous: string | null, jeton: string) {
  const acces = await exchangeTchinAccess(jeton);
  if (!acces) {
    console.error("Accès Tchin : non obtenu pour", userId);
    return;
  }
  await db.user.update({ where: { id: userId }, data: { tchinAcces: sealTchinAccess(acces) } });
  const old = openTchinAccess(previous);
  if (old) await closeTchinAccess(old);
}
