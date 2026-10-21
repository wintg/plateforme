import Anthropic from "@anthropic-ai/sdk";
import OpenAI from "openai";
import { GoogleGenAI } from "@google/genai";
import { cle } from "../cles";
import { env } from "../env";
import type { ReferenceImage } from "./images";
import type { ModelDef } from "./models";

export type StreamEvent =
  | { type: "text"; text: string }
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
};

/** Pas de clé pour ce fournisseur : on passe directement au modèle suivant. */
export class SansCle extends Error {}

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
 */
export async function* streamAvecRepli(candidats: ModelDef[], args: Omit<StreamArgs, "model">): AsyncGenerator<StreamEvent> {
  let derniere: unknown = new SansCle("Aucun modèle disponible");
  for (const model of candidats) {
    let commence = false;
    try {
      for await (const ev of withRetry(() => streamCompletion({ ...args, model }), [1_500])) {
        commence = true;
        yield ev.type === "done" ? { ...ev, modele: model } : ev;
      }
      return;
    } catch (err) {
      if (commence || args.signal?.aborted) throw err;
      derniere = err;
      console.warn(`[letou] ${model.id} n'a pas répondu (${err instanceof Error ? err.message.slice(0, 120) : String(err)}) : modèle suivant`);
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

async function* streamAnthropic({ model, system, prompt, images = [], pdfs = [], signal }: StreamArgs, apiKey: string): AsyncGenerator<StreamEvent> {
  const anthropic = new Anthropic({ apiKey });

  // Réflexion adaptative (par défaut sur les modèles récents), niveau via `effort`.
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
      ...(supportsEffort ? { output_config: { effort: model.effort } } : {}),
      ...(repli ? { betas: ["server-side-fallback-2026-07-01"], fallbacks: "default" as const } : {}),
    },
    { signal },
  );

  for await (const event of stream) {
    if (event.type === "content_block_delta" && event.delta.type === "text_delta") {
      yield { type: "text", text: event.delta.text };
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


async function* streamOpenAI({ model, system, prompt, images = [], pdfs = [], signal }: StreamArgs, apiKey: string): AsyncGenerator<StreamEvent> {
  const openai = new OpenAI({ apiKey });

  const stream = await openai.responses.create(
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
      ...(model.effort ? { reasoning: { effort: model.effort } } : {}),
      stream: true,
    },
    { signal },
  );

  let refusal = "";
  for await (const event of stream) {
    if (event.type === "response.output_text.delta") {
      yield { type: "text", text: event.delta };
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

// ---------- Google Gemini ----------


async function* streamGemini({ model, system, prompt, images = [], pdfs = [], signal }: StreamArgs, apiKey: string): AsyncGenerator<StreamEvent> {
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
    config: { systemInstruction: system, maxOutputTokens: model.maxOutput ?? DEFAULT_MAX_OUTPUT_TOKENS, abortSignal: signal },
  });

  let inputTokens = 0;
  let outputTokens = 0;
  let finishReason: string | undefined;
  for await (const chunk of stream) {
    const text = chunk.text;
    if (text) yield { type: "text", text };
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
function readableDetail(raw: string) {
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
