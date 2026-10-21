import { createHash } from "node:crypto";
import { db } from "../db";
import type { ModelDef } from "./models";

/**
 * Le journal des appels à l'IA (table AppelIA, page /wintg/depenses) : chaque essai d'un modèle, réussi ou non,
 * avec ses tokens et son coût réel en dollars. Écrire dans le journal ne doit jamais faire échouer une réponse.
 */
export type Contexte = {
  origine: "discussion" | "generation";
  offre?: string | null;
  userId?: string | null;
  /** Sans compte : l'adresse IP, transformée en empreinte avant d'être gardée. */
  ip?: string | null;
};

export type Essai = {
  modele: ModelDef;
  statut: "ok" | "echec" | "coupe";
  raison?: string | null;
  entree?: number;
  sortie?: number;
  dureeMs: number;
};

export const coutUsd = (m: ModelDef, entree: number, sortie: number) => (entree * m.priceIn + sortie * m.priceOut) / 1_000_000;

const empreinte = (ip: string) => createHash("sha256").update(`letou-visiteur:${ip}`).digest("hex").slice(0, 16);

/** Le message d'erreur du fournisseur, lisible (les SDK renvoient parfois du JSON imbriqué). */
function detail(err: unknown) {
  const raw = err instanceof Error ? err.message : String(err);
  const messages = [...raw.matchAll(/message\\*"\s*:\s*\\*"([^"\\]{5,})/g)].map((m) => m[1]);
  return (messages.at(-1) ?? raw).replace(/\s+/g, " ").trim().slice(0, 180);
}

/**
 * La raison d'un échec, pour l'admin seulement (page Dépenses, bouton Tester) : quelques mots, puis le message du
 * fournisseur (jamais de clé : pour une clé refusée, on n'ajoute rien).
 */
export function raisonEchec(err: unknown): string {
  const status = (err as { status?: unknown })?.status;
  const msg = err instanceof Error ? err.message : String(err);
  if (err instanceof Error && err.name === "SansCle") return "pas de clé";
  if (status === 401 || status === 403) return "clé refusée";
  const court =
    status === 402 || /quota|credit|billing|insufficient/i.test(msg)
      ? "plus de crédit"
      : status === 404 || /not.?found|does not exist|unknown model/i.test(msg)
        ? "modèle introuvable"
        : status === 429
          ? "trop de demandes"
          : typeof status === "number" && status >= 500
            ? "panne du fournisseur"
            : status === 400
              ? "demande refusée"
              : /abort/i.test(msg)
                ? "arrêté"
                : "erreur";
  const d = detail(err);
  return d && court !== "arrêté" ? `${court} : ${d}` : court;
}

export function noter(ctx: Contexte | undefined, e: Essai) {
  if (!ctx) return;
  const entree = Math.max(0, Math.round(e.entree ?? 0));
  const sortie = Math.max(0, Math.round(e.sortie ?? 0));
  db.appelIA
    .create({
      data: {
        origine: ctx.origine,
        offre: ctx.offre ?? null,
        modele: e.modele.id,
        fournisseur: e.modele.provider,
        effort: e.modele.effort ?? null,
        statut: e.statut,
        raison: e.raison ?? null,
        entree,
        sortie,
        coutUsd: coutUsd(e.modele, entree, sortie),
        dureeMs: Math.round(e.dureeMs),
        connecte: Boolean(ctx.userId),
        userId: ctx.userId ?? null,
        visiteur: !ctx.userId && ctx.ip ? empreinte(ctx.ip) : null,
      },
    })
    .catch((err) => console.error("[letou] Journal IA :", err instanceof Error ? err.message : err));
}
