import { randomUUID } from "node:crypto";
import { mkdir, writeFile } from "node:fs/promises";
import path from "node:path";
import { db } from "../db";
import { env } from "../env";
import { creditsForUsage } from "../credits";
import { extractHtml, extractSummary } from "../html";
import type { ReferenceImage } from "./images";
import type { ModelDef } from "./models";
import { buildPrompt, SYSTEM_PROMPT } from "./prompt";
import { describeProviderError, GenerationError, streamAvecRepli } from "./providers";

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
  /** Les modèles de l'offre, essayés dans l'ordre (repli) */
  modeles: ModelDef[];
  /** L'offre choisie (gardée sur les messages : « dernière offre utilisée ») */
  offreId: string;
  /** Le nom de l'offre, pour le journal des dépenses. */
  offreNom?: string;
  images: ReferenceImage[];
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

      const n = opts.images.length;
      const attachmentNote = n > 0 ? `\n\n📎 ${n} image${n > 1 ? "s" : ""} de référence` : "";
      await db.message.create({
        data: { projectId: project.id, role: "USER", content: opts.request + attachmentNote, modelId: opts.offreId },
      });

      const prompt = buildPrompt({
        request: opts.request,
        currentHtml: project.currentHtml,
        previousRequests,
        imageCount: opts.images.length,
      });

      let raw = "";
      let usage = { inputTokens: 0, outputTokens: 0 };
      // Le modèle qui a vraiment répondu (facturé à son prix) : le premier qui répond, dans l'ordre de l'offre.
      let modele = opts.modeles[0];
      const events = streamAvecRepli(opts.modeles, {
        system: SYSTEM_PROMPT,
        prompt,
        images: opts.images,
        journal: { origine: "generation", offre: opts.offreNom, userId: opts.userId },
      });
      for await (const event of events) {
        if (event.type === "text") {
          raw += event.text;
          send({ t: "delta", v: event.text });
        } else if (event.type === "done") {
          usage = { inputTokens: event.inputTokens, outputTokens: event.outputTokens };
          if (event.modele) modele = event.modele;
        }
      }

      const extracted = extractHtml(raw);
      if (!extracted) {
        await saveInvalidOutput(modele.id, raw);
        const preview = raw.replace(/\s+/g, " ").trim().slice(0, 220);
        throw new GenerationError(
          preview
            ? `Le modèle n'a pas renvoyé de page web. Début de sa réponse : « ${preview}${raw.length > 220 ? "…" : ""} ». Aucun crédit n'a été débité : reformule ta demande.`
            : "Le modèle a renvoyé une réponse vide. Aucun crédit n'a été débité : réessaie.",
        );
      }
      const html = extracted.html;
      const summary =
        (extracted.repaired
          ? "⚠️ Le code était incomplet (l'IA s'est arrêtée avant la fin) : il a été refermé automatiquement. Si une partie ne fonctionne pas, demande une correction ciblée.\n\n"
          : "") + (extractSummary(html) ?? "Site mis à jour.");
      const cost = creditsForUsage(modele, usage.inputTokens, usage.outputTokens);

      const result = await saveVersion({
        projectId: project.id,
        userId: opts.userId,
        html,
        summary,
        cost,
        request: opts.request,
        modelId: opts.offreId,
        usage,
      });

      send({ t: "done", ...result, creditsUsed: cost, summary });
    } catch (err) {
      const message = describeProviderError(err, opts.modeles[0]);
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

/**
 * Enregistre la version générée et débite les crédits, en une seule transaction
 * "par lot" (un aller-retour avec la base, pas de délai d'expiration comme les
 * transactions interactives). Tout ou rien : on peut donc réessayer sans risque.
 */
async function saveVersion(args: {
  projectId: string;
  userId: string;
  html: string;
  summary: string;
  cost: number;
  request: string;
  modelId: string;
  usage: { inputTokens: number; outputTokens: number };
}): Promise<{ versionNumber: number; balance: number }> {
  for (let attempt = 1; ; attempt++) {
    try {
      const last = await db.version.findFirst({
        where: { projectId: args.projectId },
        orderBy: { number: "desc" },
        select: { number: true },
      });
      const versionNumber = (last?.number ?? 0) + 1;
      const versionId = randomUUID();

      const [, , , user] = await db.$transaction([
        db.version.create({
          data: {
            id: versionId,
            projectId: args.projectId,
            number: versionNumber,
            html: args.html,
            prompt: args.request,
            modelId: args.modelId,
            inputTokens: args.usage.inputTokens,
            outputTokens: args.usage.outputTokens,
          },
        }),
        db.project.update({ where: { id: args.projectId }, data: { currentHtml: args.html } }),
        db.message.create({
          data: {
            projectId: args.projectId,
            role: "ASSISTANT",
            content: args.summary,
            modelId: args.modelId,
            creditsUsed: args.cost,
            versionId,
          },
        }),
        // Le solde peut passer légèrement sous 0 si la génération coûte plus que prévu :
        // la prochaine génération sera alors bloquée jusqu'à la recharge.
        db.user.update({
          where: { id: args.userId },
          data: { credits: { decrement: args.cost } },
          select: { credits: true },
        }),
        db.creditTransaction.create({
          data: { userId: args.userId, amount: -args.cost, reason: "GENERATION", reference: versionId },
        }),
      ]);
      return { versionNumber, balance: user.credits };
    } catch (err) {
      // Le site a déjà été généré (et payé au fournisseur) : on insiste avant d'abandonner
      if (attempt >= 3) throw err;
      console.warn(`[letou] Échec de l'enregistrement (essai ${attempt}/3), nouvel essai...`, err);
      await new Promise((resolve) => setTimeout(resolve, 1_000 * attempt));
    }
  }
}

/** En développement : garde la réponse brute inexploitable pour pouvoir l'analyser. */
async function saveInvalidOutput(modelId: string, raw: string) {
  console.warn(`[letou] Réponse sans page HTML (modèle ${modelId}, ${raw.length} caractères)`);
  if (env.isProd) return;
  try {
    const dir = path.join(process.cwd(), ".letou-debug");
    await mkdir(dir, { recursive: true });
    const file = path.join(dir, `reponse-invalide-${modelId}-${Date.now()}.txt`);
    await writeFile(file, raw, "utf8");
    console.warn(`[letou] Réponse complète enregistrée dans ${file}`);
  } catch {
    /* sans importance */
  }
}
