import Anthropic from "@anthropic-ai/sdk";
import OpenAI from "openai";
import { GoogleGenAI } from "@google/genai";
import { env } from "../env";
import type { ReferenceImage } from "./images";
import type { ModelDef } from "./models";

export type StreamEvent =
  | { type: "text"; text: string }
  | { type: "done"; inputTokens: number; outputTokens: number };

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

/** Point d'entrée unique : même interface pour les 3 fournisseurs. */
export function streamCompletion(args: StreamArgs): AsyncGenerator<StreamEvent> {
  switch (args.model.provider) {
    case "anthropic":
      return streamAnthropic(args);
    case "openai":
      return streamOpenAI(args);
    case "gemini":
      return streamGemini(args);
    case "mock":
      return streamMock(args);
  }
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

let anthropic: Anthropic | null = null;

async function* streamAnthropic({ model, system, prompt, images = [], pdfs = [], signal }: StreamArgs): AsyncGenerator<StreamEvent> {
  anthropic ??= new Anthropic({ apiKey: env.anthropicApiKey });

  // Opus/Sonnet 5.5 : réflexion adaptative (par défaut), niveau via `effort`,
  // et repli automatique côté serveur si le modèle refuse la requête.
  const supportsEffort = model.effort !== undefined;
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
      ...(supportsEffort
        ? {
            output_config: { effort: model.effort },
            betas: ["server-side-fallback-2026-07-01"],
            fallbacks: "default" as const,
          }
        : {}),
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
    throw new GenerationError("Le modèle a refusé cette demande. Reformule-la ou change de modèle.");
  }
  if (final.stop_reason === "max_tokens") {
    throw new GenerationError("Le site généré est trop long. Simplifie ta demande.");
  }
  yield { type: "done", inputTokens: final.usage.input_tokens, outputTokens: final.usage.output_tokens };
}

// ---------- OpenAI ----------

let openai: OpenAI | null = null;

async function* streamOpenAI({ model, system, prompt, images = [], pdfs = [], signal }: StreamArgs): AsyncGenerator<StreamEvent> {
  openai ??= new OpenAI({ apiKey: env.openaiApiKey });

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
        throw new GenerationError(`Le modèle a refusé : « ${refusal.trim().slice(0, 200)} ». Reformule ta demande.`);
      }
      const usage = event.response.usage;
      yield { type: "done", inputTokens: usage?.input_tokens ?? 0, outputTokens: usage?.output_tokens ?? 0 };
    } else if (event.type === "response.incomplete") {
      const reason = event.response.incomplete_details?.reason;
      console.warn(`[letou] Réponse OpenAI incomplète (${reason ?? "raison inconnue"})`);
      throw new GenerationError(
        reason === "content_filter"
          ? "Le filtre de contenu d'OpenAI a interrompu la génération. Reformule ta demande."
          : "Le site généré est trop long pour une seule réponse. Simplifie ta demande ou retire des sections.",
      );
    } else if (event.type === "response.failed" || event.type === "error") {
      throw new GenerationError("Le fournisseur IA a renvoyé une erreur. Réessaie.");
    }
  }
}

// ---------- Google Gemini ----------

let gemini: GoogleGenAI | null = null;

async function* streamGemini({ model, system, prompt, images = [], pdfs = [], signal }: StreamArgs): AsyncGenerator<StreamEvent> {
  gemini ??= new GoogleGenAI({ apiKey: env.geminiApiKey });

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
    throw new GenerationError("Le modèle a interrompu la génération. Reformule ta demande ou change de modèle.");
  }
  yield { type: "done", inputTokens, outputTokens };
}

// ---------- Démo (développement, sans appel réseau) ----------

async function* streamMock({ prompt, images = [] }: StreamArgs): AsyncGenerator<StreamEvent> {
  const request = (prompt.split(/Crée le site suivant : |Modification demandée : /).pop() ?? "").trim();
  const safe = request.replace(/[<>&"]/g, "").slice(0, 200);
  const html = `<!DOCTYPE html>
<!-- letou:resume: Site de démonstration généré sans IA pour : ${safe.slice(0, 80)} -->
<html lang="fr">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Site démo</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-orange-50 text-stone-800">
<header class="bg-orange-600 text-white"><div class="max-w-4xl mx-auto p-6"><h1 class="text-3xl font-extrabold">Site de démonstration</h1></div></header>
<main class="max-w-4xl mx-auto p-6 space-y-6">
<section class="bg-white rounded-2xl p-6 shadow"><h2 class="text-xl font-bold">Ta demande</h2><p class="mt-2">${safe}</p></section>
<p class="text-sm text-stone-500">Images de référence reçues : ${images.length}</p>
<section class="grid sm:grid-cols-3 gap-4">${[1, 2, 3].map((i) => `<img class="rounded-xl" alt="Image ${i}" src="https://picsum.photos/seed/letou${i}/400/300">`).join("")}</section>
<a href="https://wa.me/22890000000" class="inline-block bg-green-600 text-white font-semibold px-5 py-3 rounded-xl">Écrire sur WhatsApp</a>
</main>
</body>
</html>`;
  for (let i = 0; i < html.length; i += 120) {
    await new Promise((r) => setTimeout(r, 15));
    yield { type: "text", text: html.slice(i, i + 120) };
  }
  yield { type: "done", inputTokens: 3000, outputTokens: html.length };
}

// ---------- Messages d'erreur lisibles ----------

const PROVIDER_INFO: Record<ModelDef["provider"], { name: string; envVar: string }> = {
  anthropic: { name: "Anthropic (Claude)", envVar: "ANTHROPIC_API_KEY" },
  openai: { name: "OpenAI", envVar: "OPENAI_API_KEY" },
  gemini: { name: "Google Gemini", envVar: "GEMINI_API_KEY" },
  mock: { name: "Démo", envVar: "AI_MOCK" },
};

/** Les SDK renvoient parfois du JSON imbriqué : on garde le dernier champ "message" lisible. */
function readableDetail(raw: string) {
  const matches = [...raw.matchAll(/message\\*"\s*:\s*\\*"([^"\\]{5,})/g)].map((m) => m[1]);
  return (matches.at(-1) ?? raw).slice(0, 200);
}

/** Traduit une erreur des SDK (Anthropic, OpenAI, Gemini) en message clair pour l'utilisateur. */
export function describeProviderError(err: unknown, model: ModelDef): string {
  if (err instanceof GenerationError) return err.message;

  const { name, envVar } = PROVIDER_INFO[model.provider];
  const status = errorStatus(err);
  const raw = err instanceof Error ? err.message : String(err);
  // En développement, on ajoute le détail technique pour faciliter le débogage
  const detail = env.isProd ? "" : ` (détail : ${readableDetail(raw)})`;

  if (status === 401 || status === 403 || /api[ _-]?key|API_KEY_INVALID|PERMISSION_DENIED/i.test(raw)) {
    return `Clé API ${name} invalide ou non autorisée. Vérifie ${envVar} dans le fichier .env.${detail}`;
  }
  if (status === 404) {
    return `Le modèle ${model.label} n'est pas disponible avec ta clé ${name}. Essaie un autre modèle.${detail}`;
  }
  if (status === 429) {
    return `Quota ${name} dépassé (limite gratuite ou crédit épuisé). Patiente une minute ou choisis un autre modèle.${detail}`;
  }
  if (status !== null && status >= 500) {
    return `${name} est surchargé ou momentanément indisponible. Réessaie dans quelques minutes ou choisis un autre modèle.${detail}`;
  }
  if (status === 400) {
    return `${name} a refusé la requête.${detail || " Essaie un autre modèle."}`;
  }
  if (/fetch failed|ECONN|ENOTFOUND|ETIMEDOUT|network/i.test(raw)) {
    return `Impossible de joindre ${name}. Vérifie ta connexion internet.${detail}`;
  }
  return `La génération a échoué. Aucun crédit n'a été débité, réessaie dans un instant.${detail}`;
}
