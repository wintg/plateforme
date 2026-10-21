import { z } from "zod";
import { NIVEAUX, offreInvite, resoudre } from "@/lib/ai/offres";
import { describeProviderError, streamAvecRepli } from "@/lib/ai/providers";
import { getCurrentUser } from "@/lib/auth";
import { EFFORTS_DISCUSSION } from "@/lib/discussion";
import { clientIp, handle, HttpError, readJson } from "@/lib/http";
import { rateLimit } from "@/lib/rate-limit";

/**
 * La discussion libre (page /discussion) : l'offre « Discussion de l'accueil » (la plus légère), ses modèles essayés
 * dans l'ordre. Sans compte : effort Faible ; connecté : Faible ou Moyen (jamais plus, c'est gratuit).
 * Rien n'est gardé en base ; l'historique vit dans le navigateur. Gratuit, donc limité.
 *
 * La réponse arrive au fil de l'eau, une ligne JSON par morceau :
 * { t: "r", x? } la réflexion (son texte seulement pour un compte connecté), { t: "x", x } le texte,
 * { t: "err", x } un message simple (jamais de détail technique), { t: "fin" }.
 */
export const maxDuration = 120;

const schema = z.object({
  messages: z
    .array(z.object({ role: z.enum(["user", "assistant"]), content: z.string().trim().min(1).max(12000) }))
    .min(1)
    .max(40),
  // Jusqu'à 3 images ou PDF joints au dernier message.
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
  effort: z.enum(NIVEAUX).default("low"),
});

const SYSTEM = (connecte: boolean) => `Tu es letou, l'assistant IA de Wintg (Lomé, Togo). Tu aides les entrepreneurs d'Afrique de l'Ouest francophone (Togo, Bénin, Burkina Faso, Sénégal, Côte d'Ivoire) à se montrer en ligne : sites web aujourd'hui, et bientôt logos, visuels, vidéos et applications.
Tu tutoies, tu dis « je », tu es chaleureux sans flatterie ni point d'exclamation à répétition. La réponse d'abord, l'explication ensuite.
Réponses claires et plutôt courtes. En français, sauf si on t'écrit dans une autre langue.
Mise en forme légère : **gras** pour l'essentiel, listes avec « - », titres courts avec « ### » si la réponse est longue. Jamais de tableau ni de tiret long.
Montants en F CFA. Quand tu n'es pas sûr, dis-le.
${
  connecte
    ? "La personne est connectée. Tu peux discuter, donner des idées, rédiger des textes, conseiller sur son activité. Pour créer un site, elle le demande depuis l'accueil de letou."
    : "La personne n'est pas connectée. Tu peux discuter, donner des idées, rédiger des textes, conseiller sur son activité. Pour créer un site ou garder ses discussions, il faut se connecter avec son compte Tchin (gratuit, quelques secondes) : dis-le simplement quand c'est utile, sans insister."
}`;

// Place pour la réflexion et la réponse (la réflexion compte dans la limite du fournisseur).
const SORTIE_MAX = { low: 6_000, medium: 12_000 } as const;

export const POST = handle(async (req: Request) => {
  const user = await getCurrentUser();
  const data = await readJson(req, schema);
  const ip = clientIp(req);

  // Gratuit : on limite (par adresse IP sans compte, par compte sinon).
  const qui = user ? `u:${user.id}` : `ip:${ip}`;
  if (!rateLimit(`discussion:${qui}`, user ? 60 : 20, 30 * 60 * 1000) || !rateLimit(`discussion-jour:${qui}`, user ? 300 : 80, 24 * 60 * 60 * 1000)) {
    throw new HttpError(429, user ? "Beaucoup de messages d'un coup : patiente quelques minutes." : "Tu as beaucoup discuté : connecte-toi pour continuer, ou reviens dans un moment.");
  }
  const dernier = data.messages.at(-1)!;
  if (dernier.role !== "user") throw new HttpError(400, "Le dernier message doit venir de toi");
  if (!user && dernier.content.length > 2000) throw new HttpError(400, "Message trop long (2 000 caractères au plus sans compte)");

  // L'effort : Faible sans compte, Faible ou Moyen connecté (Élevé et plus sont réservés aux créations).
  const permis = EFFORTS_DISCUSSION[user ? "connecte" : "invite"];
  const effort = (permis as readonly string[]).includes(data.effort) ? (data.effort as (typeof permis)[number]) : "low";

  const offre = await offreInvite();
  const choisi = offre ? await resoudre(offre.id, effort) : null;
  if (!choisi) throw new HttpError(503, "letou est très demandé en ce moment. Réessaie dans un instant.");
  const modeles = choisi.modeles.map((m) => ({ ...m, maxOutput: SORTIE_MAX[effort] }));
  const images = data.pieces.filter((f) => f.type !== "application/pdf").map((f) => ({ mediaType: f.type as "image/jpeg" | "image/png" | "image/webp", data: f.data }));
  const pdfs = data.pieces.filter((f) => f.type === "application/pdf").map((f) => ({ nom: f.nom, data: f.data }));

  // L'historique : les derniers échanges, sans dépasser ~24 000 caractères.
  let taille = 0;
  const fil = [...data.messages].reverse().filter((m) => (taille += m.content.length) <= 24_000 || m === dernier).reverse();
  const prompt = `${fil.map((m) => `${m.role === "user" ? "Personne" : "letou"} : ${m.content}`).join("\n\n")}\n\nRéponds au dernier message de la personne, en tant que letou.`;

  const source = streamAvecRepli(modeles, {
    system: SYSTEM(Boolean(user)),
    prompt,
    images,
    pdfs,
    signal: req.signal,
    reflexion: true,
    journal: { origine: "discussion", offre: choisi.offre.nom, userId: user?.id, ip },
  });

  const enc = new TextEncoder();
  const ligne = (o: object) => enc.encode(`${JSON.stringify(o)}\n`);
  const stream = new ReadableStream<Uint8Array>({
    async start(c) {
      let ecrit = false;
      let pense = false;
      // Une première ligne tout de suite : le navigateur sait que letou a reçu le message.
      c.enqueue(ligne({ t: "ok" }));
      try {
        for await (const ev of source) {
          if (ev.type === "text") {
            ecrit = true;
            c.enqueue(ligne({ t: "x", x: ev.text }));
          } else if (ev.type === "reflexion" && !ecrit) {
            // Sans compte, on montre que letou réfléchit, sans le détail.
            if (user) c.enqueue(ligne({ t: "r", x: ev.text }));
            else if (!pense) c.enqueue(ligne({ t: "r" }));
            pense = true;
          }
        }
        c.enqueue(ligne({ t: "fin" }));
      } catch (err) {
        if (req.signal.aborted) return;
        // Aucun modèle n'a répondu : un message simple, jamais de détail technique (il reste dans les journaux).
        const message = describeProviderError(err);
        c.enqueue(ligne({ t: "err", x: ecrit ? "Je n'ai pas pu finir ma réponse. Réessaie dans un instant." : message.includes("très demandé") ? "letou est très demandé en ce moment et n'a pas pu répondre. Réessaie dans un instant." : message }));
      } finally {
        try {
          c.close();
        } catch {
          // déjà fermé (le visiteur est parti)
        }
      }
    },
    cancel() {
      void source.return(undefined);
    },
  });
  return new Response(stream, {
    headers: { "Content-Type": "application/x-ndjson; charset=utf-8", "Cache-Control": "no-cache, no-transform", "X-Accel-Buffering": "no" },
  });
});
