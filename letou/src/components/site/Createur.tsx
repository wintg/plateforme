"use client";

import { useRouter } from "next/navigation";
import { useCallback, useEffect, useRef, useState } from "react";
import { useImageAttachments } from "@/components/ImageAttachments";
import type { Niveau, OffrePublique } from "@/lib/ai/offres";
import { postJson } from "@/lib/client";
import { imageFilesFrom, MAX_IMAGES, stashStart } from "@/lib/image-client";
import { Choix } from "./Choix";
import { ouvrirConnexion } from "./Connexion";
import { Icone, type NomIcone } from "./Icone";
import { LetouO } from "./LetouO";
import { toast } from "./Toasts";

/**
 * Le point de départ de l'accueil (façon bolt.new, aux couleurs de Wintg) : « Que vas-tu créer aujourd'hui ? ».
 * Connecté : joindre des images, dicter, choisir l'offre letou et son niveau, le mode (Auto, Plan, Demander) et
 * ce qu'on crée. Sans compte : une simple discussion avec l'offre la plus légère, rien d'autre.
 */

type Type = "discussion" | "site" | "video" | "logo" | "app" | "diapo" | "design";
type Mode = "auto" | "plan" | "demander";
type Msg = { role: "user" | "assistant"; content: string };

const TYPES: { id: Type; nom: string; icone: NomIcone; pret: boolean }[] = [
  { id: "discussion", nom: "Discussion libre", icone: "message", pret: true },
  { id: "site", nom: "Site web", icone: "globe", pret: true },
  { id: "video", nom: "Vidéo motion", icone: "film", pret: false },
  { id: "logo", nom: "Logo", icone: "plume", pret: false },
  { id: "app", nom: "Application", icone: "telephone", pret: false },
  { id: "diapo", nom: "Diapositives", icone: "diapo", pret: false },
  { id: "design", nom: "Design", icone: "palette", pret: false },
];

const MODES: { id: Mode; nom: string; detail: string; icone: NomIcone }[] = [
  { id: "auto", nom: "Auto", detail: "letou construit tout de suite", icone: "eclair" },
  { id: "plan", nom: "Plan", detail: "letou propose un plan, tu valides, puis il construit", icone: "ampoule" },
  { id: "demander", nom: "Demander", detail: "letou pose ses questions avant de construire", icone: "main" },
];

const NIVEAU: Record<Niveau, { nom: string; detail: string }> = {
  low: { nom: "Rapide", detail: "Réponse plus vite, moins de réflexion" },
  medium: { nom: "Équilibré", detail: "Le bon compromis" },
  high: { nom: "Approfondi", detail: "Plus de réflexion, pour les demandes complexes" },
};

const EXEMPLES = [
  "Un site pour mon salon de coiffure à Lomé, avec mes prix et la réservation",
  "Une boutique de pagnes avec paiement Mobile Money",
  "Le site de mon église, avec les horaires et les dons",
  "Un portfolio de photographe à Cotonou",
];

// La dictée du navigateur (Chrome, Edge, Safari) : pas de type officiel dans TypeScript.
type Reconnaissance = {
  lang: string;
  interimResults: boolean;
  continuous: boolean;
  start: () => void;
  stop: () => void;
  onresult: ((e: { resultIndex: number; results: ArrayLike<{ 0: { transcript: string }; isFinal: boolean }> }) => void) | null;
  onend: (() => void) | null;
  onerror: ((e: { error: string }) => void) | null;
};

// Le « + » : ce qu'on peut joindre pour commencer.
type Ajout = "image" | "github" | "figma";

export function Createur({ connecte, offres, modeles }: { connecte: boolean; offres: OffrePublique[]; modeles: { nom: string; description: string; invite: boolean }[] }) {
  const router = useRouter();
  const [texte, setTexte] = useState("");
  // Sans compte, on reste en discussion libre.
  const [type, setType] = useState<Type>(connecte ? "site" : "discussion");
  const [mode, setMode] = useState<Mode>("auto");
  const [offreId, setOffreId] = useState<string | null>(offres[0]?.id ?? null);
  const offre = offres.find((o) => o.id === offreId) ?? null;
  const [niveau, setNiveau] = useState<Niveau | null>(offre?.niveauDefaut ?? null);
  const [messages, setMessages] = useState<Msg[]>([]);
  const [enCours, setEnCours] = useState(false);
  const [construction, setConstruction] = useState(false);
  const [ecoute, setEcoute] = useState(false);
  const [exemple, setExemple] = useState(0);
  const images = useImageAttachments();
  const fichier = useRef<HTMLInputElement>(null);
  const zoneTexte = useRef<HTMLTextAreaElement>(null);
  const fil = useRef<HTMLDivElement>(null);
  const dictee = useRef<Reconnaissance | null>(null);
  const avantDictee = useRef("");
  const intention = useRef<"chat" | "plan" | "questions">("chat");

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

  useEffect(() => {
    if (images.error) toast(images.error, "erreur");
  }, [images.error]);

  const verrou = useCallback((quoi: string) => {
    toast(`Connecte-toi pour ${quoi} : c'est gratuit, avec ton compte Tchin.`);
    ouvrirConnexion();
  }, []);

  function choisirOffre(id: string) {
    setOffreId(id);
    setNiveau(offres.find((o) => o.id === id)?.niveauDefaut ?? null);
  }

  /** letou répond, mot à mot, dans la discussion. */
  async function discuter(liste: Msg[]) {
    setEnCours(true);
    setMessages([...liste, { role: "assistant", content: "" }]);
    try {
      const res = await fetch("/api/discussion", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ messages: liste.slice(-20), intention: intention.current, type: type === "discussion" ? "site" : type }),
      });
      if (!res.ok || !res.body) {
        const d = (await res.json().catch(() => ({}))) as { error?: string };
        throw new Error(d.error ?? "letou ne répond pas pour le moment");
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
      toast((err as Error).message, "erreur");
      setMessages(liste.length > 1 ? liste : []);
      if (liste.length === 1) setTexte(liste[0].content);
    } finally {
      setEnCours(false);
    }
  }

  /** Crée le projet et ouvre l'éditeur, qui lance la génération avec l'offre et le niveau choisis. */
  async function construire(demande: string) {
    if (!offre) return toast("Aucun modèle n'est disponible pour le moment.", "erreur");
    setConstruction(true);
    try {
      const { id } = await postJson<{ id: string }>("/api/projects", { prompt: demande });
      stashStart(id, { prompt: demande, images: images.images, modeleId: offre.id, niveau: niveau ?? undefined });
      router.push(`/projets/${id}?demarrer=1`);
    } catch (err) {
      toast((err as Error).message, "erreur");
      setConstruction(false);
    }
  }

  function soumettre(e?: React.FormEvent) {
    e?.preventDefault();
    if (enCours || construction) return;
    arreterDictee();
    const t = texte.trim();
    if (!connecte || type === "discussion") {
      if (!t) return;
      intention.current = "chat";
      setTexte("");
      return void discuter([...messages, { role: "user", content: t }]);
    }
    const choix = TYPES.find((x) => x.id === type)!;
    if (!choix.pret) return toast(`Bientôt : letou apprend à créer « ${choix.nom} ». Pour l'instant, il crée des sites web.`);
    if (!offre) return toast("Aucun modèle n'est disponible pour le moment. Réessaie plus tard.", "erreur");
    if (discussion) {
      // On répond à letou (plan ou questions) : la discussion continue.
      if (!t) return;
      setTexte("");
      return void discuter([...messages, { role: "user", content: t }]);
    }
    if (t.length < 10 && images.images.length === 0) return toast("Décris ce que tu veux en quelques mots (10 caractères au moins).", "erreur");
    const demande = t.length >= 10 ? t : `${t ? `${t}. ` : ""}Crée le site en suivant fidèlement les images jointes.`;
    if (mode === "auto") return void construire(demande);
    intention.current = mode === "plan" ? "plan" : "questions";
    setTexte("");
    void discuter([{ role: "user", content: demande }]);
  }

  /** Après le plan ou les questions : on construit avec tout l'échange. */
  function construireApresEchange() {
    const [premiere, ...suite] = messages;
    const echange = suite.map((m) => `${m.role === "user" ? "Moi" : "letou"} : ${m.content}`).join("\n\n");
    void construire(`${premiere.content}\n\nCe que nous avons convenu avant de construire :\n${echange}\n\nConstruis le site en suivant ce plan et ces réponses.`);
  }

  function ajouter(a: Ajout) {
    if (a === "image") {
      // Une image sert à créer : on quitte la discussion libre.
      if (type === "discussion") setType("site");
      return fichier.current?.click();
    }
    toast(a === "github" ? "Bientôt : importer un projet depuis GitHub." : "Bientôt : partir d'une maquette Figma.");
  }

  function recommencer() {
    setMessages([]);
    setTexte("");
    images.clear();
    zoneTexte.current?.focus();
  }

  // ---------------------------------------------------------------- la dictée
  function arreterDictee() {
    dictee.current?.stop();
    dictee.current = null;
    setEcoute(false);
  }

  function basculerDictee() {
    if (ecoute) return arreterDictee();
    const w = window as unknown as { SpeechRecognition?: new () => Reconnaissance; webkitSpeechRecognition?: new () => Reconnaissance };
    const SR = w.SpeechRecognition ?? w.webkitSpeechRecognition;
    if (!SR) return toast("La dictée n'est pas disponible sur ce navigateur. Essaie avec Chrome.", "erreur");
    const r = new SR();
    r.lang = "fr-FR";
    r.interimResults = true;
    r.continuous = true;
    avantDictee.current = texte ? `${texte.trimEnd()} ` : "";
    r.onresult = (e) => {
      let dit = "";
      for (let i = 0; i < e.results.length; i++) dit += e.results[i][0].transcript;
      setTexte(avantDictee.current + dit);
    };
    r.onerror = (e) => {
      if (e.error === "not-allowed") toast("Autorise le micro pour dicter ta demande.", "erreur");
    };
    r.onend = () => setEcoute(false);
    dictee.current = r;
    r.start();
    setEcoute(true);
  }

  useEffect(() => () => dictee.current?.stop(), []);

  // ---------------------------------------------------------------- l'affichage
  const modeActuel = MODES.find((m) => m.id === mode)!;
  const typeActuel = TYPES.find((t) => t.id === type)!;
  const peutEnvoyer = !enCours && !construction && (texte.trim().length > 0 || (connecte && type !== "discussion" && !discussion && images.images.length > 0));
  const dernier = messages.at(-1);
  const propositionFinie = connecte && type !== "discussion" && discussion && !enCours && dernier?.role === "assistant" && dernier.content.length > 0;

  return (
    <div className="cr-contenu" data-discussion={discussion ? "oui" : "non"}>
      {!discussion ? (
        <div className="cr-titres">
          <h1 className="cr-titre">Que vas-tu créer aujourd&apos;hui ?</h1>
          <p className="cr-sous">Des sites, et bientôt des logos, des vidéos et des applications, en discutant avec letou.</p>
        </div>
      ) : (
        <div className="cr-fil" ref={fil} aria-live="polite">
          {messages.map((m, i) =>
            m.role === "user" ? (
              <p key={i} className="cr-moi">
                {m.content}
              </p>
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
          {propositionFinie && (
            <div className="cr-suite">
              <button type="button" className="cr-envoyer" onClick={construireApresEchange} disabled={construction}>
                {construction ? "Ouverture…" : "Construire maintenant"}
                <Icone nom="fleche" />
              </button>
              <span>ou réponds à letou ci-dessous.</span>
            </div>
          )}
        </div>
      )}

      <form
        className="cr-saisie"
        onSubmit={soumettre}
        onDragOver={(e) => connecte && e.dataTransfer.types.includes("Files") && e.preventDefault()}
        onDrop={(e) => {
          if (!connecte) return;
          e.preventDefault();
          void images.addFiles(imageFilesFrom(e.dataTransfer));
        }}
      >
        {images.images.length > 0 && (
          <div className="cr-vignettes">
            {images.images.map((img) => (
              <span key={img.id} className="cr-vignette">
                {/* eslint-disable-next-line @next/next/no-img-element */}
                <img src={img.previewUrl} alt="Image jointe" />
                <button type="button" aria-label="Retirer l'image" onClick={() => images.remove(img.id)}>
                  <Icone nom="croix" />
                </button>
              </span>
            ))}
          </div>
        )}
        <textarea
          ref={zoneTexte}
          value={texte}
          rows={2}
          maxLength={connecte ? 20000 : 2000}
          placeholder={
            discussion
              ? connecte
                ? "Réponds à letou…"
                : "Écris à letou…"
              : type === "discussion"
                ? "Pose ta question à letou, ou décris ton projet…"
                : `${typeActuel.nom} : ${EXEMPLES[exemple]}…`
          }
          aria-label="Ta demande à letou"
          onChange={(e) => setTexte(e.target.value)}
          onPaste={(e) => {
            if (!connecte) return;
            const f = imageFilesFrom(e.clipboardData);
            if (f.length) {
              e.preventDefault();
              void images.addFiles(f);
            }
          }}
          onKeyDown={(e) => {
            if (e.key === "Enter" && !e.shiftKey && !e.nativeEvent.isComposing) {
              e.preventDefault();
              soumettre();
            }
          }}
        />

        <div className="cr-barre">
          <div className="cr-gauche">
            {/* Le « + » : une image, et bientôt GitHub et Figma. Sans compte, il propose de se connecter. */}
            <Choix<Ajout>
              valeur={null}
              titre="Commencer par"
              className="cr-plus"
              lecture={!connecte}
              surDesactive={() => verrou("joindre des fichiers")}
              options={[
                { valeur: "image", titre: "Une image", detail: "Une capture, une photo ou une maquette", desactive: images.busy || images.images.length >= MAX_IMAGES },
                { valeur: "github", titre: "GitHub", detail: "Importer un projet existant", badge: "Bientôt", desactive: true },
                { valeur: "figma", titre: "Figma", detail: "Partir d'une maquette", badge: "Bientôt", desactive: true },
              ]}
              onChange={ajouter}
            >
              <Icone nom="plus" />
            </Choix>
            <input
              ref={fichier}
              type="file"
              accept="image/*"
              multiple
              hidden
              onChange={(e) => {
                void images.addFiles(Array.from(e.target.files ?? []));
                e.target.value = "";
              }}
            />
            {!discussion && (
              <Choix<Type>
                valeur={type}
                titre="Ce que tu veux créer"
                className="cr-puce cr-puce-type"
                lecture={!connecte}
                surDesactive={() => verrou("choisir ce que tu crées")}
                options={TYPES.map((t) => ({ valeur: t.id, titre: t.nom, badge: t.pret ? undefined : "Bientôt", desactive: !t.pret }))}
                onChange={(v) => setType(v)}
              >
                <Icone nom={typeActuel.icone} />
                <span className="cr-long">{typeActuel.nom}</span>
                <span className="cr-court">{typeActuel.nom.split(" ")[0]}</span>
                <Icone nom="chevron" />
              </Choix>
            )}
            {connecte ? (
              offres.length > 0 && (
                <Choix
                  valeur={offreId}
                  titre="Modèle letou"
                  className="cr-puce"
                  options={offres.map((o) => ({ valeur: o.id, titre: o.label, detail: `${o.description} · ~${o.estimatedCredits} crédits` }))}
                  onChange={choisirOffre}
                >
                  <Icone nom="modeles" />
                  <span className="cr-masquer-tel">{offre?.label}</span>
                  <Icone nom="chevron" />
                </Choix>
              )
            ) : (
              modeles.length > 0 && (
                <Choix
                  valeur={modeles.find((m) => m.invite)?.nom ?? modeles[0].nom}
                  titre="Modèle letou"
                  className="cr-puce"
                  lecture
                  surDesactive={() => verrou("choisir ton modèle")}
                  options={modeles.map((m) => ({ valeur: m.nom, titre: m.nom, detail: m.description }))}
                  onChange={() => {}}
                >
                  <Icone nom="modeles" />
                  <span className="cr-masquer-tel">{modeles.find((m) => m.invite)?.nom ?? modeles[0].nom}</span>
                  <Icone nom="chevron" />
                </Choix>
              )
            )}
            {connecte && type !== "discussion" && offre && offre.niveaux.length > 0 && (
              <Choix
                valeur={niveau}
                titre="Niveau de réflexion"
                className="cr-puce"
                options={offre.niveaux.map((n) => ({ valeur: n, titre: NIVEAU[n].nom, detail: NIVEAU[n].detail }))}
                onChange={(v) => setNiveau(v)}
              >
                <Icone nom="jauge" />
                <span className="cr-masquer-tel">{niveau ? NIVEAU[niveau].nom : "Niveau"}</span>
                <Icone nom="chevron" />
              </Choix>
            )}
          </div>
          <div className="cr-droite">
            {connecte && type !== "discussion" && !discussion && (
              <Choix
                valeur={mode}
                titre="Comment letou travaille"
                className="cr-puce"
                options={MODES.map((m) => ({ valeur: m.id, titre: m.nom, detail: m.detail }))}
                onChange={(v) => setMode(v)}
              >
                <Icone nom={modeActuel.icone} />
                <span className="cr-masquer-tel">{modeActuel.nom}</span>
                <Icone nom="chevron" />
              </Choix>
            )}
            <button
              type="button"
              className="cr-rond"
              data-actif={ecoute ? "oui" : "non"}
              aria-label={ecoute ? "Arrêter la dictée" : "Dicter"}
              title={ecoute ? "Arrêter la dictée" : "Dicter"}
              data-verrou={connecte ? "non" : "oui"}
              onClick={() => (connecte ? basculerDictee() : verrou("dicter ta demande"))}
            >
              <Icone nom={ecoute ? "arret" : "micro"} />
            </button>
            {/* Envoyer : le « o » de letou. Yeux fermés tant qu'il n'y a rien à envoyer, ouverts et levés sinon. */}
            <button
              type="submit"
              className="cr-o"
              disabled={!peutEnvoyer}
              data-occupe={enCours || construction ? "oui" : "non"}
              aria-label={construction ? "Ouverture…" : type === "discussion" || discussion ? "Envoyer" : mode === "auto" ? "Créer maintenant" : "Demander à letou"}
              title={type === "discussion" || discussion ? "Envoyer" : mode === "auto" ? "Créer maintenant" : "Demander à letou"}
            >
              <span className="cr-o-yeux" aria-hidden="true">
                <i />
                <i />
              </span>
            </button>
          </div>
        </div>
      </form>

      {!connecte && (
        <p className="cr-invite">
          Pose-lui tout, sans compte. Pour que letou crée ton site avec le paiement Mobile Money déjà branché,{" "}
          <button type="button" data-ouvre-connexion onClick={ouvrirConnexion}>
            connecte-toi avec Tchin
          </button>
          {" "}: c&apos;est gratuit pendant le test.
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
