"use client";

import { useRouter } from "next/navigation";
import { useState } from "react";
import { ImageAttachments, useImageAttachments } from "@/components/ImageAttachments";
import { postJson } from "@/lib/client";
import { imageFilesFrom, stashStart } from "@/lib/image-client";

const IDEAS = [
  "Restaurant / maquis",
  "Boutique de mode",
  "Salon de coiffure",
  "École / formation",
  "Église / association",
  "Portfolio / CV",
];

export function NewProjectForm() {
  const router = useRouter();
  const [prompt, setPrompt] = useState("");
  const [error, setError] = useState<string | null>(null);
  const [loading, setLoading] = useState(false);
  const [dragging, setDragging] = useState(false);
  const attachments = useImageAttachments();
  const hasImages = attachments.images.length > 0;
  // Avec des images, une courte description suffit
  const canSubmit = prompt.trim().length >= 10 || hasImages;

  async function onSubmit(e: React.FormEvent) {
    e.preventDefault();
    setLoading(true);
    setError(null);
    const text = prompt.trim();
    const finalPrompt =
      text.length >= 10 ? text : `${text ? `${text}. ` : ""}Crée le site en suivant fidèlement les images jointes.`;
    try {
      const { id } = await postJson<{ id: string }>("/api/projects", { prompt: finalPrompt });
      // Texte + images passent par le stockage de session ; l'éditeur lance la première génération
      stashStart(id, { prompt: finalPrompt, images: attachments.images });
      router.push(`/projets/${id}?demarrer=1`);
    } catch (err) {
      setError((err as Error).message);
      setLoading(false);
    }
  }

  return (
    <form
      onSubmit={onSubmit}
      className="card relative p-5 sm:p-6"
      onDragOver={(e) => {
        if (!e.dataTransfer.types.includes("Files")) return;
        e.preventDefault();
        setDragging(true);
      }}
      onDragLeave={(e) => {
        if (!e.currentTarget.contains(e.relatedTarget as Node | null)) setDragging(false);
      }}
      onDrop={(e) => {
        e.preventDefault();
        setDragging(false);
        void attachments.addFiles(imageFilesFrom(e.dataTransfer));
      }}
    >
      {dragging && (
        <div className="pointer-events-none absolute inset-2 z-10 grid place-items-center rounded-2xl border-2 border-dashed border-brand-400 bg-brand-50/90 text-brand-700">
          Déposez vos images ici
        </div>
      )}
      <label htmlFor="prompt" className="text-lg font-bold">
        Quel site veux-tu créer ?
      </label>
      <textarea
        id="prompt"
        className="input mt-3 min-h-28 resize-y text-base"
        placeholder="Ex : Un site pour mon restaurant « Chez Mama Afi » à Lomé, quartier Bè. Cuisine togolaise, menu avec les prix, livraison, bouton WhatsApp +228 90 12 34 56..."
        value={prompt}
        onChange={(e) => setPrompt(e.target.value)}
        maxLength={20000}
        onPaste={(e) => {
          const files = imageFilesFrom(e.clipboardData);
          if (files.length) {
            e.preventDefault();
            void attachments.addFiles(files);
          }
        }}
      />
      <div className="mt-3">
        <ImageAttachments state={attachments} disabled={loading} />
        <p className="mt-1.5 text-xs text-stone-500">
          Maquette, capture d&apos;un site que vous aimez, logo… L&apos;IA suivra le style de vos images (4 max). Vous
          pouvez aussi les coller (Ctrl+V) ou les glisser ici.
        </p>
      </div>
      <div className="mt-3 flex flex-wrap gap-2">
        {IDEAS.map((idea) => (
          <button
            key={idea}
            type="button"
            className="rounded-full border border-stone-200 bg-stone-50 px-3 py-1 text-xs font-medium text-stone-600 hover:border-brand-300 hover:bg-brand-50"
            onClick={() => setPrompt((p) => (p ? p : `Un site pour mon activité : ${idea.toLowerCase()}. `))}
          >
            {idea}
          </button>
        ))}
      </div>
      {error && <p className="mt-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{error}</p>}
      <div className="mt-4 flex justify-end">
        <button className="btn btn-primary px-6 py-3" disabled={loading || attachments.busy || !canSubmit}>
          {loading ? "Création..." : "Générer mon site ✨"}
        </button>
      </div>
    </form>
  );
}
