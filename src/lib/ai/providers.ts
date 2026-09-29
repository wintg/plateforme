import Anthropic from "@anthropic-ai/sdk";
import OpenAI from "openai";
import { GoogleGenAI } from "@google/genai";
import { env } from "../env";
import type { ModelDef } from "./models";

export type StreamEvent =
  | { type: "text"; text: string }
  | { type: "done"; inputTokens: number; outputTokens: number };

export class GenerationError extends Error {}

const MAX_OUTPUT_TOKENS = 32_000;

type StreamArgs = { model: ModelDef; system: string; prompt: string; signal?: AbortSignal };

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

// ---------- Anthropic (Claude) ----------

let anthropic: Anthropic | null = null;

async function* streamAnthropic({ model, system, prompt, signal }: StreamArgs): AsyncGenerator<StreamEvent> {
  anthropic ??= new Anthropic({ apiKey: env.anthropicApiKey });

  // Opus/Sonnet 5.5 : réflexion adaptative (par défaut), niveau via `effort`,
  // et repli automatique côté serveur si le modèle refuse la requête.
  const supportsEffort = model.effort !== undefined;
  const stream = anthropic.beta.messages.stream(
    {
      model: model.apiModel,
      max_tokens: MAX_OUTPUT_TOKENS,
      system,
      messages: [{ role: "user", content: prompt }],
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

async function* streamOpenAI({ model, system, prompt, signal }: StreamArgs): AsyncGenerator<StreamEvent> {
  openai ??= new OpenAI({ apiKey: env.openaiApiKey });

  const stream = await openai.responses.create(
    {
      model: model.apiModel,
      instructions: system,
      input: prompt,
      max_output_tokens: MAX_OUTPUT_TOKENS,
      ...(model.effort ? { reasoning: { effort: model.effort } } : {}),
      stream: true,
    },
    { signal },
  );

  for await (const event of stream) {
    if (event.type === "response.output_text.delta") {
      yield { type: "text", text: event.delta };
    } else if (event.type === "response.completed") {
      const usage = event.response.usage;
      yield { type: "done", inputTokens: usage?.input_tokens ?? 0, outputTokens: usage?.output_tokens ?? 0 };
    } else if (event.type === "response.incomplete") {
      throw new GenerationError("Le site généré est trop long. Simplifie ta demande.");
    } else if (event.type === "response.failed" || event.type === "error") {
      throw new GenerationError("Le fournisseur IA a renvoyé une erreur. Réessaie.");
    }
  }
}

// ---------- Google Gemini ----------

let gemini: GoogleGenAI | null = null;

async function* streamGemini({ model, system, prompt, signal }: StreamArgs): AsyncGenerator<StreamEvent> {
  gemini ??= new GoogleGenAI({ apiKey: env.geminiApiKey });

  const stream = await gemini.models.generateContentStream({
    model: model.apiModel,
    contents: prompt,
    config: { systemInstruction: system, maxOutputTokens: MAX_OUTPUT_TOKENS, abortSignal: signal },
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

async function* streamMock({ prompt }: StreamArgs): AsyncGenerator<StreamEvent> {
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
