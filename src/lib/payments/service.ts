import type { Prisma } from "@prisma/client";
import { db } from "../db";
import { checkCinetpayPayment } from "./cinetpay";

/**
 * Marque un paiement comme réussi et crédite l'utilisateur.
 * Idempotent : un paiement n'est crédité qu'une seule fois, même si le webhook arrive plusieurs fois.
 */
export async function markPaymentSuccess(transactionId: string, providerData?: unknown) {
  return db.$transaction(async (tx) => {
    const updated = await tx.payment.updateMany({
      where: { transactionId, status: "PENDING" },
      data: { status: "SUCCESS", providerData: (providerData ?? undefined) as Prisma.InputJsonValue },
    });
    if (updated.count === 0) return false;

    const payment = await tx.payment.findUniqueOrThrow({ where: { transactionId } });
    await tx.user.update({
      where: { id: payment.userId },
      data: { credits: { increment: payment.credits } },
    });
    await tx.creditTransaction.create({
      data: {
        userId: payment.userId,
        amount: payment.credits,
        reason: "PURCHASE",
        reference: payment.id,
      },
    });
    return true;
  });
}

export async function markPaymentFailed(transactionId: string, providerData?: unknown) {
  await db.payment.updateMany({
    where: { transactionId, status: "PENDING" },
    data: { status: "FAILED", providerData: (providerData ?? undefined) as Prisma.InputJsonValue },
  });
}

/** Interroge CinetPay puis met à jour le paiement en conséquence. */
export async function syncCinetpayPayment(transactionId: string) {
  const payment = await db.payment.findUnique({ where: { transactionId } });
  if (!payment || payment.provider !== "cinetpay" || payment.status !== "PENDING") return payment?.status;

  const result = await checkCinetpayPayment(transactionId);
  if (result.status === "ACCEPTED") {
    if (result.amount !== null && result.amount < payment.amountXof) {
      console.error("Montant CinetPay incohérent", transactionId, result.amount, payment.amountXof);
      await markPaymentFailed(transactionId, result.raw);
      return "FAILED";
    }
    await markPaymentSuccess(transactionId, result.raw);
    return "SUCCESS";
  }
  if (result.status === "REFUSED") {
    await markPaymentFailed(transactionId, result.raw);
    return "FAILED";
  }
  return "PENDING";
}
