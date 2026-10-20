"use client";

import { useState } from "react";
import { postJson } from "@/lib/client";
import { toast } from "@/components/site/Toasts";

type Champ = { cle: string; nom: string; aide: string };

/** Les liens du pied de page réglables dans l'admin, et les numéros inscrits aux nouvelles WhatsApp. */
export function PiedAdmin({ champs, valeurs: depart, abonnes, total }: { champs: Champ[]; valeurs: Record<string, string>; abonnes: { numero: string; date: string }[]; total: number }) {
  const [valeurs, setValeurs] = useState(depart);
  const [envoi, setEnvoi] = useState(false);

  async function enregistrer() {
    setEnvoi(true);
    try {
      await postJson("/api/admin/reglages", Object.fromEntries(champs.map((c) => [c.cle, valeurs[c.cle] ?? ""])), "PUT");
      toast("Les liens du pied de page sont enregistrés.");
    } catch (err) {
      toast((err as Error).message, "erreur");
    } finally {
      setEnvoi(false);
    }
  }

  return (
    <div className="adm">
      <div className="adm-tete">
        <div>
          <p className="lt-label">Admin</p>
          <h1 className="lt-titre lt-titre-2">Le pied de page</h1>
          <p className="lt-texte" style={{ marginTop: "0.5rem", maxWidth: "40rem" }}>
            Les réseaux sont les mêmes que sur Tchin, avec les liens de letou. Un réseau sans lien n&apos;apparaît pas. Les autres
            liens du pied se changent dans le code (pied.ts), au fur et à mesure.
          </p>
        </div>
        <button type="button" className="lt-bouton lt-bouton-principal" onClick={() => void enregistrer()} disabled={envoi}>
          Enregistrer
        </button>
      </div>

      <div className="adm-liste">
        <div className="adm-carte">
          {champs.map((c) => (
            <label key={c.cle} className="adm-champ" style={{ marginBottom: "1rem" }}>
              <span>{c.nom}</span>
              <input
                value={valeurs[c.cle] ?? ""}
                placeholder={c.aide}
                inputMode="url"
                onChange={(e) => setValeurs((v) => ({ ...v, [c.cle]: e.target.value }))}
              />
            </label>
          ))}
        </div>

        <div className="adm-carte">
          <p className="lt-titre lt-titre-3">Nouvelles WhatsApp : {total} inscrit{total > 1 ? "s" : ""}</p>
          <p className="lt-texte" style={{ marginTop: "0.4rem" }}>
            Les numéros laissés dans le pied de page (les plus récents d&apos;abord).
          </p>
          {abonnes.length > 0 && (
            <ul className="adm-abonnes">
              {abonnes.map((a) => (
                <li key={a.numero}>
                  <span>{a.numero}</span>
                  <span>{a.date}</span>
                </li>
              ))}
            </ul>
          )}
        </div>
      </div>
    </div>
  );
}
