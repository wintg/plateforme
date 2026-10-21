import { z } from "zod";
import { offreInvite, resoudre } from "@/lib/ai/offres";
import { streamCompletion, withRetry, type StreamEvent } from "@/lib/ai/providers";
import { getCurrentUser } from "@/lib/auth";
import { clientIp, handle, HttpError, readJson } from "@/lib/http";
import { rateLimit } from "@/lib/rate-limit";

/**
 * La discussion de l'accueil, avec l'offre la plus simple (celle du chat sans compte, réglée dans l'admin) :
 * - « chat » : sans compte, on discute comme avec un assistant ;
 * - « plan » : connecté, letou propose un plan avant de construire ;
 * - « questions » : connecté, letou pose ses questions avant de construire.
 * Rien n'est gardé en base ; l'historique vit dans le navigateur. Gratuit, donc limité.
 */
export const maxDuration = 60;

const TYPES = { site: "un site web", video: "une vidéo en motion design", logo: "un logo", app: "une application mobile", diapo: "des diapositives", design: "un design" } as const;

const schema = z.object({
  messages: z
    .array(z.object({ role: z.enum(["user", "assistant"]), content: z.string().trim().min(1).max(6000) }))
    .min(1)
    .max(24),
  intention: z.enum(["chat", "plan", "questions"]).default("chat"),
  // Jusqu'à 3 images ou PDF joints au dernier message (le « + » de l'accueil).
  pieces: z
    .array(
      z.object({
        type: z.enum(["image/jpeg", "image/png", "image/webp", "application/pdf"]),
        nom: z.string().max(200).default("fichier"),
        // ~1,5 Mo par image (compressée dans le navigateur), ~4,5 Mo par PDF
        data: z.string().max(6_000_000).regex(/^[A-Za-z0-9+/]+={0,2}$/, "Fichier invalide"),
      }),
    )
    .max(3, "3 fichiers maximum")
    .default([]),
  type: z.enum(["site", "video", "logo", "app", "diapo", "design"]).default("site"),
});

const BASE = `Tu es letou, l'assistant IA de Wintg (Lomé, Togo). Tu aides les entrepreneurs d'Afrique de l'Ouest francophone (Togo, Bénin, Burkina Faso, Sénégal, Côte d'Ivoire) à se montrer en ligne : sites web aujourd'hui, et bientôt logos, visuels, vidéos et applications.
Tu tutoies, tu dis « je », tu es chaleureux sans flatterie ni point d'exclamation à répétition. La réponse d'abord, l'explication ensuite.
Réponses courtes : 8 lignes au plus. En français, sauf si on t'écrit dans une autre langue.
Pas de Markdown : du texte simple, des listes avec « - ». N'utilise jamais de tiret long.
Montants en F CFA. Quand tu n'es pas sûr, dis-le.`;

const CONSIGNES = {
  // Connecté, en « Discussion libre » : on discute, sans construire.
  libre: `La personne est connectée et a choisi la discussion libre. Tu peux discuter, donner des idées, rédiger des textes, conseiller sur son activité.
Si elle veut créer un site, dis-lui de choisir « Site web » dans la zone de saisie, sans insister.`,
  chat: `La personne n'est pas connectée. Tu peux discuter, donner des idées, rédiger des textes, conseiller sur son activité.
Pour créer un site, joindre des images ou choisir un modèle, il faut se connecter avec son compte Tchin (gratuit, quelques secondes) : dis-le simplement quand c'est utile, sans insister.`,
  plan: (type: string) => `La personne veut créer ${type}. Propose un plan court : 4 à 7 lignes avec « - » (sections, contenus clés, style, couleurs).
Termine par une seule phrase : « Je construis avec ce plan ? ». N'écris pas de code.`,
  questions: (type: string) => `La personne veut créer ${type}. Avant de construire, pose 2 à 4 questions courtes et numérotées sur ce qui manque (nom, activité, ville, couleurs, contacts, contenus).
Si tout est déjà clair, dis-le en une phrase. Termine toujours par « Je construis ? ». N'écris pas de code.`,
};

export const POST = handle(async (req: Request) => {
  const user = await getCurrentUser();
  const data = await readJson(req, schema);
  const intention = user ? data.intention : "chat"; // sans compte : rien d'autre que la discussion

  // Gratuit : on limite (par adresse IP sans compte, par compte sinon).
  const qui = user ? `u:${user.id}` : `ip:${clientIp(req)}`;
  if (!rateLimit(`discussion:${qui}`, user ? 60 : 20, 30 * 60 * 1000) || !rateLimit(`discussion-jour:${qui}`, user ? 300 : 80, 24 * 60 * 60 * 1000)) {
    throw new HttpError(429, user ? "Beaucoup de messages d'un coup : patiente quelques minutes." : "Tu as beaucoup discuté : connecte-toi pour continuer, ou reviens dans un moment.");
  }
  const dernier = data.messages.at(-1)!;
  if (dernier.role !== "user") throw new HttpError(400, "Le dernier message doit venir de toi");
  if (!user && dernier.content.length > 2000) throw new HttpError(400, "Message trop long (2 000 caractères au plus sans compte)");

  const offre = await offreInvite();
  const choisi = offre ? await resoudre(offre.id) : null;
  if (!choisi) throw new HttpError(503, "letou n'est pas encore branché à un modèle. Réessaie un peu plus tard.");
  // Réponse courte et rapide : le modèle le plus léger, effort faible quand il en a un.
  const model = { ...choisi.model, maxOutput: 1500, effort: choisi.model.effort ? ("low" as const) : undefined };
  const images = data.pieces.filter((f) => f.type !== "application/pdf").map((f) => ({ mediaType: f.type as "image/jpeg" | "image/png" | "image/webp", data: f.data }));
  const pdfs = data.pieces.filter((f) => f.type === "application/pdf").map((f) => ({ nom: f.nom, data: f.data }));

  const system = `${BASE}\n\n${intention === "chat" ? (user ? CONSIGNES.libre : CONSIGNES.chat) : CONSIGNES[intention](TYPES[data.type])}`;
  const prompt = `${data.messages.map((m) => `${m.role === "user" ? "Personne" : "letou"} : ${m.content}`).join("\n\n")}\n\nRéponds au dernier message de la personne, en tant que letou.`;

  const source: AsyncGenerator<StreamEvent> =
    model.provider === "mock"
      ? (async function* () {
          const t = intention === "chat" ? `Je suis en mode démo : je n'ai pas encore de vrai modèle branché. ${user ? "Choisis « Site web » pour créer ton site." : "Connecte-toi pour créer ton site."}` : intention === "plan" ? "- Une page d'accueil avec ton activité\n- Tes services et tes prix en F CFA\n- Un bouton WhatsApp\nJe construis avec ce plan ?" : "1. Quel est le nom de ton activité ?\n2. Dans quelle ville ?\n3. Quelles couleurs aimes-tu ?\nJe construis ?";
          for (const mot of t.split(/(?<= )/)) {
            await new Promise((r) => setTimeout(r, 25));
            yield { type: "text", text: mot };
          }
          yield { type: "done", inputTokens: 0, outputTokens: 0 };
        })()
      : withRetry(() => streamCompletion({ model, system, prompt, images, pdfs, signal: req.signal }), [1_500, 4_000]);

  const enc = new TextEncoder();
  const stream = new ReadableStream<Uint8Array>({
    async start(c) {
      try {
        for await (const ev of source) if (ev.type === "text") c.enqueue(enc.encode(ev.text));
      } catch (err) {
        console.error("[letou] Discussion :", err);
        c.enqueue(enc.encode("\n\n(Je n'ai pas pu finir ma réponse. Réessaie dans un instant.)"));
      } finally {
        c.close();
      }
    },
  });
  return new Response(stream, { headers: { "Content-Type": "text/plain; charset=utf-8", "Cache-Control": "no-cache, no-transform", "X-Accel-Buffering": "no" } });
});
