import { createCipheriv, createDecipheriv, randomBytes, scryptSync } from "node:crypto";
import { db } from "./db";
import { env } from "./env";

/**
 * Les clés d'API des fournisseurs (21 oct. 2026) : collées dans l'admin (/wintg/ressources), gardées chiffrées en base
 * (AES-256-GCM). La clé de chiffrement vient du serveur, jamais de la base : SECRETS_KEY si elle existe, sinon
 * DATABASE_URL (qui contient le mot de passe de la base). Si aucune clé n'est collée, on lit le .env comme avant.
 */
export const FOURNISSEURS = ["openai", "gemini", "anthropic"] as const;
export type Fournisseur = (typeof FOURNISSEURS)[number];

const DEPUIS_ENV: Record<Fournisseur, string | undefined> = {
  openai: env.openaiApiKey,
  gemini: env.geminiApiKey,
  anthropic: env.anthropicApiKey,
};

let secret: Buffer | null = null;
function cleDeChiffrement() {
  const source = process.env.SECRETS_KEY || process.env.DATABASE_URL;
  if (!source) throw new Error("SECRETS_KEY ou DATABASE_URL manquant : impossible de chiffrer les clés d'API");
  secret ??= scryptSync(source, "letou-cles-api", 32);
  return secret;
}

function chiffrer(texte: string) {
  const iv = randomBytes(12);
  const c = createCipheriv("aes-256-gcm", cleDeChiffrement(), iv);
  const corps = Buffer.concat([c.update(texte, "utf8"), c.final()]);
  return [iv, c.getAuthTag(), corps].map((b) => b.toString("base64url")).join(".");
}

function dechiffrer(paquet: string) {
  const [iv, tag, corps] = paquet.split(".").map((p) => Buffer.from(p, "base64url"));
  const d = createDecipheriv("aes-256-gcm", cleDeChiffrement(), iv);
  d.setAuthTag(tag);
  return Buffer.concat([d.update(corps), d.final()]).toString("utf8");
}

// Lues au plus toutes les 30 secondes (chaque appel d'IA en a besoin).
let cache: { quand: number; cles: Partial<Record<Fournisseur, string>> } | null = null;

async function clesEnBase() {
  if (cache && Date.now() - cache.quand < 30_000) return cache.cles;
  const lignes = await db.cleApi.findMany().catch(() => []);
  const cles: Partial<Record<Fournisseur, string>> = {};
  for (const l of lignes) {
    try {
      cles[l.fournisseur as Fournisseur] = dechiffrer(l.chiffre);
    } catch {
      console.error(`[letou] Clé ${l.fournisseur} illisible (la clé de chiffrement du serveur a changé ?)`);
    }
  }
  cache = { quand: Date.now(), cles };
  return cles;
}

/** La clé d'un fournisseur : celle de l'admin, sinon celle du .env, sinon null. */
export async function cle(f: Fournisseur): Promise<string | null> {
  return (await clesEnBase())[f] || DEPUIS_ENV[f] || null;
}

/** Les fournisseurs qui ont une clé. */
export async function fournisseursActifs(): Promise<Set<Fournisseur>> {
  const actifs = new Set<Fournisseur>();
  for (const f of FOURNISSEURS) if (await cle(f)) actifs.add(f);
  return actifs;
}

/** Pour l'admin : d'où vient chaque clé et ses 4 derniers caractères (jamais la clé entière). */
export async function etatDesCles() {
  const lignes = await db.cleApi.findMany();
  return FOURNISSEURS.map((f) => {
    const l = lignes.find((x) => x.fournisseur === f);
    if (l) return { fournisseur: f, source: "admin" as const, fin: l.fin, maj: l.updatedAt.toISOString() };
    const e = DEPUIS_ENV[f];
    return e ? { fournisseur: f, source: "serveur" as const, fin: e.slice(-4), maj: null } : { fournisseur: f, source: null, fin: null, maj: null };
  });
}

/** Enregistre (ou retire, si vide) la clé d'un fournisseur. */
export async function enregistrerCle(f: Fournisseur, valeur: string | null) {
  const v = valeur?.trim();
  if (!v) await db.cleApi.deleteMany({ where: { fournisseur: f } });
  else await db.cleApi.upsert({ where: { fournisseur: f }, create: { fournisseur: f, chiffre: chiffrer(v), fin: v.slice(-4) }, update: { chiffre: chiffrer(v), fin: v.slice(-4) } });
  cache = null;
}
