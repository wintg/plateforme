import type { Metadata } from "next";
import { AppHeader } from "@/components/AppHeader";
import { BuyPackButton } from "@/components/credits/BuyPackButton";
import { requireUser } from "@/lib/auth";
import { CREDIT_PACKS } from "@/lib/credits";
import { db } from "@/lib/db";
import { formatCredits, formatDate, formatXof } from "@/lib/format";

export const metadata: Metadata = { title: "Crédits" };

const REASONS: Record<string, string> = {
  SIGNUP_BONUS: "Bonus de bienvenue",
  PURCHASE: "Achat de crédits",
  GENERATION: "Génération de site",
  ADMIN: "Ajustement",
  REFUND: "Remboursement",
};

const PAYMENT_NOTICES: Record<string, { text: string; className: string }> = {
  succes: { text: "Paiement confirmé, tes crédits ont été ajoutés 🎉", className: "bg-emerald-50 text-emerald-800 ring-emerald-200" },
  echec: { text: "Le paiement a échoué ou a été annulé. Aucun montant n'a été débité.", className: "bg-red-50 text-red-800 ring-red-200" },
  "en-attente": {
    text: "Paiement en cours de confirmation. Tes crédits apparaîtront dès que l'opérateur aura validé (rafraîchis dans une minute).",
    className: "bg-amber-50 text-amber-800 ring-amber-200",
  },
};

export default async function CreditsPage(props: PageProps<"/credits">) {
  const user = await requireUser();
  const { paiement } = await props.searchParams;
  const notice = typeof paiement === "string" ? PAYMENT_NOTICES[paiement] : undefined;

  const transactions = await db.creditTransaction.findMany({
    where: { userId: user.id },
    orderBy: { createdAt: "desc" },
    take: 30,
  });

  return (
    <>
      <AppHeader user={user} />
      <main className="mx-auto max-w-6xl px-4 py-8">
        <h1 className="text-2xl font-extrabold tracking-tight sm:text-3xl">Crédits</h1>
        <p className="mt-1 text-stone-600">
          Solde actuel : <strong className="text-brand-700">{formatCredits(user.credits)} crédits</strong>. 1 crédit = 1 FCFA.
        </p>

        {notice && <p className={`mt-4 rounded-xl px-4 py-3 text-sm ring-1 ${notice.className}`}>{notice.text}</p>}

        <div className="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
          {CREDIT_PACKS.map((pack) => (
            <div key={pack.id} className={`card flex flex-col p-6 ${pack.highlight ? "ring-2 ring-brand-500" : ""}`}>
              <h2 className="text-lg font-bold">{pack.name}</h2>
              <p className="mt-2 text-3xl font-extrabold">{formatXof(pack.priceXof)}</p>
              <p className="mt-1 text-sm text-stone-600">{formatCredits(pack.credits)} crédits</p>
              {pack.credits > pack.priceXof && (
                <p className="mt-1 text-sm font-semibold text-emerald-600">
                  +{formatCredits(pack.credits - pack.priceXof)} crédits offerts
                </p>
              )}
              <BuyPackButton packId={pack.id} highlight={pack.highlight} />
            </div>
          ))}
        </div>
        <p className="mt-3 text-xs text-stone-500">
          Paiement sécurisé par mobile money (Flooz, T-Money, MTN MoMo, Orange Money, Moov, Wave) ou carte bancaire.
        </p>

        <h2 className="mt-10 text-lg font-bold">Historique</h2>
        <div className="card mt-3 overflow-hidden">
          {transactions.length === 0 ? (
            <p className="p-6 text-center text-sm text-stone-500">Aucune opération pour l&apos;instant.</p>
          ) : (
            <ul className="divide-y divide-stone-100">
              {transactions.map((t) => (
                <li key={t.id} className="flex items-center justify-between gap-4 px-4 py-3 text-sm">
                  <div>
                    <p className="font-medium">{REASONS[t.reason] ?? t.reason}</p>
                    <p className="text-xs text-stone-500">{formatDate(t.createdAt)}</p>
                  </div>
                  <span className={`font-semibold ${t.amount >= 0 ? "text-emerald-600" : "text-stone-700"}`}>
                    {t.amount >= 0 ? "+" : ""}
                    {formatCredits(t.amount)}
                  </span>
                </li>
              ))}
            </ul>
          )}
        </div>
      </main>
    </>
  );
}
