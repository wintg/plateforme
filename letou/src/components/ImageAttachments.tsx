"use client";

import { useCallback, useRef, useState } from "react";
import { MAX_IMAGES, prepareImage, type AttachedImage } from "@/lib/image-client";

/** État des images jointes : ajout (bouton, collage, glisser-déposer), retrait, remise à zéro. */
export function useImageAttachments() {
  const [images, setImages] = useState<AttachedImage[]>([]);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const count = images.length;
  const addFiles = useCallback(async (files: File[]) => {
    if (files.length === 0) return;
    setError(null);
    const room = MAX_IMAGES - count;
    if (room <= 0) {
      setError(`${MAX_IMAGES} images maximum.`);
      return;
    }
    if (files.length > room) setError(`${MAX_IMAGES} images maximum : seules les ${room} premières sont ajoutées.`);
    setBusy(true);
    const added: AttachedImage[] = [];
    for (const file of files.slice(0, room)) {
      try {
        added.push(await prepareImage(file));
      } catch (err) {
        setError((err as Error).message);
      }
    }
    setBusy(false);
    if (added.length) setImages((prev) => [...prev, ...added].slice(0, MAX_IMAGES));
  }, [count]);

  const remove = useCallback((id: string) => setImages((prev) => prev.filter((x) => x.id !== id)), []);
  const clear = useCallback(() => {
    setImages([]);
    setError(null);
  }, []);

  return { images, setImages, addFiles, remove, clear, busy, error };
}

export type ImageAttachmentsState = ReturnType<typeof useImageAttachments>;

/** Vignettes + bouton « Joindre des images à suivre » */
export function ImageAttachments({
  state,
  disabled,
  compact,
}: {
  state: ImageAttachmentsState;
  disabled?: boolean;
  compact?: boolean;
}) {
  const inputRef = useRef<HTMLInputElement>(null);
  const { images, addFiles, remove, busy, error } = state;
  const full = images.length >= MAX_IMAGES;

  return (
    <div>
      {images.length > 0 && (
        <ul className="mb-2 flex flex-wrap gap-2">
          {images.map((img, i) => (
            <li key={img.id} className="relative">
              {/* eslint-disable-next-line @next/next/no-img-element -- aperçu local (data URL) */}
              <img
                src={img.previewUrl}
                alt={`Image de référence ${i + 1}`}
                className={`${compact ? "h-14 w-14" : "h-20 w-20"} rounded-lg object-cover ring-1 ring-ink/10`}
              />
              <button
                type="button"
                onClick={() => remove(img.id)}
                disabled={disabled}
                aria-label={`Retirer l'image ${i + 1}`}
                className="absolute -right-1.5 -top-1.5 grid h-5 w-5 place-items-center rounded-full bg-ink text-[0.75rem] leading-none text-white shadow"
              >
                ×
              </button>
            </li>
          ))}
        </ul>
      )}

      <input
        ref={inputRef}
        type="file"
        accept="image/png,image/jpeg,image/webp,image/gif"
        multiple
        hidden
        onChange={(e) => {
          const files = Array.from(e.target.files ?? []);
          e.target.value = "";
          void addFiles(files);
        }}
      />
      <button
        type="button"
        onClick={() => inputRef.current?.click()}
        disabled={disabled || busy || full}
        className="inline-flex items-center gap-1.5 rounded-full border border-ink/15 bg-white px-3 py-1.5 text-xs text-ink/70 transition-colors hover:border-brand-400 hover:text-brand-600 disabled:opacity-50"
        title="Maquette, capture d'un site que vous aimez, logo, charte graphique… Vous pouvez aussi coller (Ctrl+V) ou glisser une image."
      >
        <svg viewBox="0 0 24 24" className="h-4 w-4" fill="none" stroke="currentColor" strokeWidth="1.8" aria-hidden>
          <path
            d="M21 12.5l-8.6 8.6a5 5 0 01-7.1-7.1l8.9-8.9a3.3 3.3 0 014.7 4.7l-8.9 8.9a1.7 1.7 0 01-2.4-2.4l8.2-8.2"
            strokeLinecap="round"
            strokeLinejoin="round"
          />
        </svg>
        {busy
          ? "Préparation…"
          : full
            ? `${MAX_IMAGES} images maximum`
            : images.length
              ? `Ajouter une image (${images.length}/${MAX_IMAGES})`
              : "Joindre des images à suivre"}
      </button>
      {error && <p className="mt-1.5 text-xs text-red-600">{error}</p>}
    </div>
  );
}
