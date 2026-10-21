import { NextResponse } from "next/server";
import type { z } from "zod";
import { getCurrentUser, type SafeUser } from "./auth";
import { env } from "./env";

export class HttpError extends Error {
  constructor(
    public status: number,
    message: string,
  ) {
    super(message);
  }
}

export function jsonError(status: number, message: string) {
  return NextResponse.json({ error: message }, { status });
}

/**
 * Protection CSRF : les requêtes qui modifient des données doivent être en JSON
 * et venir de notre propre origine.
 */
export function assertSameOrigin(req: Request) {
  const origin = req.headers.get("origin");
  if (!origin) return; // requêtes non-navigateur (curl, tests)
  const allowed = new Set([env.appUrl, new URL(req.url).origin]);
  const host = req.headers.get("x-forwarded-host") ?? req.headers.get("host");
  const proto = req.headers.get("x-forwarded-proto") ?? "https";
  if (host) allowed.add(`${proto}://${host}`);
  if (!allowed.has(origin)) throw new HttpError(403, "Origine non autorisée");
}

export async function readJson<T extends z.ZodType>(req: Request, schema: T): Promise<z.infer<T>> {
  assertSameOrigin(req);
  if (!req.headers.get("content-type")?.includes("application/json")) {
    throw new HttpError(415, "Format attendu : JSON");
  }
  let body: unknown;
  try {
    body = await req.json();
  } catch {
    throw new HttpError(400, "JSON invalide");
  }
  const parsed = schema.safeParse(body);
  if (!parsed.success) {
    throw new HttpError(400, parsed.error.issues[0]?.message ?? "Données invalides");
  }
  return parsed.data;
}

export async function requireApiUser(): Promise<SafeUser> {
  const user = await getCurrentUser();
  if (!user) throw new HttpError(401, "Connecte-toi pour continuer");
  return user;
}

/** Enveloppe un handler de route : transforme les HttpError en réponses JSON. */
export function handle<Args extends unknown[]>(fn: (...args: Args) => Promise<Response>) {
  return async (...args: Args): Promise<Response> => {
    try {
      return await fn(...args);
    } catch (err) {
      if (err instanceof HttpError) return jsonError(err.status, err.message);
      console.error(err);
      return jsonError(500, "Erreur interne, réessaie dans un instant");
    }
  };
}

export function clientIp(req: Request) {
  return (
    req.headers.get("x-forwarded-for")?.split(",")[0]?.trim() ||
    req.headers.get("x-real-ip") ||
    "inconnu"
  );
}
