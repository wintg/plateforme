<?php
/*
 * Wintg - fonctions du serveur de la vitrine (hors racine web).
 *
 *   wintg_config()            la configuration (config.php fusionnée aux valeurs par défaut)
 *   wintg_partenaires()       la liste publique des logos partenaires
 *   wintg_logo_fichier($i)    le chemin local du i-ème logo, ou null
 *   wintg_h($texte)           échappement HTML
 *
 * Les logos viennent de l'espace interne de Wintg (wintg.wintg.group › Partenaires, géré par les
 * administrateurs) : table partenaires de sa base SQLite, fichiers dans son stockage public
 * ('source' => 'espace'). L'ancienne source (bandeau « Ils nous font confiance » de Tchin) reste
 * possible avec 'source' => 'tchin'. La liste est gardée en cache 5 minutes ;
 * si la base ne répond pas, on sert le dernier cache, même périmé.
 */

declare(strict_types=1);

const WINTG_PREFIXE_URL = 'https://tchin.tech/storage/';
const WINTG_PREFIXE_DEV = 'https://tchin.tech/storage/confiance/';
const WINTG_EXTENSIONS = ['png', 'jpg', 'jpeg', 'webp', 'gif'];

/** La configuration, lue une seule fois par requête. */
function wintg_config(): array
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }
    $defaut = [
        'dev' => false,
        'db_hote' => '127.0.0.1',
        'db_base' => 'admin_tchin',
        'db_utilisateur' => '',
        'db_mot_de_passe' => '',
        'stockage_tchin' => '/home/admin/domains/tchin.tech/tchin_app/storage/app/public',
        'exclure' => ['RDR8kwg6LvEGJjTwO9DZJpc7Cx2lb2ZeCRdN1oKw.png'],
        'cache_secondes' => 300,
        // La source des logos : 'espace' (page Partenaires de l'espace interne) ou 'tchin'.
        'source' => 'espace',
        'espace_base' => '/home/admin/domains/wintg.group/intranet_app/database/database.sqlite',
        'espace_stockage' => '/home/admin/domains/wintg.group/intranet_app/storage/app/public',
        // Le stockage privé de l'espace : les CV et lettres des candidatures (jamais sous la racine web).
        'espace_prive' => '/home/admin/domains/wintg.group/intranet_app/storage/app/private',
        // L'hôtesse vocale (Gemini Live) : la clé reste ici, jamais dans le navigateur.
        'gemini_cle' => '',
        'gemini_modele' => '',
        'gemini_voix' => 'Kore',
    ];
    $lu = [];
    $fichier = __DIR__ . '/config.php';
    if (is_file($fichier)) {
        $lu = require $fichier;
        if (!is_array($lu)) {
            $lu = [];
        }
    }
    $config = array_merge($defaut, $lu);
    $config['dev'] = (bool) $config['dev'];
    $config['exclure'] = array_values(array_filter(array_map('strval', (array) $config['exclure'])));
    $config['cache_secondes'] = max(0, (int) $config['cache_secondes']);
    $config['source'] = $config['source'] === 'tchin' ? 'tchin' : 'espace';
    return $config;
}

/** Échappe un texte pour le HTML. */
function wintg_h(?string $texte): string
{
    return htmlspecialchars((string) $texte, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * La liste publique : [['nom', 'src', 'largeur', 'hauteur'], …] dans l'ordre de Tchin.
 */
function wintg_partenaires(): array
{
    $liste = [];
    foreach (wintg_logos_internes() as $i => $logo) {
        $liste[] = [
            'nom' => $logo['nom'],
            'src' => '/partenaires/logo/' . $i . '?v=' . $logo['v'],
            'largeur' => $logo['largeur'],
            'hauteur' => $logo['hauteur'],
        ];
    }
    return $liste;
}

/** Le chemin local du i-ème logo de la liste filtrée, ou null. */
function wintg_logo_fichier(int $i): ?string
{
    if ($i < 0) {
        return null;
    }
    $logos = wintg_logos_internes();
    if (!isset($logos[$i])) {
        return null;
    }
    // On revérifie le fichier : le cache a pu être écrit avant une suppression.
    $chemin = $logos[$i]['chemin'];
    $racine = wintg_racine_logos();
    if ($racine === null || !wintg_sous_dossier($chemin, $racine) || !is_file($chemin) || !is_readable($chemin)) {
        return null;
    }
    return $chemin;
}

/* ------------------------------------------------------------------ */
/* Fonctionnement interne                                              */
/* ------------------------------------------------------------------ */

/**
 * La liste complète (avec chemins locaux), depuis le cache ou la source.
 * Une fois par requête.
 */
function wintg_logos_internes(): array
{
    static $memo = null;
    if ($memo !== null) {
        return $memo;
    }
    $config = wintg_config();
    $cache = wintg_cache_lire();

    if ($cache !== null && (time() - $cache['genere']) < $config['cache_secondes']) {
        return $memo = $cache['logos'];
    }

    $entrees = wintg_entrees_source();
    if ($entrees === null) {
        // Source injoignable : le dernier cache, même périmé, sinon rien.
        // On le réécrit pour ne retenter la base qu'une minute plus tard,
        // au lieu de faire attendre chaque visiteur.
        $logos = $cache !== null ? $cache['logos'] : [];
        wintg_cache_ecrire($logos, time() - $config['cache_secondes'] + 60);
        return $memo = $logos;
    }

    $complet = true;
    $logos = wintg_construire($entrees, $complet);
    // En développement, un téléchargement manqué ne doit pas figer la liste 5 minutes.
    if ($complet) {
        wintg_cache_ecrire($logos);
    }
    return $memo = $logos;
}

/**
 * Les entrées brutes de trust_logos : tableau (éventuellement vide),
 * ou null si la source est injoignable.
 */
function wintg_entrees_source(): ?array
{
    $config = wintg_config();

    if ($config['dev']) {
        $brut = @file_get_contents(__DIR__ . '/dev/trust_logos.json');
        return $brut === false ? null : wintg_decoder($brut);
    }

    if ($config['source'] === 'espace') {
        return wintg_entrees_espace();
    }

    if (!extension_loaded('pdo_mysql')) {
        return null;
    }
    try {
        $dsn = 'mysql:host=' . $config['db_hote'] . ';dbname=' . $config['db_base'] . ';charset=utf8mb4';
        $pdo = new PDO($dsn, (string) $config['db_utilisateur'], (string) $config['db_mot_de_passe'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 3,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        if (!empty($config['db_vue'])) {
            // En production : une vue qui ne montre QUE la ligne trust_logos
            // (l'utilisateur n'a aucun droit sur la table settings, qui porte des clés secrètes).
            $vue = preg_replace('/[^A-Za-z0-9_]/', '', (string) $config['db_vue']);
            $requete = $pdo->query('SELECT `value` FROM `' . $vue . '` LIMIT 1');
        } else {
            $requete = $pdo->prepare('SELECT `value` FROM `settings` WHERE `key` = ? LIMIT 1');
            $requete->execute(['trust_logos']);
        }
        $valeur = $requete->fetchColumn();
    } catch (Throwable $e) {
        return null;
    }
    // Ligne absente ou valeur vide : aucun logo (ce n'est pas une panne).
    return ($valeur === false || $valeur === null) ? [] : wintg_decoder((string) $valeur);
}

/**
 * Les partenaires visibles de l'espace interne (base SQLite, lecture seule) :
 * [['fichier' => 'partenaires/x.webp', 'nom' => '…'], …] dans l'ordre choisi, ou null si la base ne répond pas.
 */
function wintg_entrees_espace(): ?array
{
    $config = wintg_config();
    if (!extension_loaded('pdo_sqlite') || !is_readable((string) $config['espace_base'])) {
        return null;
    }
    try {
        $pdo = new PDO('sqlite:' . $config['espace_base'], null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 3,
        ]);
        $requete = $pdo->query('SELECT nom, logo FROM partenaires WHERE visible = 1 ORDER BY ordre, id');
        $entrees = [];
        foreach ($requete->fetchAll(PDO::FETCH_ASSOC) as $ligne) {
            $entrees[] = ['fichier' => (string) $ligne['logo'], 'nom' => trim((string) $ligne['nom'])];
        }
        return $entrees;
    } catch (Throwable $e) {
        return null;
    }
}

/** Décode la valeur JSON ; vide ou abîmée → []. */
function wintg_decoder(string $brut): array
{
    $brut = trim($brut);
    if ($brut === '') {
        return [];
    }
    try {
        $donnees = json_decode($brut, true, 16, JSON_THROW_ON_ERROR);
    } catch (Throwable $e) {
        return [];
    }
    if (!is_array($donnees)) {
        return [];
    }
    $entrees = [];
    foreach ($donnees as $ligne) {
        // Tolère aussi une simple liste d'URL.
        if (is_string($ligne)) {
            $ligne = ['url' => $ligne, 'nom' => ''];
        }
        if (!is_array($ligne) || !isset($ligne['url']) || !is_string($ligne['url'])) {
            continue;
        }
        $nom = isset($ligne['nom']) && is_scalar($ligne['nom']) ? trim((string) $ligne['nom']) : '';
        $entrees[] = ['url' => trim($ligne['url']), 'nom' => $nom];
    }
    return $entrees;
}

/**
 * Transforme les entrées en logos servables : chemin vérifié, dimensions, version.
 * $complet passe à false si un fichier n'a pas pu être obtenu (développement).
 */
function wintg_construire(array $entrees, bool &$complet): array
{
    $config = wintg_config();
    $exclus = array_map('strtolower', $config['exclure']);
    $logos = [];

    foreach ($entrees as $entree) {
        if (isset($entree['fichier'])) {
            $chemin = wintg_chemin_espace($entree['fichier']);
        } else {
            $chemin = $config['dev']
                ? wintg_chemin_dev($entree['url'], $complet)
                : wintg_chemin_production($entree['url']);
        }
        if ($chemin === null) {
            continue;
        }
        $base = strtolower(basename($chemin));
        if (in_array($base, $exclus, true)) {
            continue;
        }
        $taille = @getimagesize($chemin);
        if ($taille === false || empty($taille[0]) || empty($taille[1])) {
            continue;
        }
        $empreinte = @sha1_file($chemin);
        $version = $empreinte !== false ? substr($empreinte, 0, 8) : substr(sha1((string) @filemtime($chemin)), 0, 8);

        $nom = $entree['nom'];
        if (function_exists('mb_substr')) {
            $nom = mb_substr($nom, 0, 120, 'UTF-8');
        }
        $logos[] = [
            'nom' => $nom,
            'chemin' => $chemin,
            'largeur' => (int) $taille[0],
            'hauteur' => (int) $taille[1],
            'v' => $version,
        ];
    }
    return $logos;
}

/** Le dossier où se trouvent les logos (production : stockage Tchin ; dev : cache local). */
function wintg_racine_logos(): ?string
{
    $config = wintg_config();
    if ($config['dev']) {
        $dossier = __DIR__ . '/cache/logos';
        if (!is_dir($dossier)) {
            @mkdir($dossier, 0755, true);
        }
    } elseif ($config['source'] === 'espace') {
        $dossier = (string) $config['espace_stockage'];
    } else {
        $dossier = (string) $config['stockage_tchin'];
    }
    $reel = realpath($dossier);
    return ($reel !== false && is_dir($reel)) ? $reel : null;
}

/** Vrai si $chemin (déjà résolu) est strictement sous $racine (déjà résolue). */
function wintg_sous_dossier(string $chemin, string $racine): bool
{
    $racine = rtrim($racine, '/\\') . DIRECTORY_SEPARATOR;
    if (DIRECTORY_SEPARATOR === '\\') {
        return stripos($chemin, $racine) === 0;
    }
    return strpos($chemin, $racine) === 0;
}

/** Vrai si l'extension du fichier est une image autorisée. */
function wintg_extension_valide(string $chemin): bool
{
    return in_array(strtolower(pathinfo($chemin, PATHINFO_EXTENSION)), WINTG_EXTENSIONS, true);
}

/** Espace : chemin relatif du stockage public (partenaires/x.webp) → fichier local vérifié, ou null. */
function wintg_chemin_espace(string $fichier): ?string
{
    if ($fichier === '' || strpos($fichier, "\0") !== false || !wintg_extension_valide($fichier)) {
        return null;
    }
    $racine = wintg_racine_logos();
    if ($racine === null) {
        return null;
    }
    $reel = realpath($racine . '/' . ltrim($fichier, '/'));
    if ($reel === false || !is_file($reel) || !wintg_sous_dossier($reel, $racine) || !wintg_extension_valide($reel)) {
        return null;
    }
    return $reel;
}

/** Production : URL https://tchin.tech/storage/… → fichier local vérifié, ou null. */
function wintg_chemin_production(string $url): ?string
{
    if (strncmp($url, WINTG_PREFIXE_URL, strlen(WINTG_PREFIXE_URL)) !== 0) {
        return null;
    }
    $reste = (string) parse_url(substr($url, strlen(WINTG_PREFIXE_URL)), PHP_URL_PATH);
    $reste = rawurldecode($reste);
    if ($reste === '' || strpos($reste, "\0") !== false || !wintg_extension_valide($reste)) {
        return null;
    }
    $racine = wintg_racine_logos();
    if ($racine === null) {
        return null;
    }
    $reel = realpath($racine . '/' . ltrim($reste, '/'));
    if ($reel === false || !is_file($reel) || !wintg_sous_dossier($reel, $racine) || !wintg_extension_valide($reel)) {
        return null;
    }
    return $reel;
}

/**
 * Développement : le fichier est copié une fois depuis https://tchin.tech/storage/confiance/…
 * dans vitrine/cache/logos/, puis servi de là.
 */
function wintg_chemin_dev(string $url, bool &$complet): ?string
{
    if (strncmp($url, WINTG_PREFIXE_DEV, strlen(WINTG_PREFIXE_DEV)) !== 0) {
        return null;
    }
    $nom = substr($url, strlen(WINTG_PREFIXE_DEV));
    // Un simple nom de fichier, sans sous-dossier ni paramètre.
    if (!preg_match('/^[A-Za-z0-9_-]{1,120}\.(png|jpe?g|webp|gif)$/i', $nom)) {
        return null;
    }
    $racine = wintg_racine_logos();
    if ($racine === null) {
        $complet = false;
        return null;
    }
    $cible = $racine . DIRECTORY_SEPARATOR . $nom;

    // Les exclus ne sont pas téléchargés du tout.
    if (in_array(strtolower($nom), array_map('strtolower', wintg_config()['exclure']), true)) {
        return null;
    }

    if (!is_file($cible) && !wintg_telecharger(WINTG_PREFIXE_DEV . $nom, $cible)) {
        $complet = false;
        return null;
    }
    $reel = realpath($cible);
    return ($reel !== false && wintg_sous_dossier($reel, $racine)) ? $reel : null;
}

/** Télécharge une image (délai court) ; un échec n'est retenté qu'après une minute. */
function wintg_telecharger(string $url, string $cible): bool
{
    $echec = $cible . '.echec';
    if (is_file($echec) && (time() - (int) @filemtime($echec)) < 60) {
        return false;
    }

    $contenu = false;
    if (function_exists('curl_init')) {
        $c = curl_init($url);
        curl_setopt_array($c, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_USERAGENT => 'wintg-vitrine-dev',
        ]);
        $contenu = curl_exec($c);
        $code = (int) curl_getinfo($c, CURLINFO_RESPONSE_CODE);
        curl_close($c);
        if ($code !== 200) {
            $contenu = false;
        }
    } else {
        $contexte = stream_context_create([
            'http' => ['timeout' => 8, 'follow_location' => 0, 'user_agent' => 'wintg-vitrine-dev'],
        ]);
        $contenu = @file_get_contents($url, false, $contexte);
    }

    // On n'écrit qu'une vraie image, de taille raisonnable.
    if (!is_string($contenu) || $contenu === '' || strlen($contenu) > 8 * 1024 * 1024
        || @getimagesizefromstring($contenu) === false) {
        @touch($echec);
        return false;
    }
    if (!wintg_ecrire_atomique($cible, $contenu)) {
        return false;
    }
    @unlink($echec);
    return true;
}

/** Écriture atomique : fichier temporaire dans le même dossier, puis rename. */
function wintg_ecrire_atomique(string $cible, string $contenu): bool
{
    $dossier = dirname($cible);
    if (!is_dir($dossier) && !@mkdir($dossier, 0755, true) && !is_dir($dossier)) {
        return false;
    }
    $temporaire = $dossier . DIRECTORY_SEPARATOR . '.' . basename($cible) . '.' . bin2hex(random_bytes(6)) . '.tmp';
    if (@file_put_contents($temporaire, $contenu, LOCK_EX) !== strlen($contenu)) {
        @unlink($temporaire);
        return false;
    }
    @chmod($temporaire, 0644);
    if (!@rename($temporaire, $cible)) {
        @unlink($temporaire);
        return false;
    }
    return true;
}

/** Le fichier de cache de la liste. */
function wintg_cache_fichier(): string
{
    return __DIR__ . '/cache/partenaires.json';
}

/** Lit le cache : ['genere' => int, 'logos' => array], ou null. */
function wintg_cache_lire(): ?array
{
    $brut = @file_get_contents(wintg_cache_fichier());
    if ($brut === false || $brut === '') {
        return null;
    }
    $donnees = json_decode($brut, true);
    if (!is_array($donnees) || !isset($donnees['genere'], $donnees['logos']) || !is_array($donnees['logos'])) {
        return null;
    }
    // Un cache écrit dans l'autre mode (dev / production) ne sert pas.
    if (($donnees['dev'] ?? null) !== wintg_config()['dev'] || ($donnees['source'] ?? 'tchin') !== wintg_config()['source']) {
        return null;
    }
    $logos = [];
    foreach ($donnees['logos'] as $logo) {
        if (!is_array($logo) || !isset($logo['chemin'], $logo['largeur'], $logo['hauteur'], $logo['v'])) {
            continue;
        }
        $logos[] = [
            'nom' => (string) ($logo['nom'] ?? ''),
            'chemin' => (string) $logo['chemin'],
            'largeur' => (int) $logo['largeur'],
            'hauteur' => (int) $logo['hauteur'],
            'v' => (string) $logo['v'],
        ];
    }
    return ['genere' => (int) $donnees['genere'], 'logos' => $logos];
}

/** Écrit le cache (silencieusement si le dossier n'est pas inscriptible). */
function wintg_cache_ecrire(array $logos, ?int $genere = null): void
{
    $json = json_encode(
        ['genere' => $genere ?? time(), 'dev' => wintg_config()['dev'], 'source' => wintg_config()['source'], 'logos' => $logos],
        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
    );
    if ($json !== false) {
        wintg_ecrire_atomique(wintg_cache_fichier(), $json);
    }
}
