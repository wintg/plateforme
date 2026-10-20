// Intégration CinetPay (mobile money + cartes, zone UEMOA en XOF)
// Doc : https://docs.cinetpay.com/api/1.0-fr/checkout/initialisation
// ⚠️ Vérifie les champs avec la doc officielle et teste en mode sandbox avant la prod.
import { env } from "../env";

const API = "https://api-checkout.cinetpay.com/v2";

export function cinetpayConfigured() {
  return Boolean(env.cinetpayApiKey && env.cinetpaySiteId);
}

export async function initCinetpayPayment(opts: {
  transactionId: string;
  amountXof: number;
  description: string;
  customer: { name: string; email: string; phone?: string | null };
}): Promise<string> {
  const [firstName, ...rest] = opts.customer.name.trim().split(/\s+/);
  const res = await fetch(`${API}/payment`, {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({
      apikey: env.cinetpayApiKey,
      site_id: env.cinetpaySiteId,
      transaction_id: opts.transactionId,
      amount: opts.amountXof,
      currency: "XOF",
      description: opts.description,
      notify_url: `${env.appUrl}/api/payments/cinetpay/notify`,
      return_url: `${env.appUrl}/api/payments/cinetpay/return?transaction_id=${opts.transactionId}`,
      channels: "ALL",
      lang: "fr",
      customer_name: rest.join(" ") || firstName,
      customer_surname: firstName,
      customer_email: opts.customer.email,
      customer_phone_number: opts.customer.phone ?? undefined,
    }),
  });
  const data = (await res.json().catch(() => null)) as {
    code?: string;
    message?: string;
    data?: { payment_url?: string };
  } | null;

  if (!res.ok || data?.code !== "201" || !data.data?.payment_url) {
    console.error("CinetPay init error", res.status, data);
    throw new Error("Impossible d'initialiser le paiement");
  }
  return data.data.payment_url;
}

export type CinetpayStatus = "ACCEPTED" | "REFUSED" | "PENDING";

/** Vérifie le statut réel d'une transaction auprès de CinetPay (source de vérité). */
export async function checkCinetpayPayment(transactionId: string): Promise<{
  status: CinetpayStatus;
  amount: number | null;
  raw: unknown;
}> {
  const res = await fetch(`${API}/payment/check`, {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({
      apikey: env.cinetpayApiKey,
      site_id: env.cinetpaySiteId,
      transaction_id: transactionId,
    }),
  });
  const data = (await res.json().catch(() => null)) as {
    code?: string;
    data?: { status?: string; amount?: string | number };
  } | null;

  const status = data?.data?.status;
  return {
    status: status === "ACCEPTED" ? "ACCEPTED" : status === "REFUSED" ? "REFUSED" : "PENDING",
    amount: data?.data?.amount != null ? Number(data.data.amount) : null,
    raw: data,
  };
}
