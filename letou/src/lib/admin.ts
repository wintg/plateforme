import { notFound } from "next/navigation";
import { getCurrentUser, type SafeUser } from "./auth";
import { env } from "./env";
import { HttpError } from "./http";

/** Administrateur : rôle ADMIN en base, ou adresse listée dans ADMIN_EMAILS. */
export function isAdmin(user: Pick<SafeUser, "role" | "email"> | null) {
  return Boolean(user && (user.role === "ADMIN" || env.adminEmails.includes(user.email.toLowerCase())));
}

/** Pour les pages : une page admin n'existe pas pour les autres (404, pas de redirection qui la trahirait). */
export async function requireAdminPage() {
  const user = await getCurrentUser();
  if (!isAdmin(user)) notFound();
  return user!;
}

/** Pour les routes d'API. */
export async function requireAdminApi() {
  const user = await getCurrentUser();
  if (!isAdmin(user)) throw new HttpError(404, "Introuvable");
  return user!;
}
