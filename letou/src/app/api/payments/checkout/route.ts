import { randomUUID } from "node:crypto";
import { NextResponse } from "next/server";
import { z } from "zod";
import { getPack } from "@/lib/credits";
import { db } from "@/lib/db";
import { env } from "@/lib/env";
import { handle, HttpError, readJson, requireApiUser } from "@/lib/http";
import { cinetpayConfigured, initCinetpayPayment } from "@/lib/payments/cinetpay";
import { markPaymentSuccess } from "@/lib/payments/service";

const schema = z.object({ packId: z.string() });

export const POST = handle(async (req: Request) => {
  const user = await requireApiUser();
  const { packId } = await readJson(req, schema);
  const pack = getPack(packId);
  if (!pack) throw new HttpError(400, "Pack inconnu");

  const useCinetpay = cinetpayConfigured();
  if (!useCinetpay && !env.allowMockPayments) {
    throw new HttpError(503, "Le paiement n'est pas encore configuré");
  }

  // Identifiant alphanumérique (CinetPay refuse certains caractères spéciaux)
  const transactionId = `LT${Date.now()}${randomUUID().replace(/-/g, "").slice(0, 10)}`.toUpperCase();
  await db.payment.create({
    data: {
      userId: user.id,
      provider: useCinetpay ? "cinetpay" : "mock",
      transactionId,
      packId: pack.id,
      amountXof: pack.priceXof,
      credits: pack.credits,
    },
  });

  if (!useCinetpay) {
    // Mode test (développement) : paiement validé immédiatement
    await markPaymentSuccess(transactionId, { mock: true });
    return NextResponse.json({ redirectUrl: `/credits?paiement=succes` });
  }

  const paymentUrl = await initCinetpayPayment({
    transactionId,
    amountXof: pack.priceXof,
    description: `Lètou - pack ${pack.name} (${pack.credits} crédits)`,
    customer: { name: user.name, email: user.email, phone: user.phone },
  });
  return NextResponse.json({ redirectUrl: paymentUrl });
});
