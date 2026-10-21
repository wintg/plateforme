// Extraction et post-traitement du HTML généré par les modèles

export type ExtractedHtml = { html: string; repaired: boolean };

function count(text: string, re: RegExp) {
  return (text.match(re) ?? []).length;
}

/**
 * Extrait le document HTML de la réponse brute d'un modèle (ignore le texte parasite).
 * Si le document n'est pas refermé (le modèle s'est arrêté avant la fin, ou l'a oublié),
 * il est refermé automatiquement plutôt que perdu : `repaired` vaut alors true.
 */
export function extractHtml(raw: string): ExtractedHtml | null {
  let start = raw.search(/<!doctype html|<html[\s>]/i);
  let prefix = "";
  let repaired = false;

  if (start === -1) {
    // Pas de <html> : on accepte un document qui commence par <head> ou <body>
    start = raw.search(/<head[\s>]|<body[\s>]/i);
    if (start === -1) return null;
    prefix = '<!DOCTYPE html>\n<html lang="fr">\n';
    repaired = true;
  }

  const end = raw.toLowerCase().lastIndexOf("</html>");
  let doc: string;
  if (end > start) {
    doc = raw.slice(start, end + "</html>".length);
  } else {
    let tail = raw.slice(start);
    // Retire un éventuel bloc Markdown ou un texte d'explication après le code
    const fence = tail.indexOf("\n```");
    if (fence !== -1) tail = tail.slice(0, fence);
    tail = tail.trimEnd();
    // Referme proprement ce qui est resté ouvert, sinon </html> serait lu comme du JS ou du CSS
    if (count(tail, /<script[\s>]/gi) > count(tail, /<\/script>/gi)) tail += "\n</script>";
    if (count(tail, /<style[\s>]/gi) > count(tail, /<\/style>/gi)) tail += "\n</style>";
    if (!/<\/body>/i.test(tail)) tail += "\n</body>";
    doc = `${tail}\n</html>`;
    repaired = true;
  }

  const html = (prefix + doc).trim();
  // Trop court pour être une page : c'est sans doute une réponse textuelle
  if (html.length < 300) return null;
  return { html, repaired };
}

/** Récupère le résumé laissé par le modèle : <!-- letou:resume: ... --> */
export function extractSummary(html: string): string | null {
  const match = html.match(/<!--\s*letou:resume:\s*([\s\S]*?)-->/i);
  return match?.[1]?.trim().slice(0, 500) || null;
}

const BADGE = `
<style>.letou-badge{font-size:3vw}@media(min-width:768px){.letou-badge{font-size:1.5vw}}@media(min-width:1024px){.letou-badge{font-size:.85vw}}</style>
<a class="letou-badge" href="__APP_URL__" target="_blank" rel="noopener" style="position:fixed;right:1em;bottom:1em;z-index:2147483647;display:flex;align-items:center;gap:.5em;padding:.5em .85em;border-radius:999em;background:#111827;color:#fff;font-weight:600;line-height:1;font-family:system-ui,sans-serif;text-decoration:none;box-shadow:0 .35em 1.15em rgba(0,0,0,.25)">
  <span style="display:inline-block;width:.65em;height:.65em;border-radius:50%;background:#f97316"></span>Créé avec letou
</a>`;

/** Ajoute le badge "Créé avec letou" aux sites publiés (boucle de croissance). */
export function withBadge(html: string, appUrl: string) {
  const badge = BADGE.replace("__APP_URL__", appUrl);
  const idx = html.toLowerCase().lastIndexOf("</body>");
  return idx === -1 ? html + badge : html.slice(0, idx) + badge + html.slice(idx);
}
