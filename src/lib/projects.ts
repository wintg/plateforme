import { db } from "./db";
import { HttpError } from "./http";

/** Charge un projet appartenant à l'utilisateur, sinon 404. */
export async function getOwnedProject(userId: string, projectId: string) {
  const project = await db.project.findFirst({ where: { id: projectId, userId } });
  if (!project) throw new HttpError(404, "Projet introuvable");
  return project;
}
