"use client";

import Link from "next/link";
import { useRouter } from "next/navigation";
import { useState } from "react";
import { postJson } from "@/lib/client";
import { COUNTRIES, COUNTRY_CODES } from "@/lib/countries";

export function RegisterForm({ bonus }: { bonus: number }) {
  const router = useRouter();
  const [error, setError] = useState<string | null>(null);
  const [loading, setLoading] = useState(false);
  const [country, setCountry] = useState<string>("");

  async function onSubmit(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault();
    const form = new FormData(e.currentTarget);
    setLoading(true);
    setError(null);
    try {
      await postJson("/api/auth/register", {
        name: form.get("name"),
        email: form.get("email"),
        password: form.get("password"),
        country: form.get("country"),
        phone: form.get("phone") || undefined,
      });
      router.push("/tableau-de-bord");
      router.refresh();
    } catch (err) {
      setError((err as Error).message);
      setLoading(false);
    }
  }

  const dialCode = country ? COUNTRIES[country as keyof typeof COUNTRIES].dialCode : "+228";

  return (
    <form onSubmit={onSubmit} className="space-y-4">
      <div>
        <label className="label" htmlFor="name">Nom complet</label>
        <input className="input" id="name" name="name" autoComplete="name" required minLength={2} />
      </div>
      <div>
        <label className="label" htmlFor="email">E-mail</label>
        <input className="input" id="email" name="email" type="email" autoComplete="email" required />
      </div>
      <div>
        <label className="label" htmlFor="country">Pays</label>
        <select
          className="input"
          id="country"
          name="country"
          required
          value={country}
          onChange={(e) => setCountry(e.target.value)}
        >
          <option value="" disabled>
            Choisis ton pays
          </option>
          {COUNTRY_CODES.map((code) => (
            <option key={code} value={code}>
              {COUNTRIES[code].flag} {COUNTRIES[code].name}
            </option>
          ))}
        </select>
      </div>
      <div>
        <label className="label" htmlFor="phone">
          Téléphone <span className="font-normal text-stone-400">(facultatif, pour le mobile money)</span>
        </label>
        <input className="input" id="phone" name="phone" type="tel" autoComplete="tel" placeholder={`${dialCode} 90 00 00 00`} />
      </div>
      <div>
        <label className="label" htmlFor="password">Mot de passe</label>
        <input className="input" id="password" name="password" type="password" autoComplete="new-password" required minLength={8} />
        <p className="mt-1 text-xs text-stone-500">8 caractères minimum</p>
      </div>
      {error && <p className="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{error}</p>}
      <button className="btn btn-primary w-full py-3" disabled={loading}>
        {loading ? "Création du compte..." : `Créer mon compte (+${bonus} crédits offerts)`}
      </button>
      <p className="text-center text-sm text-stone-600">
        Déjà inscrit ?{" "}
        <Link href="/connexion" className="font-semibold text-brand-700 hover:underline">
          Connecte-toi
        </Link>
      </p>
    </form>
  );
}
