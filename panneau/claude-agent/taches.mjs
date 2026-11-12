// Les tâches planifiées de Claude sur le serveur wintg : toutes les 3 mois par défaut (décision du 12 nov. 2026), ou chaque
// semaine, toutes les 2 semaines, chaque mois (jamais chaque jour). Heures en UTC (= heure de Lomé), la nuit, quand personne ne
// travaille. Elles agissent SEULES, sans attendre l'accord d'un administrateur (garde.mjs : jugerTache).

export const FREQUENCES = { semaine: 7, '2semaines': 14, mois: 30, '3mois': 91 };

const COMMUN = [
    'Tâche planifiée, lancée seule la nuit : aucun administrateur ne regarde en direct, et tu n\'as pas à attendre d\'accord : tu fais toi-même ce qu\'il faut (seuls les interdits restent bloqués).',
    'Ne touche qu\'à CE serveur (wintg, 2.24.63.55, et les sites qu\'il héberge). Jamais une autre machine.',
    'Avant de modifier un fichier de configuration, garde une copie (fichier.avant-AAAAMMJJ). Après, valide (caddy validate, php-fpm -t, nginx -t, sshd -t…), recharge le service et vérifie qu\'il répond.',
    'Ne redémarre jamais le serveur toi-même. Ne coupe jamais le pare-feu ni l\'accès SSH (port 52022).',
    'Agents en arrière-plan : pendant qu\'ils travaillent, tu peux finir ton tour, leurs rapports te relancent tout seuls. Une fois TOUS les rapports reçus, ton dernier message est le RAPPORT final (jamais « j\'attends… »).',
    'Économise : commandes courtes, sorties filtrées (| tail, --quiet, grep), pas de relecture inutile.',
    'Termine par un RAPPORT court en français, pour des gens qui lisent peu : une ligne de bilan, puis des puces "✅ fait", "⚠️ à décider", "❌ problème". Pas de jargon inutile, pas de secret (mot de passe, clé, jeton) dans le rapport.',
].join('\n');

export const TACHES_DEFAUT = [
    {
        id: 'securite',
        nom: 'Audit de sécurité complet',
        frequence: '3mois', jour: 2, heure: '02:00',
        modele: 'claude-opus-5-5', effort: 'high', budget: 4,
        consigne: 'Audit de sécurité de NOTRE serveur, demandé par Wintg, son propriétaire. Périmètre : 2.24.63.55 et les domaines qu\'il héberge, rien d\'autre. Suis la compétence audit-securite-wintg : vérifie ce qui est visible depuis Internet, puis la configuration interne. Lance en parallèle un agent auditeur-securite par domaine (réseau et services ; web et applications ; TLS, DNS et courriel ; système et droits des comptes ; secrets et fichiers ; conteneurs et bases ; dépendances et mises à jour). Pour chaque point faible confirmé : corrige-le tout de suite si la correction est sûre (compétence intervention-serveur, puis agent verificateur) et refais la vérification pour montrer qu\'il est corrigé ; sinon explique ce qu\'il faut décider.',
    },
    {
        id: 'mises-a-jour',
        nom: 'Mises à jour de sécurité',
        frequence: '3mois', jour: 4, heure: '02:30',
        modele: 'claude-sonnet-5-5', effort: 'medium', budget: 1.5,
        consigne: 'Regarde les mises à jour en attente (apt, Caddy, PHP, Node, images Docker utilisées). Installe seulement les mises à jour de SÉCURITÉ des paquets apt (jamais de changement de version majeure), puis vérifie que tous les services et sites répondent encore. Dis si un redémarrage du serveur est nécessaire (ne le fais pas).',
    },
    {
        id: 'sauvegardes',
        nom: 'Contrôle des sauvegardes',
        frequence: '3mois', jour: 6, heure: '03:00',
        modele: 'claude-sonnet-5-5', effort: 'low', budget: 1,
        consigne: 'Vérifie les sauvegardes restic faites chaque nuit par wintg-sauvegarde (en root, avec RESTIC_CACHE_DIR=/var/cache/restic) : '
            + 'la dernière a moins de 26 h et la dernière ligne de /var/log/wintg-sauvegarde.log dit erreurs=0 ; `restic check` passe (sans relire toutes les données). '
            + 'Puis une VRAIE restauration de la dernière sauvegarde dans un dossier temporaire (mktemp -d) : '
            + '1) chaque base SQLite copiée dans /srv/sauvegardes/bases (sqlite_*) : `PRAGMA integrity_check` doit répondre ok ; '
            + '2) chaque export MariaDB (*.sql.zst) : `zstd -t` doit passer et le fichier ne doit pas être vide ; '
            + '3) deux fichiers NON VIDES qui n\'ont pas changé depuis la sauvegarde (par exemple /etc/caddy/Caddyfile et le composer.lock d\'un site) : même empreinte sha256 que l\'original. '
            + 'Efface ensuite le dossier temporaire. À la fin, aucun verrou ne doit rester (`restic list locks` vide, sinon `restic unlock`). '
            + 'Le nombre de sauvegardes gardées suit les Réglages du serveur (par défaut 7 jours, 4 semaines, 6 mois) : une seule par jour est gardée. '
            + 'N\'affiche jamais le mot de passe du dépôt.',
    },
    {
        id: 'nettoyage',
        nom: 'Nettoyage et espace disque',
        frequence: '3mois', jour: 1, heure: '03:00',
        modele: 'claude-sonnet-5-5', effort: 'low', budget: 1,
        consigne: 'Libère de l\'espace sans risque : journaux du système de plus de 30 jours (journalctl --vacuum-time=30d), cache apt, caches npm et composer, fichiers de plus de 7 jours dans /tmp, envois du panneau de plus de 90 jours dans /home/wintg/projets/envois. Ne supprime jamais une base de données, une sauvegarde, un site ni un fichier de sorties/. Donne la place gagnée.',
    },
    {
        id: 'performance',
        nom: 'Vitesse des sites',
        frequence: '3mois', jour: 15, heure: '03:00',
        modele: 'claude-sonnet-5-5', effort: 'medium', budget: 2,
        consigne: 'Mesure la vitesse des sites hébergés ici (temps de réponse, TTFB, HTTP/3, compression, cache des fichiers) et l\'état de PHP-FPM, OPcache, Redis, MariaDB (requêtes lentes) et Caddy. Applique seulement les réglages sûrs qui réduisent la latence, et mesure avant/après.',
    },
    {
        id: 'memoire',
        nom: 'Mémoire de Claude',
        frequence: '3mois', jour: 28, heure: '04:00',
        modele: 'claude-haiku-5-5', effort: 'low', budget: 0.5,
        consigne: 'Mets à jour ta mémoire à partir des échanges ci-dessous (depuis le dernier passage) : décisions prises, préférences des administrateurs, état du serveur, problèmes connus. Retire ce qui est dépassé. Jamais de secret.',
    },
];

/** Le prochain passage d'une tâche, après `apres` (Date). jour = 1 (lundi) … 7 (dimanche), ou jour du mois (1-28). */
export function prochaine(t, apres = new Date()) {
    const [h, m] = String(t.heure || '03:00').split(':').map(Number);
    const d = new Date(Date.UTC(apres.getUTCFullYear(), apres.getUTCMonth(), apres.getUTCDate(), h || 0, m || 0));
    if (t.frequence === 'mois' || t.frequence === '3mois') {
        d.setUTCDate(Math.min(28, Math.max(1, t.jour || 1)));
        if (d <= apres) d.setUTCMonth(d.getUTCMonth() + 1);
        // Tous les 3 mois : au moins 85 jours après le dernier passage (sinon dans le mois qui vient)
        if (t.frequence === '3mois' && t.derniere?.date) {
            const limite = new Date(new Date(t.derniere.date).getTime() + 85 * 864e5);
            while (d < limite) d.setUTCMonth(d.getUTCMonth() + 1);
        }
        return d;
    }
    const voulu = ((t.jour || 1) % 7); // getUTCDay : 0 = dimanche
    while (d.getUTCDay() !== voulu || d <= apres) d.setUTCDate(d.getUTCDate() + 1);
    // Toutes les deux semaines : au moins 13 jours après le dernier passage
    if (t.frequence === '2semaines' && t.derniere?.date) {
        const limite = new Date(new Date(t.derniere.date).getTime() + 13 * 864e5);
        while (d < limite) d.setUTCDate(d.getUTCDate() + 7);
    }
    return d;
}

export function consigneTache(t, extrait = '') {
    return `${COMMUN}\n\nTâche : ${t.nom}\n${t.consigne}${extrait ? `\n\nÉchanges récents du panneau :\n${extrait}` : ''}`;
}
