"use client";

import { useState } from "react";
import { postJson } from "@/lib/client";
import { toast } from "@/components/site/Toasts";

/** Changer le mot de passe de l'admin. */
export function CompteAdmin({ email }: { email: string }) {
  const [actuel, setActuel] = useState("");
  const [nouveau, setNouveau] = useState("");
  const [envoi, setEnvoi] = useState(false);

  async function changer(e: React.FormEvent) {
    e.preventDefault();
    setEnvoi(true);
    try {
      await postJson("/api/wintg/mot-de-passe", { actuel, nouveau });
      toast("Mot de passe changé. Les autres sessions sont fermées.");
      setActuel("");
      setNouveau("");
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
          <h1 className="lt-titre lt-titre-2">Mon compte</h1>
          <p className="lt-texte" style={{ marginTop: "0.5rem" }}>Connecté en tant que {email}.</p>
        </div>
      </div>
      <form className="adm-carte" style={{ maxWidth: "32rem" }} onSubmit={changer}>
        <label className="adm-champ">
          <span>Mot de passe actuel</span>
          <input type="password" autoComplete="current-password" value={actuel} onChange={(e) => setActuel(e.target.value)} required />
        </label>
        <label className="adm-champ">
          <span>Nouveau mot de passe (12 caractères au moins)</span>
          <input type="password" autoComplete="new-password" minLength={12} value={nouveau} onChange={(e) => setNouveau(e.target.value)} required />
        </label>
        <button type="submit" className="lt-bouton lt-bouton-principal" disabled={envoi || !actuel || nouveau.length < 12}>
          Changer le mot de passe
        </button>
      </form>
    </div>
  );
}
