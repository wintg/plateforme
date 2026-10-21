"use client";

import { useEffect, useRef, useState, useSyncExternalStore } from "react";
import { type Niveau, NOM_NIVEAU } from "@/lib/ai/models";
import { EFFORTS_DISCUSSION, garderPourApresConnexion, type PieceJointe, TOUS_LES_EFFORTS } from "@/lib/discussion";
import { prepareImage } from "@/lib/image-client";
import { Choix } from "./Choix";
import { ouvrirConnexion } from "./Connexion";
import { Icone, IconeAvion } from "./Icone";

/**
 * La zone de saisie de la discussion libre (accueil et page /tableau-de-bord/discussion, 21 oct. 2026). Il faut un compte pour
 * discuter : sans compte, Envoyer et le micro ouvrent la connexion (le message est gardé pour après).
 * « + » pour 3 images ou PDF, « Discussion libre » avec le logo de letou, l'effort (tous visibles ; Faible sans compte,
 * Faible ou Moyen connecté), le micro (transcription par OpenAI, sinon la dictée du navigateur), Envoyer (rond, l'avion
 * de Telegram) qui devient Arrêter pendant que letou répond. Les messages s'affichent sous la zone, jamais en haut.
 */

const MAX_PIECES = 3;
const MAX_PDF = 4.5 * 1024 * 1024;
const CLE_EFFORT = "letou_effort_discussion";

// L'effort choisi la dernière fois (gardé dans le navigateur), lu sans décalage entre serveur et navigateur.
const ecouterStockage = (f: () => void) => {
  window.addEventListener("storage", f);
  return () => window.removeEventListener("storage", f);
};
const lireEffort = () => {
  try {
    return localStorage.getItem(CLE_EFFORT);
  } catch {
    return null; // stockage indisponible (navigation privée)
  }
};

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

export function Saisie({
  connecte,
  onEnvoyer,
  occupe = false,
  surArret,
  exemples,
  placeholder = "Écris à letou…",
  lignes = 2,
  focus = false,
}: {
  connecte: boolean;
  /** Renvoie false si l'envoi n'est pas parti (le texte reste dans la zone). */
  onEnvoyer: (texte: string, pieces: PieceJointe[], effort: Niveau) => void | boolean;
  /** letou répond : Envoyer devient Arrêter. */
  occupe?: boolean;
  surArret?: () => void;
  /** Des exemples qui défilent dans la zone vide (accueil). */
  exemples?: string[];
  placeholder?: string;
  lignes?: number;
  focus?: boolean;
}) {
  const [texte, setTexte] = useState("");
  const [pieces, setPieces] = useState<PieceJointe[]>([]);
  const [lecture, setLecture] = useState(false);
  const [micro, setMicro] = useState<"repos" | "ecoute" | "transcrit">("repos");
  const [alerte, setAlerte] = useState<string | null>(null);
  const [exemple, setExemple] = useState(0);
  const [choisi, setChoisi] = useState<Niveau | null>(null);
  const fichier = useRef<HTMLInputElement>(null);
  const zoneTexte = useRef<HTMLTextAreaElement>(null);
  const enregistreur = useRef<MediaRecorder | null>(null);
  const dictee = useRef<Reconnaissance | null>(null);

  const permis: readonly Niveau[] = EFFORTS_DISCUSSION[connecte ? "connecte" : "invite"];
  const garde = useSyncExternalStore(ecouterStockage, lireEffort, () => null) as Niveau | null;
  // Le choix du moment, sinon celui gardé (s'il est toujours permis), sinon Faible.
  const effort: Niveau = choisi && permis.includes(choisi) ? choisi : garde && permis.includes(garde) ? garde : "low";

  useEffect(() => {
    if (focus) zoneTexte.current?.focus();
  }, [focus]);

  // Un exemple différent dans la zone de saisie toutes les quelques secondes.
  useEffect(() => {
    if (texte || !exemples?.length) return;
    const t = setInterval(() => setExemple((i) => (i + 1) % exemples.length), 4200);
    return () => clearInterval(t);
  }, [texte, exemples]);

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

  // La zone grandit avec le texte (jusqu'à un tiers de l'écran).
  useEffect(() => {
    const t = zoneTexte.current;
    if (!t) return;
    t.style.height = "auto";
    t.style.height = `${Math.min(t.scrollHeight, window.innerHeight * 0.33)}px`;
  }, [texte]);

  // ---------------------------------------------------------------- les fichiers joints
  async function ajouter(fichiers: File[]) {
    if (!fichiers.length) return;
    const place = MAX_PIECES - pieces.length;
    if (place <= 0) return setAlerte(`${MAX_PIECES} fichiers maximum.`);
    if (fichiers.length > place) setAlerte(`${MAX_PIECES} fichiers maximum : seuls les ${place} premiers sont joints.`);
    setLecture(true);
    const ajout: PieceJointe[] = [];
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

  // ---------------------------------------------------------------- envoyer
  function envoyer(e?: React.FormEvent) {
    e?.preventDefault();
    if (occupe) return surArret?.();
    if (lecture) return;
    if (micro !== "repos") arreterMicro();
    const t = texte.trim();
    if (!t && pieces.length === 0) return;
    // Sans compte, pas de modèle : on garde le message et la connexion s'ouvre (il partira juste après).
    if (!connecte) {
      garderPourApresConnexion(t, effort);
      return ouvrirConnexion();
    }
    if (onEnvoyer(t, pieces, effort) === false) return;
    setTexte("");
    setPieces([]);
  }

  function choisirEffort(n: Niveau) {
    if (!permis.includes(n)) return;
    setChoisi(n);
    try {
      localStorage.setItem(CLE_EFFORT, n);
    } catch {
      // stockage indisponible
    }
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
    if (!connecte) {
      garderPourApresConnexion(texte.trim(), effort);
      return ouvrirConnexion();
    }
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
  const peutEnvoyer = occupe || (!lecture && micro === "repos" && (texte.trim().length > 0 || pieces.length > 0));
  const vide =
    micro === "ecoute" ? "Je t'écoute… touche le micro quand tu as fini." : micro === "transcrit" ? "J'écris ce que tu as dit…" : exemples?.length ? exemples[exemple] : placeholder;

  return (
    <>
      <form
        className="cr-saisie"
        onSubmit={envoyer}
        onDragOver={(e) => e.dataTransfer.types.includes("Files") && e.preventDefault()}
        onDrop={(e) => {
          e.preventDefault();
          if (connecte) void ajouter(Array.from(e.dataTransfer.files));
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
          rows={lignes}
          maxLength={connecte ? 12000 : 2000}
          placeholder={vide}
          aria-label="Ton message à letou"
          onChange={(e) => setTexte(e.target.value)}
          onPaste={(e) => {
            const f = Array.from(e.clipboardData.files);
            if (f.length && connecte) {
              e.preventDefault();
              void ajouter(f);
            }
          }}
          onKeyDown={(e) => {
            // Entrée envoie sur ordinateur ; sur téléphone elle va à la ligne (le bouton envoie).
            if (e.key === "Enter" && !e.shiftKey && !e.nativeEvent.isComposing && window.matchMedia("(min-width: 768px)").matches) {
              e.preventDefault();
              envoyer();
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
              // Sans compte : pas de fichier joint (grisé).
              disabled={!connecte || lecture || pieces.length >= MAX_PIECES}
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
            <span className="cr-mode" title="Discussion libre avec letou">
              {/* eslint-disable-next-line @next/next/no-img-element */}
              <img src="/kit/letou_symbole.svg" alt="" width={20} height={20} />
              <span className="cr-long">Discussion libre</span>
              <span className="cr-court cr-moyen">Discussion</span>
              <span className="cr-mini">Libre</span>
            </span>
          </div>
          <div className="cr-droite">
            <Choix
              className="cr-puce cr-puce-effort"
              valeur={effort}
              titre="Effort"
              vers="haut"
              // Sans compte, l'effort reste sur Faible : le bouton ne s'ouvre pas. Connecté, les niveaux qu'on ne peut
              // pas prendre restent visibles, grisés.
              desactive={!connecte}
              options={TOUS_LES_EFFORTS.map((o) => ({ ...o, desactive: !permis.includes(o.valeur) }))}
              onChange={choisirEffort}
            >
              <Icone nom="jauge" />
              <span>{NOM_NIVEAU[effort]}</span>
              {connecte && <Icone nom="chevron" />}
            </Choix>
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
            <button
              type="submit"
              className="cr-avion"
              data-arret={occupe ? "oui" : "non"}
              disabled={!peutEnvoyer}
              aria-label={occupe ? "Arrêter la réponse" : "Envoyer"}
              title={occupe ? "Arrêter" : "Envoyer"}
            >
              {occupe ? <Icone nom="arret" /> : <IconeAvion />}
            </button>
          </div>
        </div>
      </form>

      {alerte && (
        <p className="cr-alerte" role="alert">
          {alerte}
        </p>
      )}
    </>
  );
}
