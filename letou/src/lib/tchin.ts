import { createCipheriv, createDecipheriv, createHash, createHmac, randomBytes, timingSafeEqual } from "node:crypto";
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

export type TchinReply = { ok: boolean; message?: string; jeton?: string; nouveau?: boolean; connexion?: string };

/**
 * Après un code vérifié, Tchin rend un lien à usage unique (2 min) qui ouvre aussi la session sur
 * tchin.tech, puis renvoie vers `retour`. On n'accepte qu'un lien de Tchin ; sinon on va droit à `retour`.
 */
export function tchinLoginUrl(lien: string | undefined, retour: string) {
  if (!lien?.startsWith(`${env.tchinUrl}/sso/connecter?`)) return retour;
  return `${lien}&to=${encodeURIComponent(retour)}`;
}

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

/* ------------------------------------------------------------------------------------------------
 * Agir sur le compte Tchin de l'utilisateur (API partenaire de Tchin, /api/partner/outils).
 *
 * À la connexion, le jeton signé est échangé contre un accès « tpa_… » propre à l'utilisateur, gardé
 * chiffré dans User.tchinAcces. Chaque appel porte la clé partagée ET cet accès : Tchin sait qui parle
 * et pour qui. L'utilisateur peut couper l'accès depuis Tchin (page API) ; on lui redemande alors de
 * se reconnecter. Jamais de retrait ni d'envoi d'argent : Tchin ne les propose pas ici.
 * ---------------------------------------------------------------------------------------------- */

/** Clé de chiffrement de l'accès, tirée de la clé partagée (aucune variable de plus à gérer). */
function accessKey() {
  return createHash("sha256").update(`letou:tchin-acces:${env.tchinPartnerKey}`).digest();
}

export function sealTchinAccess(acces: string) {
  const iv = randomBytes(12);
  const cipher = createCipheriv("aes-256-gcm", accessKey(), iv);
  const data = Buffer.concat([cipher.update(acces, "utf8"), cipher.final()]);
  return ["v1", iv.toString("base64url"), cipher.getAuthTag().toString("base64url"), data.toString("base64url")].join(".");
}

export function openTchinAccess(sealed: string | null | undefined): string | null {
  if (!sealed) return null;
  const [version, iv, tag, data] = sealed.split(".");
  if (version !== "v1" || !iv || !tag || !data) return null;
  try {
    const decipher = createDecipheriv("aes-256-gcm", accessKey(), Buffer.from(iv, "base64url"));
    decipher.setAuthTag(Buffer.from(tag, "base64url"));
    return Buffer.concat([decipher.update(Buffer.from(data, "base64url")), decipher.final()]).toString("utf8");
  } catch {
    return null;
  }
}

type PartnerReply<T> = { status: number; json: ({ ok: boolean; message?: string } & T) | null };

async function partnerFetch<T>(method: string, path: string, acces?: string, body?: unknown): Promise<PartnerReply<T>> {
  const res = await fetch(`${env.tchinUrl}/api/partner${path}`, {
    method,
    headers: {
      Accept: "application/json",
      "Content-Type": "application/json",
      "X-PARTNER-KEY": env.tchinPartnerKey,
      ...(acces ? { Authorization: `Bearer ${acces}` } : {}),
    },
    body: body === undefined ? undefined : JSON.stringify(body),
    signal: AbortSignal.timeout(20_000),
    cache: "no-store",
  });
  return { status: res.status, json: (await res.json().catch(() => null)) as PartnerReply<T>["json"] };
}

/** Échange le jeton de connexion (180 s, une fois) contre un accès durable. null si Tchin refuse. */
export async function exchangeTchinAccess(jeton: string): Promise<string | null> {
  try {
    const { json } = await partnerFetch<{ acces?: string }>("POST", "/acces", undefined, { jeton, partenaire: "letou" });
    return json?.ok && typeof json.acces === "string" ? json.acces : null;
  } catch (err) {
    console.error("Accès Tchin : échange impossible", err);
    return null;
  }
}

/** Rend un accès à Tchin (remplacé par un nouveau, ou compte supprimé). Sans erreur si Tchin est injoignable. */
export async function closeTchinAccess(acces: string) {
  await partnerFetch("DELETE", "/acces", acces).catch(() => null);
}

/** Les outils que Tchin met à disposition (format MCP : name, description, inputSchema). */
export type TchinTool = { name: string; title?: string; description: string; inputSchema: Record<string, unknown> };

let toolsCache: { at: number; tools: TchinTool[] } | null = null;

export async function listTchinTools(): Promise<TchinTool[]> {
  if (toolsCache && Date.now() - toolsCache.at < 10 * 60_000) return toolsCache.tools;
  const { json } = await partnerFetch<{ outils?: TchinTool[] }>("GET", "/outils");
  if (!json?.ok || !Array.isArray(json.outils)) throw new TchinError(502, "Tchin ne répond pas pour le moment");
  toolsCache = { at: Date.now(), tools: json.outils };
  return json.outils;
}

export class TchinError extends Error {
  constructor(
    public status: number,
    message: string,
  ) {
    super(message);
  }
}

/**
 * Appelle un outil Tchin pour un utilisateur letou : creer_lien_paiement, creer_formulaire, mes_liens,
 * detail_lien, modifier_lien, activer_lien, supprimer_lien, mes_ventes, rapport_ventes, detail_paiement,
 * reponses_formulaire, mes_abonnements, mes_retraits, mon_compte. Lève TchinError (message lisible).
 */
export async function callTchinTool<T = Record<string, unknown>>(
  user: { tchinAcces: string | null },
  outil: string,
  args: Record<string, unknown> = {},
): Promise<T> {
  const acces = openTchinAccess(user.tchinAcces);
  if (!acces) throw new TchinError(401, "Reconnecte-toi avec Tchin pour que letou puisse gérer tes paiements");

  let reply: PartnerReply<{ resultat?: T }>;
  try {
    reply = await partnerFetch("POST", `/outils/${encodeURIComponent(outil)}`, acces, args);
  } catch (err) {
    console.error(`Tchin : outil ${outil} injoignable`, err);
    throw new TchinError(503, "Tchin est injoignable. Réessaie dans un instant");
  }
  const { status, json } = reply;
  if (status === 401) throw new TchinError(401, "L'accès à ton compte Tchin a été coupé. Reconnecte-toi avec Tchin");
  if (!json?.ok) throw new TchinError(status >= 400 && status < 600 ? status : 502, json?.message ?? "Réponse inattendue de Tchin");
  return json.resultat as T;
}
