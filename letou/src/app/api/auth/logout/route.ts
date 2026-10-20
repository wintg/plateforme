import { NextResponse } from "next/server";
import { z } from "zod";
import { destroySession } from "@/lib/auth";
import { handle, readJson } from "@/lib/http";

export const POST = handle(async (req: Request) => {
  await readJson(req, z.object({}).passthrough());
  await destroySession();
  return NextResponse.json({ ok: true });
});
