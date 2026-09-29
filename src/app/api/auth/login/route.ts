import { NextResponse } from "next/server";
import { z } from "zod";
import { createSession, verifyPassword } from "@/lib/auth";
import { db } from "@/lib/db";
import { clientIp, handle, HttpError, readJson } from "@/lib/http";
import { rateLimit } from "@/lib/rate-limit";

const schema = z.object({
  email: z.string().trim().toLowerCase().max(160),
  password: z.string().max(200),
});

export const POST = handle(async (req: Request) => {
  if (!rateLimit(`login:${clientIp(req)}`, 10, 15 * 60 * 1000)) {
    throw new HttpError(429, "Trop de tentatives, réessaie dans quelques minutes");
  }
  const { email, password } = await readJson(req, schema);

  const user = await db.user.findUnique({ where: { email } });
  if (!user || !(await verifyPassword(password, user.passwordHash))) {
    throw new HttpError(401, "E-mail ou mot de passe incorrect");
  }

  await createSession(user.id);
  return NextResponse.json({ ok: true });
});
