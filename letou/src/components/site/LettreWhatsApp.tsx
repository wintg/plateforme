"use client";

import { useState } from "react";
import { postJson } from "@/lib/client";
import { Icone, IconeWhatsApp } from "./Icone";

/** Les nouvelles de letou sur WhatsApp : indicatif + numéro, comme sur Tchin. La réponse s'affiche sous le champ. */
export function LettreWhatsApp() {
  const [indicatif, setIndicatif] = useState("228");
  const [numero, setNumero] = useState("");
  const [envoi, setEnvoi] = useState(false);
  const [retour, setRetour] = useState<{ texte: string; ok: boolean } | null>(null);

  async function envoyer(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault();
    if (envoi) return;
    const piege = (new FormData(e.currentTarget).get("site_web") as string) || undefined;
    setEnvoi(true);
    try {
      const { message } = await postJson<{ message: string }>("/api/lettre", { indicatif, numero, site_web: piege });
      setRetour({ texte: message, ok: true });
      setNumero("");
    } catch (err) {
      setRetour({ texte: (err as Error).message, ok: false });
    } finally {
      setEnvoi(false);
    }
  }

  return (
    <form className="lp-lettre" onSubmit={envoyer} noValidate>
      <p className="lp-titre">
        <IconeWhatsApp /> Les nouvelles de letou, sur WhatsApp
      </p>
      <p className="lp-texte">
        Laisse ton numéro : on t&apos;écrit quand letou sort quelque chose de nouveau. Pas d&apos;e-mail, pas de publicité.{" "}
        <a href="https://wintg.group/confidentialite?demande=desabonnement#vos-droits" target="_blank" rel="noopener">
          Se désabonner
        </a>
      </p>
      <div className="lp-champ">
        <label className="lp-indicatif">
          <span aria-hidden="true">+</span>
          <input
            value={indicatif}
            onChange={(e) => setIndicatif(e.target.value.replace(/\D/g, "").slice(0, 4))}
            inputMode="numeric"
            autoComplete="tel-country-code"
            aria-label="Indicatif du pays"
          />
        </label>
        <input
          className="lp-numero"
          type="tel"
          value={numero}
          onChange={(e) => setNumero(e.target.value)}
          inputMode="tel"
          autoComplete="tel-national"
          placeholder="Ton numéro WhatsApp"
          maxLength={20}
          aria-label="Numéro WhatsApp"
        />
        <button type="submit" disabled={envoi || !numero.trim()} aria-label="S'abonner">
          <span className="lp-seulement-large">S&apos;abonner</span>
          <Icone nom="fleche" />
        </button>
      </div>
      {retour && (
        <p className="lp-retour" data-ok={retour.ok ? "oui" : "non"} role="status">
          {retour.texte}
        </p>
      )}
      <input type="text" name="site_web" className="lp-piege" tabIndex={-1} autoComplete="off" aria-hidden="true" />
    </form>
  );
}
