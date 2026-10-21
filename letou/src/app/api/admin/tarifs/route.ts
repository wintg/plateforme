import { NextResponse } from "next/server";
import { z } from "zod";
import { requireAdminApi } from "@/lib/admin";
import { db } from "@/lib/db";
import { handle, HttpError, readJson } from "@/lib/http";
import { CLES_TARIFS } from "@/lib/tarifs-serveur";

const id = z.string().trim().min(1).max(60).regex(/^[\w-]+$/);
const pourcent = z.number().int().min(0).max(90);
const fcfa = z.number().int().min(0).max(100_000_000);
const schema = z.object({
  remises: z.object({ trimestre: pourcent, semestre: pourcent, annee: pourcent, premier: pourcent }),
  apiMinimum: fcfa,
  plans: z
    .array(
      z.object({
        id,
        nom: z.string().trim().min(1, "Chaque plan a besoin d'un nom.").max(40),
        slogan: z.string().trim().max(120),
        prixMensuel: fcfa,
        parPersonne: z.boolean(),
        enAvant: z.boolean(),
      }),
    )
    .max(12),
  avantages: z.array(z.object({ id, texte: z.string().trim().min(1, "Un avantage est vide.").max(200), plans: z.array(id).max(12) })).max(80),
  packs: z
    .array(z.object({ id, prix: fcfa.min(1, "Chaque pack a besoin d'un prix."), nom: z.string().trim().max(40), lignes: z.array(z.string().trim().min(1).max(120)).max(20) }))
    .max(12),
});

/**
 * Enregistre toute la page Tarifs d'un coup (/wintg/tarifs) : ce qui n'est plus dans la liste est supprimé, le reste
 * est créé ou mis à jour, dans l'ordre reçu.
 */
export const PUT = handle(async (req: Request) => {
  await requireAdminApi();
  const d = await readJson(req, schema);
  const ids = d.plans.map((p) => p.id);
  if (new Set(ids).size !== ids.length) throw new HttpError(400, "Deux plans ont le même identifiant.");
  const idsPlans = new Set(ids);

  await db.$transaction([
    db.planAbonnement.deleteMany({ where: { id: { notIn: ids } } }),
    ...d.plans.map((p, ordre) => {
      const v = { nom: p.nom, slogan: p.slogan, prixMensuel: p.prixMensuel, parPersonne: p.parPersonne, enAvant: p.enAvant, ordre };
      return db.planAbonnement.upsert({ where: { id: p.id }, create: { id: p.id, ...v }, update: v });
    }),
    db.avantagePlan.deleteMany({ where: { id: { notIn: d.avantages.map((a) => a.id) } } }),
    ...d.avantages.map((a, ordre) => {
      const v = { texte: a.texte, plans: a.plans.filter((x) => idsPlans.has(x)), ordre };
      return db.avantagePlan.upsert({ where: { id: a.id }, create: { id: a.id, ...v }, update: v });
    }),
    db.packCredits.deleteMany({ where: { id: { notIn: d.packs.map((p) => p.id) } } }),
    ...d.packs.map((p, ordre) => {
      const v = { prix: p.prix, nom: p.nom, lignes: p.lignes, ordre };
      return db.packCredits.upsert({ where: { id: p.id }, create: { id: p.id, ...v }, update: v });
    }),
    ...(
      [
        [CLES_TARIFS.trimestre, d.remises.trimestre],
        [CLES_TARIFS.semestre, d.remises.semestre],
        [CLES_TARIFS.annee, d.remises.annee],
        [CLES_TARIFS.premier, d.remises.premier],
        [CLES_TARIFS.apiMinimum, d.apiMinimum],
      ] as const
    ).map(([cle, n]) => db.reglage.upsert({ where: { cle }, create: { cle, valeur: String(n) }, update: { valeur: String(n) } })),
  ]);
  return NextResponse.json({ ok: true });
});
