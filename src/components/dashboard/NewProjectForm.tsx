"use client";

import { useRouter } from "next/navigation";
import { useState } from "react";
import { postJson } from "@/lib/client";

const IDEAS = [
  "Restaurant / maquis",
  "Boutique de mode",
  "Salon de coiffure",
  "École / formation",
  "Église / association",
  "Portfolio / CV",
];

export function NewProjectForm() {
  const router = useRouter();
  const [prompt, setPrompt] = useState("");
  const [error, setError] = useState<string | null>(null);
  const [loading, setLoading] = useState(false);

  async function onSubmit(e: React.FormEvent) {
    e.preventDefault();
    setLoading(true);
    setError(null);
    try {
      const { id } = await postJson<{ id: string }>("/api/projects", { prompt });
      // L'éditeur lance automatiquement la première génération avec ce prompt
      router.push(`/projets/${id}?prompt=${encodeURIComponent(prompt)}`);
    } catch (err) {
      setError((err as Error).message);
      setLoading(false);
    }
  }

  return (
    <form onSubmit={onSubmit} className="card p-5 sm:p-6">
      <label htmlFor="prompt" className="text-lg font-bold">
        Quel site veux-tu créer ?
      </label>
      <textarea
        id="prompt"
        className="input mt-3 min-h-28 resize-y text-base"
        placeholder="Ex : Un site pour mon restaurant « Chez Mama Afi » à Lomé, quartier Bè. Cuisine togolaise, menu avec les prix, livraison, bouton WhatsApp +228 90 12 34 56..."
        value={prompt}
        onChange={(e) => setPrompt(e.target.value)}
        maxLength={4000}
        required
      />
      <div className="mt-3 flex flex-wrap gap-2">
        {IDEAS.map((idea) => (
          <button
            key={idea}
            type="button"
            className="rounded-full border border-stone-200 bg-stone-50 px-3 py-1 text-xs font-medium text-stone-600 hover:border-brand-300 hover:bg-brand-50"
            onClick={() => setPrompt((p) => (p ? p : `Un site pour mon activité : ${idea.toLowerCase()}. `))}
          >
            {idea}
          </button>
        ))}
      </div>
      {error && <p className="mt-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{error}</p>}
      <div className="mt-4 flex justify-end">
        <button className="btn btn-primary px-6 py-3" disabled={loading || prompt.trim().length < 10}>
          {loading ? "Création..." : "Générer mon site ✨"}
        </button>
      </div>
    </form>
  );
}
