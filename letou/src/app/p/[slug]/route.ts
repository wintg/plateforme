import { db } from "@/lib/db";
import { env } from "@/lib/env";
import { withBadge } from "@/lib/html";

export const dynamic = "force-dynamic";

// Sert un site publié. Le HTML généré est isolé via la CSP "sandbox" : il s'exécute
// dans une origine opaque et ne peut pas lire les cookies ni appeler l'API de letou.
// En production, utilise en plus un domaine séparé (SITES_URL).
export async function GET(_req: Request, ctx: RouteContext<"/p/[slug]">) {
  const { slug } = await ctx.params;
  const project = await db.project.findUnique({
    where: { slug },
    select: { published: true, currentHtml: true },
  });

  if (!project?.published || !project.currentHtml) {
    return new Response(
      `<!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Site introuvable</title></head><body style="font-family:system-ui,sans-serif;display:grid;place-items:center;min-height:100vh;margin:0;background:#fff7ed;color:#1f2937"><div style="text-align:center;padding:1.5rem"><h1>Site introuvable</h1><p>Ce site n'existe pas ou n'est plus publié.</p><a href="${env.appUrl}" style="color:#ea580c">Crée ton site avec letou</a></div></body></html>`,
      { status: 404, headers: { "Content-Type": "text/html; charset=utf-8" } },
    );
  }

  return new Response(withBadge(project.currentHtml, env.appUrl), {
    headers: {
      "Content-Type": "text/html; charset=utf-8",
      "Content-Security-Policy":
        "sandbox allow-scripts allow-forms allow-popups allow-popups-to-escape-sandbox allow-modals",
      "X-Content-Type-Options": "nosniff",
      "Referrer-Policy": "strict-origin-when-cross-origin",
      "Cache-Control": "public, max-age=60",
    },
  });
}
