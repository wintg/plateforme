"use client";

import { useRouter } from "next/navigation";
import { useState } from "react";
import { postJson } from "@/lib/client";

export function DeleteProjectButton({ id, name }: { id: string; name: string }) {
  const router = useRouter();
  const [loading, setLoading] = useState(false);
  return (
    <button
      className="text-xs font-medium text-stone-400 hover:text-red-600"
      disabled={loading}
      onClick={async () => {
        if (!confirm(`Supprimer définitivement « ${name} » ? Cette action est irréversible.`)) return;
        setLoading(true);
        try {
          await postJson(`/api/projects/${id}`, {}, "DELETE");
          router.refresh();
        } catch (err) {
          alert((err as Error).message);
          setLoading(false);
        }
      }}
    >
      {loading ? "..." : "Supprimer"}
    </button>
  );
}
