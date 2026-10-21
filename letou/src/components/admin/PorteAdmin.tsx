"use client";

import { useRouter } from "next/navigation";
import { useState } from "react";
import { postJson } from "@/lib/client";

/** Le formulaire de la porte /wintg : l'erreur s'affiche sous le bouton, jamais en haut de l'écran. */
export function PorteAdmin() {
  const router = useRouter();
  const [email, setEmail] = useState("");
  const [motDePasse, setMotDePasse] = useState("");
  const [erreur, setErreur] = useState<string | null>(null);
  const [envoi, setEnvoi] = useState(false);

  async function entrer(e: React.FormEvent) {
    e.preventDefault();
    setEnvoi(true);
    setErreur(null);
    try {
      await postJson("/api/wintg/connexion", { email, motDePasse });
      router.replace("/wintg/modeles");
    } catch (err) {
      setErreur((err as Error).message);
      setEnvoi(false);
    }
  }

  return (
    <main className="adm-porte">
      <form className="adm-porte-carte" onSubmit={entrer}>
        {/* eslint-disable-next-line @next/next/no-img-element */}
        <img className="lt-sombre" src="/kit/letou_logo_sombre.svg" alt="letou" width={124} height={32} />
        {/* eslint-disable-next-line @next/next/no-img-element */}
        <img className="lt-clair" src="/kit/letou_logo_clair.svg" alt="" width={124} height={32} />
        <p className="lt-label">Admin</p>
        <label className="adm-champ">
          <span>E-mail</span>
          <input type="email" autoComplete="username" value={email} onChange={(e) => setEmail(e.target.value)} required />
        </label>
        <label className="adm-champ">
          <span>Mot de passe</span>
          <input type="password" autoComplete="current-password" value={motDePasse} onChange={(e) => setMotDePasse(e.target.value)} required />
        </label>
        <button type="submit" className="lt-bouton lt-bouton-principal" disabled={envoi || !email || !motDePasse}>
          {envoi ? "Vérification…" : "Entrer"}
        </button>
        {erreur && (
          <p className="adm-porte-erreur" role="alert">
            {erreur}
          </p>
        )}
      </form>
    </main>
  );
}
