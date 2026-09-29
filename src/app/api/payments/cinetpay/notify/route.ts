import { NextResponse } from "next/server";
import { syncCinetpayPayment } from "@/lib/payments/service";

// Webhook CinetPay (notify_url). On ne fait jamais confiance au contenu reçu :
// on revérifie le statut auprès de l'API CinetPay avant de créditer.

// CinetPay teste la disponibilité de l'URL avec un GET
export async function GET() {
  return NextResponse.json({ ok: true });
}

export async function POST(req: Request) {
  let transactionId: string | null = null;
  const contentType = req.headers.get("content-type") ?? "";
  try {
    if (contentType.includes("application/json")) {
      const body = (await req.json()) as Record<string, unknown>;
      transactionId = String(body.cpm_trans_id ?? body.transaction_id ?? "") || null;
    } else {
      const form = await req.formData();
      transactionId = String(form.get("cpm_trans_id") ?? form.get("transaction_id") ?? "") || null;
    }
  } catch {
    return NextResponse.json({ error: "Requête invalide" }, { status: 400 });
  }
  if (!transactionId) return NextResponse.json({ error: "transaction_id manquant" }, { status: 400 });

  try {
    const status = await syncCinetpayPayment(transactionId);
    return NextResponse.json({ ok: true, status: status ?? "UNKNOWN" });
  } catch (err) {
    console.error("Webhook CinetPay", err);
    return NextResponse.json({ error: "Erreur de vérification" }, { status: 500 });
  }
}
