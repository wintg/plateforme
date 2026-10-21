import { createHash, randomBytes, scryptSync, timingSafeEqual } from "node:crypto";
import { cookies } from "next/headers";
import { redirect } from "next/navigation";
import { db } from "./db";
import { env } from "./env";
import { HttpError } from "./http";

/**
 * L'admin de letou, séparée des comptes utilisateurs (21 oct. 2026) : on entre par /wintg avec un e-mail et un mot de
 * passe (table AdminCompte, empreinte scrypt). Un compte Tchin, même connecté, ne donne jamais accès à l'admin.
 * Session dans le cookie letou_admin (12 h, sameSite strict), jeton gardé en base sous forme d'empreinte.
 */
const COOKIE = "letou_admin";
const DUREE_MS = 12 * 60 * 60 * 1000;
const SCRYPT = { N: 16384, r: 8, p: 1 };

const empreinte = (jeton: string) => createHash("sha256").update(jeton).digest("hex");

export function hacher(motDePasse: string) {
  const sel = randomBytes(16);
  const h = scryptSync(motDePasse, sel, 64, SCRYPT);
  return `scrypt$${SCRYPT.N}$${SCRYPT.r}$${SCRYPT.p}$${sel.toString("base64url")}$${h.toString("base64url")}`;
}

export function verifier(motDePasse: string, stocke: string) {
  const [algo, n, r, p, sel, h] = stocke.split("$");
  if (algo !== "scrypt" || !sel || !h) return false;
  const attendu = Buffer.from(h, "base64url");
  const calcule = scryptSync(motDePasse, Buffer.from(sel, "base64url"), attendu.length, { N: Number(n), r: Number(r), p: Number(p) });
  return timingSafeEqual(attendu, calcule);
}

// Pour un e-mail inconnu, on calcule quand même une empreinte : le temps de réponse ne trahit pas les comptes.
const LEURRE = hacher(randomBytes(12).toString("hex"));

/** Vérifie e-mail + mot de passe ; renvoie le compte ou null. */
export async function identifier(email: string, motDePasse: string) {
  const compte = await db.adminCompte.findUnique({ where: { email: email.trim().toLowerCase() } });
  const ok = verifier(motDePasse, compte?.hash ?? LEURRE);
  return compte && ok ? compte : null;
}

export async function ouvrirSessionAdmin(adminId: string) {
  const jeton = randomBytes(32).toString("base64url");
  const expiresAt = new Date(Date.now() + DUREE_MS);
  await db.adminSession.create({ data: { tokenHash: empreinte(jeton), adminId, expiresAt } });
  (await cookies()).set(COOKIE, jeton, { httpOnly: true, secure: env.isProd, sameSite: "strict", path: "/", expires: expiresAt });
}

export async function fermerSessionAdmin() {
  const store = await cookies();
  const jeton = store.get(COOKIE)?.value;
  if (jeton) await db.adminSession.deleteMany({ where: { tokenHash: empreinte(jeton) } });
  store.delete(COOKIE);
}

/** Le compte admin connecté, ou null. */
export async function adminConnecte() {
  const jeton = (await cookies()).get(COOKIE)?.value;
  if (!jeton) return null;
  const session = await db.adminSession.findUnique({ where: { tokenHash: empreinte(jeton) }, include: { admin: true } });
  if (!session || session.expiresAt < new Date()) return null;
  return { id: session.admin.id, email: session.admin.email, sessionId: session.id };
}

/** Pour les pages de l'admin : sans session admin, retour à la porte /wintg. */
export async function requireAdminPage() {
  const admin = await adminConnecte();
  if (!admin) redirect("/wintg");
  return admin;
}

/** Pour les routes d'API de l'admin (404 pour ne pas les révéler). */
export async function requireAdminApi() {
  const admin = await adminConnecte();
  if (!admin) throw new HttpError(404, "Introuvable");
  return admin;
}
