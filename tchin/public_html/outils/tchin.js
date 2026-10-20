#!/usr/bin/env node
/**
 * tchin : la ligne de commande de Tchin (20 oct. 2026). Node 18+, sans dépendance.
 * Créer et suivre des paiements, abonnements, versements et vérifications d'identité depuis le terminal.
 * Documentation : https://doc.wintg.group/tchin/outils-ia/#cli
 *
 *   tchin configurer --publique tchin_pk_... --secrete tchin_sk_...
 *   tchin paiement creer --montant 5000 --description "Commande 42" --test
 */
'use strict';
const fs = require('fs');
const os = require('os');
const path = require('path');
const crypto = require('crypto');

const VERSION = '1.0.0';
const API = process.env.TCHIN_API || 'https://tchin.tech/api/v1';
const DOSSIER = path.join(os.homedir(), '.tchin');
const FICHIER = path.join(DOSSIER, 'config.json');

// ---------- Couleurs (désactivées hors terminal ou avec NO_COLOR) ----------
const couleur = process.stdout.isTTY && !process.env.NO_COLOR;
const c = (n, t) => (couleur ? `\x1b[${n}m${t}\x1b[0m` : t);
const orange = (t) => c('38;5;208', t), gris = (t) => c(90, t), vert = (t) => c(32, t), rouge = (t) => c(31, t), gras = (t) => c(1, t);

// ---------- Arguments ----------
function lireArgs(argv) {
  const positions = [], options = {};
  for (let i = 0; i < argv.length; i++) {
    const a = argv[i];
    if (a.startsWith('--')) {
      const [cle, val] = a.slice(2).split('=');
      if (val !== undefined) options[cle] = val;
      else if (argv[i + 1] !== undefined && !argv[i + 1].startsWith('--')) options[cle] = argv[++i];
      else options[cle] = true;
    } else positions.push(a);
  }
  return { positions, options };
}

// ---------- Configuration (clés) : variables d'environnement, sinon ~/.tchin/config.json (lisible par vous seul) ----------
function lireConfig() {
  let fichier = {};
  try { fichier = JSON.parse(fs.readFileSync(FICHIER, 'utf8')); } catch (_) {}
  return {
    publique: process.env.TCHIN_PUBLIC_KEY || fichier.publique,
    secrete: process.env.TCHIN_PRIVATE_KEY || fichier.secrete,
    env: process.env.TCHIN_ENV || fichier.env || 'test',
  };
}

function ecrireConfig(conf) {
  fs.mkdirSync(DOSSIER, { recursive: true, mode: 0o700 });
  fs.writeFileSync(FICHIER, JSON.stringify(conf, null, 2), { mode: 0o600 });
  try { fs.chmodSync(FICHIER, 0o600); } catch (_) {}
}

function masquer(cle) { return cle ? cle.slice(0, 12) + '…' + cle.slice(-4) : gris('(aucune)'); }

// ---------- API ----------
async function appeler(methode, chemin, corps) {
  const conf = lireConfig();
  if (!conf.publique || !conf.secrete) throw new Error('Aucune clé. Lancez : tchin configurer --publique tchin_pk_... --secrete tchin_sk_...');
  const propre = corps ? Object.fromEntries(Object.entries(corps).filter(([, v]) => v !== undefined && v !== null && v !== '')) : undefined;
  const r = await fetch(API + chemin, {
    method: methode,
    headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'TCHIN-PUBLIC-KEY': conf.publique, 'TCHIN-PRIVATE-KEY': conf.secrete, 'User-Agent': 'tchin-cli/' + VERSION },
    body: methode === 'GET' ? undefined : JSON.stringify(propre || {}),
  });
  const json = await r.json().catch(() => ({}));
  if (!r.ok || json.success === false) throw new Error(json.message || 'Erreur Tchin (HTTP ' + r.status + ')');
  return json;
}

const envDe = (o) => (o.live ? 'live' : o.test ? 'test' : lireConfig().env);
const entier = (v, nom) => {
  const n = parseInt(String(v || '').replace(/\s/g, ''), 10);
  if (!n || n < 100) throw new Error(`--${nom} : un montant en F CFA, au moins 100.`);
  return n;
};
const requis = (v, nom) => { if (!v || v === true) throw new Error(`--${nom} est requis.`); return String(v); };

// ---------- Commandes ----------
const COMMANDES = {
  'configurer': {
    aide: 'Enregistre vos clés : --publique tchin_pk_... --secrete tchin_sk_... [--live | --test]',
    async run(o) {
      const conf = lireConfig();
      const nouv = {
        publique: o.publique && o.publique !== true ? o.publique : conf.publique,
        secrete: o.secrete && o.secrete !== true ? o.secrete : conf.secrete,
        env: o.live ? 'live' : o.test ? 'test' : conf.env || 'test',
      };
      if (!/^tchin_pk_/.test(nouv.publique || '') || !/^tchin_sk_/.test(nouv.secrete || '')) throw new Error('Clés attendues : tchin_pk_... et tchin_sk_... (Tchin › API › votre application › Voir les clés).');
      ecrireConfig(nouv);
      return { message: 'Clés enregistrées dans ' + FICHIER + ' (lisible par vous seul). Mode par défaut : ' + nouv.env + '.' };
    },
  },
  'config': {
    aide: 'Affiche la configuration (clés masquées).',
    async run() { const k = lireConfig(); return { publique: masquer(k.publique), secrete: masquer(k.secrete), env: k.env, fichier: FICHIER }; },
  },
  'solde': { aide: 'Vos soldes par pays et en crypto.', run: () => appeler('GET', '/balance') },
  'paiement creer': {
    aide: 'Crée un paiement : --montant 5000 --description "..." [--callback https://...] [--test|--live]',
    run: (o) => appeler('POST', '/payments', { amount: entier(o.montant, 'montant'), description: requis(o.description, 'description'), callback_url: o.callback, env: envDe(o) }),
  },
  'paiement etat': { aide: 'L’état d’un paiement : tchin paiement etat <token>', run: (o, p) => appeler('GET', '/payments/' + encodeURIComponent(requis(p[0], 'token')) + '/status') },
  'abonnement creer': {
    aide: 'Crée un abonnement : --montant 10000 --offre "Pro" [--intervalle monthly|quarterly|biannual|yearly] [--email client@...]',
    run: (o) => appeler('POST', '/subscriptions', { amount: entier(o.montant, 'montant'), plan_name: requis(o.offre, 'offre'), interval: o.intervalle || 'monthly', customer_email: o.email, external_ref: o.reference, callback_url: o.callback, env: envDe(o) }),
  },
  'abonnement liste': { aide: 'Vos abonnements [--statut active|pending|cancelled]', run: (o) => appeler('GET', '/subscriptions' + (o.statut ? '?status=' + encodeURIComponent(o.statut) : '')) },
  'abonnement voir': { aide: 'Un abonnement : tchin abonnement voir <reference>', run: (o, p) => appeler('GET', '/subscriptions/' + encodeURIComponent(requis(p[0], 'reference'))) },
  'abonnement resilier': {
    aide: 'Résilie un abonnement : tchin abonnement resilier <reference> --oui',
    run: (o, p) => { if (!o.oui) throw new Error('Ajoutez --oui pour confirmer la résiliation.'); return appeler('POST', '/subscriptions/' + encodeURIComponent(requis(p[0], 'reference')) + '/cancel'); },
  },
  'versement creer': {
    aide: 'Envoie de l’argent : --montant 5000 [--message "..."] [--email client@...] --oui (le client choisit où le recevoir)',
    run: (o) => {
      if (!o.oui) throw new Error('Un versement fait sortir de l’argent de votre solde : ajoutez --oui pour confirmer.');
      return appeler('POST', '/payouts/links', { amount: entier(o.montant, 'montant'), message: o.message, customer_email: o.email, external_ref: o.reference, callback_url: o.callback, env: envDe(o) });
    },
  },
  'versement etat': { aide: 'L’état d’un versement : tchin versement etat <token>', run: (o, p) => appeler('GET', '/payouts/links/' + encodeURIComponent(requis(p[0], 'token'))) },
  'versement annuler': { aide: 'Annule un versement non reçu : tchin versement annuler <token>', run: (o, p) => appeler('POST', '/payouts/links/' + encodeURIComponent(requis(p[0], 'token')) + '/cancel') },
  'kyc creer': {
    aide: 'Crée une vérification d’identité (150 F) : --reference client-42 [--callback https://...]',
    run: (o) => appeler('POST', '/kyc/verifications', { reference: requis(o.reference, 'reference'), callback_url: o.callback, env: envDe(o) === 'test' ? 'test' : 'live' }),
  },
  'kyc etat': { aide: 'Le résultat d’une vérification : tchin kyc etat <id>', run: (o, p) => appeler('GET', '/kyc/verifications/' + encodeURIComponent(requis(p[0], 'id'))) },
  'webhook verifier': {
    aide: 'Vérifie la signature d’un webhook : --fichier data.json (le champ « data » reçu)',
    async run(o) {
      const k = lireConfig();
      if (!k.secrete) throw new Error('Clé secrète requise (tchin configurer).');
      const d = JSON.parse(fs.readFileSync(requis(o.fichier, 'fichier'), 'utf8'));
      const data = d.data || d;
      const chaine = [data.timestamp, data.reference || '', data.token || '', data.status || '', data.amount || '', data.net || '', data.mode || ''].join('.');
      const attendue = crypto.createHmac('sha256', k.secrete).update(chaine).digest('hex');
      const ok = String(data.signature || '').length === attendue.length && crypto.timingSafeEqual(Buffer.from(attendue), Buffer.from(String(data.signature)));
      const age = Math.abs(Date.now() / 1000 - parseInt(data.timestamp, 10));
      return { signature: ok ? 'valide' : 'INVALIDE', age_secondes: Math.round(age), trop_ancien: age > 600 };
    },
  },
  'mcp': { aide: 'L’adresse du serveur MCP de Tchin, pour Claude, ChatGPT, Cursor…', run: async () => ({ serveur_mcp: 'https://tchin.tech/mcp', documentation: 'https://doc.wintg.group/tchin/ia/' }) },
};

function aide() {
  const l = [orange(gras('tchin')) + gris(' ' + VERSION) + '  la ligne de commande de Tchin', '', gras('Commandes')];
  for (const [nom, cmd] of Object.entries(COMMANDES)) l.push('  ' + orange(('tchin ' + nom).padEnd(26)) + gris(cmd.aide));
  l.push('', gras('Options') + gris('  --json (sortie brute)  --test / --live (mode)'), gris('Clés aussi possibles par variables : TCHIN_PUBLIC_KEY, TCHIN_PRIVATE_KEY, TCHIN_ENV.'), gris('Documentation : https://doc.wintg.group/tchin/outils-ia/'));
  console.log(l.join('\n'));
}

function afficher(r, json) {
  if (json || !process.stdout.isTTY) { console.log(JSON.stringify(r, null, 2)); return; }
  const lignes = (o, retrait = '') => Object.entries(o).forEach(([k, v]) => {
    if (v && typeof v === 'object' && !Array.isArray(v)) { console.log(retrait + gris(k)); lignes(v, retrait + '  '); }
    else if (Array.isArray(v)) { console.log(retrait + gris(k) + ' ' + gris('(' + v.length + ')')); v.forEach((x, i) => { if (x && typeof x === 'object') { console.log(retrait + '  ' + gris('#' + (i + 1))); lignes(x, retrait + '    '); } else console.log(retrait + '  ' + x); }); }
    else console.log(retrait + gris(k.padEnd(18)) + ' ' + (k === 'status' || k === 'statut' ? (/(completed|paye|valide|approved|active)/.test(String(v)) ? vert(v) : orange(v)) : v));
  });
  lignes(r);
}

(async () => {
  const { positions, options } = lireArgs(process.argv.slice(2));
  if (options.version || positions[0] === 'version') { console.log(VERSION); return; }
  if (!positions.length || options.aide || options.help || positions[0] === 'aide') { aide(); return; }
  const deux = positions.slice(0, 2).join(' ');
  const nom = COMMANDES[deux] ? deux : positions[0];
  const cmd = COMMANDES[nom];
  if (!cmd) { console.error(rouge('Commande inconnue : ' + positions.join(' '))); aide(); process.exit(2); }
  try {
    afficher(await cmd.run(options, positions.slice(nom.split(' ').length)), options.json);
  } catch (e) {
    console.error(rouge('✗ ') + e.message);
    process.exit(1);
  }
})();
