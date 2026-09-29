import { NextResponse } from "next/server";
import { z } from "zod";
import { createSession, hashPassword } from "@/lib/auth";
import { COUNTRY_CODES } from "@/lib/countries";
import { db } from "@/lib/db";
import { env } from "@/lib/env";
import { clientIp, handle, HttpError, readJson } from "@/lib/http";
import { rateLimit } from "@/lib/rate-limit";

const schema = z.object({
  name: z.string().trim().min(2, "Ton nom est trop court").max(80),
  email: z.string().trim().toLowerCase().email("Adresse e-mail invalide").max(160),
  password: z.string().min(8, "Le mot de passe doit contenir au moins 8 caractères").max(200),
  country: z.enum(COUNTRY_CODES as [string, ...string[]], { message: "Choisis ton pays" }),
  phone: z
    .string()
    .trim()
    .max(30)
    .regex(/^[+0-9 ]*$/, "Numéro de téléphone invalide")
    .optional()
    .transform((v) => v || null),
});

export const POST = handle(async (req: Request) => {
  if (!rateLimit(`register:${clientIp(req)}`, 5, 60 * 60 * 1000)) {
    throw new HttpError(429, "Trop de tentatives, réessaie plus tard");
  }
  const data = await readJson(req, schema);

  const existing = await db.user.findUnique({ where: { email: data.email } });
  if (existing) throw new HttpError(409, "Un compte existe déjà avec cette adresse e-mail");

  const user = await db.user.create({
    data: {
      name: data.name,
      email: data.email,
      passwordHash: await hashPassword(data.password),
      country: data.country as (typeof COUNTRY_CODES)[number],
      phone: data.phone,
      credits: env.signupBonusCredits,
      transactions:
        env.signupBonusCredits > 0
          ? { create: { amount: env.signupBonusCredits, reason: "SIGNUP_BONUS" } }
          : undefined,
    },
  });

  await createSession(user.id);
  return NextResponse.json({ ok: true });
});
