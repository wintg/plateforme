import Anthropic from "@anthropic-ai/sdk";
import OpenAI from "openai";
import { GoogleGenAI, ThinkingLevel } from "@google/genai";
import { cle } from "../cles";
import type { ReferenceImage } from "./images";
import { type Contexte, noter, raisonEchec } from "./journal";
import type { ModelDef } from "./models";

export type StreamEvent =
  | { type: "text"; text: string }
  /** Ce que le modèle pense avant de répondre (résumé de sa réflexion), quand on l'a demandé. */
  | { type: "reflexion"; text: string }
  /** `modele` : le modèle qui a vraiment répondu (après repli éventuel), pour facturer au bon prix. */
  | { type: "done"; inputTokens: number; outputTokens: number; modele?: ModelDef };

export class GenerationError extends Error {}

// Limite par défaut ; chaque modèle peut la relever (maxOutput) pour les sites très riches
// (3D, animations). La réflexion des modèles compte dans cette limite.
const DEFAULT_MAX_OUTPUT_TOKENS = 64_000;

type StreamArgs = {
  model: ModelDef;
  system: string;
  prompt: string;
  images?: ReferenceImage[];
  /** PDF joints (base64 sans préfixe), lus par le modèle comme les images. */
  pdfs?: { nom: string; data: string }[];
  signal?: AbortSignal;
  /** Demander le résumé de la réflexion du modèle (événements « reflexion »). */
  reflexion?: boolean;
};

/** Pas de clé pour ce fournisseur : on passe directement au modèle suivant. */
export class SansCle extends Error {
  name = "SansCle";
}

/** Point d'entrée unique : même interface pour les 3 fournisseurs. La clé vient de l'admin, sinon du .env. */
export async function* streamCompletion(args: StreamArgs): AsyncGenerator<StreamEvent> {
  const apiKey = await cle(args.model.provider);
  if (!apiKey) throw new SansCle(`Pas de clé ${args.model.provider}`);
  switch (args.model.provider) {
    case "anthropic":
      return yield* streamAnthropic(args, apiKey);
    case "openai":
      return yield* streamOpenAI(args, apiKey);
    case "gemini":
      return yield* streamGemini(args, apiKey);
  }
}

/**
 * Le repli (21 oct. 2026) : on essaie les modèles de l'offre dans l'ordre. Si l'un ne répond pas avant d'avoir écrit
 * quoi que ce soit (pas de clé, crédit épuisé chez le fournisseur, panne, refus…), on passe au suivant. Une fois le
 * texte commencé, on ne change plus de modèle (pour ne pas mélanger deux réponses).
 * Chaque essai est noté dans le journal (page Dépenses de l'admin) avec ses tokens et son coût.
 */
export async function* streamAvecRepli(
  candidats: ModelDef[],
  args: Omit<StreamArgs, "model"> & { journal?: Contexte },
): AsyncGenerator<StreamEvent> {
  const { journal, ...appel } = args;
  let derniere: unknown = new SansCle("Aucun modèle disponible");
  for (const model of candidats) {
    let commence = false;
    let note = false;
    let ecrits = 0;
    const debut = Date.now();
    // Arrêté en route (erreur ou visiteur parti) : le fournisseur facture quand même ce qu'il a écrit, estimé à
    // ~4 caractères par token.
    const coupe = (raison: string) => {
      note = true;
      noter(journal, { modele: model, statut: "coupe", raison, entree: (appel.system.length + appel.prompt.length) / 4, sortie: ecrits / 4, dureeMs: Date.now() - debut });
    };
    try {
      for await (const ev of withRetry(() => streamCompletion({ ...appel, model }), [1_500])) {
        commence = true;
        if (ev.type === "done") {
          note = true;
          noter(journal, { modele: model, statut: "ok", entree: ev.inputTokens, sortie: ev.outputTokens, dureeMs: Date.now() - debut });
          yield { ...ev, modele: model };
        } else {
          ecrits += ev.text.length;
          yield ev;
        }
      }
      return;
    } catch (err) {
      if (commence || args.signal?.aborted) {
        if (!note) coupe(raisonEchec(err));
        throw err;
      }
      derniere = err;
      note = true;
      noter(journal, { modele: model, statut: "echec", raison: err instanceof SansCle ? "pas de clé" : raisonEchec(err), dureeMs: Date.now() - debut });
      console.warn(`[letou] ${model.id} n'a pas répondu (${err instanceof Error ? err.message.slice(0, 120) : String(err)}) : modèle suivant`);
    } finally {
      if (commence && !note) coupe("arrêté");
    }
  }
  throw derniere;
}

// ---------- Nouvelles tentatives automatiques ----------

const RETRY_DELAYS_MS = [2_000, 5_000, 10_000];

function errorStatus(err: unknown): number | null {
  const status = (err as { status?: unknown })?.status;
  return typeof status === "number" ? status : null;
}

/** Surcharge, limite de débit ou panne passagère : ça vaut le coup de réessayer. */
function isRetryable(err: unknown) {
  if (err instanceof GenerationError) return false;
  const status = errorStatus(err);
  if (status !== null) return status === 429 || status >= 500;
  const raw = err instanceof Error ? err.message : String(err);
  return /fetch failed|ECONNRESET|ETIMEDOUT|socket hang up/i.test(raw);
}

/**
 * Relance le flux si le fournisseur échoue AVANT d'avoir envoyé du texte
 * (ex : Gemini "503 high demand"). Une fois le texte commencé, on ne relance pas
 * pour ne pas mélanger deux réponses.
 */
export async function* withRetry(
  factory: () => AsyncGenerator<StreamEvent>,
  delays: number[] = RETRY_DELAYS_MS,
): AsyncGenerator<StreamEvent> {
  for (let attempt = 0; ; attempt++) {
    let started = false;
    try {
      for await (const event of factory()) {
        started = true;
        yield event;
      }
      return;
    } catch (err) {
      if (started || attempt >= delays.length || !isRetryable(err)) throw err;
      console.warn(`[letou] Fournisseur indisponible (${errorStatus(err) ?? "réseau"}), nouvel essai dans ${delays[attempt] / 1000}s`);
      await new Promise((resolve) => setTimeout(resolve, delays[attempt]));
    }
  }
}

// ---------- Anthropic (Claude) ----------

// Le repli côté Anthropic (si le modèle refuse) n'existe que pour ces modèles ; Haiku 5.5 n'en a pas.
const REPLI_ANTHROPIC = /^claude-(fable-5-1|opus-5-5|opus-5|sonnet-5-5)$/;

// Nos niveaux vers ceux d'Anthropic (Ultra code = max, avec la plus grande réponse).
const EFFORT_ANTHROPIC = { low: "low", medium: "medium", high: "high", xhigh: "xhigh", max: "max", ultracode: "max" } as const;

async function* streamAnthropic({ model, system, prompt, images = [], pdfs = [], signal, reflexion }: StreamArgs, apiKey: string): AsyncGenerator<StreamEvent> {
  const anthropic = new Anthropic({ apiKey });

  // Réflexion adaptative (par défaut sur les modèles récents), niveau via `effort` ; son résumé si on le demande.
  const supportsEffort = model.effort !== undefined;
  const repli = REPLI_ANTHROPIC.test(model.apiModel);
  const stream = anthropic.beta.messages.stream(
    {
      model: model.apiModel,
      max_tokens: model.maxOutput ?? DEFAULT_MAX_OUTPUT_TOKENS,
      system,
      messages: [
        {
          role: "user",
          content: [
            ...pdfs.map((f) => ({
              type: "document" as const,
              source: { type: "base64" as const, media_type: "application/pdf" as const, data: f.data },
              title: f.nom,
            })),
            ...images.map((img) => ({
              type: "image" as const,
              source: { type: "base64" as const, media_type: img.mediaType, data: img.data },
            })),
            { type: "text" as const, text: prompt },
          ],
        },
      ],
      ...(supportsEffort ? { output_config: { effort: EFFORT_ANTHROPIC[model.effort!] } } : {}),
      ...(supportsEffort && reflexion ? { thinking: { type: "adaptive" as const, display: "summarized" as const } } : {}),
      ...(repli ? { betas: ["server-side-fallback-2026-07-01"], fallbacks: "default" as const } : {}),
    },
    { signal },
  );

  for await (const event of stream) {
    if (event.type === "content_block_delta" && event.delta.type === "text_delta") {
      yield { type: "text", text: event.delta.text };
    } else if (reflexion && event.type === "content_block_delta" && event.delta.type === "thinking_delta" && event.delta.thinking) {
      yield { type: "reflexion", text: event.delta.thinking };
    }
  }

  const final = await stream.finalMessage();
  if (final.stop_reason === "refusal") {
    throw new GenerationError("letou ne peut pas répondre à cette demande. Reformule-la autrement.");
  }
  if (final.stop_reason === "max_tokens") {
    throw new GenerationError("Le site généré est trop long. Simplifie ta demande.");
  }
  yield { type: "done", inputTokens: final.usage.input_tokens, outputTokens: final.usage.output_tokens };
}

// ---------- OpenAI ----------


// Nos niveaux vers ceux d'OpenAI (Ultra code = max).
const EFFORT_OPENAI = { low: "low", medium: "medium", high: "high", xhigh: "xhigh", max: "max", ultracode: "max" } as const;
// Les résumés de réflexion demandent une organisation OpenAI vérifiée : si elle ne l'est pas, on ne les redemande plus.
let resumesRefuses = false;

async function* streamOpenAI(args: StreamArgs, apiKey: string): AsyncGenerator<StreamEvent> {
  const { model } = args;
  const openai = new OpenAI({ apiKey });
  const resume = Boolean(args.reflexion && model.effort && !resumesRefuses);
  let stream;
  try {
    stream = await creerOpenAI(openai, args, resume);
  } catch (err) {
    if (!resume || errorStatus(err) !== 400 || !/summar|verif/i.test(err instanceof Error ? err.message : "")) throw err;
    resumesRefuses = true;
    stream = await creerOpenAI(openai, args, false);
  }

  let refusal = "";
  for await (const event of stream) {
    if (event.type === "response.output_text.delta") {
      yield { type: "text", text: event.delta };
    } else if (event.type === "response.reasoning_summary_text.delta") {
      if (event.delta) yield { type: "reflexion", text: event.delta };
    } else if (event.type === "response.reasoning_summary_part.done") {
      yield { type: "reflexion", text: "\n\n" };
    } else if (event.type === "response.refusal.delta") {
      refusal += event.delta;
    } else if (event.type === "response.completed") {
      if (refusal.trim()) {
        throw new GenerationError(`letou ne peut pas répondre à cette demande. Reformule-la autrement.`);
      }
      const usage = event.response.usage;
      yield { type: "done", inputTokens: usage?.input_tokens ?? 0, outputTokens: usage?.output_tokens ?? 0 };
    } else if (event.type === "response.incomplete") {
      const reason = event.response.incomplete_details?.reason;
      console.warn(`[letou] Réponse OpenAI incomplète (${reason ?? "raison inconnue"})`);
      throw new GenerationError(
        reason === "content_filter"
          ? "letou ne peut pas répondre à cette demande. Reformule-la autrement."
          : "Le site généré est trop long pour une seule réponse. Simplifie ta demande ou retire des sections.",
      );
    } else if (event.type === "response.failed" || event.type === "error") {
      throw new GenerationError("La réponse a été interrompue. Réessaie.");
    }
  }
}

function creerOpenAI(openai: OpenAI, { model, system, prompt, images = [], pdfs = [], signal }: StreamArgs, resume: boolean) {
  return openai.responses.create(
    {
      model: model.apiModel,
      instructions: system,
      input:
        images.length === 0 && pdfs.length === 0
          ? prompt
          : [
              {
                role: "user",
                content: [
                  ...pdfs.map((f) => ({
                    type: "input_file" as const,
                    filename: f.nom,
                    file_data: `data:application/pdf;base64,${f.data}`,
                  })),
                  ...images.map((img) => ({
                    type: "input_image" as const,
                    image_url: `data:${img.mediaType};base64,${img.data}`,
                    detail: "auto" as const,
                  })),
                  { type: "input_text" as const, text: prompt },
                ],
              },
            ],
      max_output_tokens: model.maxOutput ?? DEFAULT_MAX_OUTPUT_TOKENS,
      ...(model.effort ? { reasoning: { effort: EFFORT_OPENAI[model.effort], ...(resume ? { summary: "auto" as const } : {}) } } : {}),
      stream: true,
    },
    { signal },
  );
}

// ---------- Google Gemini ----------


async function* streamGemini({ model, system, prompt, images = [], pdfs = [], signal, reflexion }: StreamArgs, apiKey: string): AsyncGenerator<StreamEvent> {
  const gemini = new GoogleGenAI({ apiKey });

  const stream = await gemini.models.generateContentStream({
    model: model.apiModel,
    contents:
      images.length === 0 && pdfs.length === 0
        ? prompt
        : [
            {
              role: "user",
              parts: [
                ...pdfs.map((f) => ({ inlineData: { mimeType: "application/pdf", data: f.data } })),
                ...images.map((img) => ({ inlineData: { mimeType: img.mediaType, data: img.data } })),
                { text: prompt },
              ],
            },
          ],
    config: {
      systemInstruction: system,
      maxOutputTokens: model.maxOutput ?? DEFAULT_MAX_OUTPUT_TOKENS,
      abortSignal: signal,
      // Gemini 3 et plus : réflexion basse (Faible) ou haute (le reste) ; son résumé si on le demande.
      ...(model.effort || reflexion
        ? { thinkingConfig: { ...(reflexion ? { includeThoughts: true } : {}), ...(model.effort ? { thinkingLevel: model.effort === "low" ? ThinkingLevel.LOW : ThinkingLevel.HIGH } : {}) } }
        : {}),
    },
  });

  let inputTokens = 0;
  let outputTokens = 0;
  let finishReason: string | undefined;
  for await (const chunk of stream) {
    for (const part of chunk.candidates?.[0]?.content?.parts ?? []) {
      if (!part.text) continue;
      if (part.thought) {
        if (reflexion) yield { type: "reflexion", text: part.text };
      } else {
        yield { type: "text", text: part.text };
      }
    }
    const usage = chunk.usageMetadata;
    if (usage) {
      inputTokens = usage.promptTokenCount ?? inputTokens;
      // Les tokens de réflexion sont facturés comme des tokens de sortie
      outputTokens = (usage.candidatesTokenCount ?? 0) + (usage.thoughtsTokenCount ?? 0) || outputTokens;
    }
    finishReason = chunk.candidates?.[0]?.finishReason ?? finishReason;
  }
  if (finishReason === "MAX_TOKENS") {
    throw new GenerationError("Le site généré est trop long. Simplifie ta demande.");
  }
  if (finishReason && finishReason !== "STOP") {
    throw new GenerationError("La réponse a été interrompue. Réessaie.");
  }
  yield { type: "done", inputTokens, outputTokens };
}

// ---------- Messages d'erreur lisibles ----------


/** Les SDK renvoient parfois du JSON imbriqué : on garde le dernier champ "message" lisible. */
export function readableDetail(raw: string) {
  const matches = [...raw.matchAll(/message\\*"\s*:\s*\\*"([^"\\]{5,})/g)].map((m) => m[1]);
  return (matches.at(-1) ?? raw).slice(0, 200);
}

/** Traduit une erreur des SDK (Anthropic, OpenAI, Gemini) en message clair pour l'utilisateur. */
export function describeProviderError(err: unknown, model?: ModelDef): string {
  if (err instanceof GenerationError) return err.message;
  // Le détail technique (fournisseur, clé, quota) reste dans les journaux du serveur, jamais à l'écran.
  const status = errorStatus(err);
  const raw = err instanceof Error ? err.message : String(err);
  console.error(`[letou] Échec IA (${model?.id ?? "?"}, ${status ?? "réseau"}) : ${readableDetail(raw)}`);
  return "letou est très demandé en ce moment et n'a pas pu répondre. Réessaie dans un instant : aucun crédit n'a été débité.";
}
