import { NextResponse } from "next/server";
import { fermerSessionAdmin } from "@/lib/admin";
import { assertSameOrigin, handle } from "@/lib/http";

export const POST = handle(async (req: Request) => {
  assertSameOrigin(req);
  await fermerSessionAdmin();
  return NextResponse.json({ ok: true });
});
