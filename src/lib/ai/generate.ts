import { db } from "../db";
import { creditsForUsage } from "../credits";
import { extractHtml, extractSummary } from "../html";
import type { ModelDef } from "./models";
import { buildPrompt, SYSTEM_PROMPT } from "./prompt";
import { describeProviderError, GenerationError, streamCompletion, withRetry } from "./providers";

/** Événements envoyés au navigateur (une ligne JSON par événement). */
export type GenerationEvent =
  | { t: "delta"; v: string }
  | { t: "done"; versionNumber: number; creditsUsed: number; balance: number; summary: string }
  | { t: "error"; message: string };

// Un seul job de génération à la fois par utilisateur (instance unique).
const activeUsers = new Set<string>();

export function isGenerating(userId: string) {
  return activeUsers.has(userId);
}

/**
 * Lance la génération et renvoie un flux NDJSON.
 * La génération continue côté serveur même si l'utilisateur ferme l'onglet :
 * la version est sauvegardée et facturée normalement.
 */
export function startGeneration(opts: {
  userId: string;
  projectId: string;
  request: string;
  model: ModelDef;
}): ReadableStream<Uint8Array> {
  const encoder = new TextEncoder();
  let controllerRef: ReadableStreamDefaultController<Uint8Array> | null = null;
  let clientGone = false;

  const send = (event: GenerationEvent) => {
    if (clientGone || !controllerRef) return;
    try {
      controllerRef.enqueue(encoder.encode(JSON.stringify(event) + "\n"));
    } catch {
      clientGone = true;
    }
  };
  const close = () => {
    if (clientGone || !controllerRef) return;
    try {
      controllerRef.close();
    } catch {
      /* déjà fermé */
    }
  };

  activeUsers.add(opts.userId);

  const run = async () => {
    try {
      const project = await db.project.findUniqueOrThrow({
        where: { id: opts.projectId },
        include: {
          messages: { where: { role: "USER" }, orderBy: { createdAt: "desc" }, take: 6 },
        },
      });
      const previousRequests = project.messages.map((m) => m.content).reverse();

      await db.message.create({
        data: { projectId: project.id, role: "USER", content: opts.request, modelId: opts.model.id },
      });

      const prompt = buildPrompt({
        request: opts.request,
        currentHtml: project.currentHtml,
        previousRequests,
      });

      let raw = "";
      let usage = { inputTokens: 0, outputTokens: 0 };
      const events = withRetry(() => streamCompletion({ model: opts.model, system: SYSTEM_PROMPT, prompt }));
      for await (const event of events) {
        if (event.type === "text") {
          raw += event.text;
          send({ t: "delta", v: event.text });
        } else {
          usage = { inputTokens: event.inputTokens, outputTokens: event.outputTokens };
        }
      }

      const html = extractHtml(raw);
      if (!html) {
        throw new GenerationError("Le modèle n'a pas renvoyé de page valide. Réessaie ou change de modèle.");
      }
      const summary = extractSummary(html) ?? "Site mis à jour.";
      const cost = creditsForUsage(opts.model, usage.inputTokens, usage.outputTokens);

      const result = await db.$transaction(async (tx) => {
        const last = await tx.version.findFirst({
          where: { projectId: project.id },
          orderBy: { number: "desc" },
          select: { number: true },
        });
        const version = await tx.version.create({
          data: {
            projectId: project.id,
            number: (last?.number ?? 0) + 1,
            html,
            prompt: opts.request,
            modelId: opts.model.id,
            inputTokens: usage.inputTokens,
            outputTokens: usage.outputTokens,
          },
        });
        await tx.project.update({ where: { id: project.id }, data: { currentHtml: html } });
        await tx.message.create({
          data: {
            projectId: project.id,
            role: "ASSISTANT",
            content: summary,
            modelId: opts.model.id,
            creditsUsed: cost,
            versionId: version.id,
          },
        });
        // Le solde peut passer légèrement sous 0 si la génération coûte plus que prévu :
        // la prochaine génération sera alors bloquée jusqu'à la recharge.
        const user = await tx.user.update({
          where: { id: opts.userId },
          data: { credits: { decrement: cost } },
          select: { credits: true },
        });
        await tx.creditTransaction.create({
          data: { userId: opts.userId, amount: -cost, reason: "GENERATION", reference: version.id },
        });
        return { versionNumber: version.number, balance: user.credits };
      });

      send({ t: "done", ...result, creditsUsed: cost, summary });
    } catch (err) {
      const message = describeProviderError(err, opts.model);
      if (!(err instanceof GenerationError)) {
        console.error(`[Lètou] Erreur de génération (modèle ${opts.model.id} / ${opts.model.apiModel})`, err);
      }
      await db.message
        .create({ data: { projectId: opts.projectId, role: "ASSISTANT", content: `⚠️ ${message}` } })
        .catch(() => {});
      send({ t: "error", message });
    } finally {
      activeUsers.delete(opts.userId);
      close();
    }
  };

  return new ReadableStream<Uint8Array>({
    start(controller) {
      controllerRef = controller;
      void run();
    },
    cancel() {
      clientGone = true;
    },
  });
}
