"use client";

import { useRouter } from "next/navigation";
import { useState } from "react";
import { postJson } from "@/lib/client";

export function BuyPackButton({ packId, highlight }: { packId: string; highlight: boolean }) {
  const router = useRouter();
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);

  return (
    <div className="mt-auto pt-5">
      <button
        className={`btn w-full ${highlight ? "btn-primary" : "btn-dark"}`}
        disabled={loading}
        onClick={async () => {
          setLoading(true);
          setError(null);
          try {
            const { redirectUrl } = await postJson<{ redirectUrl: string }>("/api/payments/checkout", { packId });
            if (redirectUrl.startsWith("/")) {
              router.push(redirectUrl);
              router.refresh();
              setLoading(false);
            } else {
              window.location.href = redirectUrl;
            }
          } catch (err) {
            setError((err as Error).message);
            setLoading(false);
          }
        }}
      >
        {loading ? "Redirection..." : "Acheter"}
      </button>
      {error && <p className="mt-2 text-xs text-red-600">{error}</p>}
    </div>
  );
}
