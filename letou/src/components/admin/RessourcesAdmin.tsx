"use client";

import { useState } from "react";
import { postJson } from "@/lib/client";
import { toast } from "@/components/site/Toasts";

type Etat = { fournisseur: "openai" | "gemini" | "anthropic"; source: "admin" | "serveur" | null; fin: string | null; maj: string | null };

const INFOS = {
  openai: { nom: "OpenAI (GPT)", ou: "https://platform.openai.com/api-keys", sert: "GPT, et la dictée vocale de l'accueil" },
  gemini: { nom: "Google (Gemini)", ou: "https://aistudio.google.com/apikey", sert: "Gemini" },
  anthropic: { nom: "Anthropic (Claude)", ou: "https://console.anthropic.com/settings/keys", sert: "Claude (Haiku, Sonnet, Opus, Fable)" },
} as const;

/** Les clés d'API : on colle, on teste, on retire. La clé n'est jamais réaffichée (seulement ses 4 derniers caractères). */
export function RessourcesAdmin({ cles: depart }: { cles: Etat[] }) {
  const [cles, setCles] = useState(depart);
  const [saisie, setSaisie] = useState<Record<string, string>>({});
  const [occupe, setOccupe] = useState<string | null>(null);

  async function enregistrer(f: Etat["fournisseur"], valeur: string | null) {
    setOccupe(f);
    try {
      const r = await postJson<{ cles: Etat[] }>("/api/admin/cles", { fournisseur: f, valeur }, "PUT");
      setCles(r.cles);
      setSaisie((s) => ({ ...s, [f]: "" }));
      toast(valeur ? `Clé ${INFOS[f].nom} enregistrée.` : `Clé ${INFOS[f].nom} retirée.`);
    } catch (err) {
      toast((err as Error).message, "erreur");
    } finally {
      setOccupe(null);
    }
  }

  async function tester(f: Etat["fournisseur"]) {
    setOccupe(f);
    try {
      await postJson("/api/admin/cles", { fournisseur: f });
      toast(`La clé ${INFOS[f].nom} fonctionne.`);
    } catch (err) {
      toast((err as Error).message, "erreur");
    } finally {
      setOccupe(null);
    }
  }

  return (
    <div className="adm">
      <div className="adm-tete">
        <div>
          <p className="lt-label">Admin</p>
          <h1 className="lt-titre lt-titre-2">Ressources</h1>
          <p className="lt-texte" style={{ marginTop: "0.5rem", maxWidth: "44rem" }}>
            Colle ici les clés d&apos;API de tes comptes OpenAI, Google et Anthropic. Elles sont gardées chiffrées et ne
            sont plus jamais réaffichées. Tous les modèles de letou les utilisent ; si une clé manque ou n&apos;a plus de
            crédit, letou passe au modèle suivant de l&apos;offre.
          </p>
        </div>
      </div>
      <div className="adm-liste">
        {cles.map((c) => {
          const i = INFOS[c.fournisseur];
          const v = saisie[c.fournisseur] ?? "";
          return (
            <div key={c.fournisseur} className="adm-carte">
              <div className="adm-ligne" style={{ alignItems: "center", justifyContent: "space-between" }}>
                <div>
                  <p className="lt-titre lt-titre-3">{i.nom}</p>
                  <p className="lt-texte" style={{ marginTop: "0.25rem" }}>
                    Sert à : {i.sert}.{" "}
                    <a href={i.ou} target="_blank" rel="noopener" style={{ textDecoration: "underline" }}>
                      Créer une clé
                    </a>
                  </p>
                </div>
                <span className="adm-fournisseur" data-etat={c.source ? "ok" : "sans-cle"}>
                  {c.source === "admin" ? `Clé ••••${c.fin}` : c.source === "serveur" ? `Clé du serveur ••••${c.fin}` : "Aucune clé"}
                </span>
              </div>
              <div className="adm-ligne">
                <label className="adm-champ" style={{ flex: "1 1 20rem" }}>
                  <span>{c.source ? "Remplacer la clé" : "Coller la clé"}</span>
                  <input type="password" autoComplete="off" spellCheck={false} placeholder="sk-…" value={v} onChange={(e) => setSaisie((s) => ({ ...s, [c.fournisseur]: e.target.value }))} />
                </label>
              </div>
              <div className="adm-actions">
                {c.source === "admin" && (
                  <button type="button" className="lt-bouton lt-bouton-secondaire" disabled={occupe === c.fournisseur} onClick={() => void enregistrer(c.fournisseur, null)}>
                    Retirer
                  </button>
                )}
                {c.source && (
                  <button type="button" className="lt-bouton lt-bouton-secondaire" disabled={occupe === c.fournisseur} onClick={() => void tester(c.fournisseur)}>
                    Tester
                  </button>
                )}
                <button type="button" className="lt-bouton lt-bouton-principal" disabled={occupe === c.fournisseur || v.trim().length < 10} onClick={() => void enregistrer(c.fournisseur, v)}>
                  Enregistrer
                </button>
              </div>
            </div>
          );
        })}
      </div>
    </div>
  );
}
