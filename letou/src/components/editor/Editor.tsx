"use client";

import Link from "next/link";
import { useRouter } from "next/navigation";
import { useCallback, useEffect, useRef, useState } from "react";
import type { PublicModel } from "@/lib/ai/models";
import { postJson } from "@/lib/client";
import { formatCredits } from "@/lib/format";
import { extractHtml } from "@/lib/html";
import { imageFilesFrom, takeStart, type AttachedImage } from "@/lib/image-client";
import { ImageAttachments, useImageAttachments } from "@/components/ImageAttachments";
import { CodeView } from "./CodeView";

type ChatMessage = {
  id: string;
  role: "USER" | "ASSISTANT";
  content: string;
  creditsUsed: number | null;
  /** Aperçus des images jointes (session en cours uniquement) */
  images?: string[];
};
type VersionInfo = { number: number; prompt: string };

type Props = {
  project: { id: string; name: string; published: boolean; currentHtml: string | null };
  initialMessages: ChatMessage[];
  initialVersions: VersionInfo[];
  models: PublicModel[];
  defaultModelId: string | null;
  initialCredits: number;
  publicUrl: string;
  /** Lancer automatiquement la première génération préparée dans le tableau de bord */
  autoStart: boolean;
};

type GenerationEvent =
  | { t: "delta"; v: string }
  | { t: "done"; versionNumber: number; creditsUsed: number; balance: number; summary: string }
  | { t: "error"; message: string };

export function Editor(props: Props) {
  const router = useRouter();
  const [name, setName] = useState(props.project.name);
  const [html, setHtml] = useState(props.project.currentHtml);
  const [messages, setMessages] = useState(props.initialMessages);
  const [versions, setVersions] = useState(props.initialVersions);
  const [credits, setCredits] = useState(props.initialCredits);
  const [published, setPublished] = useState(props.project.published);
  const [modelId, setModelId] = useState(props.defaultModelId ?? "");
  const [input, setInput] = useState("");
  const [generating, setGenerating] = useState(false);
  const [liveCode, setLiveCode] = useState("");
  const [tab, setTab] = useState<"preview" | "code">("preview");
  const [device, setDevice] = useState<"desktop" | "mobile">("desktop");
  const [mobilePanel, setMobilePanel] = useState<"chat" | "preview">("chat");
  const [error, setError] = useState<string | null>(null);
  const [copied, setCopied] = useState(false);
  const [dragging, setDragging] = useState(false);
  const attachments = useImageAttachments();

  const chatEndRef = useRef<HTMLDivElement>(null);
  const codeRef = useRef<HTMLDivElement>(null);
  const autoStarted = useRef(false);

  const selectedModel = props.models.find((m) => m.id === modelId);

  useEffect(() => {
    chatEndRef.current?.scrollIntoView({ behavior: "smooth" });
  }, [messages, generating]);

  useEffect(() => {
    if (codeRef.current) codeRef.current.scrollTop = codeRef.current.scrollHeight;
  }, [liveCode]);

  const generate = useCallback(
    async (prompt: string, model: string, images: AttachedImage[] = [], niveau?: string) => {
      if (!prompt.trim() || generating) return;
      setError(null);
      setGenerating(true);
      setLiveCode("");
      setTab("code");
      setMessages((m) => [
        ...m,
        {
          id: `local-${Date.now()}`,
          role: "USER",
          content: prompt,
          creditsUsed: null,
          images: images.map((img) => img.previewUrl),
        },
      ]);

      let raw = "";
      try {
        const res = await fetch(`/api/projects/${props.project.id}/generate`, {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({
            prompt,
            modelId: model,
            niveau,
            images: images.map((img) => ({ mediaType: img.mediaType, data: img.data })),
          }),
        });
        if (!res.ok || !res.body) {
          const data = (await res.json().catch(() => ({}))) as { error?: string };
          throw new Error(data.error ?? "La génération n'a pas pu démarrer");
        }

        const reader = res.body.getReader();
        const decoder = new TextDecoder();
        let buffer = "";
        let finished = false;
        while (!finished) {
          const { value, done } = await reader.read();
          if (done) break;
          buffer += decoder.decode(value, { stream: true });
          const lines = buffer.split("\n");
          buffer = lines.pop() ?? "";
          for (const line of lines) {
            if (!line.trim()) continue;
            const event = JSON.parse(line) as GenerationEvent;
            if (event.t === "delta") {
              raw += event.v;
              setLiveCode(raw);
            } else if (event.t === "done") {
              finished = true;
              const extracted = extractHtml(raw);
              if (extracted) setHtml(extracted.html);
              setCredits(event.balance);
              setVersions((v) => [{ number: event.versionNumber, prompt }, ...v]);
              setMessages((m) => [
                ...m,
                { id: `local-${Date.now()}-a`, role: "ASSISTANT", content: event.summary, creditsUsed: event.creditsUsed },
              ]);
              setTab("preview");
              setMobilePanel("preview");
            } else if (event.t === "error") {
              throw new Error(event.message);
            }
          }
        }
        if (!finished) throw new Error("La connexion a été interrompue. Recharge la page pour voir le résultat.");
      } catch (err) {
        const message = (err as Error).message;
        setError(message);
        setMessages((m) => [...m, { id: `local-${Date.now()}-e`, role: "ASSISTANT", content: `⚠️ ${message}`, creditsUsed: null }]);
        setTab("preview");
      } finally {
        setGenerating(false);
      }
    },
    [generating, props.project.id],
  );

  // Première génération automatique depuis le tableau de bord
  useEffect(() => {
    if (autoStarted.current || !props.autoStart || !props.defaultModelId) return;
    const model = props.defaultModelId;
    // Lancé hors du rendu de l'effet ; le drapeau évite un double départ (mode strict de React)
    const timer = setTimeout(() => {
      if (autoStarted.current) return;
      autoStarted.current = true;
      router.replace(`/projets/${props.project.id}`, { scroll: false });
      const start = takeStart(props.project.id);
      // L'offre et le niveau choisis sur l'accueil, s'ils sont toujours proposés.
      const choisi = start?.modeleId && props.models.some((m) => m.id === start.modeleId) ? start.modeleId : model;
      if (choisi !== model) setModelId(choisi);
      if (start?.prompt) void generate(start.prompt, choisi, start.images, start.niveau);
    }, 0);
    return () => clearTimeout(timer);
  }, [generate, props.autoStart, props.defaultModelId, props.models, props.project.id, router]);

  function onSubmit(e: React.FormEvent) {
    e.preventDefault();
    const images = attachments.images;
    // Des images sans texte : on demande simplement de suivre le modèle
    const prompt = input.trim() || (images.length ? "Crée le site en suivant fidèlement ces images." : "");
    if (!prompt) return;
    setInput("");
    attachments.clear();
    void generate(prompt, modelId, images);
  }

  async function rename(newName: string) {
    const trimmed = newName.trim();
    if (!trimmed || trimmed === props.project.name) return;
    await postJson(`/api/projects/${props.project.id}`, { name: trimmed }, "PATCH").catch((err) =>
      setError((err as Error).message),
    );
  }

  async function togglePublish() {
    try {
      const data = await postJson<{ published: boolean }>(`/api/projects/${props.project.id}/publish`, {
        published: !published,
      });
      setPublished(data.published);
    } catch (err) {
      setError((err as Error).message);
    }
  }

  async function restore(number: number) {
    if (!confirm(`Restaurer la version ${number} ? Une nouvelle version sera créée.`)) return;
    try {
      const data = await postJson<{ versionNumber: number; html: string }>(
        `/api/projects/${props.project.id}/versions/${number}/restore`,
        {},
      );
      setHtml(data.html);
      setVersions((v) => [{ number: data.versionNumber, prompt: `Restauration de la version ${number}` }, ...v]);
      setMessages((m) => [
        ...m,
        {
          id: `local-${Date.now()}-r`,
          role: "ASSISTANT",
          content: `Version ${number} restaurée (nouvelle version ${data.versionNumber}).`,
          creditsUsed: null,
        },
      ]);
    } catch (err) {
      setError((err as Error).message);
    }
  }

  function download() {
    if (!html) return;
    const blob = new Blob([html], { type: "text/html;charset=utf-8" });
    const url = URL.createObjectURL(blob);
    const a = document.createElement("a");
    a.href = url;
    a.download = "index.html";
    a.click();
    URL.revokeObjectURL(url);
  }

  async function copyUrl() {
    try {
      await navigator.clipboard.writeText(props.publicUrl);
      setCopied(true);
      setTimeout(() => setCopied(false), 2000);
    } catch {
      window.prompt("Copie ce lien :", props.publicUrl);
    }
  }

  const noModel = props.models.length === 0;

  return (
    <div className="flex h-dvh flex-col bg-stone-100">
      {/* Barre supérieure */}
      <header className="flex h-14 shrink-0 items-center gap-2 border-b border-stone-200 bg-white px-3 sm:gap-3">
        <Link href="/tableau-de-bord" className="rounded-lg p-2 text-stone-500 hover:bg-stone-100" title="Mes sites">
          <svg viewBox="0 0 24 24" className="h-5 w-5" fill="none" stroke="currentColor" strokeWidth="2">
            <path d="M15 18l-6-6 6-6" strokeLinecap="round" strokeLinejoin="round" />
          </svg>
        </Link>
        <input
          className="min-w-0 flex-1 truncate rounded-lg border border-transparent px-2 py-1 text-sm font-bold hover:border-stone-200 focus:border-brand-400 focus:outline-none sm:max-w-xs"
          value={name}
          onChange={(e) => setName(e.target.value)}
          onBlur={(e) => rename(e.target.value)}
          maxLength={80}
          aria-label="Nom du projet"
        />
        <div className="ml-auto flex items-center gap-2">
          <Link
            href="/credits"
            className="hidden rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-700 ring-1 ring-brand-200 sm:block"
          >
            ⚡ {formatCredits(credits)}
          </Link>
          {versions.length > 0 && (
            <select
              className="hidden rounded-lg border border-stone-200 bg-white px-2 py-1.5 text-xs md:block"
              value=""
              onChange={(e) => e.target.value && restore(Number(e.target.value))}
              disabled={generating}
              aria-label="Historique des versions"
            >
              <option value="">Versions ({versions.length})</option>
              {versions.slice(1).map((v) => (
                <option key={v.number} value={v.number}>
                  Restaurer v{v.number} : {v.prompt.slice(0, 40)}
                </option>
              ))}
            </select>
          )}
          <button className="btn btn-ghost hidden py-1.5 text-xs sm:inline-flex" onClick={download} disabled={!html}>
            Télécharger
          </button>
          <button
            className={`btn py-1.5 text-xs ${published ? "btn-ghost" : "btn-primary"}`}
            onClick={togglePublish}
            disabled={!html || generating}
          >
            {published ? "Dépublier" : "Publier"}
          </button>
        </div>
      </header>

      {published && (
        <div className="flex shrink-0 flex-wrap items-center gap-2 border-b border-emerald-200 bg-emerald-50 px-4 py-2 text-xs text-emerald-800">
          <span className="font-semibold">🟢 Ton site est en ligne :</span>
          <a href={props.publicUrl} target="_blank" rel="noopener" className="truncate underline">
            {props.publicUrl}
          </a>
          <button onClick={copyUrl} className="rounded-md bg-white px-2 py-0.5 font-semibold ring-1 ring-emerald-200">
            {copied ? "Copié ✓" : "Copier"}
          </button>
        </div>
      )}

      {/* Bascule mobile chat / aperçu */}
      <div className="flex shrink-0 border-b border-stone-200 bg-white md:hidden">
        {(["chat", "preview"] as const).map((panel) => (
          <button
            key={panel}
            onClick={() => setMobilePanel(panel)}
            className={`flex-1 py-2 text-sm font-semibold ${
              mobilePanel === panel ? "border-b-2 border-brand-600 text-brand-700" : "text-stone-500"
            }`}
          >
            {panel === "chat" ? "Discussion" : "Aperçu"}
          </button>
        ))}
      </div>

      <div className="flex min-h-0 flex-1">
        {/* Panneau de discussion */}
        <aside
          className={`${mobilePanel === "chat" ? "flex" : "hidden"} relative w-full flex-col border-r border-stone-200 bg-white md:flex md:w-[380px] md:shrink-0`}
          onDragOver={(e) => {
            if (generating || !e.dataTransfer.types.includes("Files")) return;
            e.preventDefault();
            setDragging(true);
          }}
          onDragLeave={(e) => {
            if (!e.currentTarget.contains(e.relatedTarget as Node | null)) setDragging(false);
          }}
          onDrop={(e) => {
            e.preventDefault();
            setDragging(false);
            if (!generating) void attachments.addFiles(imageFilesFrom(e.dataTransfer));
          }}
        >
          {dragging && (
            <div className="pointer-events-none absolute inset-2 z-20 grid place-items-center rounded-2xl border-2 border-dashed border-brand-400 bg-brand-50/90 text-sm text-brand-700">
              Déposez vos images ici
            </div>
          )}
          <div className="flex-1 space-y-3 overflow-y-auto p-4">
            {messages.length === 0 && !generating && (
              <div className="rounded-xl bg-brand-50 p-4 text-sm text-stone-700">
                <p className="font-semibold">Décris le site que tu veux 👇</p>
                <p className="mt-1">Activité, ville, couleurs, sections, numéro WhatsApp... Plus tu es précis, meilleur sera le résultat.</p>
                <p className="mt-2 text-xs text-stone-500">
                  Astuce : joignez une capture d&apos;un site que vous aimez (trombone, Ctrl+V ou glisser-déposer), letou
                  suivra son style.
                </p>
              </div>
            )}
            {messages.map((m) => (
              <div key={m.id} className={`flex ${m.role === "USER" ? "justify-end" : "justify-start"}`}>
                <div
                  className={`max-w-[85%] whitespace-pre-wrap rounded-2xl px-3.5 py-2.5 text-sm ${
                    m.role === "USER" ? "rounded-br-sm bg-brand-600 text-white" : "rounded-bl-sm bg-stone-100 text-stone-800"
                  }`}
                >
                  {m.images && m.images.length > 0 && (
                    <span className="mb-2 flex flex-wrap gap-1.5">
                      {m.images.map((src, i) => (
                        // eslint-disable-next-line @next/next/no-img-element -- aperçu local (data URL)
                        <img key={i} src={src} alt={`Image jointe ${i + 1}`} className="h-16 w-16 rounded-lg object-cover ring-1 ring-white/30" />
                      ))}
                    </span>
                  )}
                  {m.content}
                  {m.creditsUsed != null && (
                    <span className="mt-1 block text-[11px] text-stone-500">−{formatCredits(m.creditsUsed)} crédits</span>
                  )}
                </div>
              </div>
            ))}
            {generating && (
              <div className="flex justify-start">
                <div className="rounded-2xl rounded-bl-sm bg-stone-100 px-3.5 py-2.5 text-sm text-stone-600">
                  <span className="inline-flex items-center gap-2">
                    <span className="h-2 w-2 animate-pulse rounded-full bg-brand-500" />
                    {liveCode ? `Écriture du site... (${Math.round(liveCode.length / 1000)} Ko)` : "letou réfléchit..."}
                  </span>
                </div>
              </div>
            )}
            <div ref={chatEndRef} />
          </div>

          <form onSubmit={onSubmit} className="border-t border-stone-200 p-3">
            {error && <p className="mb-2 rounded-lg bg-red-50 px-3 py-2 text-xs text-red-700">{error}</p>}
            {noModel && (
              <p className="mb-2 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">
                Aucun modèle d&apos;IA n&apos;est configuré (clés API manquantes côté serveur).
              </p>
            )}
            <div className="mb-2">
              <ImageAttachments state={attachments} disabled={generating} compact />
            </div>
            <textarea
              className="input min-h-20 resize-none"
              onPaste={(e) => {
                const files = imageFilesFrom(e.clipboardData);
                if (files.length) {
                  e.preventDefault();
                  void attachments.addFiles(files);
                }
              }}
              placeholder={html ? "Ex : Change la couleur principale en vert, ajoute une section témoignages..." : "Décris ton site..."}
              value={input}
              onChange={(e) => setInput(e.target.value)}
              onKeyDown={(e) => {
                if (e.key === "Enter" && !e.shiftKey) {
                  e.preventDefault();
                  e.currentTarget.form?.requestSubmit();
                }
              }}
              maxLength={20000}
              disabled={generating}
            />
            <div className="mt-2 flex items-center gap-2">
              <select
                className="min-w-0 flex-1 rounded-lg border border-stone-200 bg-white px-2 py-2 text-xs"
                value={modelId}
                onChange={(e) => setModelId(e.target.value)}
                disabled={generating || noModel}
                aria-label="Modèle d'IA"
              >
                {props.models.map((m) => (
                  <option key={m.id} value={m.id}>
                    {m.premium ? "★ " : ""}
                    {m.label} · ~{m.estimatedCredits} crédits
                  </option>
                ))}
              </select>
              <button
                className="btn btn-primary"
                disabled={generating || attachments.busy || (!input.trim() && attachments.images.length === 0) || noModel}
              >
                {generating ? "..." : "Envoyer"}
              </button>
            </div>
            {selectedModel && <p className="mt-1.5 text-[11px] text-stone-500">{selectedModel.description}</p>}
          </form>
        </aside>

        {/* Panneau d'aperçu */}
        <section className={`${mobilePanel === "preview" ? "flex" : "hidden"} min-w-0 flex-1 flex-col md:flex`}>
          <div className="flex shrink-0 items-center justify-between gap-2 px-4 py-2">
            <div className="flex rounded-lg bg-white p-0.5 ring-1 ring-stone-200">
              {(["preview", "code"] as const).map((t) => (
                <button
                  key={t}
                  onClick={() => setTab(t)}
                  className={`rounded-md px-3 py-1 text-xs font-semibold ${tab === t ? "bg-ink text-white" : "text-stone-600"}`}
                >
                  {t === "preview" ? "Aperçu" : "Code"}
                </button>
              ))}
            </div>
            {tab === "preview" && (
              <div className="hidden rounded-lg bg-white p-0.5 ring-1 ring-stone-200 md:flex">
                {(["desktop", "mobile"] as const).map((d) => (
                  <button
                    key={d}
                    onClick={() => setDevice(d)}
                    className={`rounded-md px-3 py-1 text-xs font-semibold ${device === d ? "bg-ink text-white" : "text-stone-600"}`}
                  >
                    {d === "desktop" ? "Ordinateur" : "Mobile"}
                  </button>
                ))}
              </div>
            )}
          </div>

          <div className="min-h-0 flex-1 px-4 pb-4">
            {tab === "code" ? (
              <CodeView
                ref={codeRef}
                code={generating ? liveCode : (html ?? "")}
                streaming={generating}
                placeholder={generating ? "En attente de la réponse de l'IA…" : "Aucun code pour l'instant."}
              />
            ) : html ? (
              <div className="flex h-full justify-center">
                <iframe
                  title="Aperçu du site"
                  srcDoc={html}
                  // Pas de allow-same-origin : le code généré est isolé de letou
                  sandbox="allow-scripts allow-forms allow-popups allow-modals"
                  className={`h-full rounded-xl border border-stone-200 bg-white shadow-sm transition-all ${
                    device === "mobile" ? "w-[390px] max-w-full" : "w-full"
                  }`}
                />
              </div>
            ) : (
              <div className="grid h-full place-items-center rounded-xl border-2 border-dashed border-stone-300 text-center text-sm text-stone-500">
                <div className="p-6">
                  {generating ? (
                    <p>Ton site est en cours de création... ✨</p>
                  ) : (
                    <p>L&apos;aperçu de ton site apparaîtra ici.</p>
                  )}
                </div>
              </div>
            )}
          </div>
        </section>
      </div>
    </div>
  );
}
