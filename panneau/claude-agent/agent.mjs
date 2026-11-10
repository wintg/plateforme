// Service local du panneau Wintg : Claude (Agent SDK) sur le serveur wintg-fr1.
// - Écoute seulement 127.0.0.1:7801 ; chaque appel porte le secret partagé avec le panneau (en-tête x-wintg-secret).
// - UNE seule discussion, partagée par tous les administrateurs, reprise après un redémarrage (session enregistrée).
// - La clé API Claude arrive du panneau à chaque message : elle reste en mémoire, jamais sur le disque.
// - Lire est libre ; toute commande ou modification attend l'accord d'un administrateur dans le panneau.
import http from 'node:http';
import { randomUUID, timingSafeEqual } from 'node:crypto';
import { appendFileSync, createReadStream, existsSync, mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';
import { query } from '@anthropic-ai/claude-agent-sdk';

const PORT = Number(process.env.WINTG_CLAUDE_PORT || 7801);
const SECRET = process.env.WINTG_CLAUDE_SECRET || '';
const DONNEES = process.env.WINTG_CLAUDE_DONNEES || '/home/wintg/.wintg-claude';
const DOSSIER_TRAVAIL = process.env.WINTG_CLAUDE_CWD || '/home/wintg/projets';
const MODELE = process.env.WINTG_CLAUDE_MODELE || 'claude-opus-5-5';
const TYPES_IMAGES = { 'image/png': 'png', 'image/jpeg': 'jpg', 'image/gif': 'gif', 'image/webp': 'webp' };
const CONSIGNE = [
    'Tu es Claude, sur le serveur wintg-fr1 de Wintg (Paris), utilisé depuis le panneau d\'administration wintg.org.',
    'Plusieurs administrateurs écrivent dans cette même discussion : chaque message commence par le nom de son auteur entre crochets.',
    'Réponds toujours en français, simplement, sans jargon inutile.',
    'Ton dossier de travail est /home/wintg/projets. Tu tournes sous l\'utilisateur Linux wintg, qui a sudo.',
    'Chaque commande et chaque modification de fichier doit être acceptée par un administrateur dans le panneau avant de s\'exécuter.',
].join('\n');

if (SECRET.length < 32) {
    console.error('WINTG_CLAUDE_SECRET manquant ou trop court');
    process.exit(1);
}
mkdirSync(join(DONNEES, 'images'), { recursive: true, mode: 0o700 });
const FIL = join(DONNEES, 'fil.jsonl');
const ETAT = join(DONNEES, 'etat.json');

// ---------- Le fil de la discussion (gardé sur le disque, relu au démarrage) ----------
const evenements = [];
let dernierId = 0;
if (existsSync(FIL)) {
    for (const ligne of readFileSync(FIL, 'utf8').split('\n')) {
        if (!ligne.trim()) continue;
        try {
            const e = JSON.parse(ligne);
            evenements.push(e);
            dernierId = Math.max(dernierId, e.id);
        } catch { /* ligne abîmée : ignorée */ }
    }
}
function noter(e) {
    e.id = ++dernierId;
    e.date = new Date().toISOString();
    evenements.push(e);
    appendFileSync(FIL, JSON.stringify(e) + '\n', { mode: 0o600 });
    return e;
}
let etat = {};
try { etat = JSON.parse(readFileSync(ETAT, 'utf8')); } catch { etat = {}; }
const sauverEtat = () => writeFileSync(ETAT, JSON.stringify(etat), { mode: 0o600 });

// Une demande d'accord encore ouverte au démarrage est perdue (le processus d'avant s'est arrêté)
for (const e of evenements) {
    if ((e.type === 'permission' || e.type === 'question') && !evenements.some((d) => d.type === 'decision' && d.demande === e.demande)) {
        noter({ type: 'decision', demande: e.demande, etat: 'annule', par: 'Redémarrage du service' });
    }
}

// ---------- La session Claude (une requête en mode « entrée continue ») ----------
let session = null;
let brouillon = '';
let occupe = false;
const enAttente = new Map();

function fileDEntree() {
    const file = [];
    let reveil = null;
    let fini = false;
    return {
        pousser(m) { file.push(m); if (reveil) { reveil(); reveil = null; } },
        fermer() { fini = true; if (reveil) { reveil(); reveil = null; } },
        async *iter() {
            while (true) {
                while (file.length) yield file.shift();
                if (fini) return;
                await new Promise((r) => { reveil = r; });
            }
        },
    };
}

function resumeOutil(nom, entree = {}) {
    const coupe = (t, n = 300) => (String(t ?? '').length > n ? String(t).slice(0, n) + '…' : String(t ?? ''));
    switch (nom) {
        case 'Bash': return coupe(entree.command);
        case 'Read': case 'Write': case 'Edit': case 'NotebookEdit': return coupe(entree.file_path || entree.notebook_path);
        case 'Glob': case 'Grep': return coupe(entree.pattern);
        case 'WebFetch': return coupe(entree.url);
        case 'WebSearch': return coupe(entree.query);
        default: return coupe(JSON.stringify(entree), 200);
    }
}
function detailOutil(nom, entree = {}) {
    const coupe = (t) => (String(t ?? '').length > 2000 ? String(t).slice(0, 2000) + '…' : String(t ?? ''));
    if (nom === 'Bash') return coupe(entree.description || '');
    if (nom === 'Write') return coupe(entree.content);
    if (nom === 'Edit') return coupe(`- ${entree.old_string ?? ''}\n+ ${entree.new_string ?? ''}`);
    return '';
}

// Lire, chercher : libre, sauf les endroits qui gardent des secrets (là, un administrateur doit accepter).
const LECTURE = new Set(['Read', 'Glob', 'Grep', 'LS']);
const LIBRES = new Set(['WebSearch', 'WebFetch', 'TodoWrite']);
const SENSIBLE = /(^|\/)(\.env[^/]*|\.ssh|\.gnupg|\.credentials[^/]*|id_[a-z0-9]+|shadow|gshadow|sudoers[^/]*)($|\/)|^\/(proc|root|etc\/wintg|etc\/ssl\/private|sys)(\/|$)|wintg-claude|\.pass$|\.key$|\.pem$/i;
function lectureSure(outil, entree = {}) {
    if (!LECTURE.has(outil)) return false;
    const chemins = [entree.file_path, entree.path, entree.pattern, entree.glob].filter(Boolean).map(String);
    return !chemins.some((c) => SENSIBLE.test(c) || c.includes('..'));
}

async function autoriser(outil, entree, options = {}) {
    if (LIBRES.has(outil) || lectureSure(outil, entree)) return { behavior: 'allow', updatedInput: entree };
    const demande = randomUUID();
    if (outil === 'AskUserQuestion') {
        noter({ type: 'question', demande, questions: entree.questions || [] });
    } else {
        noter({ type: 'permission', demande, outil, resume: resumeOutil(outil, entree), detail: detailOutil(outil, entree) });
    }
    return new Promise((resoudre) => {
        enAttente.set(demande, { resoudre, outil, entree });
        options.signal?.addEventListener('abort', () => {
            if (!enAttente.has(demande)) return;
            enAttente.delete(demande);
            noter({ type: 'decision', demande, etat: 'annule', par: 'Arrêt' });
            resoudre({ behavior: 'deny', message: 'Demande annulée.' });
        });
    });
}

function environnement(cle) {
    const env = { ...process.env, ANTHROPIC_API_KEY: cle, CLAUDE_AGENT_SDK_CLIENT_APP: 'wintg-panneau/1.0' };
    delete env.WINTG_CLAUDE_SECRET; // Claude n'a jamais besoin du secret du panneau
    return env;
}

function demarrer(cle) {
    const entree = fileDEntree();
    const requete = query({
        prompt: entree.iter(),
        options: {
            cwd: DOSSIER_TRAVAIL,
            model: MODELE,
            resume: etat.session || undefined,
            includePartialMessages: true,
            permissionMode: 'default',
            settingSources: ['user', 'project', 'local'],
            systemPrompt: { type: 'preset', preset: 'claude_code', append: CONSIGNE },
            env: environnement(cle),
            canUseTool: autoriser,
        },
    });
    const s = { requete, entree, cle };
    session = s;
    lire(s);
}

function arreterSession() {
    if (!session) return;
    const s = session;
    session = null;
    s.entree.fermer();
    s.requete.interrupt?.().catch(() => {});
}

async function lire(s) {
    try {
        for await (const m of s.requete) {
            if (m.type === 'system' && m.subtype === 'init' && m.session_id) {
                etat.session = m.session_id;
                sauverEtat();
            } else if (m.type === 'stream_event') {
                const ev = m.event || {};
                if (ev.type === 'message_start') brouillon = '';
                if (ev.type === 'content_block_delta' && ev.delta?.type === 'text_delta') brouillon += ev.delta.text;
            } else if (m.type === 'assistant') {
                if (m.error) {
                    // Clé refusée, plus de crédit… : un seul message clair, pas le texte brut de l'outil
                    const texte = (m.message?.content || []).filter((b) => b.type === 'text').map((b) => b.text).join(' ');
                    noter({ type: 'erreur', message: messageErreur(`${m.error} ${texte}`) });
                    s.erreur = true;
                    brouillon = '';
                    continue;
                }
                for (const b of m.message?.content || []) {
                    if (b.type === 'text' && b.text?.trim()) noter({ type: 'texte', texte: b.text });
                    if (b.type === 'tool_use') noter({ type: 'outil', outil: b.name, resume: resumeOutil(b.name, b.input), outil_id: b.id });
                }
                brouillon = '';
            } else if (m.type === 'user') {
                for (const b of Array.isArray(m.message?.content) ? m.message.content : []) {
                    if (b.type === 'tool_result' && b.is_error) noter({ type: 'resultat', outil_id: b.tool_use_id, erreur: true });
                }
            } else if (m.type === 'result') {
                occupe = false;
                brouillon = '';
                if (m.session_id) { etat.session = m.session_id; sauverEtat(); }
                if (m.is_error && !s.erreur && m.subtype !== 'success') noter({ type: 'erreur', message: messageErreur(m.result || m.subtype) });
                if (!s.erreur) noter({ type: 'fin', etat: m.subtype, cout: m.total_cost_usd ?? null, duree: m.duration_ms ?? null });
                s.erreur = false;
            }
        }
    } catch (e) {
        const texte = e?.message || String(e);
        // La session enregistrée n'existe plus : on repart d'une nouvelle au prochain message
        if (/no conversation found|session.*(not found|introuvable)/i.test(texte)) { delete etat.session; sauverEtat(); }
        if (session === s) noter({ type: 'erreur', message: messageErreur(texte) });
    } finally {
        if (session === s) { session = null; occupe = false; brouillon = ''; }
    }
}

function messageErreur(texte) {
    const t = String(texte || '');
    if (/authentication|invalid.*api.?key|401|x-api-key/i.test(t)) return 'La clé API Claude est refusée. Vérifiez-la dans la vue d\'ensemble.';
    if (/credit|billing|balance|402/i.test(t)) return 'Le compte Claude n\'a plus de crédit.';
    if (/rate.?limit|429|overloaded|529/i.test(t)) return 'Claude est très demandé en ce moment. Réessayez dans un instant.';
    return t.length > 400 ? t.slice(0, 400) + '…' : t || 'Erreur inconnue.';
}

// ---------- Petit serveur HTTP local ----------
function secretOk(req) {
    const recu = Buffer.from(String(req.headers['x-wintg-secret'] || ''));
    const attendu = Buffer.from(SECRET);
    return recu.length === attendu.length && timingSafeEqual(recu, attendu);
}
function repondre(res, code, donnees) {
    res.writeHead(code, { 'Content-Type': 'application/json; charset=utf-8', 'Cache-Control': 'no-store' });
    res.end(JSON.stringify(donnees));
}
function lireCorps(req, max = 30 * 1024 * 1024) {
    return new Promise((ok, ko) => {
        let taille = 0;
        const morceaux = [];
        req.on('data', (c) => { taille += c.length; if (taille > max) { ko(new Error('trop gros')); req.destroy(); } else morceaux.push(c); });
        req.on('end', () => { try { ok(JSON.parse(Buffer.concat(morceaux).toString('utf8') || '{}')); } catch (e) { ko(e); } });
        req.on('error', ko);
    });
}

const serveur = http.createServer(async (req, res) => {
    if (!secretOk(req)) return repondre(res, 403, { erreur: 'refusé' });
    const url = new URL(req.url, 'http://local');
    try {
        if (req.method === 'GET' && url.pathname === '/sante') {
            return repondre(res, 200, { ok: true, modele: MODELE, session: !!session, occupe });
        }
        if (req.method === 'GET' && url.pathname === '/evenements') {
            const depuis = Number(url.searchParams.get('depuis') || 0);
            // Première lecture : les 400 derniers événements ; ensuite seulement les nouveaux
            const liste = depuis > 0 ? evenements.filter((e) => e.id > depuis).slice(0, 500) : evenements.slice(-400);
            const enCours = [...enAttente.keys()];
            return repondre(res, 200, { evenements: liste, brouillon, occupe, attente: enCours.length, modele: MODELE });
        }
        if (req.method === 'GET' && url.pathname.startsWith('/image/')) {
            const id = url.pathname.slice(7);
            if (!/^[a-f0-9-]{36}\.(png|jpg|gif|webp)$/.test(id)) return repondre(res, 404, { erreur: 'introuvable' });
            const chemin = join(DONNEES, 'images', id);
            if (!existsSync(chemin)) return repondre(res, 404, { erreur: 'introuvable' });
            const type = Object.keys(TYPES_IMAGES).find((k) => id.endsWith('.' + TYPES_IMAGES[k]));
            res.writeHead(200, { 'Content-Type': type, 'Cache-Control': 'private, max-age=86400' });
            return createReadStream(chemin).pipe(res);
        }
        if (req.method === 'POST' && url.pathname === '/message') {
            const c = await lireCorps(req);
            const texte = String(c.texte || '').trim().slice(0, 20000);
            const auteur = String(c.auteur || 'Administrateur').slice(0, 60);
            const cle = String(c.cle || '');
            const images = (Array.isArray(c.images) ? c.images : []).slice(0, 5)
                .filter((i) => TYPES_IMAGES[i.media_type] && typeof i.data === 'string');
            if (!cle) return repondre(res, 400, { erreur: 'Clé API absente.' });
            if (!texte && !images.length) return repondre(res, 400, { erreur: 'Message vide.' });

            const noms = images.map((i) => {
                const nom = randomUUID() + '.' + TYPES_IMAGES[i.media_type];
                writeFileSync(join(DONNEES, 'images', nom), Buffer.from(i.data, 'base64'), { mode: 0o600 });
                return nom;
            });
            noter({ type: 'utilisateur', auteur, texte, images: noms });

            if (!session || session.cle !== cle) { arreterSession(); demarrer(cle); }
            const contenu = [
                ...images.map((i) => ({ type: 'image', source: { type: 'base64', media_type: i.media_type, data: i.data } })),
                { type: 'text', text: `[${auteur}] ${texte || '(image)'}` },
            ];
            session.entree.pousser({ type: 'user', message: { role: 'user', content: contenu }, parent_tool_use_id: null });
            occupe = true;
            return repondre(res, 200, { ok: true });
        }
        if (req.method === 'POST' && url.pathname === '/decision') {
            const c = await lireCorps(req, 1024 * 1024);
            const attente = enAttente.get(String(c.demande || ''));
            if (!attente) return repondre(res, 404, { erreur: 'Cette demande n\'attend plus de réponse.' });
            enAttente.delete(c.demande);
            const par = String(c.par || 'Administrateur').slice(0, 60);
            if (attente.outil === 'AskUserQuestion') {
                noter({ type: 'decision', demande: c.demande, etat: 'repondu', par, reponses: c.reponses || {} });
                attente.resoudre({ behavior: 'allow', updatedInput: { questions: attente.entree.questions || [], answers: c.reponses || {} } });
            } else if (c.decision === 'autoriser') {
                noter({ type: 'decision', demande: c.demande, etat: 'autorise', par });
                attente.resoudre({ behavior: 'allow', updatedInput: attente.entree });
            } else {
                noter({ type: 'decision', demande: c.demande, etat: 'refuse', par });
                attente.resoudre({ behavior: 'deny', message: `${par} a refusé cette action.` });
            }
            return repondre(res, 200, { ok: true });
        }
        if (req.method === 'POST' && url.pathname === '/arreter') {
            const c = await lireCorps(req, 1024 * 1024);
            for (const [demande, a] of enAttente) {
                enAttente.delete(demande);
                noter({ type: 'decision', demande, etat: 'annule', par: 'Arrêt' });
                a.resoudre({ behavior: 'deny', message: 'Arrêté par un administrateur.' });
            }
            if (session && occupe) await session.requete.interrupt?.().catch(() => {});
            occupe = false;
            brouillon = '';
            noter({ type: 'arret', par: String(c.par || 'Administrateur').slice(0, 60) });
            return repondre(res, 200, { ok: true });
        }
        return repondre(res, 404, { erreur: 'introuvable' });
    } catch (e) {
        return repondre(res, 400, { erreur: String(e?.message || e).slice(0, 200) });
    }
});

serveur.listen(PORT, '127.0.0.1', () => console.log(`wintg-claude prêt sur 127.0.0.1:${PORT} (modèle ${MODELE})`));
