import OpenAI, { toFile } from "openai";
import { NextResponse } from "next/server";
import { getCurrentUser } from "@/lib/auth";
import { cle } from "@/lib/cles";
import { assertSameOrigin, clientIp, handle, HttpError } from "@/lib/http";
import { rateLimit } from "@/lib/rate-limit";

/**
 * La dictée de l'accueil : l'enregistrement du micro est transcrit par OpenAI (bien meilleur que la dictée du
 * navigateur, surtout avec l'accent et les mots d'ici). Sans clé OpenAI, on répond 503 et le navigateur reprend
 * sa propre dictée. Rien n'est gardé.
 */
export const maxDuration = 60;

const MAX_OCTETS = 8 * 1024 * 1024; // ~3 minutes de voix
// Les mots qu'on entend souvent ici : ils guident la transcription.
const CONTEXTE =
  "Conversation en français d'Afrique de l'Ouest (Togo, Bénin, Burkina Faso) avec letou, l'assistant de Wintg. Mots possibles : letou, Tchin, Wintg, Mobile Money, T-Money, Flooz, Moov, MTN, F CFA, Lomé, Cotonou, Ouagadougou, maquis, pagne, site web.";


export const POST = handle(async (req: Request) => {
  assertSameOrigin(req);
  // La dictée utilise un modèle : réservée aux comptes, comme la discussion.
  if (!(await getCurrentUser())) throw new HttpError(401, "Connecte-toi pour dicter à letou.");
  const apiKey = await cle("openai");
  if (!apiKey) throw new HttpError(503, "Dictée indisponible");
  if (!rateLimit(`dictee:${clientIp(req)}`, 30, 10 * 60_000)) throw new HttpError(429, "Beaucoup de dictées d'un coup : patiente quelques minutes.");

  const form = await req.formData().catch(() => null);
  const audio = form?.get("audio");
  if (!(audio instanceof File) || audio.size === 0) throw new HttpError(400, "Aucun son reçu");
  if (audio.size > MAX_OCTETS) throw new HttpError(413, "Enregistrement trop long (3 minutes au plus)");

  const openai = new OpenAI({ apiKey });
  const nom = audio.type.includes("mp4") ? "dictee.mp4" : audio.type.includes("ogg") ? "dictee.ogg" : "dictee.webm";
  const res = await openai.audio.transcriptions.create(
    { file: await toFile(audio, nom, { type: audio.type || "audio/webm" }), model: "gpt-4o-transcribe", prompt: CONTEXTE },
    { signal: req.signal },
  );
  return NextResponse.json({ texte: res.text.trim() });
});
