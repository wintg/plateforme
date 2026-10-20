<?php
/*
 * Wintg - carrières et lettre d'information WhatsApp (hors racine web).
 *
 * Les postes sont créés dans l'espace interne (wintg.wintg.group › Recrutement) : on lit sa base SQLite.
 * Les candidatures et les numéros de la lettre d'information y sont écrits directement (même serveur,
 * même utilisateur) ; le CV et la lettre vont dans son stockage privé, jamais sous la racine web.
 *
 *   wintg_postes()                  les postes en ligne, avec leur solution et leur pays
 *   wintg_poste($id)                un poste en ligne, ou null
 *   wintg_criteres()                les solutions et les pays (pour trier)
 *   wintg_candidater($poste, …)     contrôle et enregistre une candidature
 *   wintg_abonner($indicatif, $n)   inscrit un numéro WhatsApp
 *   wintg_jeton(), wintg_jeton_ok() le jeton des formulaires (contre les envois d'un autre site)
 *   wintg_rapports()                les rapports annuels publiés (PDF à télécharger)
 */

declare(strict_types=1);

require_once __DIR__ . '/lib.php';

const WINTG_CONTRATS = ['cdi' => 'CDI', 'cdd' => 'CDD', 'stage' => 'Stage', 'alternance' => 'Alternance', 'freelance' => 'Indépendant'];
const WINTG_MODES = ['sur_place' => 'Sur place', 'hybride' => 'Hybride', 'distance' => 'À distance'];
const WINTG_DISPONIBILITES = ['Tout de suite', 'Dans un mois', 'Dans deux à trois mois', 'Plus tard'];
const WINTG_SOURCES = ['Le site de Wintg', 'LinkedIn', 'X (Twitter)', 'WhatsApp', 'Un ami ou un collègue', 'Un événement', 'Autre'];
/** Les indicatifs proposés (pied de page et candidature) : la zone de Wintg d'abord. */
const WINTG_INDICATIFS = [
    '+228' => 'Togo', '+229' => 'Bénin', '+226' => 'Burkina Faso', '+223' => 'Mali', '+221' => 'Sénégal', '+225' => 'Côte d’Ivoire',
    '+227' => 'Niger', '+233' => 'Ghana', '+234' => 'Nigeria', '+237' => 'Cameroun', '+224' => 'Guinée', '+241' => 'Gabon',
    '+243' => 'RD Congo', '+242' => 'Congo', '+33' => 'France', '+32' => 'Belgique', '+41' => 'Suisse', '+1' => 'États-Unis, Canada',
];

/** La base de l'espace interne (lecture et écriture). */
function wintg_espace_pdo(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $base = (string) wintg_config()['espace_base'];
    if (!is_file($base)) {
        throw new RuntimeException('Base de l’espace introuvable.');
    }
    $pdo = new PDO('sqlite:' . $base, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_TIMEOUT => 8]);
    $pdo->exec('PRAGMA busy_timeout = 8000');
    $pdo->exec('PRAGMA foreign_keys = ON');
    return $pdo;
}

function wintg_postes(): array
{
    try {
        $l = wintg_espace_pdo()->query(
            "SELECT o.id, o.titre, o.slug, o.ville, o.contrat, o.mode, o.publiee_at, s.nom AS solution, s.slug AS solution_slug, p.nom AS pays, p.slug AS pays_slug
             FROM offres_emploi o LEFT JOIN recrutement_solutions s ON s.id = o.solution_id LEFT JOIN recrutement_pays p ON p.id = o.pays_id
             WHERE o.statut = 'publiee' ORDER BY o.publiee_at DESC, o.id DESC"
        )->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
    return $l ?: [];
}

function wintg_poste(int $id): ?array
{
    try {
        $q = wintg_espace_pdo()->prepare(
            "SELECT o.*, s.nom AS solution, s.slug AS solution_slug, p.nom AS pays, p.slug AS pays_slug
             FROM offres_emploi o LEFT JOIN recrutement_solutions s ON s.id = o.solution_id LEFT JOIN recrutement_pays p ON p.id = o.pays_id
             WHERE o.id = ? AND o.statut = 'publiee'"
        );
        $q->execute([$id]);
        $o = $q->fetch();
    } catch (Throwable $e) {
        return null;
    }
    return $o ?: null;
}

/** @return array{solutions: list<array>, pays: list<array>} */
function wintg_criteres(): array
{
    try {
        $pdo = wintg_espace_pdo();
        return [
            'solutions' => $pdo->query('SELECT nom, slug FROM recrutement_solutions ORDER BY ordre, nom')->fetchAll(),
            'pays' => $pdo->query('SELECT nom, slug FROM recrutement_pays ORDER BY ordre, nom')->fetchAll(),
        ];
    } catch (Throwable $e) {
        return ['solutions' => [], 'pays' => []];
    }
}

/** Les lignes d'un champ « une par ligne », sans puces ni lignes vides. */
function wintg_lignes(?string $texte): array
{
    $l = [];
    foreach (preg_split('/\R/u', (string) $texte) as $ligne) {
        $ligne = trim(preg_replace('/^[\s\-–—•*·]+/u', '', $ligne));
        if ($ligne !== '') {
            $l[] = $ligne;
        }
    }
    return $l;
}

// ---------- Jeton et limites ----------

/** Une clé propre au serveur, créée au premier usage (jamais dans le dépôt). */
function wintg_cle(): string
{
    $f = __DIR__ . '/cache/.cle-formulaires';
    if (!is_file($f)) {
        @mkdir(dirname($f), 0700, true);
        @file_put_contents($f, bin2hex(random_bytes(32)), LOCK_EX);
        @chmod($f, 0600);
    }
    $c = (string) @file_get_contents($f);
    return $c !== '' ? $c : 'wintg';
}

/** Le jeton glissé dans les formulaires : l'heure + une signature. Valable 6 heures. */
function wintg_jeton(string $quoi): string
{
    $t = (string) time();
    return $t . '.' . substr(hash_hmac('sha256', $quoi . '|' . $t, wintg_cle()), 0, 32);
}

function wintg_jeton_ok(string $quoi, string $jeton): bool
{
    [$t, $sig] = array_pad(explode('.', $jeton, 2), 2, '');
    if (!ctype_digit($t) || time() - (int) $t > 6 * 3600 || time() - (int) $t < 2) {
        return false;
    }
    return hash_equals(substr(hash_hmac('sha256', $quoi . '|' . $t, wintg_cle()), 0, 32), $sig);
}

/** Au plus $max envois par adresse IP sur $fenetre secondes. */
function wintg_limite(string $quoi, int $max, int $fenetre): bool
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0';
    $dossier = __DIR__ . '/cache/limites';
    @mkdir($dossier, 0700, true);
    $f = $dossier . '/' . $quoi . '-' . substr(hash('sha256', $ip), 0, 24);
    $maintenant = time();
    $traces = array_filter(array_map('intval', explode(',', (string) @file_get_contents($f))), fn ($t) => $t > $maintenant - $fenetre);
    if (count($traces) >= $max) {
        return false;
    }
    $traces[] = $maintenant;
    @file_put_contents($f, implode(',', $traces), LOCK_EX);
    return true;
}

/** Un numéro WhatsApp complet (+indicatif et chiffres), ou null. */
function wintg_numero(string $indicatif, string $numero): ?string
{
    $indicatif = preg_replace('/\D/', '', $indicatif);
    $chiffres = preg_replace('/\D/', '', $numero);
    // Le numéro est gardé tel quel (au Bénin, il commence par 01 : on n'enlève pas le zéro).
    if (str_starts_with(trim($numero), '+')) {
        $complet = '+' . $chiffres;
    } elseif (str_starts_with($chiffres, '00')) {
        $complet = '+' . substr($chiffres, 2);
    } elseif ($indicatif !== '' && strlen($indicatif) <= 4) {
        $complet = '+' . ltrim($indicatif, '0') . $chiffres;
    } else {
        return null;
    }
    return preg_match('/^\+[1-9]\d{7,14}$/', $complet) ? $complet : null;
}

// ---------- Lettre d'information ----------

/** @return array{ok: bool, message: string} */
function wintg_abonner(string $indicatif, string $numero): array
{
    $complet = wintg_numero($indicatif, $numero);
    if ($complet === null) {
        return ['ok' => false, 'message' => 'Écrivez l’indicatif de votre pays (par exemple 228) et votre numéro.'];
    }
    if (!wintg_limite('abonnement', 6, 3600)) {
        return ['ok' => false, 'message' => 'Trop d’essais : réessayez dans une heure.'];
    }
    try {
        $q = wintg_espace_pdo()->prepare("INSERT OR IGNORE INTO abonnes_whatsapp (numero, source, created_at, updated_at) VALUES (?, 'wintg.group', datetime('now'), datetime('now'))");
        $q->execute([$complet]);
    } catch (Throwable $e) {
        return ['ok' => false, 'message' => 'L’inscription n’a pas abouti. Réessayez dans un instant.'];
    }
    return ['ok' => true, 'message' => 'C’est noté : nos nouvelles vous arriveront sur WhatsApp, au ' . $complet . '.'];
}

// ---------- Candidature ----------

/** Une pièce jointe contrôlée (PDF, Word ; 8 Mo) : [chemin temporaire, extension, nom d'origine] ou un message d'erreur. */
function wintg_piece(?array $f, bool $obligatoire, string $nom, bool $presentation = false)
{
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return $obligatoire ? 'Ajoutez votre ' . $nom . '.' : null;
    }
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
        return 'Votre ' . $nom . ' n’a pas pu être envoyé. Réessayez.';
    }
    if ($f['size'] > 8 * 1024 * 1024) {
        return 'Votre ' . $nom . ' dépasse 8 Mo.';
    }
    $types = [
        'application/pdf' => 'pdf',
        'application/msword' => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.oasis.opendocument.text' => 'odt',
    ];
    if ($presentation) {
        $types['application/vnd.openxmlformats-officedocument.presentationml.presentation'] = 'pptx';
        $types['application/vnd.ms-powerpoint'] = 'ppt';
    }
    $type = (string) (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    // Certains .docx sont vus comme des archives ZIP : on se fie alors à l'extension.
    $ext = strtolower(pathinfo((string) $f['name'], PATHINFO_EXTENSION));
    if (!isset($types[$type]) && !($type === 'application/zip' && in_array($ext, $presentation ? ['docx', 'odt', 'pptx'] : ['docx', 'odt'], true))) {
        return 'Votre ' . $nom . ' doit être un PDF' . ($presentation ? ', un document Word ou une présentation PowerPoint.' : ' ou un document Word.');
    }
    return [$f['tmp_name'], $types[$type] ?? $ext, mb_substr(basename((string) $f['name']), 0, 180)];
}

/**
 * Contrôle et enregistre une candidature.
 * @return array{ok: bool, erreurs: array<string,string>}
 */
function wintg_candidater(array $poste, array $d, array $fichiers): array
{
    $e = [];
    $t = fn ($k, $max) => trim(mb_substr((string) ($d[$k] ?? ''), 0, $max));
    $v = [
        'prenom' => $t('prenom', 80), 'nom' => $t('nom', 80), 'email' => $t('email', 190),
        'residence' => $t('residence', 120), 'linkedin' => $t('linkedin', 300), 'profils' => $t('profils', 1000),
        'motivation' => $t('motivation', 3000), 'raison_etre' => $t('raison_etre', 3000), 'amenagements' => $t('amenagements', 2000),
        'autorisation' => $t('autorisation', 3), 'disponibilite' => $t('disponibilite', 40), 'source' => $t('source', 60),
    ];
    if ($v['prenom'] === '') $e['prenom'] = 'Indiquez votre prénom.';
    if ($v['nom'] === '') $e['nom'] = 'Indiquez votre nom.';
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $e['email'] = 'Cette adresse e-mail ne semble pas valide.';
    $whatsapp = wintg_numero((string) ($d['indicatif'] ?? ''), (string) ($d['whatsapp'] ?? ''));
    if ($whatsapp === null) $e['whatsapp'] = 'Écrivez l’indicatif de votre pays (par exemple 228) et votre numéro WhatsApp.';
    if ($v['residence'] === '') $e['residence'] = 'Dites-nous où vous vivez.';
    if ($v['linkedin'] !== '' && !preg_match('#^https?://([a-z]{2,3}\.)?linkedin\.com/#i', $v['linkedin'])) $e['linkedin'] = 'Collez l’adresse de votre profil LinkedIn (https://www.linkedin.com/in/…).';
    if (mb_strlen($v['motivation']) < 30) $e['motivation'] = 'Quelques phrases, s’il vous plaît (30 caractères au moins).';
    if (mb_strlen($v['raison_etre']) < 30) $e['raison_etre'] = 'Quelques phrases, s’il vous plaît (30 caractères au moins).';
    if (!in_array($v['autorisation'], ['oui', 'non'], true)) $e['autorisation'] = 'Répondez par oui ou par non.';
    if (!in_array($v['disponibilite'], WINTG_DISPONIBILITES, true)) $e['disponibilite'] = 'Choisissez votre disponibilité.';
    if ($v['source'] !== '' && !in_array($v['source'], WINTG_SOURCES, true)) $v['source'] = '';
    // « Autre » : la précision du candidat est gardée avec (« Autre : … »).
    $autre = trim(mb_substr((string) ($d['source_autre'] ?? ''), 0, 50));
    if ($v['source'] === 'Autre' && $autre !== '') $v['source'] = 'Autre : ' . $autre;
    if (empty($d['accord'])) $e['accord'] = 'Cochez la case pour que nous puissions étudier votre candidature.';
    $cv = wintg_piece($fichiers['cv'] ?? null, true, 'CV');
    $lettre = wintg_piece($fichiers['lettre'] ?? null, false, 'lettre de motivation');
    if (is_string($cv)) $e['cv'] = $cv;
    if (is_string($lettre)) $e['lettre'] = $lettre;
    if ($e) {
        return ['ok' => false, 'erreurs' => $e];
    }
    if (!wintg_limite('candidature', 5, 3600)) {
        return ['ok' => false, 'erreurs' => ['general' => 'Trop de candidatures envoyées d’ici : réessayez dans une heure.']];
    }

    // Les pièces : stockage privé de l'espace, candidatures/AAAA/MM/<aléatoire>.<ext>
    $prive = rtrim((string) wintg_config()['espace_prive'], '/\\');
    $relatif = 'candidatures/' . date('Y/m');
    if (!is_dir($prive . '/' . $relatif) && !@mkdir($prive . '/' . $relatif, 0750, true)) {
        return ['ok' => false, 'erreurs' => ['general' => 'L’envoi n’a pas abouti. Réessayez dans un instant.']];
    }
    $ranger = function (array $p) use ($prive, $relatif): ?string {
        $chemin = $relatif . '/' . bin2hex(random_bytes(16)) . '.' . $p[1];
        return move_uploaded_file($p[0], $prive . '/' . $chemin) ? $chemin : null;
    };
    $cheminCv = $ranger($cv);
    $cheminLettre = is_array($lettre) ? $ranger($lettre) : null;
    if ($cheminCv === null || (is_array($lettre) && $cheminLettre === null)) {
        return ['ok' => false, 'erreurs' => ['general' => 'L’envoi des pièces n’a pas abouti. Réessayez.']];
    }

    try {
        $q = wintg_espace_pdo()->prepare(
            "INSERT INTO candidatures (offre_id, offre_titre, prenom, nom, email, whatsapp, residence, linkedin, profils, motivation, raison_etre,
                autorisation, disponibilite, source, amenagements, cv, cv_nom, lettre, lettre_nom, statut, ip, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'nouvelle', ?, datetime('now'), datetime('now'))"
        );
        $q->execute([
            (int) $poste['id'], (string) $poste['titre'], $v['prenom'], $v['nom'], $v['email'], $whatsapp, $v['residence'],
            $v['linkedin'] ?: null, $v['profils'] ?: null, $v['motivation'], $v['raison_etre'], $v['autorisation'], $v['disponibilite'],
            $v['source'] ?: null, $v['amenagements'] ?: null, $cheminCv, $cv[2], $cheminLettre, is_array($lettre) ? $lettre[2] : null,
            $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    } catch (Throwable $ex) {
        @unlink($prive . '/' . $cheminCv);
        if ($cheminLettre) @unlink($prive . '/' . $cheminLettre);
        return ['ok' => false, 'erreurs' => ['general' => 'L’envoi n’a pas abouti. Réessayez dans un instant.']];
    }
    return ['ok' => true, 'erreurs' => []];
}

// ---------- Rapports annuels (publiés depuis l'espace › Rapports annuels) ----------

/** @return list<array{annee: int, taille: int, publie_at: string}> */
function wintg_rapports(): array
{
    try {
        return wintg_espace_pdo()->query("SELECT annee, taille, publie_at FROM rapports_annuels WHERE statut = 'publie' ORDER BY annee DESC")->fetchAll() ?: [];
    } catch (Throwable $e) {
        return [];
    }
}

/** Le chemin du PDF d'un rapport publié, ou null. */
function wintg_rapport_fichier(int $annee): ?string
{
    try {
        $q = wintg_espace_pdo()->prepare("SELECT fichier FROM rapports_annuels WHERE annee = ? AND statut = 'publie'");
        $q->execute([$annee]);
        $f = $q->fetchColumn();
    } catch (Throwable $e) {
        return null;
    }
    if (!$f || str_contains((string) $f, '..')) {
        return null;
    }
    $chemin = rtrim((string) wintg_config()['espace_prive'], '/\\') . '/' . $f;
    return is_file($chemin) ? $chemin : null;
}

// ---------- Subventions (wintg.group/programmes/subventions) ----------

const WINTG_SECTEURS = ['Agriculture et alimentation', 'Éducation', 'Santé', 'Finance et paiement', 'Commerce', 'Énergie', 'Transport et logistique', 'Environnement', 'Culture et médias', 'Services aux entreprises', 'Autre'];
const WINTG_STADES = ['Une idée', 'Un prototype', 'Des premiers clients', 'En croissance'];

/**
 * Contrôle et enregistre une demande de subvention (dans l'espace interne : table demandes_subvention).
 * @return array{ok: bool, erreurs: array<string,string>}
 */
function wintg_demander_subvention(array $d, array $fichiers): array
{
    if (!wintg_programme_ouvert()) {
        return ['ok' => false, 'erreurs' => ['general' => 'Les demandes ouvriront le 1er janvier 2032.']];
    }
    $e = [];
    $t = fn ($k, $max) => trim(mb_substr((string) ($d[$k] ?? ''), 0, $max));
    $v = [];
    foreach (['prenom' => 80, 'nom' => 80, 'email' => 190, 'lieu' => 120, 'role' => 120, 'projet' => 160, 'secteur' => 80, 'secteur_autre' => 60,
        'stade' => 40, 'montant' => 40, 'societe' => 3, 'capital' => 3, 'lien' => 300] as $k => $max) {
        $v[$k] = $t($k, $max);
    }
    foreach (['equipe', 'probleme', 'solution', 'cible', 'difference', 'modele', 'resultats', 'utilisation', 'financements'] as $k) {
        $v[$k] = $t($k, 4000);
    }
    $obligatoires = ['prenom' => 'Indiquez votre prénom.', 'nom' => 'Indiquez votre nom.', 'lieu' => 'Dites-nous où vous êtes.', 'role' => 'Précisez votre rôle dans le projet.',
        'projet' => 'Donnez le nom du projet.', 'montant' => 'Indiquez le montant demandé.'];
    foreach ($obligatoires as $k => $m) {
        if ($v[$k] === '') $e[$k] = $m;
    }
    foreach (['equipe', 'probleme', 'solution', 'cible', 'difference', 'modele', 'utilisation'] as $k) {
        if (mb_strlen($v[$k]) < 30) $e[$k] = 'Quelques phrases, s’il vous plaît (30 caractères au moins).';
    }
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $e['email'] = 'Cette adresse e-mail ne semble pas valide.';
    $whatsapp = wintg_numero((string) ($d['indicatif'] ?? ''), (string) ($d['whatsapp'] ?? ''));
    if ($whatsapp === null) $e['whatsapp'] = 'Écrivez l’indicatif de votre pays (par exemple 228) et votre numéro WhatsApp.';
    if (!in_array($v['secteur'], WINTG_SECTEURS, true)) $e['secteur'] = 'Choisissez le secteur du projet.';
    if (!in_array($v['stade'], WINTG_STADES, true)) $e['stade'] = 'Choisissez où en est le projet.';
    if (!in_array($v['societe'], ['oui', 'non'], true)) $e['societe'] = 'Répondez par oui ou par non.';
    if (!in_array($v['capital'], ['oui', 'non'], true)) $e['capital'] = 'Répondez par oui ou par non.';
    if ($v['lien'] !== '' && !preg_match('#^https?://#i', $v['lien'])) $e['lien'] = 'Le lien doit commencer par https://';
    if (empty($d['accord'])) $e['accord'] = 'Cochez la case pour envoyer votre projet.';
    $document = wintg_piece($fichiers['document'] ?? null, false, 'document', true);
    if (is_string($document)) $e['document'] = $document;
    if ($e) {
        return ['ok' => false, 'erreurs' => $e];
    }
    if (!wintg_limite('subvention', 3, 3600)) {
        return ['ok' => false, 'erreurs' => ['general' => 'Trop de demandes envoyées d’ici : réessayez dans une heure.']];
    }

    $chemin = null;
    if (is_array($document)) {
        $prive = rtrim((string) wintg_config()['espace_prive'], '/\\');
        $relatif = 'subventions/' . date('Y/m');
        if (!is_dir($prive . '/' . $relatif) && !@mkdir($prive . '/' . $relatif, 0750, true)) {
            return ['ok' => false, 'erreurs' => ['general' => 'L’envoi n’a pas abouti. Réessayez dans un instant.']];
        }
        $chemin = $relatif . '/' . bin2hex(random_bytes(16)) . '.' . $document[1];
        if (!move_uploaded_file($document[0], $prive . '/' . $chemin)) {
            return ['ok' => false, 'erreurs' => ['general' => 'L’envoi du document n’a pas abouti. Réessayez.']];
        }
    }
    $secteur = $v['secteur'] === 'Autre' && $v['secteur_autre'] !== '' ? 'Autre : ' . $v['secteur_autre'] : $v['secteur'];
    // Les réponses, dans l'ordre du formulaire, pour la fiche de l'espace.
    $details = [
        ['Votre rôle dans le projet', $v['role']],
        ['L’équipe', $v['equipe']],
        ['Le problème résolu', $v['probleme']],
        ['La solution', $v['solution']],
        ['Pour qui', $v['cible']],
        ['Ce qui le distingue', $v['difference']],
        ['Le modèle économique', $v['modele']],
        ['Les résultats déjà obtenus', $v['resultats']],
        ['L’utilisation des fonds', $v['utilisation']],
        ['Les financements déjà obtenus', $v['financements']],
        ['La société est-elle créée ?', $v['societe'] === 'oui' ? 'Oui' : 'Non'],
        ['Prêt à ouvrir le capital à Wintg ?', $v['capital'] === 'oui' ? 'Oui' : 'Non'],
        ['Lien (site, démo, vidéo)', $v['lien']],
    ];
    try {
        $q = wintg_espace_pdo()->prepare(
            "INSERT INTO demandes_subvention (prenom, nom, email, whatsapp, lieu, projet, secteur, stade, montant, details, document, document_nom, statut, ip, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'nouvelle', ?, datetime('now'), datetime('now'))"
        );
        $q->execute([$v['prenom'], $v['nom'], $v['email'], $whatsapp, $v['lieu'], $v['projet'], $secteur, $v['stade'], $v['montant'],
            json_encode($details, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE), $chemin, is_array($document) ? $document[2] : null, $_SERVER['REMOTE_ADDR'] ?? null]);
    } catch (Throwable $ex) {
        if ($chemin) @unlink(rtrim((string) wintg_config()['espace_prive'], '/\\') . '/' . $chemin);
        return ['ok' => false, 'erreurs' => ['general' => 'L’envoi n’a pas abouti. Réessayez dans un instant.']];
    }
    return ['ok' => true, 'erreurs' => []];
}

// ---------- Ouverture des programmes ----------

/** Les programmes Subventions et Étudiants n'acceptent les demandes qu'à partir du 1er janvier 2032 (heure de Lomé). */
const WINTG_OUVERTURE_PROGRAMMES = '2032-01-01';

function wintg_programme_ouvert(): bool
{
    return gmdate('Y-m-d') >= WINTG_OUVERTURE_PROGRAMMES;
}

// ---------- Programme Étudiants (wintg.group/programmes/etudiants) ----------

const WINTG_SOUHAITS_ETUDIANTS = [
    'club' => 'Créer et animer un club sur mon campus',
    'ateliers' => 'Organiser des ateliers techniques',
    'hackathon' => 'Organiser un hackathon ou une soirée de démonstration',
    'reduction' => 'Recevoir des codes de réduction',
    'allocation' => 'Demander l’allocation annuelle',
];
const WINTG_APPUIS = ['Oui', 'C’est en discussion', 'Pas encore'];

/** La carte d'étudiant : un PDF ou une photo (JPG, PNG, WebP), 8 Mo au plus. */
function wintg_piece_carte(?array $f)
{
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return 'Ajoutez votre carte d’étudiant (une photo ou un PDF).';
    }
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
        return 'Votre carte n’a pas pu être envoyée. Réessayez.';
    }
    if ($f['size'] > 8 * 1024 * 1024) {
        return 'Votre carte dépasse 8 Mo.';
    }
    $types = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $type = (string) (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!isset($types[$type])) {
        return 'Votre carte doit être une photo (JPG, PNG) ou un PDF.';
    }
    return [$f['tmp_name'], $types[$type], mb_substr(basename((string) $f['name']), 0, 180)];
}

/**
 * Contrôle et enregistre une demande du programme Étudiants (table demandes_etudiants de l'espace).
 * @return array{ok: bool, erreurs: array<string,string>}
 */
function wintg_demander_etudiant(array $d, array $fichiers): array
{
    if (!wintg_programme_ouvert()) {
        return ['ok' => false, 'erreurs' => ['general' => 'Les demandes ouvriront le 1er janvier 2032.']];
    }
    $e = [];
    $t = fn ($k, $max) => trim(mb_substr((string) ($d[$k] ?? ''), 0, $max));
    $v = [];
    foreach (['prenom' => 80, 'nom' => 80, 'email' => 190, 'lieu' => 120, 'etablissement' => 160, 'niveau' => 120, 'club' => 120, 'appui' => 40, 'lien' => 300] as $k => $max) {
        $v[$k] = $t($k, $max);
    }
    foreach (['equipe', 'plan', 'motivation', 'realisations', 'allocation_usage'] as $k) {
        $v[$k] = $t($k, 4000);
    }
    $souhaits = array_values(array_intersect(array_keys(WINTG_SOUHAITS_ETUDIANTS), (array) ($d['souhaits'] ?? [])));
    foreach (['prenom' => 'Indiquez votre prénom.', 'nom' => 'Indiquez votre nom.', 'lieu' => 'Dites-nous où vous êtes.',
        'etablissement' => 'Indiquez votre université ou votre lycée.', 'niveau' => 'Indiquez votre filière et votre niveau.'] as $k => $m) {
        if ($v[$k] === '') $e[$k] = $m;
    }
    foreach (['equipe', 'plan', 'motivation'] as $k) {
        if (mb_strlen($v[$k]) < 30) $e[$k] = 'Quelques phrases, s’il vous plaît (30 caractères au moins).';
    }
    if (in_array('allocation', $souhaits, true) && mb_strlen($v['allocation_usage']) < 30) {
        $e['allocation_usage'] = 'Dites-nous comment vous utiliseriez l’allocation (30 caractères au moins).';
    }
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $e['email'] = 'Cette adresse e-mail ne semble pas valide.';
    $whatsapp = wintg_numero((string) ($d['indicatif'] ?? ''), (string) ($d['whatsapp'] ?? ''));
    if ($whatsapp === null) $e['whatsapp'] = 'Écrivez l’indicatif de votre pays (par exemple 228) et votre numéro WhatsApp.';
    if (!$souhaits) $e['souhaits'] = 'Choisissez au moins une chose.';
    if (!in_array($v['appui'], WINTG_APPUIS, true)) $e['appui'] = 'Choisissez une réponse.';
    if ($v['lien'] !== '' && !preg_match('#^https?://#i', $v['lien'])) $e['lien'] = 'Le lien doit commencer par https://';
    if (empty($d['accord'])) $e['accord'] = 'Cochez la case pour envoyer votre demande.';
    $carte = wintg_piece_carte($fichiers['carte'] ?? null);
    if (is_string($carte)) $e['carte'] = $carte;
    if ($e) {
        return ['ok' => false, 'erreurs' => $e];
    }
    if (!wintg_limite('etudiant', 3, 3600)) {
        return ['ok' => false, 'erreurs' => ['general' => 'Trop de demandes envoyées d’ici : réessayez dans une heure.']];
    }
    $prive = rtrim((string) wintg_config()['espace_prive'], '/\\');
    $relatif = 'etudiants/' . date('Y/m');
    if (!is_dir($prive . '/' . $relatif) && !@mkdir($prive . '/' . $relatif, 0750, true)) {
        return ['ok' => false, 'erreurs' => ['general' => 'L’envoi n’a pas abouti. Réessayez dans un instant.']];
    }
    $chemin = $relatif . '/' . bin2hex(random_bytes(16)) . '.' . $carte[1];
    if (!move_uploaded_file($carte[0], $prive . '/' . $chemin)) {
        return ['ok' => false, 'erreurs' => ['general' => 'L’envoi de la carte n’a pas abouti. Réessayez.']];
    }
    $details = [
        ['Ce qu’il souhaite faire', implode("\n", array_map(fn ($k) => '• ' . WINTG_SOUHAITS_ETUDIANTS[$k], $souhaits))],
        ['Le nom du club', $v['club']],
        ['L’équipe', $v['equipe']],
        ['Ce qu’il veut organiser cette année', $v['plan']],
        ['Pourquoi lui ou elle', $v['motivation']],
        ['Ses réalisations', $v['realisations']],
        ['L’appui de l’établissement', $v['appui']],
        ['L’utilisation de l’allocation', $v['allocation_usage']],
        ['Lien (GitHub, portfolio…)', $v['lien']],
    ];
    $resume = implode(', ', array_map(fn ($k) => ['club' => 'club', 'ateliers' => 'ateliers', 'hackathon' => 'hackathon', 'reduction' => 'réductions', 'allocation' => 'allocation'][$k], $souhaits));
    try {
        $q = wintg_espace_pdo()->prepare(
            "INSERT INTO demandes_etudiants (prenom, nom, email, whatsapp, lieu, etablissement, niveau, souhaits, details, document, document_nom, statut, ip, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'nouvelle', ?, datetime('now'), datetime('now'))"
        );
        $q->execute([$v['prenom'], $v['nom'], $v['email'], $whatsapp, $v['lieu'], $v['etablissement'], $v['niveau'], mb_substr($resume, 0, 400),
            json_encode($details, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE), $chemin, $carte[2], $_SERVER['REMOTE_ADDR'] ?? null]);
    } catch (Throwable $ex) {
        @unlink($prive . '/' . $chemin);
        return ['ok' => false, 'erreurs' => ['general' => 'L’envoi n’a pas abouti. Réessayez dans un instant.']];
    }
    return ['ok' => true, 'erreurs' => []];
}

// ---------- Exercer ses droits sur ses données (wintg.group/confidentialite#vos-droits) ----------

const WINTG_TYPES_DROITS = [
    'acces' => 'Savoir quelles données vous avez sur moi',
    'rectification' => 'Corriger mes données',
    'suppression' => 'Supprimer mes données',
    'opposition' => 'M’opposer à un traitement',
    'desabonnement' => 'Ne plus recevoir vos nouvelles sur WhatsApp',
];

/**
 * Enregistre une demande d'exercice des droits (table demandes_donnees de l'espace, traitée sous un mois).
 * Le désabonnement de la lettre WhatsApp est immédiat : le numéro est retiré tout de suite.
 * @return array{ok: bool, message: string, erreurs: array<string,string>}
 */
function wintg_demande_donnees(array $d): array
{
    $e = [];
    $type = (string) ($d['type'] ?? '');
    $nom = trim(mb_substr((string) ($d['nom'] ?? ''), 0, 160));
    $email = trim(mb_substr((string) ($d['email'] ?? ''), 0, 190));
    $message = trim(mb_substr((string) ($d['message'] ?? ''), 0, 4000));
    $chiffres = preg_replace('/\D/', '', (string) ($d['whatsapp'] ?? ''));
    $whatsapp = $chiffres !== '' ? wintg_numero((string) ($d['indicatif'] ?? ''), (string) ($d['whatsapp'] ?? '')) : null;
    if (!isset(WINTG_TYPES_DROITS[$type])) $e['type'] = 'Choisissez ce que vous souhaitez faire.';
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $e['email'] = 'Cette adresse e-mail ne semble pas valide.';
    if ($chiffres !== '' && $whatsapp === null) $e['whatsapp'] = 'Écrivez l’indicatif de votre pays (par exemple 228) et votre numéro.';
    if ($email === '' && $whatsapp === null) $e['email'] = 'Indiquez votre e-mail ou votre numéro WhatsApp, pour que nous puissions vous retrouver et vous répondre.';
    if ($type === 'desabonnement' && $whatsapp === null) $e['whatsapp'] = 'Indiquez le numéro WhatsApp à retirer.';
    if (empty($d['certifie'])) $e['certifie'] = 'Cochez la case pour envoyer votre demande.';
    if ($e) {
        return ['ok' => false, 'message' => '', 'erreurs' => $e];
    }
    if (!wintg_limite('droits', 5, 3600)) {
        return ['ok' => false, 'message' => '', 'erreurs' => ['general' => 'Trop de demandes envoyées d’ici : réessayez dans une heure.']];
    }
    try {
        $pdo = wintg_espace_pdo();
        $statut = 'nouvelle';
        $reponse = null;
        if ($type === 'desabonnement') {
            $q = $pdo->prepare('DELETE FROM abonnes_whatsapp WHERE numero = ?');
            $q->execute([$whatsapp]);
            $statut = 'traitee';
            $reponse = 'Désabonnement automatique depuis le site (' . $q->rowCount() . ' numéro retiré).';
        }
        $q = $pdo->prepare("INSERT INTO demandes_donnees (type, nom, email, whatsapp, message, statut, reponse, traitee_at, ip, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, datetime('now'), datetime('now'))");
        $q->execute([$type, $nom ?: null, $email ?: null, $whatsapp, $message ?: null, $statut, $reponse, $statut === 'traitee' ? gmdate('Y-m-d H:i:s') : null, $_SERVER['REMOTE_ADDR'] ?? null]);
    } catch (Throwable $ex) {
        return ['ok' => false, 'message' => '', 'erreurs' => ['general' => 'L’envoi n’a pas abouti. Réessayez dans un instant, ou écrivez-nous à contact@wintg.group.']];
    }
    return ['ok' => true, 'erreurs' => [], 'message' => $type === 'desabonnement'
        ? 'C’est fait : le numéro ' . $whatsapp . ' ne recevra plus nos nouvelles.'
        : 'Votre demande est bien arrivée. Nous vous répondons sous un mois au plus, après avoir vérifié qu’elle vient bien de vous.'];
}
