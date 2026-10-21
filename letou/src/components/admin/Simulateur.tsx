"use client";

import { useState } from "react";

/**
 * La projection de la discussion libre (page Dépenses) : combien coûterait la discussion gratuite avec beaucoup
 * d'utilisateurs, et combien de clients payants il faudrait pour la couvrir (pack Découverte : 1 000 F CFA).
 */
export function Simulateur({ coutParMessage, mesure, tauxFcfa, marge }: { coutParMessage: number; mesure: boolean; tauxFcfa: number; marge: number }) {
  const [utilisateurs, setUtilisateurs] = useState(1_000_000);
  const [messages, setMessages] = useState(20);
  const [cout, setCout] = useState(Number(coutParMessage.toFixed(6)));
  const [pack, setPack] = useState(1000);

  const parMois = utilisateurs * messages;
  const usd = parMois * cout;
  const fcfa = usd * tauxFcfa;
  // Sur un pack vendu, l'IA coûte 1/marge du prix : le reste couvre la discussion gratuite (avant les frais Mobile Money).
  const gainParPack = pack * (1 - 1 / Math.max(1, marge));
  const payants = gainParPack > 0 ? Math.ceil(fcfa / gainParPack) : 0;
  const taux = utilisateurs > 0 ? (payants / utilisateurs) * 100 : 0;
  const n = (x: number, d = 0) => x.toLocaleString("fr-FR", { maximumFractionDigits: d });

  const champ = (titre: string, valeur: number, maj: (v: number) => void, pas = 1) => (
    <label className="adm-champ">
      <span>{titre}</span>
      <input type="number" min={0} step={pas} value={valeur} onChange={(e) => maj(Math.max(0, Number(e.target.value) || 0))} />
    </label>
  );

  return (
    <div className="dp-simu">
      <div className="dp-simu-champs">
        {champ("Utilisateurs par mois", utilisateurs, setUtilisateurs, 1000)}
        {champ("Messages par utilisateur", messages, setMessages)}
        {champ(`Coût d'un message ($)${mesure ? " · mesuré" : " · estimé"}`, cout, setCout, 0.0001)}
        {champ("Prix du pack (F CFA)", pack, setPack, 100)}
      </div>
      <div className="dp-chiffres dp-simu-resultats">
        <div className="dp-chiffre">
          <span>Messages par mois</span>
          <b>{n(parMois)}</b>
        </div>
        <div className="dp-chiffre">
          <span>Coût par mois</span>
          <b>{n(usd)} $</b>
          <small>{n(fcfa)} F CFA</small>
        </div>
        <div className="dp-chiffre">
          <span>Par utilisateur</span>
          <b>{n(fcfa / Math.max(1, utilisateurs), 2)} F CFA</b>
          <small>par mois</small>
        </div>
        <div className="dp-chiffre">
          <span>Pour couvrir</span>
          <b>{n(payants)} packs</b>
          <small>soit {n(taux, 2)} % des utilisateurs qui achètent un pack par mois</small>
        </div>
      </div>
    </div>
  );
}
