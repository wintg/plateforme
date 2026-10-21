"use client";

import { useState } from "react";
import { Choix } from "@/components/site/Choix";
import { Icone } from "@/components/site/Icone";
import { postJson } from "@/lib/client";
import { PAYS, PROFILS } from "@/lib/communaute";

type Champs = { nom: string; email: string; telephone: string; pays: string; ville: string; profil: string; motivation: string; lien: string; site_web: string };
const VIDE: Champs = { nom: "", email: "", telephone: "", pays: "", ville: "", profil: "", motivation: "", lien: "", site_web: "" };

/** Le formulaire « Devenir ambassadeur » : le message (envoyé ou erreur) s'affiche sous le bouton, jamais en haut. */
export function FormAmbassadeur() {
  const [c, setC] = useState<Champs>(VIDE);
  const [envoi, setEnvoi] = useState(false);
  const [retour, setRetour] = useState<{ ok: boolean; texte: string } | null>(null);
  const maj = (k: keyof Champs) => (e: React.ChangeEvent<HTMLInputElement | HTMLTextAreaElement>) => setC((x) => ({ ...x, [k]: e.target.value }));

  async function envoyer(e: React.FormEvent) {
    e.preventDefault();
    if (!c.pays) return setRetour({ ok: false, texte: "Choisis ton pays." });
    if (!c.profil) return setRetour({ ok: false, texte: "Choisis ton profil." });
    setEnvoi(true);
    setRetour(null);
    try {
      const r = await postJson<{ deja?: boolean }>("/api/ambassadeur", c);
      setRetour({
        ok: true,
        texte: r.deja
          ? "On a déjà ta candidature : l'équipe te répond bientôt sur WhatsApp ou par e-mail."
          : "Merci, ta candidature est envoyée. L'équipe de Wintg te répond sur WhatsApp ou par e-mail.",
      });
      if (!r.deja) setC(VIDE);
    } catch (err) {
      setRetour({ ok: false, texte: (err as Error).message });
    } finally {
      setEnvoi(false);
    }
  }

  return (
    <form className="cm-form" onSubmit={envoyer} noValidate>
      <div className="cm-ligne">
        <label className="cm-champ">
          <span>Nom complet</span>
          <input value={c.nom} onChange={maj("nom")} autoComplete="name" placeholder="Ama Kossi" maxLength={80} />
        </label>
        <label className="cm-champ">
          <span>E-mail</span>
          <input value={c.email} onChange={maj("email")} type="email" inputMode="email" autoComplete="email" placeholder="toi@exemple.com" maxLength={160} />
        </label>
      </div>
      <div className="cm-ligne">
        <label className="cm-champ">
          <span>Numéro WhatsApp</span>
          <input value={c.telephone} onChange={maj("telephone")} type="tel" inputMode="tel" autoComplete="tel" placeholder="+228 90 00 00 00" maxLength={24} />
        </label>
        <div className="cm-champ">
          <span>Pays</span>
          <Choix
            className="cm-choix"
            valeur={c.pays || null}
            titre="Ton pays"
            vers="bas"
            options={PAYS.map((p) => ({ valeur: p, titre: p }))}
            onChange={(v) => setC((x) => ({ ...x, pays: v }))}
          >
            <span>{c.pays || "Choisir"}</span>
            <Icone nom="chevron" />
          </Choix>
        </div>
      </div>
      <div className="cm-ligne">
        <label className="cm-champ">
          <span>Ville</span>
          <input value={c.ville} onChange={maj("ville")} autoComplete="address-level2" placeholder="Lomé" maxLength={60} />
        </label>
        <div className="cm-champ">
          <span>Tu es plutôt</span>
          <Choix
            className="cm-choix"
            valeur={c.profil || null}
            titre="Ton profil"
            vers="bas"
            options={PROFILS.map((p) => ({ valeur: p, titre: p }))}
            onChange={(v) => setC((x) => ({ ...x, profil: v }))}
          >
            <span>{c.profil || "Choisir"}</span>
            <Icone nom="chevron" />
          </Choix>
        </div>
      </div>
      <label className="cm-champ">
        <span>Pourquoi veux-tu devenir ambassadeur ?</span>
        <textarea value={c.motivation} onChange={maj("motivation")} rows={4} maxLength={2000} placeholder="Ton école, ton quartier, ce que tu aimerais organiser…" />
      </label>
      <label className="cm-champ">
        <span>Un lien pour te connaître (facultatif)</span>
        <input value={c.lien} onChange={maj("lien")} inputMode="url" placeholder="LinkedIn, Instagram, ton site…" maxLength={300} />
      </label>
      {/* Champ invisible : seul un robot le remplit. */}
      <input className="cm-piege" tabIndex={-1} autoComplete="off" value={c.site_web} onChange={maj("site_web")} aria-hidden="true" />
      <button type="submit" className="lt-bouton lt-bouton-principal lt-bouton-grand cm-envoyer" disabled={envoi}>
        {envoi ? "Envoi…" : "Envoyer ma candidature"}
        {!envoi && <Icone nom="fleche" />}
      </button>
      {retour && (
        <p className="cm-retour" data-ok={retour.ok ? "oui" : "non"} role={retour.ok ? "status" : "alert"}>
          {retour.texte}
        </p>
      )}
    </form>
  );
}
