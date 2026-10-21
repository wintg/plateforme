/**
 * Un Markdown simple et sûr pour les réponses de letou (le même que sur Tchin) : le texte est échappé AVANT la mise
 * en forme, et seuls les liens https? deviennent cliquables. Gras, italique, code, listes, titres courts.
 */
const echapper = (t: string) => t.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;");

export function markdown(source: string): string {
  const blocs: string[] = [];
  const t = echapper(source).replace(/```([\s\S]*?)(```|$)/g, (_, c: string) => {
    blocs.push(`<pre class="dc-code">${c.replace(/^\w*\n/, "")}</pre>`);
    return `\u0000${blocs.length - 1}\u0000`;
  });
  let html = "";
  let liste: "ul" | "ol" | null = null;
  const fermer = () => {
    if (liste) html += `</${liste}>`;
    liste = null;
  };
  for (const l of t.split("\n")) {
    let m: RegExpMatchArray | null;
    if ((m = l.match(/^\s*[-*•]\s+(.*)$/))) {
      if (liste !== "ul") {
        fermer();
        html += "<ul>";
        liste = "ul";
      }
      html += `<li>${m[1]}</li>`;
      continue;
    }
    if ((m = l.match(/^\s*(\d+)[.)]\s+(.*)$/))) {
      if (liste !== "ol") {
        fermer();
        html += "<ol>";
        liste = "ol";
      }
      html += `<li>${m[2]}</li>`;
      continue;
    }
    fermer();
    if ((m = l.match(/^#{1,4}\s+(.*)$/))) {
      html += `<p class="dc-titre">${m[1]}</p>`;
      continue;
    }
    html += l.trim() === "" ? '<div class="dc-espace"></div>' : `<p>${l}</p>`;
  }
  fermer();
  html = html
    .replace(/\*\*(.+?)\*\*/g, "<strong>$1</strong>")
    .replace(/(^|[^*])\*([^*\n]+)\*/g, "$1<em>$2</em>")
    .replace(/`([^`]+)`/g, "<code>$1</code>")
    .replace(/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/g, '<a href="$2" target="_blank" rel="noopener noreferrer">$1</a>')
    .replace(/(^|[\s(>])(https?:\/\/[^\s<)]+)/g, '$1<a href="$2" target="_blank" rel="noopener noreferrer">$2</a>');
  return html.replace(/\u0000(\d+)\u0000/g, (_, i: string) => blocs[Number(i)]);
}
