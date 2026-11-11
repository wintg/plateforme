<?php

namespace App\Support;

use App\Models\Connexion;
use App\Models\Reglage;
use App\Models\User;
use DateTimeZone;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * La page « Réglages du serveur ». Deux sortes de réglages :
 * - ceux du panneau (sessions, historique des connexions) : gardés dans la table reglages (clés « panneau.* ») ;
 * - ceux du serveur : le panneau ne peut lancer aucune commande, il dépose une demande JSON dans le dossier
 *   « demandes » ; wintg-reglages (root) la vérifie, l'applique et écrit l'état et le résultat dans reglages.json.
 */
class Reglages
{
    /**
     * Les pages (ouvertes depuis la bulle de la roue dentée), dans l'ordre : titre, icône, résumé, cartes.
     * Une carte « large » prend toute la largeur ; les autres vont deux par deux, de même hauteur.
     */
    public const PAGES = [
        'general' => ['titre' => 'Général', 'icone' => 'cog-6-tooth', 'resume' => 'Nom, sessions, journaux',
            'groupes' => ['identite', 'panneau', 'surveillance', 'journaux']],
        'serveur' => ['titre' => 'Serveur', 'icone' => 'server-stack', 'resume' => 'Sites PHP, mises à jour',
            'groupes' => ['php', 'mises-a-jour']],
        'securite' => ['titre' => 'Sécurité', 'icone' => 'shield-check', 'resume' => 'Connexions, SSH, blocage',
            'groupes' => ['connexion', 'ssh', 'blocage']],
        'email' => ['titre' => 'E-mail', 'icone' => 'envelope', 'resume' => 'Envoi des e-mails',
            'groupes' => ['envoi']],
        'bases' => ['titre' => 'Bases de données', 'icone' => 'circle-stack', 'resume' => 'MariaDB',
            'groupes' => ['mariadb']],
        'sauvegardes' => ['titre' => 'Sauvegardes', 'icone' => 'archive-box', 'resume' => 'Nuit, contrôle',
            'groupes' => ['sauvegarde', 'controle']],
    ];

    /** Les cartes et leurs champs, dans l'ordre d'affichage. */
    public const GROUPES = [
        'identite' => ['nom_hote', 'fuseau'],
        'panneau' => ['session_inactivite', 'session_max'],
        'surveillance' => ['sante_disque', 'sante_memoire', 'sante_intervalle'],
        'journaux' => ['journaux_web', 'connexions_jours', 'journal_systeme'],
        'php' => ['php_envoi_mo', 'php_delai_s', 'php_memoire_mo'],
        'mises-a-jour' => ['maj_auto', 'maj_redemarrage', 'maj_heure'],
        'connexion' => ['connexion_essais', 'connexion_blocage_min', 'connexion_essais_ip', 'connexion_blocage_ip_min'],
        'ssh' => ['ssh_essais', 'ssh_fenetre_min', 'ssh_blocage_min', 'ssh_recidive'],
        'blocage' => ['cs_blocage_h', 'cs_recidive'],
        'envoi' => ['mail_nom', 'mail_admin', 'mail_ipv6', 'mail_rythme_s', 'mail_taille_mo', 'mail_file_jours'],
        'mariadb' => ['db_connexions', 'db_memoire_go', 'db_paquet_mo', 'db_inactif_s', 'db_lentes', 'db_lente_s'],
        'sauvegarde' => ['sauv_mode', 'sauv_disque', 'sauv_heure', 'sauv_jours', 'sauv_semaines', 'sauv_mois'],
        'controle' => ['sauv_verif', 'sauv_export_min', 'sauv_alerte'],
    ];

    public const TITRES = [
        'identite' => 'Identité du serveur', 'panneau' => 'Sessions du panneau', 'surveillance' => 'Alertes Telegram',
        'journaux' => 'Journaux', 'php' => 'Sites PHP', 'mises-a-jour' => 'Mises à jour', 'sauvegarde' => 'Sauvegarde de la nuit',
        'connexion' => 'Connexion au panneau', 'ssh' => 'Accès SSH', 'blocage' => 'Blocage automatique des attaques',
        'envoi' => 'Envoi des e-mails', 'mariadb' => 'MariaDB', 'controle' => 'Contrôle des sauvegardes',
    ];

    /** [icône, phrase, large] de chaque carte. */
    public const CARTES = [
        'identite' => ['identification', 'Le nom affiché dans les alertes, et l’heure du serveur.', false],
        'panneau' => ['clock', 'Pour tous les administrateurs, tout de suite.', false],
        'surveillance' => ['bell-alert', 'Le serveur se vérifie seul et prévient le groupe WINTG ALERT.', false],
        'journaux' => ['document-text', 'Ce qui est gardé, puis effacé tout seul.', false],
        'php' => ['code-bracket', 'PHP 8.4 et 8.3. Le panneau garde ses propres limites.', false],
        'mises-a-jour' => ['arrow-path', 'Ubuntu installe seul les correctifs de sécurité.', false],
        'connexion' => ['finger-print', 'Les mots de passe essayés au hasard sont bloqués.', false],
        'ssh' => ['command-line', 'Connexion par clé seulement. Les essais ratés sont bloqués (fail2ban).', false],
        'blocage' => ['no-symbol', 'CrowdSec lit les journaux de tous les services et bloque les adresses qui attaquent.', true],
        'envoi' => ['paper-airplane', 'Les e-mails des sites partent de ce serveur (Postfix, jamais ouvert à Internet).', true],
        'mariadb' => ['circle-stack', 'Appliqué tout de suite, sans couper les bases.', true],
        'sauvegarde' => ['archive-box', 'Bases, sites, configuration et volumes Docker, chiffrés (restic).', true],
        'controle' => ['check-badge', 'Chaque nuit, après la sauvegarde.', true],
    ];

    /**
     * type : nom, fuseau, entier, choix, oui, heure. ou : serveur (appliqué par root) ou panneau (table reglages).
     */
    public const CHAMPS = [
        'nom_hote' => ['type' => 'nom', 'ou' => 'serveur', 'libelle' => 'Nom du serveur', 'aide' => 'Minuscules, chiffres, tirets et points.'],
        'fuseau' => ['type' => 'fuseau', 'ou' => 'serveur', 'defaut' => 'UTC', 'libelle' => 'Fuseau horaire', 'aide' => 'Les heures de cette page le suivent. Lomé = UTC.'],

        'session_inactivite' => ['type' => 'entier', 'ou' => 'panneau', 'defaut' => 120, 'min' => 15, 'max' => 720, 'unite' => 'min', 'libelle' => 'Déconnexion sans action après'],
        'session_max' => ['type' => 'entier', 'ou' => 'panneau', 'defaut' => 12, 'min' => 1, 'max' => 24, 'unite' => 'h', 'libelle' => 'Durée maximale d’une session'],

        'sante_disque' => ['type' => 'entier', 'ou' => 'serveur', 'defaut' => 85, 'min' => 50, 'max' => 98, 'unite' => '%', 'libelle' => 'Disque plein à partir de'],
        'sante_memoire' => ['type' => 'entier', 'ou' => 'serveur', 'defaut' => 10, 'min' => 2, 'max' => 50, 'unite' => '%', 'libelle' => 'Mémoire libre en dessous de'],
        'sante_intervalle' => ['type' => 'choix', 'ou' => 'serveur', 'defaut' => 2, 'choix' => [2 => '2 min', 5 => '5 min', 10 => '10 min', 15 => '15 min'], 'libelle' => 'Vérifier toutes les'],

        'journaux_web' => ['type' => 'entier', 'ou' => 'serveur', 'defaut' => 7, 'min' => 1, 'max' => 60, 'unite' => 'fichiers', 'libelle' => 'Journaux des visites des sites', 'aide' => 'Un fichier = 100 Mo.'],
        'connexions_jours' => ['type' => 'entier', 'ou' => 'panneau', 'defaut' => 365, 'min' => 30, 'max' => 730, 'unite' => 'jours', 'libelle' => 'Historique des connexions au panneau'],
        'journal_systeme' => ['type' => 'choix', 'ou' => 'serveur', 'defaut' => '1month', 'choix' => ['7d' => '1 semaine', '14d' => '2 semaines', '1month' => '1 mois', '3month' => '3 mois'], 'libelle' => 'Journal du système'],

        'php_envoi_mo' => ['type' => 'entier', 'ou' => 'serveur', 'defaut' => 64, 'min' => 2, 'max' => 1024, 'unite' => 'Mo', 'libelle' => 'Taille maximale d’un envoi', 'aide' => 'Fichiers et formulaires.'],
        'php_delai_s' => ['type' => 'entier', 'ou' => 'serveur', 'defaut' => 120, 'min' => 10, 'max' => 600, 'unite' => 's', 'libelle' => 'Durée maximale d’une page'],
        'php_memoire_mo' => ['type' => 'entier', 'ou' => 'serveur', 'defaut' => 256, 'min' => 64, 'max' => 4096, 'unite' => 'Mo', 'libelle' => 'Mémoire maximale d’une page'],

        'maj_auto' => ['type' => 'oui', 'ou' => 'serveur', 'defaut' => true, 'libelle' => 'Mises à jour de sécurité', 'texte' => 'Les installer toutes seules', 'aide' => 'Chaque jour.'],
        'maj_redemarrage' => ['type' => 'oui', 'ou' => 'serveur', 'defaut' => false, 'libelle' => 'Redémarrage', 'texte' => 'Redémarrer si une mise à jour le demande', 'aide' => 'Sinon une alerte prévient.'],
        'maj_heure' => ['type' => 'heure', 'ou' => 'serveur', 'defaut' => '04:00', 'libelle' => 'Heure du redémarrage', 'si' => 'si-redemarrage'],

        'sauv_mode' => ['type' => 'choix', 'ou' => 'serveur', 'defaut' => 'toujours', 'choix' => ['toujours' => 'Toujours', 'place' => 'S’il reste de la place', 'jamais' => 'Jamais'], 'libelle' => 'Sauvegarder'],
        'sauv_disque' => ['type' => 'entier', 'ou' => 'serveur', 'defaut' => 90, 'min' => 50, 'max' => 98, 'unite' => '%', 'libelle' => 'Sauter si le disque dépasse', 'si' => 'si-place'],
        'sauv_heure' => ['type' => 'heure', 'ou' => 'serveur', 'defaut' => '02:30', 'libelle' => 'Heure de la sauvegarde'],
        'sauv_jours' => ['type' => 'entier', 'ou' => 'serveur', 'defaut' => 7, 'min' => 1, 'max' => 60, 'unite' => 'jours', 'libelle' => 'En garder une par jour pendant'],
        'sauv_semaines' => ['type' => 'entier', 'ou' => 'serveur', 'defaut' => 4, 'min' => 0, 'max' => 52, 'unite' => 'semaines', 'libelle' => 'Une par semaine pendant'],
        'sauv_mois' => ['type' => 'entier', 'ou' => 'serveur', 'defaut' => 6, 'min' => 0, 'max' => 36, 'unite' => 'mois', 'libelle' => 'Une par mois pendant'],

        'sauv_verif' => ['type' => 'choix', 'ou' => 'serveur', 'defaut' => 5, 'choix' => [0 => 'Structure', 5 => '5 %', 20 => '20 %', 100 => 'Tout'], 'libelle' => 'Données relues après la sauvegarde', 'aide' => 'Tout = sûr mais lent.'],
        'sauv_export_min' => ['type' => 'entier', 'ou' => 'serveur', 'defaut' => 60, 'min' => 10, 'max' => 480, 'unite' => 'min', 'libelle' => 'Durée maximale d’un export de base', 'aide' => 'Au-delà, erreur et alerte.'],
        'sauv_alerte' => ['type' => 'choix', 'ou' => 'serveur', 'defaut' => 'erreur', 'choix' => ['erreur' => 'En cas d’erreur', 'toujours' => 'À chaque fois'], 'libelle' => 'Prévenir sur Telegram'],

        'connexion_essais' => ['type' => 'entier', 'ou' => 'panneau', 'defaut' => 5, 'min' => 3, 'max' => 20, 'unite' => 'essais', 'libelle' => 'Essais ratés pour un identifiant', 'aide' => 'Depuis la même adresse.'],
        'connexion_blocage_min' => ['type' => 'choix', 'ou' => 'panneau', 'defaut' => 15, 'choix' => [5 => '5 min', 15 => '15 min', 60 => '1 h', 1440 => '1 jour'], 'libelle' => 'Puis blocage pendant'],
        'connexion_essais_ip' => ['type' => 'entier', 'ou' => 'panneau', 'defaut' => 20, 'min' => 5, 'max' => 100, 'unite' => 'essais', 'libelle' => 'Essais ratés pour une adresse', 'aide' => 'Tous identifiants confondus.'],
        'connexion_blocage_ip_min' => ['type' => 'choix', 'ou' => 'panneau', 'defaut' => 60, 'choix' => [15 => '15 min', 60 => '1 h', 240 => '4 h', 1440 => '1 jour'], 'libelle' => 'Puis blocage de l’adresse pendant'],

        'ssh_essais' => ['type' => 'entier', 'ou' => 'serveur', 'defaut' => 5, 'min' => 3, 'max' => 20, 'unite' => 'essais', 'libelle' => 'Essais ratés avant blocage'],
        'ssh_fenetre_min' => ['type' => 'choix', 'ou' => 'serveur', 'defaut' => 10, 'choix' => [10 => '10 min', 60 => '1 h', 1440 => '1 jour'], 'libelle' => 'Comptés sur'],
        'ssh_blocage_min' => ['type' => 'choix', 'ou' => 'serveur', 'defaut' => 60, 'choix' => [30 => '30 min', 60 => '1 h', 1440 => '1 jour', 10080 => '1 sem.'], 'libelle' => 'Durée du blocage'],
        'ssh_recidive' => ['type' => 'oui', 'ou' => 'serveur', 'defaut' => false, 'libelle' => 'Récidive', 'texte' => 'Bloquer plus longtemps à chaque fois', 'aide' => 'Jusqu’à 4 semaines.'],

        'cs_blocage_h' => ['type' => 'choix', 'ou' => 'serveur', 'defaut' => 4, 'choix' => [1 => '1 h', 4 => '4 h', 24 => '1 jour', 168 => '1 sem.'], 'libelle' => 'Durée du blocage', 'aide' => 'Sites, SSH, robots qui fouillent.'],
        'cs_recidive' => ['type' => 'oui', 'ou' => 'serveur', 'defaut' => false, 'libelle' => 'Récidive', 'texte' => 'Allonger à chaque nouvelle attaque', 'aide' => '2 fois, puis 3 fois la durée…'],

        'mail_nom' => ['type' => 'nom', 'ou' => 'serveur', 'defaut' => '', 'icone' => 'at-symbol', 'libelle' => 'Nom annoncé aux autres serveurs', 'aide' => 'Nom complet, comme mail.wintg.group.', 'sans_defaut' => true],
        'mail_admin' => ['type' => 'adresse', 'ou' => 'serveur', 'defaut' => '', 'libelle' => 'E-mails du système envoyés à', 'aide' => 'Erreurs, tâches planifiées. Vide = gardés sur le serveur.', 'sans_defaut' => true],
        'mail_ipv6' => ['type' => 'oui', 'ou' => 'serveur', 'defaut' => true, 'libelle' => 'IPv6', 'texte' => 'Envoyer aussi en IPv6', 'aide' => 'Non = IPv4 seulement.'],
        'mail_rythme_s' => ['type' => 'choix', 'ou' => 'serveur', 'defaut' => 0, 'choix' => [0 => 'Aucune', 1 => '1 s', 2 => '2 s', 5 => '5 s'], 'libelle' => 'Pause entre deux e-mails', 'aide' => 'Vers un même domaine (Gmail…).'],
        'mail_taille_mo' => ['type' => 'entier', 'ou' => 'serveur', 'defaut' => 10, 'min' => 1, 'max' => 100, 'unite' => 'Mo', 'libelle' => 'Taille maximale d’un e-mail', 'aide' => 'Pièces jointes comprises.'],
        'mail_file_jours' => ['type' => 'entier', 'ou' => 'serveur', 'defaut' => 5, 'min' => 1, 'max' => 10, 'unite' => 'jours', 'libelle' => 'Réessayer un e-mail bloqué pendant'],

        'db_connexions' => ['type' => 'entier', 'ou' => 'serveur', 'defaut' => 300, 'min' => 50, 'max' => 2000, 'unite' => 'connexions', 'libelle' => 'Connexions en même temps'],
        'db_memoire_go' => ['type' => 'entier', 'ou' => 'serveur', 'defaut' => 4, 'min' => 1, 'max' => 12, 'unite' => 'Go', 'libelle' => 'Mémoire des bases', 'aide' => '3/4 de la mémoire au plus.'],
        'db_paquet_mo' => ['type' => 'entier', 'ou' => 'serveur', 'defaut' => 64, 'min' => 16, 'max' => 1024, 'unite' => 'Mo', 'libelle' => 'Taille maximale d’une requête', 'aide' => 'Imports et gros envois.'],
        'db_inactif_s' => ['type' => 'choix', 'ou' => 'serveur', 'defaut' => 28800, 'choix' => [600 => '10 min', 3600 => '1 h', 28800 => '8 h'], 'libelle' => 'Fermer une connexion inactive après'],
        'db_lentes' => ['type' => 'oui', 'ou' => 'serveur', 'defaut' => true, 'libelle' => 'Requêtes lentes', 'texte' => 'Les noter dans un journal', 'aide' => 'Pour trouver ce qui ralentit.'],
        'db_lente_s' => ['type' => 'entier', 'ou' => 'serveur', 'defaut' => 1, 'min' => 1, 'max' => 30, 'unite' => 's', 'libelle' => 'Lente à partir de', 'si' => 'si-lentes'],
    ];

    private const CACHE = 'reglages-panneau';

    // ------------------------------------------------------------------ valeurs

    public static function defaut(string $cle): mixed
    {
        return $cle === 'nom_hote' ? (string) config('serveurs.nouveau.nom', 'serveur') : self::CHAMPS[$cle]['defaut'];
    }

    /** Un réglage du panneau (sessions, historique), avec sa valeur par défaut. */
    public static function panneau(string $cle): int
    {
        try {
            $poses = Cache::rememberForever(self::CACHE, fn () => Reglage::where('cle', 'like', 'panneau.%')->pluck('valeur', 'cle')->all());
        } catch (\Throwable) {
            $poses = [];
        }
        $v = $poses['panneau.'.$cle] ?? null;

        return is_numeric($v) ? (int) $v : (int) self::defaut($cle);
    }

    /** L'état écrit par le serveur (null si wintg-reglages n'a encore rien écrit). */
    public static function etat(): ?array
    {
        $f = (string) config('panneau.reglages.etat');
        if (! is_readable($f)) {
            return null;
        }
        $d = json_decode((string) @file_get_contents($f), true);

        return is_array($d) && isset($d['valeurs']) ? $d : null;
    }

    /** Toutes les valeurs actuelles : celles du serveur (sinon par défaut) et celles du panneau. */
    public static function valeurs(?array $etat = null): array
    {
        $serveur = ($etat ?? self::etat())['valeurs'] ?? [];
        $v = [];
        foreach (self::CHAMPS as $cle => $c) {
            $v[$cle] = $c['ou'] === 'panneau' ? self::panneau($cle) : self::normaliser($cle, $serveur[$cle] ?? null);
        }

        return $v;
    }

    private static function normaliser(string $cle, mixed $v): mixed
    {
        $c = self::CHAMPS[$cle];
        if ($v === null) {
            return self::defaut($cle);
        }

        return match ($c['type']) {
            'entier' => (int) $v,
            'oui' => (bool) $v,
            'choix' => array_key_exists($v, $c['choix']) ? (is_int(array_key_first($c['choix'])) ? (int) $v : (string) $v) : self::defaut($cle),
            'fuseau' => $v === 'Etc/UTC' ? 'UTC' : (string) $v,
            default => (string) $v,
        };
    }

    // ------------------------------------------------------------------ vérifier ce qui est envoyé

    /** Les règles de validation d'une carte, et les valeurs converties (entiers, oui/non). */
    /** La valeur la plus haute permise ; la mémoire des bases dépend du serveur (3/4 de sa mémoire au plus). */
    public static function maximum(string $cle): int
    {
        $max = (int) self::CHAMPS[$cle]['max'];
        if ($cle === 'db_memoire_go' && ($ram = (int) (self::etat()['infos']['ram_go'] ?? 0)) > 0) {
            $max = max(1, intdiv($ram * 3, 4));
        }

        return $max;
    }

    public static function regles(string $groupe): array
    {
        $r = [];
        foreach (self::GROUPES[$groupe] as $cle) {
            $c = self::CHAMPS[$cle];
            $r[$cle] = match ($c['type']) {
                'nom' => ['required', 'string', 'max:253', 'regex:/^[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?(\.[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?)*$/'],
                'fuseau' => ['required', 'string', 'in:'.implode(',', self::fuseaux())],
                'entier' => ['required', 'integer', 'between:'.$c['min'].','.self::maximum($cle)],
                'choix' => ['required', 'in:'.implode(',', array_keys($c['choix']))],
                'oui' => ['required', 'boolean'],
                'heure' => ['required', 'string', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
                // Même liste fermée que le serveur (jamais « | » ni « / » : /etc/aliases lancerait une commande)
                'adresse' => ['nullable', 'string', 'max:254', 'regex:/^[A-Za-z0-9._%+-]{1,64}@[A-Za-z0-9-]+(\.[A-Za-z0-9-]+)*\.[A-Za-z]{2,24}$/'],
            };
        }

        return $r;
    }

    public static function messages(string $groupe): array
    {
        $m = [];
        foreach (self::GROUPES[$groupe] as $cle) {
            $c = self::CHAMPS[$cle];
            $m["$cle.required"] = 'À remplir : '.mb_strtolower($c['libelle']).'.';
            $m["$cle.integer"] = $c['libelle'].' : un nombre entier.';
            $m["$cle.between"] = $c['libelle'].' : entre '.($c['min'] ?? '').' et '.(isset($c['max']) ? self::maximum($cle) : '').' '.($c['unite'] ?? '').'.';
            $m["$cle.in"] = $c['libelle'].' : choix inconnu.';
            $m["$cle.boolean"] = $c['libelle'].' : oui ou non.';
            $m["$cle.max"] = $c['libelle'].' : trop long.';
            $m["$cle.regex"] = match ($c['type']) {
                'heure' => $c['libelle'].' : une heure comme 02:30.',
                'adresse' => $c['libelle'].' : une adresse e-mail comme nom@domaine.com.',
                default => $c['libelle'].' : minuscules, chiffres, tirets et points, sans espace.',
            };
        }

        return $m;
    }

    /** Les valeurs validées, converties comme le serveur les attend. */
    public static function convertir(array $valide): array
    {
        $v = [];
        foreach ($valide as $cle => $x) {
            $c = self::CHAMPS[$cle];
            $v[$cle] = match ($c['type']) {
                'entier' => (int) $x,
                'oui' => filter_var($x, FILTER_VALIDATE_BOOLEAN),
                'choix' => is_int(array_key_first($c['choix'])) ? (int) $x : (string) $x,
                'nom' => mb_strtolower(trim((string) $x)),
                default => trim((string) ($x ?? '')),
            };
        }

        return $v;
    }

    /** « Disque plein à partir de : 80 % », pour l'alerte Telegram. */
    public static function decrire(string $cle, mixed $v): string
    {
        $c = self::CHAMPS[$cle];
        $texte = match ($c['type']) {
            'oui' => $v ? 'oui' : 'non',
            'choix' => $c['choix'][$v] ?? (string) $v,
            'entier' => $v.' '.($c['unite'] ?? ''),
            'adresse' => $v ?: 'gardés sur le serveur',
            default => (string) $v,
        };

        return $c['libelle'].' : '.trim($texte);
    }

    // ------------------------------------------------------------------ enregistrer

    /** Réglages du panneau : tout de suite. */
    public static function poserPanneau(array $valeurs, User $par): void
    {
        foreach ($valeurs as $cle => $v) {
            Reglage::updateOrCreate(['cle' => 'panneau.'.$cle], ['valeur' => (string) $v, 'par' => $par->id]);
        }
        Cache::forget(self::CACHE);
    }

    /**
     * Réglages du serveur : la demande est écrite à côté puis déplacée d'un coup dans le dossier surveillé
     * (wintg-reglages ne lit jamais un fichier à moitié écrit). Renvoie l'identifiant, ou null si le dossier manque.
     */
    public static function demander(array $valeurs, User $par): ?string
    {
        return self::deposer(['valeurs' => $valeurs], $par);
    }

    /** Dépose une demande pour wintg-reglages (réglages ou configuration httpd). Renvoie son identifiant, ou null. */
    public static function deposer(array $demande, User $par): ?string
    {
        $dossier = (string) config('panneau.reglages.demandes');
        if (! is_dir($dossier) || ! is_writable($dossier)) {
            return null;
        }
        $id = (string) Str::uuid();
        $brouillon = storage_path('app/reglages-'.$id.'.tmp');
        $json = json_encode($demande + ['par' => $par->username, 'date' => now()->toIso8601String()], JSON_UNESCAPED_UNICODE);
        if (@file_put_contents($brouillon, $json, LOCK_EX) === false || ! @rename($brouillon, $dossier.'/'.$id.'.json')) {
            @unlink($brouillon);

            return null;
        }

        return $id;
    }

    /** Le résultat d'une demande, s'il est arrivé. */
    public static function resultat(string $id): ?array
    {
        foreach (array_reverse(self::etat()['resultats'] ?? []) as $r) {
            if (($r['id'] ?? null) === $id) {
                return $r;
            }
        }

        return null;
    }

    /** Attend la réponse du serveur (quelques secondes d'habitude). */
    public static function attendre(string $id, ?float $secondes = null): ?array
    {
        $fin = microtime(true) + ($secondes ?? (float) config('panneau.reglages.attente', 25));
        do {
            clearstatcache();
            if ($r = self::resultat($id)) {
                return $r;
            }
            if (microtime(true) >= $fin) {
                return null;
            }
            usleep(250000);
        } while (true);
    }

    // ------------------------------------------------------------------ outils

    /** Les fuseaux connus (UTC compris). */
    public static function fuseaux(): array
    {
        return DateTimeZone::listIdentifiers();
    }

    /** [identifiant, nom affiché, décalage] : UTC, Lomé et Paris d'abord. */
    public static function listeFuseaux(): array
    {
        $proches = ['UTC', 'Africa/Lome', 'Europe/Paris'];
        $tous = array_merge($proches, array_diff(self::fuseaux(), $proches));
        $maintenant = new \DateTimeImmutable('now', new DateTimeZone('UTC'));

        return array_map(fn ($id) => [$id, str_replace('_', ' ', $id), self::decalage((new DateTimeZone($id))->getOffset($maintenant))], $tous);
    }

    public static function decalage(int $secondes): string
    {
        if ($secondes === 0) {
            return 'UTC';
        }
        $h = intdiv(abs($secondes), 3600);
        $m = intdiv(abs($secondes) % 3600, 60);

        return 'UTC'.($secondes > 0 ? '+' : '-').$h.($m ? ':'.str_pad((string) $m, 2, '0', STR_PAD_LEFT) : '');
    }

    /** « 2 h », « 1 h 30 », « 45 min ». */
    public static function duree(int $minutes): string
    {
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;

        return $h ? $h.' h'.($m ? ' '.str_pad((string) $m, 2, '0', STR_PAD_LEFT) : '') : $m.' min';
    }

    /** L'historique des connexions est effacé après la durée choisie (chaque nuit). */
    public static function purgerConnexions(): int
    {
        return Connexion::where('created_at', '<', now()->subDays(self::panneau('connexions_jours')))->delete();
    }
}
