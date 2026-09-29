// Préparation des images de référence dans le navigateur :
// redimensionnement + compression JPEG pour un envoi rapide, même en 3G.

export type AttachedImage = {
  id: string;
  mediaType: "image/jpeg";
  /** Base64 sans le préfixe data: */
  data: string;
  /** URL utilisable dans <img> pour l'aperçu */
  previewUrl: string;
};

export const MAX_IMAGES = 4;
const MAX_SIDE = 1568; // taille idéale pour la vision des modèles
const QUALITY = 0.82;

export async function prepareImage(file: File): Promise<AttachedImage> {
  if (!file.type.startsWith("image/")) throw new Error(`« ${file.name} » n'est pas une image`);
  if (file.size > 20 * 1024 * 1024) throw new Error(`« ${file.name} » est trop lourde (20 Mo maximum)`);

  const bitmap = await createImageBitmap(file).catch(() => {
    throw new Error(`Impossible de lire « ${file.name} »`);
  });
  const scale = Math.min(1, MAX_SIDE / Math.max(bitmap.width, bitmap.height));
  const width = Math.round(bitmap.width * scale);
  const height = Math.round(bitmap.height * scale);

  const canvas = document.createElement("canvas");
  canvas.width = width;
  canvas.height = height;
  const ctx = canvas.getContext("2d");
  if (!ctx) throw new Error("Votre navigateur ne permet pas de traiter l'image");
  // Fond blanc : les zones transparentes (PNG) ne deviennent pas noires en JPEG
  ctx.fillStyle = "#ffffff";
  ctx.fillRect(0, 0, width, height);
  ctx.drawImage(bitmap, 0, 0, width, height);
  bitmap.close();

  const dataUrl = canvas.toDataURL("image/jpeg", QUALITY);
  return {
    id: `${Date.now()}-${Math.random().toString(36).slice(2, 8)}`,
    mediaType: "image/jpeg",
    data: dataUrl.slice(dataUrl.indexOf(",") + 1),
    previewUrl: dataUrl,
  };
}

/** Extrait les fichiers image d'un collage (Ctrl+V) ou d'un glisser-déposer */
export function imageFilesFrom(list: DataTransfer | null): File[] {
  if (!list) return [];
  return Array.from(list.files).filter((f) => f.type.startsWith("image/"));
}

// Transmission des images du tableau de bord vers l'éditeur (première génération)
const storageKey = (projectId: string) => `letou:images:${projectId}`;

export function stashImages(projectId: string, images: AttachedImage[]) {
  try {
    if (images.length > 0) sessionStorage.setItem(storageKey(projectId), JSON.stringify(images));
  } catch {
    /* stockage plein ou indisponible : on continue sans les images */
  }
}

export function takeStashedImages(projectId: string): AttachedImage[] {
  try {
    const raw = sessionStorage.getItem(storageKey(projectId));
    sessionStorage.removeItem(storageKey(projectId));
    return raw ? (JSON.parse(raw) as AttachedImage[]) : [];
  } catch {
    return [];
  }
}
