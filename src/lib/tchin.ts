import { createHmac, timingSafeEqual } from "node:crypto";
import { env } from "./env";

/**
 * Les comptes letou sont des comptes Tchin, comme sur Kiakou.
 *
 * 1. Le visiteur est déjà connecté à Tchin : tchin.tech/sso le renvoie ici avec
 *    un jeton signé, il n'a rien tapé.
 * 2. Il ne l'est pas : on lui demande son adresse, et letou fait l'aller-retour
 *    avec Tchin pour le code (le compte Tchin se crée s'il n'existait pas).
 *
 * Le navigateur ne parle qu'à letou ; la clé partagée ne quitte jamais le serveur.
 */

export type TchinAccount = { id: number; email: string; nom: string };

/** Relit un jeton signé par Tchin (corps JSON en base64url, un point, HMAC-SHA256). */
export function readTchinToken(token: string | null | undefined): TchinAccount | null {
  if (!token || !env.tchinPartnerKey) return null;

  const [body, signature] = token.split(".", 2);
  if (!body || !signature) return null;

  // Comparaison à temps constant : une comparaison ordinaire laisserait deviner la signature.
  const expected = createHmac("sha256", env.tchinPartnerKey).update(body).digest("hex");
  const a = Buffer.from(expected);
  const b = Buffer.from(signature);
  if (a.length !== b.length || !timingSafeEqual(a, b)) return null;

  let data: Record<string, unknown>;
  try {
    data = JSON.parse(Buffer.from(body, "base64url").toString("utf8"));
  } catch {
    return null;
  }
  if (Number(data.exp ?? 0) < Date.now() / 1000) return null;

  const id = Number(data.id);
  const email = typeof data.email === "string" ? data.email.toLowerCase() : "";
  if (!Number.isInteger(id) || id <= 0 || !email) return null;

  return { id, email, nom: typeof data.nom === "string" ? data.nom : "" };
}

/** Adresse de départ vers Tchin : il nous renvoie sur `retour` avec ?sso=<jeton> ou ?sso=none. */
export function tchinSsoUrl(retour: string) {
  return `${env.tchinUrl}/sso?to=${encodeURIComponent(retour)}`;
}

export type TchinReply = { ok: boolean; message?: string; jeton?: string; nouveau?: boolean };

/** Appel de serveur à serveur, avec la clé partagée. null = Tchin injoignable. */
export async function callTchin(path: string, data: Record<string, string>): Promise<TchinReply | null> {
  try {
    const res = await fetch(`${env.tchinUrl}${path}`, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        Accept: "application/json",
        "X-PARTNER-KEY": env.tchinPartnerKey,
      },
      body: JSON.stringify(data),
      signal: AbortSignal.timeout(15_000),
      cache: "no-store",
    });
    const json = (await res.json().catch(() => null)) as TchinReply | null;
    if (!json) return { ok: false, message: "Réponse vide de Tchin." };
    // Laravel renvoie ses erreurs de validation sans « ok ».
    if (typeof json.ok !== "boolean") return { ok: false, message: json.message ?? "Adresse ou code invalide." };
    return json;
  } catch (err) {
    console.error("Connexion Tchin : appel échoué", err);
    return null;
  }
}
