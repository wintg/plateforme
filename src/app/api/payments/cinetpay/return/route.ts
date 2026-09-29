import { NextResponse } from "next/server";
import { env } from "@/lib/env";
import { syncCinetpayPayment } from "@/lib/payments/service";

// Page de retour après paiement (CinetPay peut y revenir en GET ou en POST)
async function handleReturn(req: Request) {
  const url = new URL(req.url);
  let transactionId = url.searchParams.get("transaction_id");
  if (!transactionId && req.method === "POST") {
    const form = await req.formData().catch(() => null);
    transactionId = (form?.get("transaction_id") as string | null) ?? null;
  }

  let status: string | undefined = "PENDING";
  if (transactionId) {
    status = await syncCinetpayPayment(transactionId).catch(() => "PENDING");
  }
  const result = status === "SUCCESS" ? "succes" : status === "FAILED" ? "echec" : "en-attente";
  return NextResponse.redirect(`${env.appUrl}/credits?paiement=${result}`, 303);
}

export const GET = handleReturn;
export const POST = handleReturn;
