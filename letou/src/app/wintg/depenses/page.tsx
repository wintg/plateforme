import type { Metadata } from "next";
import Link from "next/link";
import { AdminEntete } from "@/components/admin/AdminEntete";
import { Simulateur } from "@/components/admin/Simulateur";
import { requireAdminPage } from "@/lib/admin";
import { coutUsd } from "@/lib/ai/journal";
import { estNiveau, NOM_NIVEAU } from "@/lib/ai/models";
import { offreInvite, candidats } from "@/lib/ai/offres";
import { db } from "@/lib/db";
import { env } from "@/lib/env";

export const metadata: Metadata = { title: "Admin · Dépenses", robots: { index: false } };

/**
 * Ce que coûte l'IA (21 oct. 2026) : la discussion libre (gratuite pour les visiteurs) et les créations, d'après le
 * journal des appels (table AppelIA) : coût réel, modèles qui ont répondu, échecs et repli, derniers appels, et une
 * projection pour un grand nombre d'utilisateurs.
 */
const PERIODES = { "1": "24 h", "7": "7 jours", "30": "30 jours" } as const;
const ORIGINES = { discussion: "Discussion libre", generation: "Créations", tout: "Tout" } as const;
const FOURNISSEURS: Record<string, string> = { openai: "OpenAI", gemini: "Google", anthropic: "Anthropic" };

// Un message de discussion typique (prompt, historique, réflexion et réponse) : pour estimer avant d'avoir des chiffres.
const MESSAGE_TYPE = { entree: 1_200, sortie: 600 };

const usd = (n: number) => `${n < 0.01 && n > 0 ? n.toFixed(5) : n.toFixed(n < 10 ? 4 : 2)} $`;
const fcfa = (n: number) => `${Math.round(n).toLocaleString("fr-FR")} F CFA`;
const nombre = (n: number) => Math.round(n).toLocaleString("fr-FR");
const pluriel = (n: number, un: string, plusieurs: string) => `${nombre(n)} ${n > 1 ? plusieurs : un}`;
const ilYA = (jours: number) => new Date(Date.now() - jours * 24 * 60 * 60 * 1000);

export default async function AdminDepenses({ searchParams }: PageProps<"/wintg/depenses">) {
  await requireAdminPage();
  const params = await searchParams;
  const p = (typeof params.p === "string" && params.p in PERIODES ? params.p : "7") as keyof typeof PERIODES;
  const o = (typeof params.o === "string" && params.o in ORIGINES ? params.o : "discussion") as keyof typeof ORIGINES;
  const depuis = ilYA(Number(p));
  const where = { createdAt: { gte: depuis }, ...(o === "tout" ? {} : { origine: o }) };

  const [total, reussis, parModele, derniers, visiteurs, comptes, parJour, invite] = await Promise.all([
    db.appelIA.aggregate({ where, _sum: { coutUsd: true, entree: true, sortie: true }, _count: { _all: true } }),
    db.appelIA.count({ where: { ...where, statut: "ok" } }),
    db.appelIA.groupBy({ by: ["modele", "fournisseur", "statut"], where, _sum: { coutUsd: true, entree: true, sortie: true }, _count: { _all: true } }),
    db.appelIA.findMany({ where, orderBy: { createdAt: "desc" }, take: 50 }),
    db.appelIA.findMany({ where: { ...where, visiteur: { not: null } }, distinct: ["visiteur"], select: { visiteur: true } }),
    db.appelIA.findMany({ where: { ...where, userId: { not: null } }, distinct: ["userId"], select: { userId: true } }),
    db.$queryRaw<{ jour: Date; cout: number; n: bigint }[]>`
      SELECT date_trunc('day', "createdAt") AS jour, COALESCE(SUM("coutUsd"), 0)::float AS cout, COUNT(*) FILTER (WHERE "statut" = 'ok') AS n
      FROM "AppelIA" WHERE "createdAt" >= ${depuis} AND (${o} = 'tout' OR "origine" = ${o})
      GROUP BY 1 ORDER BY 1`,
    offreInvite().catch(() => null),
  ]);

  const cout = total._sum.coutUsd ?? 0;
  const parMessage = reussis > 0 ? cout / reussis : 0;
  // L'estimation d'un message de discussion avec le premier modèle de l'offre de la discussion.
  const premier = invite ? (await candidats(invite, "low"))[0] : undefined;
  const estimation = premier ? coutUsd(premier, MESSAGE_TYPE.entree, MESSAGE_TYPE.sortie) : 0.0005;

  // Par modèle : réussis, échecs (avec repli), tokens et coût.
  const modeles = new Map<string, { modele: string; fournisseur: string; ok: number; echec: number; coupe: number; entree: number; sortie: number; cout: number }>();
  for (const g of parModele) {
    const m = modeles.get(g.modele) ?? { modele: g.modele, fournisseur: g.fournisseur, ok: 0, echec: 0, coupe: 0, entree: 0, sortie: 0, cout: 0 };
    const n = g._count._all;
    if (g.statut === "ok") m.ok += n;
    else if (g.statut === "echec") m.echec += n;
    else m.coupe += n;
    m.entree += g._sum.entree ?? 0;
    m.sortie += g._sum.sortie ?? 0;
    m.cout += g._sum.coutUsd ?? 0;
    modeles.set(g.modele, m);
  }
  const lignes = [...modeles.values()].sort((a, b) => b.cout - a.cout || b.ok - a.ok);
  const maxJour = Math.max(0.000001, ...parJour.map((j) => j.cout));
  const lien = (q: { p?: string; o?: string }) => `/wintg/depenses?p=${q.p ?? p}&o=${q.o ?? o}`;

  return (
    <div className="lt">
      <AdminEntete actif="/wintg/depenses" />
      <main className="lt-conteneur">
        <div className="adm">
          <div className="adm-tete">
            <div>
              <p className="lt-label">Admin</p>
              <h1 className="lt-titre lt-titre-2">Dépenses IA</h1>
              <p className="lt-texte" style={{ marginTop: "0.5rem", maxWidth: "44rem" }}>
                Ce que nous coûtent les appels aux modèles, d&apos;après le prix de chaque modèle (onglet Modèles) et les tokens
                réellement utilisés. Taux : 1 $ = {env.usdToXof} F CFA.
              </p>
            </div>
          </div>

          <div className="dp-filtres">
            <div className="adm-puces">
              {Object.entries(ORIGINES).map(([k, nom]) => (
                <Link key={k} href={lien({ o: k })} className="adm-puce dp-puce" data-on={k === o ? "oui" : "non"}>
                  {nom}
                </Link>
              ))}
            </div>
            <div className="adm-puces">
              {Object.entries(PERIODES).map(([k, nom]) => (
                <Link key={k} href={lien({ p: k })} className="adm-puce dp-puce" data-on={k === p ? "oui" : "non"}>
                  {nom}
                </Link>
              ))}
            </div>
          </div>

          <div className="dp-chiffres">
            <div className="dp-chiffre">
              <span>Dépensé</span>
              <b>{usd(cout)}</b>
              <small>{fcfa(cout * env.usdToXof)}</small>
            </div>
            <div className="dp-chiffre">
              <span>{o === "generation" ? "Créations réussies" : "Réponses"}</span>
              <b>{nombre(reussis)}</b>
              <small>{pluriel(total._count._all - reussis, "essai raté ou coupé", "essais ratés ou coupés")}</small>
            </div>
            <div className="dp-chiffre">
              <span>Coût moyen</span>
              <b>{reussis ? usd(parMessage) : "-"}</b>
              <small>{reussis ? `${(parMessage * env.usdToXof).toFixed(2).replace(".", ",")} F CFA par réponse` : "pas encore de réponse"}</small>
            </div>
            <div className="dp-chiffre">
              <span>Personnes</span>
              <b>{nombre(visiteurs.length + comptes.length)}</b>
              <small>
                {nombre(visiteurs.length)} sans compte · {pluriel(comptes.length, "connectée", "connectées")}
              </small>
            </div>
            <div className="dp-chiffre">
              <span>Tokens</span>
              <b>{nombre((total._sum.entree ?? 0) + (total._sum.sortie ?? 0))}</b>
              <small>
                {nombre(total._sum.entree ?? 0)} lus · {nombre(total._sum.sortie ?? 0)} écrits
              </small>
            </div>
          </div>

          {parJour.length > 0 && (
            <section className="adm-carte dp-section">
              <h2 className="lt-titre lt-titre-3">Par jour</h2>
              <ul className="dp-jours">
                {parJour.map((j) => (
                  <li key={j.jour.toISOString()}>
                    <span>{j.jour.toLocaleDateString("fr-FR", { day: "numeric", month: "short", timeZone: "UTC" })}</span>
                    <i style={{ width: `${Math.max(1, (j.cout / maxJour) * 100)}%` }} />
                    <span>
                      {usd(j.cout)} · {pluriel(Number(j.n), "réponse", "réponses")}
                    </span>
                  </li>
                ))}
              </ul>
            </section>
          )}

          <section className="adm-carte dp-section">
            <h2 className="lt-titre lt-titre-3">Les modèles qui ont répondu</h2>
            <p className="lt-texte dp-aide">
              « Ratés » : le modèle n&apos;a pas répondu (pas de clé, plus de crédit, panne…) et letou est passé au suivant.
              « Coupés » : la réponse a été arrêtée en route (tokens estimés).
            </p>
            {lignes.length === 0 ? (
              <p className="lt-texte">Aucun appel sur cette période.</p>
            ) : (
              <div className="dp-tableau">
                <table>
                  <thead>
                    <tr>
                      <th>Modèle</th>
                      <th>Réussis</th>
                      <th>Ratés</th>
                      <th>Coupés</th>
                      <th>Tokens lus / écrits</th>
                      <th>Coût</th>
                    </tr>
                  </thead>
                  <tbody>
                    {lignes.map((m) => (
                      <tr key={m.modele}>
                        <td>
                          <code>{m.modele}</code>
                          <small>{FOURNISSEURS[m.fournisseur] ?? m.fournisseur}</small>
                        </td>
                        <td>{nombre(m.ok)}</td>
                        <td data-alerte={m.echec > 0 ? "oui" : "non"}>{nombre(m.echec)}</td>
                        <td>{nombre(m.coupe)}</td>
                        <td>
                          {nombre(m.entree)} / {nombre(m.sortie)}
                        </td>
                        <td>{usd(m.cout)}</td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            )}
          </section>

          <section className="adm-carte dp-section">
            <h2 className="lt-titre lt-titre-3">Si on avait beaucoup de monde</h2>
            <p className="lt-texte dp-aide">
              Une projection pour la discussion libre. Le coût par message vient des vrais chiffres quand il y en a assez, sinon
              d&apos;une estimation ({nombre(MESSAGE_TYPE.entree)} tokens lus et {nombre(MESSAGE_TYPE.sortie)} écrits
              {premier ? ` avec ${premier.id}` : ""}).
            </p>
            <Simulateur
              coutParMessage={o === "discussion" && reussis >= 20 ? parMessage : estimation}
              mesure={o === "discussion" && reussis >= 20}
              tauxFcfa={env.usdToXof}
              marge={env.creditMargin}
            />
          </section>

          <section className="adm-carte dp-section">
            <h2 className="lt-titre lt-titre-3">Derniers appels</h2>
            {derniers.length === 0 ? (
              <p className="lt-texte">Aucun appel sur cette période.</p>
            ) : (
              <div className="dp-tableau">
                <table>
                  <thead>
                    <tr>
                      <th>Quand</th>
                      <th>Quoi</th>
                      <th>Modèle</th>
                      <th>Résultat</th>
                      <th>Tokens</th>
                      <th>Durée</th>
                      <th>Coût</th>
                    </tr>
                  </thead>
                  <tbody>
                    {derniers.map((a) => (
                      <tr key={a.id}>
                        <td>{a.createdAt.toLocaleString("fr-FR", { day: "numeric", month: "short", hour: "2-digit", minute: "2-digit", timeZone: "Africa/Lome" })}</td>
                        <td>
                          {a.origine === "discussion" ? "Discussion" : "Création"}
                          <small>
                            {a.offre ?? ""}
                            {a.effort && estNiveau(a.effort) ? ` · ${NOM_NIVEAU[a.effort]}` : ""} · {a.connecte ? "connecté" : "sans compte"}
                          </small>
                        </td>
                        <td>
                          <code>{a.modele}</code>
                        </td>
                        <td data-statut={a.statut}>
                          {a.statut === "ok" ? "Réussi" : a.statut === "echec" ? "Raté" : "Coupé"}
                          {a.raison && <small>{a.raison}</small>}
                        </td>
                        <td>
                          {nombre(a.entree)} / {nombre(a.sortie)}
                        </td>
                        <td>{(a.dureeMs / 1000).toFixed(1).replace(".", ",")} s</td>
                        <td>{usd(a.coutUsd)}</td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            )}
          </section>
        </div>
      </main>
    </div>
  );
}
