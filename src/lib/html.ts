// Extraction et post-traitement du HTML généré par les modèles

/** Extrait le document HTML de la réponse brute d'un modèle (ignore le texte parasite). */
export function extractHtml(raw: string): string | null {
  const start = raw.search(/<!doctype html|<html[\s>]/i);
  const end = raw.toLowerCase().lastIndexOf("</html>");
  if (start === -1 || end === -1 || end < start) return null;
  return raw.slice(start, end + "</html>".length).trim();
}

/** Récupère le résumé laissé par le modèle : <!-- letou:resume: ... --> */
export function extractSummary(html: string): string | null {
  const match = html.match(/<!--\s*letou:resume:\s*([\s\S]*?)-->/i);
  return match?.[1]?.trim().slice(0, 500) || null;
}

const BADGE = `
<a href="__APP_URL__" target="_blank" rel="noopener" style="position:fixed;right:12px;bottom:12px;z-index:2147483647;display:flex;align-items:center;gap:6px;padding:6px 10px;border-radius:999px;background:#111827;color:#fff;font:600 12px/1 system-ui,sans-serif;text-decoration:none;box-shadow:0 4px 14px rgba(0,0,0,.25)">
  <span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:#f97316"></span>Créé avec Lètou
</a>`;

/** Ajoute le badge "Créé avec Lètou" aux sites publiés (boucle de croissance). */
export function withBadge(html: string, appUrl: string) {
  const badge = BADGE.replace("__APP_URL__", appUrl);
  const idx = html.toLowerCase().lastIndexOf("</body>");
  return idx === -1 ? html + badge : html.slice(0, idx) + badge + html.slice(idx);
}
