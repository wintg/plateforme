<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Les formulaires de paiement (18 oct. 2026) : le marchand compose ses questions, le client les
 * remplit puis paie un prix FIXE. Depuis la v2 (même jour), les MÊMES types que les formulaires
 * de l'espace Wintg (App\Support\Questions de wintg.wintg.group). Ici : les types, le nettoyage de
 * ce qu'envoie l'éditeur, la vérification des réponses, les fichiers joints.
 */
class FormulairePaiement
{
    /** clé => [nom, famille]. Familles : texte, choix, multi, note, grille, classement, fichier, bloc. */
    public const TYPES = [
        'court'        => ['Réponse courte', 'texte'],
        'long'         => ['Paragraphe', 'texte'],
        'choix'        => ['Choix unique', 'choix'],
        'cases'        => ['Cases à cocher', 'multi'],
        'liste'        => ['Liste déroulante', 'choix'],
        'ouinon'       => ['Oui / Non', 'choix'],
        'echelle'      => ['Échelle linéaire', 'note'],
        'etoiles'      => ['Étoiles', 'note'],
        'satisfaction' => ['Émojis de satisfaction', 'note'],
        'nps'          => ['Recommandation (0 à 10)', 'note'],
        'curseur'      => ['Curseur', 'note'],
        'nombre'       => ['Nombre', 'texte'],
        'email'        => ['Adresse e-mail', 'texte'],
        'telephone'    => ['Téléphone', 'texte'],
        'date'         => ['Date', 'texte'],
        'heure'        => ['Heure', 'texte'],
        'grille'       => ['Grille à choix unique', 'grille'],
        'grille_cases' => ['Grille de cases', 'grille'],
        'classement'   => ['Classement', 'classement'],
        'fichier'      => ['Fichier à joindre', 'fichier'],
        'texte'        => ['Bloc de texte', 'bloc'],
    ];

    public const SATISFACTION = [1 => 'Très mécontent', 2 => 'Mécontent', 3 => 'Neutre', 4 => 'Content', 5 => 'Très content'];

    /** Fichiers acceptés : nom, extensions, taille max (Ko). */
    public const FICHIERS = [
        'tout'     => ['Tout fichier', 'pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx,odt,txt,zip', 10240],
        'image'    => ['Image', 'jpg,jpeg,png,webp,heic', 10240],
        'pdf'      => ['PDF', 'pdf', 10240],
        'document' => ['Document', 'pdf,doc,docx,odt,txt,xls,xlsx', 10240],
    ];

    public const MAX_QUESTIONS = 60;

    public static function aOptions(string $type): bool
    {
        return in_array($type, ['choix', 'cases', 'liste', 'classement'], true);
    }

    /** Les deux questions proposées au départ : de quoi recontacter le client. */
    public static function depart(): array
    {
        return [
            ['id' => 'q_nom', 'type' => 'court', 'label' => 'Nom complet', 'aide' => '', 'requis' => true, 'options' => []],
            ['id' => 'q_email', 'type' => 'email', 'label' => 'E-mail', 'aide' => 'Pour recevoir votre reçu', 'requis' => true, 'options' => []],
        ];
    }

    /** Nettoie la structure envoyée par l'éditeur. */
    public static function nettoyer($brut): array
    {
        $brut = is_string($brut) ? (json_decode($brut, true) ?: []) : (array) $brut;
        $texte = fn ($v, $max) => Str::limit(trim(strip_tags((string) $v)), $max, '');
        $entier = fn ($v, $min, $max, $defaut) => is_numeric($v) ? max($min, min($max, (int) $v)) : $defaut;
        $liste = function ($items, $p, $max = 50) use ($texte) {
            $res = [];
            foreach (array_slice((array) $items, 0, $max) as $o) {
                $label = $texte(is_array($o) ? ($o['label'] ?? '') : $o, 120);
                if ($label !== '') {
                    $res[] = ['id' => preg_match('/^[a-z0-9_]{2,24}$/', (string) ($o['id'] ?? '')) ? $o['id'] : $p.Str::lower(Str::random(6)), 'label' => $label];
                }
            }

            return $res;
        };
        $vus = [];
        $out = [];
        foreach (array_slice($brut, 0, self::MAX_QUESTIONS) as $q) {
            if (! is_array($q) || ! isset(self::TYPES[$q['type'] ?? ''])) {
                continue;
            }
            $type = $q['type'];
            $id = preg_match('/^[a-z0-9_]{2,24}$/', (string) ($q['id'] ?? '')) ? (string) $q['id'] : 'q_'.Str::lower(Str::random(8));
            if (isset($vus[$id])) {
                $id = 'q_'.Str::lower(Str::random(8));
            }
            $vus[$id] = true;
            $label = $texte($q['label'] ?? '', 200);
            if ($label === '' && $type !== 'texte') {
                continue;
            }
            $x = ['id' => $id, 'type' => $type, 'label' => $label, 'aide' => $texte($q['aide'] ?? '', 300),
                'requis' => $type !== 'texte' && ! empty($q['requis']), 'options' => self::aOptions($type) ? $liste($q['options'] ?? [], 'o_') : []];
            switch ($type) {
                case 'echelle':
                    $x['min'] = $entier($q['min'] ?? 1, 0, 1, 1);
                    $x['max'] = $entier($q['max'] ?? 5, 2, 10, 5);
                    $x['gauche'] = $texte($q['gauche'] ?? '', 60);
                    $x['droite'] = $texte($q['droite'] ?? '', 60);
                    break;
                case 'etoiles':
                    $x['max'] = $entier($q['max'] ?? 5, 3, 10, 5);
                    break;
                case 'nps':
                    $x['gauche'] = $texte($q['gauche'] ?? 'Pas du tout probable', 60);
                    $x['droite'] = $texte($q['droite'] ?? 'Très probable', 60);
                    break;
                case 'curseur':
                    $x['min'] = $entier($q['min'] ?? 0, -1000000, 1000000, 0);
                    $x['max'] = $entier($q['max'] ?? 100, $x['min'] + 1, 1000000, max(100, $x['min'] + 1));
                    $x['pas'] = $entier($q['pas'] ?? 1, 1, 100000, 1);
                    $x['unite'] = $texte($q['unite'] ?? '', 20);
                    break;
                case 'nombre':
                    $x['min'] = is_numeric($q['min'] ?? null) ? (float) $q['min'] : null;
                    $x['max'] = is_numeric($q['max'] ?? null) ? (float) $q['max'] : null;
                    break;
                case 'grille':
                case 'grille_cases':
                    $x['lignes'] = $liste($q['lignes'] ?? [], 'l_', 30) ?: [['id' => 'l_'.Str::lower(Str::random(6)), 'label' => 'Ligne 1']];
                    $x['colonnes'] = $liste($q['colonnes'] ?? [], 'c_', 15) ?: [['id' => 'c_'.Str::lower(Str::random(6)), 'label' => 'Colonne 1']];
                    break;
                case 'fichier':
                    $x['accepte'] = isset(self::FICHIERS[$q['accepte'] ?? '']) ? $q['accepte'] : 'tout';
                    break;
            }
            if (self::aOptions($type) && ! $x['options']) {
                $x['options'] = [['id' => 'o_'.Str::lower(Str::random(6)), 'label' => 'Option 1']];
            }
            $out[] = $x;
        }

        return $out;
    }

    /** Un fichier joint par le client : gardé hors du web (storage/app/formulaires), un jeton pour la réponse. */
    public static function garderFichier(\App\Models\PaymentLink $l, string $qid, \Illuminate\Http\UploadedFile $f): string
    {
        $chemin = $f->store('formulaires/'.$l->id, 'local');
        $jeton = (string) Str::uuid();
        Cache::put('fq_'.$jeton, ['lien' => $l->id, 'q' => $qid, 'chemin' => $chemin, 'nom' => Str::limit($f->getClientOriginalName(), 120, '')], now()->addDay());

        return $jeton;
    }

    /**
     * Vérifie les réponses d'un client. Rend [erreurs par question, réponses propres (id => valeur lisible)] ;
     * les fichiers joints sont rangés à part dans $propres['__fichiers'][id] = chemin.
     */
    public static function verifier(array $structure, array $reponses, ?int $lienId = null): array
    {
        $erreurs = [];
        $propres = [];
        foreach ($structure as $q) {
            if ($q['type'] === 'texte') {
                continue;
            }
            $id = $q['id'];
            $v = $reponses[$id] ?? null;
            $vide = $v === null || $v === '' || $v === [] || (is_array($v) && ! array_filter($v, fn ($x) => $x !== null && $x !== '' && $x !== []));
            if ($vide) {
                if ($q['requis']) {
                    $erreurs[$id] = 'Cette question est obligatoire.';
                }
                continue;
            }
            $opts = collect($q['options'] ?? [])->pluck('label', 'id');
            $err = null;
            switch ($q['type']) {
                case 'email':
                    $err = filter_var($v, FILTER_VALIDATE_EMAIL) ? null : 'Adresse e-mail invalide.';
                    break;
                case 'nombre':
                    if (! is_numeric($v)) {
                        $err = 'Un nombre est attendu.';
                    } elseif ((isset($q['min']) && $q['min'] !== null && $v < $q['min']) || (isset($q['max']) && $q['max'] !== null && $v > $q['max'])) {
                        $err = 'Le nombre doit être entre '.($q['min'] ?? '…').' et '.($q['max'] ?? '…').'.';
                    }
                    break;
                case 'telephone':
                    $err = strlen(preg_replace('/\D/', '', (string) $v)) < 6 ? 'Numéro trop court.' : null;
                    break;
                case 'date':
                    $err = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $v) ? null : 'Date invalide.';
                    break;
                case 'heure':
                    $err = preg_match('/^\d{2}:\d{2}$/', (string) $v) ? null : 'Heure invalide.';
                    break;
                case 'choix':
                case 'liste':
                    isset($opts[(string) $v]) ? $v = $opts[(string) $v] : $err = 'Choix invalide.';
                    break;
                case 'cases':
                    $v = collect((array) $v)->filter(fn ($x) => isset($opts[(string) $x]))->map(fn ($x) => $opts[(string) $x])->values()->all();
                    $err = ! $v && $q['requis'] ? 'Cochez au moins une case.' : null;
                    break;
                case 'ouinon':
                    $v = in_array($v, ['oui', true, 1, '1'], true) ? 'Oui' : 'Non';
                    break;
                case 'echelle':
                    $err = is_numeric($v) && (int) $v >= ($q['min'] ?? 1) && (int) $v <= ($q['max'] ?? 5) ? null : 'Note invalide.';
                    $v = (int) $v.' / '.($q['max'] ?? 5);
                    break;
                case 'etoiles':
                    $err = is_numeric($v) && (int) $v >= 1 && (int) $v <= ($q['max'] ?? 5) ? null : 'Note invalide.';
                    $v = (int) $v.' étoile'.((int) $v > 1 ? 's' : '').' sur '.($q['max'] ?? 5);
                    break;
                case 'satisfaction':
                    $err = isset(self::SATISFACTION[(int) $v]) ? null : 'Choix invalide.';
                    $v = self::SATISFACTION[(int) $v] ?? '';
                    break;
                case 'nps':
                    $err = is_numeric($v) && (int) $v >= 0 && (int) $v <= 10 ? null : 'Note invalide.';
                    $v = (int) $v.' / 10';
                    break;
                case 'curseur':
                    $err = is_numeric($v) && $v >= ($q['min'] ?? 0) && $v <= ($q['max'] ?? 100) ? null : 'Valeur invalide.';
                    $v = $v.($q['unite'] ? ' '.$q['unite'] : '');
                    break;
                case 'grille':
                case 'grille_cases':
                    $cols = collect($q['colonnes'] ?? [])->pluck('label', 'id');
                    $lis = [];
                    foreach ($q['lignes'] ?? [] as $ligne) {
                        $c = ((array) $v)[$ligne['id']] ?? null;
                        $c = $q['type'] === 'grille' ? (isset($cols[(string) $c]) ? $cols[(string) $c] : null)
                            : (collect((array) $c)->filter(fn ($x) => isset($cols[(string) $x]))->map(fn ($x) => $cols[(string) $x])->implode(', ') ?: null);
                        if ($c === null && $q['requis']) {
                            $err = 'Répondez pour chaque ligne.';
                        }
                        if ($c !== null) {
                            $lis[] = $ligne['label'].' : '.$c;
                        }
                    }
                    $v = $lis;
                    break;
                case 'classement':
                    $ordre = collect((array) $v)->filter(fn ($x) => isset($opts[(string) $x]))->unique()->values();
                    $err = $ordre->count() === $opts->count() ? null : 'Classez tous les éléments.';
                    $v = $ordre->map(fn ($x, $i) => ($i + 1).'. '.$opts[(string) $x])->all();
                    break;
                case 'fichier':
                    $f = Str::isUuid((string) $v) ? Cache::get('fq_'.$v) : null;
                    if (! $f || $f['q'] !== $id || ($lienId && (int) $f['lien'] !== $lienId)) {
                        $err = 'Joignez le fichier de nouveau.';
                    } else {
                        $propres['__fichiers'][$id] = ['chemin' => $f['chemin'], 'nom' => $f['nom']];
                        $v = $f['nom'];
                    }
                    break;
            }
            if ($err) {
                $erreurs[$id] = $err;
                continue;
            }
            $propres[$id] = is_array($v) ? $v : Str::limit(trim((string) $v), 2000, '');
        }

        return [$erreurs, $propres];
    }

    /** L'e-mail du client s'il a répondu à une question « E-mail ». */
    public static function email(array $structure, array $propres): ?string
    {
        foreach ($structure as $q) {
            if ($q['type'] === 'email' && ! empty($propres[$q['id']])) {
                return mb_strtolower((string) $propres[$q['id']]);
            }
        }

        return null;
    }
}
