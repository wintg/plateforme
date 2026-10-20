"use client";

import { useRouter } from "next/navigation";
import { useState } from "react";
import { postJson } from "@/lib/client";

export function LogoutButton() {
  const router = useRouter();
  const [loading, setLoading] = useState(false);
  return (
    <button
      className="text-sm font-medium text-stone-500 hover:text-stone-800"
      disabled={loading}
      onClick={async () => {
        setLoading(true);
        await postJson("/api/auth/logout", {}).catch(() => {});
        router.push("/");
        router.refresh();
      }}
    >
      Déconnexion
    </button>
  );
}
