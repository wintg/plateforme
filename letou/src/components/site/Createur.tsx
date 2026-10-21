"use client";

import { useEffect, useRef, useState } from "react";
import { prepareImage } from "@/lib/image-client";
import { Icone } from "./Icone";
import { LetouO } from "./LetouO";

/**
 * Le haut de l'accueil (21 oct. 2026) : une discussion libre avec letou, pour tout le monde.
 * Le « + » joint jusqu'à 3 images ou PDF ; le micro dicte (transcription par OpenAI, sinon la dictée du navigateur) ;
 * le modèle est toujours le plus léger, effort faible. Pas de choix de type, de modèle ni de mode ici.
 * Pas de notification en haut de l'écran : les messages s'affichent sous la zone de saisie.
 */

type Msg = { role: "user" | "assistant"; content: string; pieces?: string[] };
type Piece = { id: string; type: "image/jpeg" | "application/pdf"; nom: string; data: string; apercu?: string };

const MAX_PIECES = 3;
const MAX_PDF = 4.5 * 1024 * 1024;

const EXEMPLES = [
  "Comment attirer plus de clients dans mon salon de coiffure ?",
  "Écris-moi une description pour ma boutique de pagnes",
  "Quels plats mettre en avant sur le menu de mon maquis ?",
  "Comment vendre en ligne avec Mobile Money ?",
];

// La dictée du navigateur (repli quand la transcription n'est pas disponible) : pas de type officiel dans TypeScript.
type Reconnaissance = {
  lang: string;
  interimResults: boolean;
  continuous: boolean;
  start: () => void;
  stop: () => void;
  onresult: ((e: { results: ArrayLike<{ 0: { transcript: string } }> }) => void) | null;
  onend: (() => void) | null;
  onerror: ((e: { error: string }) => void) | null;
};

function base64(fichier: File): Promise<string> {
  return new Promise((ok, ko) => {
    const lecteur = new FileReader();
    lecteur.onload = () => ok(String(lecteur.result).split(",")[1] ?? "");
    lecteur.onerror = () => ko(new Error(`Impossible de lire « ${fichier.name} »`));
    lecteur.readAsDataURL(fichier);
  });
}

export function Createur({ modele }: { modele: string | null }) {
  const [texte, setTexte] = useState("");
  const [messages, setMessages] = useState<Msg[]>([]);
  const [pieces, setPieces] = useState<Piece[]>([]);
  const [enCours, setEnCours] = useState(false);
  const [lecture, setLecture] = useState(false);
  const [micro, setMicro] = useState<"repos" | "ecoute" | "transcrit">("repos");
  const [alerte, setAlerte] = useState<string | null>(null);
  const [exemple, setExemple] = useState(0);
  const fichier = useRef<HTMLInputElement>(null);
  const zoneTexte = useRef<HTMLTextAreaElement>(null);
  const fil = useRef<HTMLDivElement>(null);
  const enregistreur = useRef<MediaRecorder | null>(null);
  const dictee = useRef<Reconnaissance | null>(null);

  const discussion = messages.length > 0;

  // Un exemple différent dans la zone de saisie toutes les quelques secondes.
  useEffect(() => {
    if (texte || discussion) return;
    const t = setInterval(() => setExemple((i) => (i + 1) % EXEMPLES.length), 4200);
    return () => clearInterval(t);
  }, [texte, discussion]);

  useEffect(() => {
    fil.current?.scrollTo({ top: fil.current.scrollHeight, behavior: "smooth" });
  }, [messages]);

  // Le message sous la zone de saisie s'efface tout seul.
  useEffect(() => {
    if (!alerte) return;
    const t = setTimeout(() => setAlerte(null), 6000);
    return () => clearTimeout(t);
  }, [alerte]);

  useEffect(
    () => () => {
      enregistreur.current?.stream.getTracks().forEach((p) => p.stop());
      dictee.current?.stop();
    },
    [],
  );

  // ---------------------------------------------------------------- les fichiers joints
  async function ajouter(fichiers: File[]) {
    if (!fichiers.length) return;
    const place = MAX_PIECES - pieces.length;
    if (place <= 0) return setAlerte(`${MAX_PIECES} fichiers maximum.`);
    if (fichiers.length > place) setAlerte(`${MAX_PIECES} fichiers maximum : seuls les ${place} premiers sont joints.`);
    setLecture(true);
    const ajout: Piece[] = [];
    for (const f of fichiers.slice(0, place)) {
      try {
        if (f.type === "application/pdf") {
          if (f.size > MAX_PDF) throw new Error(`« ${f.name} » est trop lourd (4,5 Mo maximum).`);
          ajout.push({ id: `${Date.now()}-${f.name}`, type: "application/pdf", nom: f.name, data: await base64(f) });
        } else if (f.type.startsWith("image/")) {
          const img = await prepareImage(f);
          ajout.push({ id: img.id, type: "image/jpeg", nom: f.name, data: img.data, apercu: img.previewUrl });
        } else {
          throw new Error(`« ${f.name} » : seulement des images ou des PDF.`);
        }
      } catch (err) {
        setAlerte((err as Error).message);
      }
    }
    setLecture(false);
    setPieces((avant) => [...avant, ...ajout].slice(0, MAX_PIECES));
  }

  // ---------------------------------------------------------------- la discussion
  async function envoyer(e?: React.FormEvent) {
    e?.preventDefault();
    if (enCours || lecture) return;
    if (micro !== "repos") arreterMicro();
    const t = texte.trim();
    if (!t && pieces.length === 0) return;
    const contenu = t || "Regarde ce que je t'envoie et dis-moi ce que tu en penses.";
    const liste: Msg[] = [...messages, { role: "user", content: contenu, pieces: pieces.map((p) => p.nom) }];
    const joints = pieces;
    setTexte("");
    setPieces([]);
    setEnCours(true);
    setMessages([...liste, { role: "assistant", content: "" }]);
    try {
      const res = await fetch("/api/discussion", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          messages: liste.slice(-20).map((m) => ({ role: m.role, content: m.content })),
          intention: "chat",
          pieces: joints.map((p) => ({ type: p.type, nom: p.nom, data: p.data })),
        }),
      });
      if (!res.ok || !res.body) {
        const d = (await res.json().catch(() => ({}))) as { error?: string };
        throw new Error(d.error ?? "letou ne répond pas pour le moment.");
      }
      const lecteur = res.body.getReader();
      const dec = new TextDecoder();
      let rep = "";
      for (;;) {
        const { done, value } = await lecteur.read();
        if (done) break;
        rep += dec.decode(value, { stream: true });
        setMessages([...liste, { role: "assistant", content: rep }]);
      }
    } catch (err) {
      setAlerte((err as Error).message);
      setMessages(liste.length > 1 ? liste.slice(0, -1) : []);
      setTexte(contenu === t ? t : "");
      setPieces(joints);
    } finally {
      setEnCours(false);
    }
  }

  function recommencer() {
    setMessages([]);
    setTexte("");
    setPieces([]);
    zoneTexte.current?.focus();
  }

  // ---------------------------------------------------------------- le micro
  function arreterMicro() {
    enregistreur.current?.stop();
    dictee.current?.stop();
  }

  /** Repli : la dictée du navigateur (Chrome, Edge, Safari). */
  function dicteeNavigateur() {
    const w = window as unknown as { SpeechRecognition?: new () => Reconnaissance; webkitSpeechRecognition?: new () => Reconnaissance };
    const SR = w.SpeechRecognition ?? w.webkitSpeechRecognition;
    if (!SR) return setAlerte("La dictée n'est pas disponible sur ce navigateur.");
    const r = new SR();
    r.lang = "fr-FR";
    r.interimResults = true;
    r.continuous = true;
    const avant = texte ? `${texte.trimEnd()} ` : "";
    r.onresult = (e) => {
      let dit = "";
      for (let i = 0; i < e.results.length; i++) dit += e.results[i][0].transcript;
      setTexte(avant + dit);
    };
    r.onerror = (e) => e.error === "not-allowed" && setAlerte("Autorise le micro pour dicter.");
    r.onend = () => {
      dictee.current = null;
      setMicro("repos");
    };
    dictee.current = r;
    r.start();
    setMicro("ecoute");
  }

  /** On enregistre la voix, puis letou la transcrit (OpenAI), bien mieux que la dictée du navigateur. */
  async function basculerMicro() {
    if (micro === "ecoute") return arreterMicro();
    if (micro === "transcrit") return;
    if (!navigator.mediaDevices?.getUserMedia || typeof MediaRecorder === "undefined") return dicteeNavigateur();
    let flux: MediaStream;
    try {
      flux = await navigator.mediaDevices.getUserMedia({ audio: true });
    } catch {
      return setAlerte("Autorise le micro pour dicter.");
    }
    const morceaux: Blob[] = [];
    const rec = new MediaRecorder(flux);
    rec.ondataavailable = (e) => e.data.size && morceaux.push(e.data);
    rec.onstop = async () => {
      flux.getTracks().forEach((p) => p.stop());
      enregistreur.current = null;
      const son = new Blob(morceaux, { type: rec.mimeType || "audio/webm" });
      if (son.size < 2000) return setMicro("repos");
      setMicro("transcrit");
      try {
        const corps = new FormData();
        corps.append("audio", son, "dictee");
        const res = await fetch("/api/transcription", { method: "POST", body: corps });
        if (res.status === 503) {
          setMicro("repos");
          return dicteeNavigateur();
        }
        const d = (await res.json().catch(() => ({}))) as { texte?: string; error?: string };
        if (!res.ok) throw new Error(d.error ?? "Je n'ai pas compris. Réessaie.");
        if (d.texte) setTexte((avant) => (avant.trim() ? `${avant.trimEnd()} ${d.texte}` : d.texte!));
        zoneTexte.current?.focus();
      } catch (err) {
        setAlerte((err as Error).message);
      } finally {
        setMicro("repos");
      }
    };
    enregistreur.current = rec;
    rec.start();
    setMicro("ecoute");
  }

  // ---------------------------------------------------------------- l'affichage
  const peutEnvoyer = !enCours && !lecture && micro === "repos" && (texte.trim().length > 0 || pieces.length > 0);

  return (
    <div className="cr-contenu" data-discussion={discussion ? "oui" : "non"}>
      {!discussion ? (
        <div className="cr-titres">
          <h1 className="cr-titre">Que vas-tu créer aujourd&apos;hui ?</h1>
          <p className="cr-sous">Sites web, apps, motion design et logos.</p>
        </div>
      ) : (
        <div className="cr-fil" ref={fil} aria-live="polite">
          {messages.map((m, i) =>
            m.role === "user" ? (
              <div key={i} className="cr-moi">
                {m.pieces && m.pieces.length > 0 && (
                  <span className="cr-moi-pieces">
                    {m.pieces.map((n) => (
                      <span key={n}>{n}</span>
                    ))}
                  </span>
                )}
                <p>{m.content}</p>
              </div>
            ) : (
              <div key={i} className="cr-letou">
                <span className="cr-avatar" aria-hidden="true">
                  {i === messages.length - 1 ? (
                    <LetouO etat={enCours ? (m.content ? "ecrit" : "reflexion") : "repos"} taille={1.9} />
                  ) : (
                    // eslint-disable-next-line @next/next/no-img-element
                    <img src="/kit/letou_symbole.svg" alt="" width={24} height={24} />
                  )}
                </span>
                <p>{m.content || "…"}</p>
              </div>
            ),
          )}
        </div>
      )}

      <form
        className="cr-saisie"
        onSubmit={envoyer}
        onDragOver={(e) => e.dataTransfer.types.includes("Files") && e.preventDefault()}
        onDrop={(e) => {
          e.preventDefault();
          void ajouter(Array.from(e.dataTransfer.files));
        }}
      >
        {pieces.length > 0 && (
          <div className="cr-vignettes">
            {pieces.map((p) =>
              p.apercu ? (
                <span key={p.id} className="cr-vignette">
                  {/* eslint-disable-next-line @next/next/no-img-element */}
                  <img src={p.apercu} alt={p.nom} />
                  <button type="button" aria-label={`Retirer ${p.nom}`} onClick={() => setPieces((l) => l.filter((x) => x.id !== p.id))}>
                    <Icone nom="croix" />
                  </button>
                </span>
              ) : (
                <span key={p.id} className="cr-vignette cr-vignette-pdf" title={p.nom}>
                  <span className="cr-pdf">PDF</span>
                  <span className="cr-pdf-nom">{p.nom}</span>
                  <button type="button" aria-label={`Retirer ${p.nom}`} onClick={() => setPieces((l) => l.filter((x) => x.id !== p.id))}>
                    <Icone nom="croix" />
                  </button>
                </span>
              ),
            )}
          </div>
        )}
        <textarea
          ref={zoneTexte}
          value={texte}
          rows={2}
          maxLength={2000}
          placeholder={micro === "ecoute" ? "Je t'écoute… touche le micro quand tu as fini." : micro === "transcrit" ? "J'écris ce que tu as dit…" : discussion ? "Écris à letou…" : `${EXEMPLES[exemple]}`}
          aria-label="Ton message à letou"
          onChange={(e) => setTexte(e.target.value)}
          onPaste={(e) => {
            const f = Array.from(e.clipboardData.files);
            if (f.length) {
              e.preventDefault();
              void ajouter(f);
            }
          }}
          onKeyDown={(e) => {
            if (e.key === "Enter" && !e.shiftKey && !e.nativeEvent.isComposing) {
              e.preventDefault();
              void envoyer();
            }
          }}
        />

        <div className="cr-barre">
          <div className="cr-gauche">
            <button
              type="button"
              className="cr-plus-simple"
              aria-label="Joindre des images ou des PDF (3 au plus)"
              title="Images ou PDF (3 au plus)"
              disabled={lecture || pieces.length >= MAX_PIECES}
              onClick={() => fichier.current?.click()}
            >
              <Icone nom="plus" />
            </button>
            <input
              ref={fichier}
              type="file"
              accept="image/jpeg,image/png,image/webp,application/pdf"
              multiple
              hidden
              onChange={(e) => {
                void ajouter(Array.from(e.target.files ?? []));
                e.target.value = "";
              }}
            />
            {modele && (
              <span className="cr-modele-fixe" title="Le modèle de la discussion">
                {modele}
                <span>Faible</span>
              </span>
            )}
          </div>
          <div className="cr-droite">
            <button
              type="button"
              className="cr-rond"
              data-actif={micro === "ecoute" ? "oui" : "non"}
              data-occupe={micro === "transcrit" ? "oui" : "non"}
              aria-label={micro === "ecoute" ? "Arrêter et écrire ce que j'ai dit" : "Dicter"}
              title={micro === "ecoute" ? "Arrêter" : "Dicter"}
              disabled={micro === "transcrit"}
              onClick={() => void basculerMicro()}
            >
              <Icone nom={micro === "ecoute" ? "arret" : "micro"} />
            </button>
            <button type="submit" className="cr-envoi" disabled={!peutEnvoyer} aria-label="Envoyer" title="Envoyer">
              <Icone nom="envoyer" />
            </button>
          </div>
        </div>
      </form>

      {alerte && (
        <p className="cr-alerte" role="alert">
          {alerte}
        </p>
      )}

      {discussion && (
        <button type="button" className="cr-recommencer" onClick={recommencer}>
          <Icone nom="nouveau" />
          Nouvelle discussion
        </button>
      )}
    </div>
  );
}
