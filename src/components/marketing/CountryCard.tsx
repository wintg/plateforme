"use client";

import type { Country } from "@prisma/client";
import { useState } from "react";
import { RoundFlag } from "@/components/Flag";
import { COUNTRIES, COUNTRY_CODES } from "@/lib/countries";

// Ce que Lètou adapte automatiquement dans les sites générés, pays par pays
const LOCAL: Record<Country, { wallets: string[]; city: string }> = {
  TG: { wallets: ["Yas", "Moov Money"], city: "Lomé" },
  BJ: { wallets: ["MTN MoMo", "Moov Money", "Celtiis Cash"], city: "Cotonou" },
  BF: { wallets: ["Orange Money", "Moov Money"], city: "Ouagadougou" },
  SN: { wallets: ["Orange Money", "Wave", "Free Money"], city: "Dakar" },
  CI: { wallets: ["Orange Money", "MTN MoMo", "Moov Money", "Wave"], city: "Abidjan" },
};

function prep(country: Country) {
  // « au Togo », « au Bénin », « au Burkina Faso », « au Sénégal », « en Côte d'Ivoire »
  return country === "CI" ? "En" : "Au";
}

export function CountryCard() {
  const [country, setCountry] = useState<Country>("TG");
  const info = COUNTRIES[country];
  const local = LOCAL[country];

  return (
    <div className="rounded-3xl bg-white p-5 text-ink shadow-warm sm:p-6">
      <div className="flex flex-wrap gap-2.5" role="tablist" aria-label="Choisir un pays">
        {COUNTRY_CODES.map((code) => (
          <button
            key={code}
            type="button"
            role="tab"
            aria-selected={code === country}
            title={COUNTRIES[code].name}
            onClick={() => setCountry(code)}
            className={`rounded-full p-0.5 ring-2 transition ${
              code === country ? "ring-brand-500" : "opacity-60 ring-transparent hover:opacity-100"
            }`}
          >
            <RoundFlag country={code} className="h-10 w-10" />
          </button>
        ))}
      </div>

      <p className="mt-5 text-[15px]">
        {prep(country)} {info.name}, votre site Lètou inclut automatiquement :
      </p>

      <div className="mt-4 rounded-2xl bg-ink/[.04] p-4">
        <p className="text-[11px] uppercase tracking-[.12em] text-ink/45">Paiements affichés</p>
        <div className="mt-2.5 flex flex-wrap gap-2">
          {local.wallets.map((w) => (
            <span key={w} className="rounded-full bg-white px-3 py-1.5 text-[13px] ring-1 ring-ink/10">
              {w}
            </span>
          ))}
        </div>
      </div>

      <div className="mt-3 grid gap-3 sm:grid-cols-2">
        <div className="rounded-2xl bg-ink/[.04] p-4">
          <p className="text-[11px] uppercase tracking-[.12em] text-ink/45">Devise</p>
          <p className="mt-1.5 text-[15px]">XOF (F CFA)</p>
        </div>
        <div className="rounded-2xl bg-ink/[.04] p-4">
          <p className="text-[11px] uppercase tracking-[.12em] text-ink/45">Contact client</p>
          <p className="mt-1.5 text-[15px]">WhatsApp {info.dialCode}</p>
        </div>
      </div>
      <p className="mt-3 text-[13px] text-ink/45">Exemple : un restaurant à {local.city}, avec ses prix et son numéro local.</p>
    </div>
  );
}
